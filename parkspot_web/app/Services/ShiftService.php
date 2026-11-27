<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class ShiftService
{
    public function __construct(protected FirebaseService $firebase) {}

    /**
     * Ambil shift yang sedang aktif milik petugas pada lokasi tertentu.
     */
    public function getActiveShiftForPetugas(string $idLokasi, string $idPetugas): ?array
    {
        $shifts = $this->firebase->get("trx_shift_petugas/{$idLokasi}") ?? [];
        foreach ($shifts as $key => $shift) {
            if (
                is_array($shift) &&
                ($shift['id_petugas'] ?? '') === $idPetugas &&
                ($shift['status_shift'] ?? '') === 'aktif'
            ) {
                return array_merge($shift, ['id_shift' => $shift['id_shift'] ?? $key]);
            }
        }
        return null;
    }

    /**
     * Cari jadwal shift hari ini untuk petugas di lokasi tugasnya.
     */
    public function getTodayScheduleForPetugas(string $idLokasi, string $idPetugas, ?string $tanggal = null): ?array
    {
        $today = $tanggal ?? Carbon::now('Asia/Jakarta')->toDateString();
        $schedules = $this->firebase->get("master_jadwal_shift/{$idLokasi}") ?? [];
        $nowTime = Carbon::now('Asia/Jakarta')->format('H:i');

        $fallbackToday = null;
        foreach ($schedules as $key => $jdw) {
            if (!is_array($jdw) || empty($jdw['status_aktif'])) continue;
            if (($jdw['id_petugas'] ?? '') !== $idPetugas) continue;
            if (($jdw['tanggal_tugas'] ?? '') !== $today) continue;

            $item = array_merge($jdw, ['id_jadwal' => $jdw['id_jadwal'] ?? $key]);
            $mulai = $jdw['jam_mulai'] ?? '00:00';
            $selesai = $jdw['jam_selesai'] ?? '23:59';

            // Toleransi 30 menit sebelum shift dimulai
            $mulaiTol = Carbon::createFromFormat('H:i', $mulai, 'Asia/Jakarta')->subMinutes(30)->format('H:i');
            if ($nowTime >= $mulaiTol && $nowTime <= $selesai) {
                return $item;
            }
            $fallbackToday = $item;
        }

        return $fallbackToday;
    }

    /**
     * Buka Shift Kasir — Opsi B Resmi: NFC HP atau Password Darurat (+ 3 Pengaman Anti-Abuse).
     */
    public function openShift(
        string $idPetugas,
        string $idLokasi,
        string $metodeAbsen,
        ?string $nfcUid = null,
        ?string $password = null,
        ?string $alasanDarurat = null,
        bool $isPosDevice = true
    ): array {
        $user = $this->firebase->get("master_user/{$idPetugas}");
        if (!$user || empty($user['status_aktif']) || ($user['role'] ?? '') !== 'petugas') {
            return ['success' => false, 'status' => 403, 'message' => 'Akun petugas tidak valid atau nonaktif.'];
        }

        // Validasi cabang tugas petugas
        if (($user['assigned_id_lokasi'] ?? '') !== $idLokasi) {
            return ['success' => false, 'status' => 403, 'message' => 'Anda tidak bertugas pada lokasi mal ini.'];
        }

        // Cek apakah sudah ada shift aktif
        $existing = $this->getActiveShiftForPetugas($idLokasi, $idPetugas);
        if ($existing) {
            return ['success' => true, 'status' => 200, 'message' => 'Shift sudah aktif.', 'shift' => $existing];
        }

        // Validasi jadwal shift hari ini (UJI-14)
        $jadwal = $this->getTodayScheduleForPetugas($idLokasi, $idPetugas);
        if (!$jadwal) {
            return ['success' => false, 'status' => 422, 'message' => 'Tidak sesuai jadwal shift. Anda belum dijadwalkan bertugas hari ini.'];
        }

        $metode = strtolower(trim($metodeAbsen));
        $alasan = trim((string)$alasanDarurat);

        if ($metode === 'nfc') {
            $expectedUid = strtoupper(trim((string)($user['kartu_uid_nfc'] ?? '')));
            $inputUid = strtoupper(trim((string)$nfcUid));
            if ($expectedUid === '' || $inputUid === '' || $inputUid !== $expectedUid) {
                return ['success' => false, 'status' => 401, 'message' => 'Kartu NFC tidak cocok dengan akun petugas ini.'];
            }
        } elseif ($metode === 'password_darurat') {
            // 3 Pengaman Anti-Abuse (UJI-18)
            if (!$isPosDevice) {
                return ['success' => false, 'status' => 403, 'message' => 'Absensi password darurat hanya diizinkan dari perangkat komputer Pos Kasir terdaftar.'];
            }
            if ($alasan === '' || strlen($alasan) < 5) {
                return ['success' => false, 'status' => 422, 'message' => 'Alasan darurat wajib diisi (minimal 5 karakter).'];
            }
            $storedHash = $user['password_hash'] ?? '';
            $validPass = ($storedHash !== '' && Hash::check((string)$password, $storedHash)) || ((string)$password === $storedHash);
            if (!$validPass) {
                return ['success' => false, 'status' => 401, 'message' => 'Password akun petugas salah.'];
            }
        } else {
            return ['success' => false, 'status' => 422, 'message' => 'Metode absensi tidak dikenali. Gunakan NFC HP atau Password Darurat.'];
        }

        $now = Carbon::now('Asia/Jakarta');
        $idShift = 'SHF_' . $now->format('Ymd_His') . '_' . strtoupper(Str::random(4));

        $shiftData = [
            'id_shift' => $idShift,
            'id_jadwal' => $jadwal['id_jadwal'],
            'id_petugas' => $idPetugas,
            'id_lokasi' => $idLokasi,
            'waktu_buka' => $now->toIso8601String(),
            'metode_absen_buka' => $metode,
            'waktu_tutup' => '',
            'metode_absen_tutup' => '',
            'alasan_absen_darurat' => $metode === 'password_darurat' ? $alasan : '',
            'total_transaksi_keluar' => 0,
            'total_tunai_sistem' => 0,
            'total_qris_sistem' => 0,
            'uang_fisik_setor' => null,
            'selisih_kas' => null,
            'catatan_berita_acara' => '',
            'status_shift' => 'aktif',
        ];

        $this->firebase->set("trx_shift_petugas/{$idLokasi}/{$idShift}", $shiftData);

        if ($metode === 'password_darurat') {
            $this->firebase->logActivity($idLokasi, $idPetugas, 'OPEN_SHIFT_EMERGENCY', [
                'pesan' => "Buka shift tanpa NFC — Alasan: \"{$alasan}\"",
                'id_shift' => $idShift,
                'nama_shift' => $jadwal['nama_shift'] ?? 'Shift',
            ]);
        } else {
            $this->firebase->logActivity($idLokasi, $idPetugas, 'OPEN_SHIFT', [
                'pesan' => "Membuka {$jadwal['nama_shift']} ({$jadwal['jam_mulai']}-{$jadwal['jam_selesai']}) via NFC HP",
                'id_shift' => $idShift,
            ]);
        }

        return [
            'success' => true,
            'status' => 201,
            'message' => 'Shift kasir berhasil dibuka.',
            'shift' => $shiftData,
        ];
    }

    /**
     * Tutup Shift Kasir (Blind Cash Closing — UJI-14).
     */
    public function closeShift(
        string $idLokasi,
        string $idShift,
        string $idPetugas,
        int $uangFisikSetor,
        string $metodeAbsenTutup,
        ?string $nfcUid = null,
        ?string $password = null,
        ?string $beritaAcara = null
    ): array {
        $shift = $this->firebase->get("trx_shift_petugas/{$idLokasi}/{$idShift}");
        if (!$shift || ($shift['status_shift'] ?? '') !== 'aktif') {
            return ['success' => false, 'status' => 404, 'message' => 'Shift aktif tidak ditemukan.'];
        }
        if (($shift['id_petugas'] ?? '') !== $idPetugas) {
            return ['success' => false, 'status' => 403, 'message' => 'Anda tidak berwenang menutup shift petugas lain.'];
        }

        $user = $this->firebase->get("master_user/{$idPetugas}");
        $metode = strtolower(trim($metodeAbsenTutup));
        if ($metode === 'nfc') {
            $expectedUid = strtoupper(trim((string)($user['kartu_uid_nfc'] ?? '')));
            if ($expectedUid === '' || strtoupper(trim((string)$nfcUid)) !== $expectedUid) {
                return ['success' => false, 'status' => 401, 'message' => 'Kartu NFC tidak cocok untuk verifikasi tutup shift.'];
            }
        } elseif ($metode === 'password_darurat') {
            $storedHash = $user['password_hash'] ?? '';
            $validPass = ($storedHash !== '' && Hash::check((string)$password, $storedHash)) || ((string)$password === $storedHash);
            if (!$validPass) {
                return ['success' => false, 'status' => 401, 'message' => 'Password verifikasi tutup shift salah.'];
            }
        } else {
            return ['success' => false, 'status' => 422, 'message' => 'Metode verifikasi tutup shift tidak valid.'];
        }

        $tunaiSistem = (int)($shift['total_tunai_sistem'] ?? 0);
        $selisih = $uangFisikSetor - $tunaiSistem;
        $statusBaru = $selisih !== 0 ? 'flag_selisih' : 'selesai';
        $now = Carbon::now('Asia/Jakarta');

        $update = [
            'waktu_tutup' => $now->toIso8601String(),
            'metode_absen_tutup' => $metode,
            'uang_fisik_setor' => $uangFisikSetor,
            'selisih_kas' => $selisih,
            'catatan_berita_acara' => trim((string)$beritaAcara),
            'status_shift' => $statusBaru,
        ];

        $this->firebase->update("trx_shift_petugas/{$idLokasi}/{$idShift}", $update);

        if ($selisih !== 0) {
            $this->firebase->logActivity($idLokasi, $idPetugas, 'DISCREPANCY_ALERT', [
                'pesan' => "Tutup shift selisih Rp " . number_format($selisih, 0, ',', '.')
                    . " (Sistem Rp " . number_format($tunaiSistem, 0, ',', '.')
                    . ", Setor Rp " . number_format($uangFisikSetor, 0, ',', '.') . ")",
                'id_shift' => $idShift,
                'selisih_kas' => $selisih,
            ]);
        } else {
            $this->firebase->logActivity($idLokasi, $idPetugas, 'CLOSE_SHIFT', [
                'pesan' => "Tutup shift klop — Setoran tunai Rp " . number_format($uangFisikSetor, 0, ',', '.'),
                'id_shift' => $idShift,
            ]);
        }

        return [
            'success' => true,
            'status' => 200,
            'message' => $selisih === 0
                ? 'Shift ditutup dengan setoran klop.'
                : 'Shift ditutup dan ditandai untuk pemeriksaan selisih kas.',
            'shift' => array_merge($shift, $update),
        ];
    }

    /**
     * Tutup Paksa Shift oleh Admin atau Owner (UJI-17).
     */
    public function forceCloseShift(
        string $idLokasi,
        string $idShift,
        array $actorUser,
        string $alasanWajib,
        ?int $uangFisikSetor = null
    ): array {
        $role = $actorUser['role'] ?? '';
        if (!in_array($role, ['admin', 'owner'], true)) {
            return ['success' => false, 'status' => 403, 'message' => 'Hanya Admin atau Owner yang boleh melakukan Tutup Paksa Shift.'];
        }
        if (trim($alasanWajib) === '') {
            return ['success' => false, 'status' => 422, 'message' => 'Alasan tutup paksa shift wajib diisi.'];
        }

        $shift = $this->firebase->get("trx_shift_petugas/{$idLokasi}/{$idShift}");
        if (!$shift || ($shift['status_shift'] ?? '') !== 'aktif') {
            return ['success' => false, 'status' => 404, 'message' => 'Shift aktif tidak ditemukan.'];
        }

        $tunaiSistem = (int)($shift['total_tunai_sistem'] ?? 0);
        $setor = $uangFisikSetor ?? 0;
        $selisih = $setor - $tunaiSistem;
        $now = Carbon::now('Asia/Jakarta');

        $update = [
            'waktu_tutup' => $now->toIso8601String(),
            'metode_absen_tutup' => 'tutup_paksa',
            'uang_fisik_setor' => $setor,
            'selisih_kas' => $selisih,
            'catatan_berita_acara' => '[TUTUP PAKSA oleh ' . ($actorUser['nama_lengkap'] ?? $role) . '] ' . trim($alasanWajib),
            'status_shift' => 'flag_selisih', // UJI-17: selalu ditandai merah untuk audit
        ];

        $this->firebase->update("trx_shift_petugas/{$idLokasi}/{$idShift}", $update);

        $petugas = $this->firebase->get("master_user/{$shift['id_petugas']}");
        $namaPetugas = $petugas['nama_lengkap'] ?? $shift['id_petugas'];

        $this->firebase->logActivity($idLokasi, $actorUser['id_user'] ?? $role, 'FORCE_CLOSE_SHIFT', [
            'pesan' => "Menutup paksa shift {$namaPetugas} — Alasan: " . trim($alasanWajib),
            'id_shift' => $idShift,
            'id_petugas' => $shift['id_petugas'],
            'selisih_kas' => $selisih,
        ]);

        return [
            'success' => true,
            'status' => 200,
            'message' => "Shift {$namaPetugas} berhasil ditutup paksa dan ditandai merah untuk audit.",
            'shift' => array_merge($shift, $update),
        ];
    }

    /**
     * Tambahkan transaksi keluar ke agregat kas shift keluar (transaksi lintas shift diikat pada id_shift_keluar).
     */
    public function recordGateOutToShift(string $idLokasi, string $idShiftKeluar, int $tunaiDelta, int $qrisDelta): void
    {
        if ($idShiftKeluar === '') return;
        $shift = $this->firebase->get("trx_shift_petugas/{$idLokasi}/{$idShiftKeluar}");
        if (!is_array($shift)) return;

        $this->firebase->update("trx_shift_petugas/{$idLokasi}/{$idShiftKeluar}", [
            'total_transaksi_keluar' => (int)($shift['total_transaksi_keluar'] ?? 0) + 1,
            'total_tunai_sistem' => (int)($shift['total_tunai_sistem'] ?? 0) + max(0, $tunaiDelta),
            'total_qris_sistem' => (int)($shift['total_qris_sistem'] ?? 0) + max(0, $qrisDelta),
        ]);
    }
}
