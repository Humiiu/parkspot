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
            return ['success' => false, 'status' => 403, 'message' => 'Staff account is invalid or inactive.'];
        }

        // Validasi cabang tugas petugas
        if (($user['assigned_id_lokasi'] ?? '') !== $idLokasi) {
            return ['success' => false, 'status' => 403, 'message' => 'You are not assigned to this location.'];
        }

        // Cek apakah sudah ada shift aktif
        $existing = $this->getActiveShiftForPetugas($idLokasi, $idPetugas);
        if ($existing) {
            return ['success' => true, 'status' => 200, 'message' => 'Shift is already active.', 'shift' => $existing];
        }

        // Validasi jadwal shift hari ini (UJI-14)
        $jadwal = $this->getTodayScheduleForPetugas($idLokasi, $idPetugas);
        if (!$jadwal) {
            return ['success' => false, 'status' => 422, 'message' => 'No shift scheduled for your account today.'];
        }

        $metode = strtolower(trim($metodeAbsen));
        $alasan = trim((string)$alasanDarurat);

        if ($metode === 'nfc') {
            $expectedUid = strtoupper(trim((string)($user['kartu_uid_nfc'] ?? '')));
            $inputUid = strtoupper(trim((string)$nfcUid));
            if ($expectedUid === '' || $inputUid === '' || $inputUid !== $expectedUid) {
                return ['success' => false, 'status' => 401, 'message' => 'NFC card does not match this staff account.'];
            }
        } elseif ($metode === 'password_darurat') {
            // 3 Pengaman Anti-Abuse (UJI-18)
            if (!$isPosDevice) {
                return ['success' => false, 'status' => 403, 'message' => 'Emergency password check-in is only allowed from a registered POS terminal.'];
            }
            if ($alasan === '' || strlen($alasan) < 5) {
                return ['success' => false, 'status' => 422, 'message' => 'Emergency reason is required (minimum 5 characters).'];
            }
            $storedHash = $user['password_hash'] ?? '';
            $validPass = ($storedHash !== '' && Hash::check((string)$password, $storedHash)) || ((string)$password === $storedHash);
            if (!$validPass) {
                return ['success' => false, 'status' => 401, 'message' => 'Incorrect staff password.'];
            }
        } else {
            return ['success' => false, 'status' => 422, 'message' => 'Invalid check-in method. Use NFC Card or Emergency Password.'];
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

        if ($metode === 'password_darurat') {
            $log = $this->firebase->buildLogEntry($idLokasi, $idPetugas, 'OPEN_SHIFT_EMERGENCY', [
                'pesan' => "Opened shift without NFC — Reason: \"{$alasan}\"",
                'id_shift' => $idShift,
                'nama_shift' => $jadwal['nama_shift'] ?? 'Shift',
            ]);
        } else {
            $shiftLabel = ($jadwal['nama_shift'] ?? '') === 'Shift 2 Siang' ? 'Afternoon Shift' : 'Morning Shift';
            $log = $this->firebase->buildLogEntry($idLokasi, $idPetugas, 'OPEN_SHIFT', [
                'pesan' => "Opened {$shiftLabel} ({$jadwal['jam_mulai']}-{$jadwal['jam_selesai']}) via NFC Card",
                'id_shift' => $idShift,
            ]);
        }

        $this->firebase->patchRoot([
            "trx_shift_petugas/{$idLokasi}/{$idShift}" => $shiftData,
            $log['path'] => $log['data'],
        ]);

        return [
            'success' => true,
            'status' => 201,
            'message' => 'Shift opened successfully.',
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
            return ['success' => false, 'status' => 404, 'message' => 'Active shift not found.'];
        }
        if (($shift['id_petugas'] ?? '') !== $idPetugas) {
            return ['success' => false, 'status' => 403, 'message' => 'You are not allowed to close another staff member\'s shift.'];
        }

        $user = $this->firebase->get("master_user/{$idPetugas}");
        $metode = strtolower(trim($metodeAbsenTutup));
        if ($metode === 'nfc') {
            $expectedUid = strtoupper(trim((string)($user['kartu_uid_nfc'] ?? '')));
            if ($expectedUid === '' || strtoupper(trim((string)$nfcUid)) !== $expectedUid) {
                return ['success' => false, 'status' => 401, 'message' => 'NFC card does not match for shift closing verification.'];
            }
        } elseif ($metode === 'password_darurat') {
            $storedHash = $user['password_hash'] ?? '';
            $validPass = ($storedHash !== '' && Hash::check((string)$password, $storedHash)) || ((string)$password === $storedHash);
            if (!$validPass) {
                return ['success' => false, 'status' => 401, 'message' => 'Incorrect verification password.'];
            }
        } else {
            return ['success' => false, 'status' => 422, 'message' => 'Invalid closing verification method.'];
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

        $batch = [];
        foreach ($update as $field => $val) {
            $batch["trx_shift_petugas/{$idLokasi}/{$idShift}/{$field}"] = $val;
        }
        if ($selisih !== 0) {
            $log = $this->firebase->buildLogEntry($idLokasi, $idPetugas, 'DISCREPANCY_ALERT', [
                'pesan' => "Shift closed with cash variance of Rp " . number_format($selisih, 0, ',', '.')
                    . " (Expected Rp " . number_format($tunaiSistem, 0, ',', '.')
                    . ", Counted Rp " . number_format($uangFisikSetor, 0, ',', '.') . ")",
                'id_shift' => $idShift,
                'selisih_kas' => $selisih,
            ]);
        } else {
            $log = $this->firebase->buildLogEntry($idLokasi, $idPetugas, 'CLOSE_SHIFT', [
                'pesan' => "Shift closed balanced — Cash deposit Rp " . number_format($uangFisikSetor, 0, ',', '.'),
                'id_shift' => $idShift,
            ]);
        }
        $batch[$log['path']] = $log['data'];

        $this->firebase->patchRoot($batch);

        return [
            'success' => true,
            'status' => 200,
            'message' => $selisih === 0
                ? 'Shift closed. Cash deposit balanced.'
                : 'Shift closed and flagged for cash variance review.',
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
            return ['success' => false, 'status' => 403, 'message' => 'Only Admin or Owner can force close a shift.'];
        }
        if (trim($alasanWajib) === '') {
            return ['success' => false, 'status' => 422, 'message' => 'Force close reason is required.'];
        }

        $shift = $this->firebase->get("trx_shift_petugas/{$idLokasi}/{$idShift}");
        if (!$shift || ($shift['status_shift'] ?? '') !== 'aktif') {
            return ['success' => false, 'status' => 404, 'message' => 'Active shift not found.'];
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
            'catatan_berita_acara' => '[FORCE CLOSED by ' . ($actorUser['nama_lengkap'] ?? $role) . '] ' . trim($alasanWajib),
            'status_shift' => 'flag_selisih', // UJI-17: selalu ditandai merah untuk audit
        ];

        $petugas = $this->firebase->get("master_user/{$shift['id_petugas']}");
        $namaPetugas = $petugas['nama_lengkap'] ?? $shift['id_petugas'];

        $batch = [];
        foreach ($update as $field => $val) {
            $batch["trx_shift_petugas/{$idLokasi}/{$idShift}/{$field}"] = $val;
        }
        $log = $this->firebase->buildLogEntry($idLokasi, $actorUser['id_user'] ?? $role, 'FORCE_CLOSE_SHIFT', [
            'pesan' => "Force closed {$namaPetugas}'s shift — Reason: " . trim($alasanWajib),
            'id_shift' => $idShift,
            'id_petugas' => $shift['id_petugas'],
            'selisih_kas' => $selisih,
        ]);
        $batch[$log['path']] = $log['data'];

        $this->firebase->patchRoot($batch);

        return [
            'success' => true,
            'status' => 200,
            'message' => "{$namaPetugas}'s shift has been force closed and flagged for audit.",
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
