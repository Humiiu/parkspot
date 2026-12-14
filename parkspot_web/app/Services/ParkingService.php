<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Str;

class ParkingService
{
    public const BOOKING_PAYMENT_TIMEOUT_MINUTES = 10;

    public function __construct(
        protected FirebaseService $firebase,
        protected ShiftService $shiftService
    ) {}

    /**
     * On-Demand Lazy Sync (Bebas Cron Windows):
     * 1. Batalkan otomatis booking yang belum dibayar melewati batas waktu bayar (10 menit) -> slot tidak pernah mubazir.
     * 2. Batalkan otomatis booking lunas yang lewat > 15 menit tidak hadir (UJI-08).
     * 3. Nyalakan lampu slot jadi ORANYE saat H-30 menit sebelum jadwal datang HANYA untuk booking yang sudah lunas (UJI-05).
     */
    public function syncLocationState(string $idLokasi, bool $force = false): array
    {
        $syncKey = "parkspot_sync_loc:{$idLokasi}";
        $forceRefresh = $force;
        if (!$forceRefresh) {
            try {
                $forceRefresh = !app()->runningInConsole() && request()->boolean('refresh');
            } catch (\Throwable) {
            }
        }
        if (!$forceRefresh && \Illuminate\Support\Facades\Cache::has($syncKey)) {
            return ['cancelled' => 0, 'expired_unpaid' => 0, 'activated_orange' => 0, 'throttled' => true];
        }

        $now = Carbon::now('Asia/Jakarta');
        $transactions = $this->firebase->get("trx_parkir/{$idLokasi}") ?? [];
        $slots = $this->firebase->get("master_slot_parkir/{$idLokasi}") ?? [];
        $cancelled = 0;
        $expiredUnpaid = 0;
        $activatedOrange = 0;

        foreach ($transactions as $idParkir => $trx) {
            if (!is_array($trx)) {
                continue;
            }
            $statusParkir = $trx['status_parkir'] ?? '';
            if (!in_array($statusParkir, ['menunggu_bayar', 'booked'], true)) {
                continue;
            }

            $slotId = $trx['id_slot'] ?? '';
            $plat = $trx['plat_nomor_clean'] ?? '';

            // 1. Booking belum bayar (menunggu_bayar): batalkan otomatis jika lewat batas waktu bayar (10 menit)
            if ($statusParkir === 'menunggu_bayar') {
                $expiresRaw = $trx['payment_expires_at'] ?? '';
                try {
                    $expiresAt = $expiresRaw !== ''
                        ? Carbon::parse($expiresRaw, 'Asia/Jakarta')
                        : Carbon::parse($trx['created_at'] ?? ($trx['waktu_booking_mulai'] ?? $now->toIso8601String()), 'Asia/Jakarta')
                            ->addMinutes(self::BOOKING_PAYMENT_TIMEOUT_MINUTES);
                } catch (\Throwable) {
                    $expiresAt = $now->copy()->subMinute();
                }

                if ($now->greaterThan($expiresAt)) {
                    $batch = [
                        "trx_parkir/{$idLokasi}/{$idParkir}/status_parkir" => 'batal',
                        "trx_parkir/{$idLokasi}/{$idParkir}/alasan_batal" => 'payment_timeout',
                        "trx_parkir/{$idLokasi}/{$idParkir}/waktu_keluar" => $now->toIso8601String(),
                    ];

                    if (
                        $slotId !== '' &&
                        isset($slots[$slotId]) &&
                        ($slots[$slotId]['status_lampu'] ?? '') === 'oranye' &&
                        ($slots[$slotId]['plat_nomor_terisi'] ?? '') === $plat
                    ) {
                        $batch["master_slot_parkir/{$idLokasi}/{$slotId}/status_lampu"] = 'hijau';
                        $batch["master_slot_parkir/{$idLokasi}/{$slotId}/plat_nomor_terisi"] = '';
                    }

                    if ($plat !== '') {
                        $activeIdx = $this->firebase->get("idx_active_plate/{$plat}");
                        if (is_array($activeIdx) && ($activeIdx['id_parkir'] ?? '') === $idParkir) {
                            $batch["idx_active_plate/{$plat}"] = null;
                        }
                    }

                    $expLog = $this->firebase->buildLogEntry($idLokasi, 'SYSTEM', 'BOOKING_EXPIRED', [
                        'pesan' => "Unpaid booking {$idParkir} (" . FirebaseService::formatPlate($plat) . " · {$slotId}) auto-expired after payment timeout",
                        'id_parkir' => $idParkir,
                    ]);
                    $batch[$expLog['path']] = $expLog['data'];

                    $this->firebase->patchRoot($batch);
                    $expiredUnpaid++;
                }
                continue;
            }

            // 2. Booking resmi (booked — sudah bayar QRIS)
            if (empty($trx['waktu_booking_mulai'])) {
                continue;
            }

            try {
                $bookingStart = Carbon::parse($trx['waktu_booking_mulai'], 'Asia/Jakarta');
            } catch (\Throwable) {
                continue;
            }

            $isPaidBooking = ($trx['status_bayar'] ?? '') === 'lunas_qris' || (int)($trx['nominal_bayar_qris'] ?? 0) > 0;
            $deadline = $bookingStart->copy()->addMinutes(15);
            $orangeWindow = $bookingStart->copy()->subMinutes(30);

            // UJI-08: Lewat 15 menit -> batal otomatis
            if ($now->greaterThan($deadline)) {
                $this->firebase->update("trx_parkir/{$idLokasi}/{$idParkir}", [
                    'status_parkir' => 'batal',
                    'alasan_batal' => 'no_show',
                    'waktu_keluar' => $now->toIso8601String(),
                ]);

                if ($slotId !== '' && isset($slots[$slotId])) {
                    // Hanya kembalikan ke hijau jika slot masih oranye milik booking ini
                    if (
                        ($slots[$slotId]['status_lampu'] ?? '') === 'oranye' &&
                        ($slots[$slotId]['plat_nomor_terisi'] ?? '') === $plat
                    ) {
                        $this->firebase->update("master_slot_parkir/{$idLokasi}/{$slotId}", [
                            'status_lampu' => 'hijau',
                            'plat_nomor_terisi' => '',
                        ]);
                    }
                }

                if ($plat !== '') {
                    $activeIdx = $this->firebase->get("idx_active_plate/{$plat}");
                    if (is_array($activeIdx) && ($activeIdx['id_parkir'] ?? '') === $idParkir) {
                        $this->firebase->delete("idx_active_plate/{$plat}");
                    }
                }

                $this->firebase->logActivity($idLokasi, 'SYSTEM', 'BOOKING_CANCEL', [
                    'pesan' => "Booking {$idParkir} (" . FirebaseService::formatPlate($plat) . " · {$slotId}) auto-cancelled (no-show >15 min)",
                    'id_parkir' => $idParkir,
                ]);
                $cancelled++;
            } elseif ($isPaidBooking && $now->greaterThanOrEqualTo($orangeWindow)) {
                // UJI-05: H-30 menit -> nyalakan lampu ORANYE jika booking sudah lunas & slot masih hijau
                if ($slotId !== '' && isset($slots[$slotId]) && ($slots[$slotId]['status_lampu'] ?? '') === 'hijau') {
                    $this->firebase->update("master_slot_parkir/{$idLokasi}/{$slotId}", [
                        'status_lampu' => 'oranye',
                        'plat_nomor_terisi' => $plat,
                    ]);
                    $activatedOrange++;
                }
            }
        }

        \Illuminate\Support\Facades\Cache::put($syncKey, true, 60);
        return ['cancelled' => $cancelled, 'expired_unpaid' => $expiredUnpaid, 'activated_orange' => $activatedOrange];
    }

    /**
     * Ambil tarif aktif untuk jenis kendaraan di lokasi tertentu.
     */
    public function getTariff(string $idLokasi, string $jenisKendaraan = 'mobil'): array
    {
        $jenis = strtolower($jenisKendaraan) === 'motor' ? 'motor' : 'mobil';
        $tariffs = $this->firebase->get("master_tarif/{$idLokasi}") ?? [];

        foreach ($tariffs as $t) {
            if (is_array($t) && strtolower($t['jenis_kendaraan'] ?? '') === $jenis && !empty($t['status_aktif'])) {
                return [
                    'tarif_per_jam' => (int)($t['tarif_per_jam'] ?? ($jenis === 'motor' ? 2000 : 5000)),
                    'tarif_booking_awal' => (int)($t['tarif_booking_awal'] ?? ($jenis === 'motor' ? 2000 : 5000)),
                    'tarif_overstay_per_jam' => (int)($t['tarif_overstay_per_jam'] ?? ($jenis === 'motor' ? 2000 : 5000)),
                ];
            }
        }

        $default = $jenis === 'motor' ? 2000 : 5000;
        return [
            'tarif_per_jam' => $default,
            'tarif_booking_awal' => $default,
            'tarif_overstay_per_jam' => $default,
        ];
    }

    /**
     * Algoritma jarak fisik grid 2x6 dari titik Gate / Lobby di sisi kiri Driving Lane:
     * Baris atas (1..6): A01..A06, Baris bawah (7..12): A07..A12.
     * Jarak dihitung per kolom terdekat dulu (Manhattan):
     * A01 (1) -> A07 (2) -> A02 (3) -> A08 (4) -> A03 (5) -> A09 (6) -> ... -> A12 (12).
     */
    public static function computeGridDistanceRank(int $posisiGrid): int
    {
        if ($posisiGrid < 1 || $posisiGrid > 12) {
            return max(1, $posisiGrid);
        }

        $col = ($posisiGrid - 1) % 6;
        $row = intdiv($posisiGrid - 1, 6);

        return ($col * 2) + $row + 1;
    }

    /**
     * Cek apakah suatu zona diperuntukkan untuk jenis kendaraan tertentu (mobil vs motor).
     */
    public static function zoneMatchesVehicleType(array $zona, string $jenisKendaraan): bool
    {
        $jenis = strtolower($jenisKendaraan) === 'motor' ? 'motor' : 'mobil';
        $namaZonaLow = strtolower((string)($zona['nama_zona'] ?? ''));
        $isMotorZone = str_contains($namaZonaLow, 'motor');

        return $jenis === 'motor' ? $isMotorZone : !$isMotorZone;
    }

    /**
     * Ringkasan kapasitas slot tersedia (hijau) per jenis kendaraan untuk Pos Gate In.
     */
    public function getLocationCapacitySummary(string $idLokasi): array
    {
        $zones = $this->firebase->get("master_zona_parkir/{$idLokasi}") ?? [];
        $slots = $this->firebase->get("master_slot_parkir/{$idLokasi}") ?? [];

        $summary = [
            'mobil' => ['available' => 0, 'total' => 0, 'full' => true],
            'motor' => ['available' => 0, 'total' => 0, 'full' => true],
        ];

        foreach ($slots as $slot) {
            if (!is_array($slot) || empty($slot['status_aktif'])) continue;
            $zonaId = $slot['id_zona'] ?? '';
            $zona = $zones[$zonaId] ?? null;
            if (!is_array($zona) || empty($zona['status_aktif'])) continue;

            $type = self::zoneMatchesVehicleType($zona, 'motor') ? 'motor' : 'mobil';
            $summary[$type]['total']++;
            if (($slot['status_lampu'] ?? '') === 'hijau') {
                $summary[$type]['available']++;
            }
        }

        $summary['mobil']['full'] = $summary['mobil']['available'] <= 0;
        $summary['motor']['full'] = $summary['motor']['available'] <= 0;
        $summary['all_full'] = $summary['mobil']['full'] && $summary['motor']['full'];

        return $summary;
    }

    /**
     * Rumus Resmi Slot Terdekat: skor = (prioritas_jarak_lobby * 100) + jarak_dari_gerbang.
     * Jarak dari gerbang pada grid 2x6 memakai algoritma kolom-terdekat (A01 -> A07 -> A02 -> A08).
     * Jika $bookingStart & $bookingEndWithBuffer diisi, juga memeriksa konflik jadwal & buffer 30 menit (UJI-12).
     */
    public function findNearestAvailableSlot(
        string $idLokasi,
        string $jenisKendaraan = 'mobil',
        ?Carbon $bookingStart = null,
        ?Carbon $bookingEndWithBuffer = null,
        ?string $preferredZonaId = null
    ): ?array {
        $zones = $this->firebase->get("master_zona_parkir/{$idLokasi}") ?? [];
        $slots = $this->firebase->get("master_slot_parkir/{$idLokasi}") ?? [];
        $transactions = ($bookingStart && $bookingEndWithBuffer)
            ? ($this->firebase->get("trx_parkir/{$idLokasi}") ?? [])
            : [];

        $jenis = strtolower($jenisKendaraan) === 'motor' ? 'motor' : 'mobil';
        $candidates = [];

        foreach ($slots as $slotId => $slot) {
            if (!is_array($slot) || empty($slot['status_aktif'])) continue;
            $zonaId = $slot['id_zona'] ?? '';
            $zona = $zones[$zonaId] ?? null;
            if (!is_array($zona) || empty($zona['status_aktif'])) continue;

            if ($preferredZonaId && $zonaId !== $preferredZonaId) continue;

            // Pisahkan zona motor vs mobil secara ketat (motor tidak boleh masuk ke slot mobil saat penuh)
            if (!$preferredZonaId && !self::zoneMatchesVehicleType($zona, $jenis)) {
                continue;
            }

            if ($bookingStart && $bookingEndWithBuffer) {
                if ($this->hasScheduleConflict($slotId, $bookingStart, $bookingEndWithBuffer, $transactions)) {
                    continue;
                }
            } else {
                if (($slot['status_lampu'] ?? '') !== 'hijau') continue;
            }

            $prioritas = (int)($zona['prioritas_jarak_lobby'] ?? 9);
            $posisiGrid = (int)($slot['posisi_grid'] ?? 0);
            $urutan = ($posisiGrid >= 1 && $posisiGrid <= 12)
                ? self::computeGridDistanceRank($posisiGrid)
                : (int)($slot['urutan_jarak'] ?? 99);
            $skor = ($prioritas * 100) + $urutan;

            $candidates[] = array_merge($slot, [
                'id_slot' => $slot['id_slot'] ?? $slotId,
                'nama_zona' => $zona['nama_zona'] ?? $zonaId,
                'id_area' => $zona['id_area'] ?? '',
                'urutan_jarak' => $urutan,
                'skor' => $skor,
            ]);
        }

        if (empty($candidates)) return null;

        usort($candidates, fn($a, $b) => $a['skor'] <=> $b['skor']);
        return $candidates[0];
    }

    /**
     * Cek bentrok rentang waktu + buffer 30 menit (UJI-12).
     */
    public function hasScheduleConflict(string $slotId, Carbon $reqStart, Carbon $reqEndWithBuffer, array $transactions): bool
    {
        foreach ($transactions as $trx) {
            if (!is_array($trx)) continue;
            if (($trx['id_slot'] ?? '') !== $slotId) continue;
            $status = $trx['status_parkir'] ?? '';
            if (!in_array($status, ['booked', 'parkir'], true)) continue;

            if (!empty($trx['waktu_booking_mulai']) && !empty($trx['buffer_selesai'])) {
                try {
                    $existStart = Carbon::parse($trx['waktu_booking_mulai'], 'Asia/Jakarta');
                    $existEndBuf = Carbon::parse($trx['buffer_selesai'], 'Asia/Jakarta');
                    // Overlap jika reqStart < existEndBuf DAN reqEndWithBuffer > existStart
                    if ($reqStart->lt($existEndBuf) && $reqEndWithBuffer->gt($existStart)) {
                        return true;
                    }
                } catch (\Throwable) {
                    continue;
                }
            } elseif ($status === 'parkir') {
                // Mobil tamu sedang parkir di slot saat ini -> konflik jika booking dimulai dalam 2 jam ke depan
                if ($reqStart->lte(Carbon::now('Asia/Jakarta')->addHours(2))) {
                    return true;
                }
            }
        }
        return false;
    }

    /**
     * Proses Gerbang Masuk (Gate In) — mendukung:
     * 1. Tamu/Reguler (input pelat -> alokasi slot terdekat 3 warna)
     * 2. Member Booking (pindai QR booking atau ketik pelat -> relokasi otomatis jika slot overstay, UJI-12)
     */
    public function processGateIn(
        string $idLokasi,
        string $inputPelatAtauQr,
        string $jenisKendaraan,
        array $petugasUser,
        string $idShiftMasuk
    ): array {
        // UJI-16: Kunci cabang tugas petugas
        if (($petugasUser['role'] ?? '') === 'petugas' && ($petugasUser['assigned_id_lokasi'] ?? '') !== $idLokasi) {
            return ['success' => false, 'status' => 403, 'message' => 'Staff can only process transactions at their assigned location.'];
        }

        $this->syncLocationState($idLokasi, true);

        $now = Carbon::now('Asia/Jakarta');
        $rawInput = trim($inputPelatAtauQr);
        $cleanPlate = FirebaseService::normalizePlate($rawInput);

        // 1. Cek apakah input adalah ID Tiket Booking (BKG-...) atau pelat milik booking aktif / menunggu_bayar
        $transactions = $this->firebase->get("trx_parkir/{$idLokasi}") ?? [];
        $activeBooking = null;

        if (isset($transactions[$rawInput]) && in_array($transactions[$rawInput]['status_parkir'] ?? '', ['booked', 'menunggu_bayar'], true)) {
            $activeBooking = array_merge($transactions[$rawInput], ['id_parkir' => $transactions[$rawInput]['id_parkir'] ?? $rawInput]);
        } else {
            foreach ($transactions as $idTrx => $trx) {
                if (
                    is_array($trx) &&
                    in_array($trx['status_parkir'] ?? '', ['booked', 'menunggu_bayar'], true) &&
                    ($trx['plat_nomor_clean'] ?? '') === $cleanPlate
                ) {
                    $activeBooking = array_merge($trx, ['id_parkir' => $trx['id_parkir'] ?? $idTrx]);
                    break;
                }
            }
        }

        // JALUR A: KENDARAAN BOOKING MEMBER TIBA DI GERBANG MASUK
        if ($activeBooking) {
            $idParkir = $activeBooking['id_parkir'];
            $isUnpaidBooking = ($activeBooking['status_parkir'] ?? '') === 'menunggu_bayar'
                || (($activeBooking['status_bayar'] ?? '') === 'belum_bayar' && (int)($activeBooking['nominal_bayar_qris'] ?? 0) <= 0);
            if ($isUnpaidBooking) {
                return [
                    'success' => false,
                    'status' => 422,
                    'message' => "Booking {$idParkir} has not been paid yet. Complete QRIS booking payment first before entering the gate.",
                ];
            }
            $platBooking = $activeBooking['plat_nomor_clean'];
            $slotId = $activeBooking['id_slot'];
            $slotData = $this->firebase->get("master_slot_parkir/{$idLokasi}/{$slotId}");
            $relocatedFrom = '';

            // UJI-12: Cek apakah slot booking masih ditempati mobil overstay (merah milik pelat lain)
            if (
                is_array($slotData) &&
                ($slotData['status_lampu'] ?? '') === 'merah' &&
                ($slotData['plat_nomor_terisi'] ?? '') !== $platBooking
            ) {
                $replacement = $this->findNearestAvailableSlot(
                    $idLokasi,
                    $activeBooking['jenis_kendaraan'] ?? 'mobil',
                    null,
                    null,
                    $slotData['id_zona'] ?? null
                ) ?? $this->findNearestAvailableSlot($idLokasi, $activeBooking['jenis_kendaraan'] ?? 'mobil');

                if (!$replacement) {
                    return ['success' => false, 'status' => 409, 'message' => 'Booked slot is still occupied (overstay) and no replacement slots are available.'];
                }

                $relocatedFrom = $slotId;
                $slotId = $replacement['id_slot'];
            }

            $updateTrx = [
                'id_slot' => $slotId,
                'waktu_masuk' => $now->toIso8601String(),
                'id_shift_masuk' => $idShiftMasuk,
                'status_parkir' => 'parkir',
                'relocated_from' => $relocatedFrom,
            ];

            $batch = [
                "master_slot_parkir/{$idLokasi}/{$slotId}/status_lampu" => 'merah',
                "master_slot_parkir/{$idLokasi}/{$slotId}/plat_nomor_terisi" => $platBooking,
                "trx_parkir/{$idLokasi}/{$idParkir}/id_slot" => $slotId,
                "trx_parkir/{$idLokasi}/{$idParkir}/waktu_masuk" => $updateTrx['waktu_masuk'],
                "trx_parkir/{$idLokasi}/{$idParkir}/id_shift_masuk" => $idShiftMasuk,
                "trx_parkir/{$idLokasi}/{$idParkir}/status_parkir" => 'parkir',
                "trx_parkir/{$idLokasi}/{$idParkir}/relocated_from" => $relocatedFrom,
                "idx_active_plate/{$platBooking}" => [
                    'id_lokasi' => $idLokasi,
                    'id_parkir' => $idParkir,
                    'status' => 'parkir',
                ],
            ];
            if ($relocatedFrom !== '') {
                $relocLog = $this->firebase->buildLogEntry($idLokasi, $petugasUser['id_user'] ?? 'PETUGAS', 'RELOCATE_OVERSTAY', [
                    'pesan' => "Relocated booking " . FirebaseService::formatPlate($platBooking) . " from Slot {$relocatedFrom} to {$slotId} at no extra charge",
                    'id_parkir' => $idParkir,
                    'slot_awal' => $relocatedFrom,
                    'slot_baru' => $slotId,
                ]);
                $batch[$relocLog['path']] = $relocLog['data'];
            }
            $gateLog = $this->firebase->buildLogEntry($idLokasi, $petugasUser['id_user'] ?? 'PETUGAS', 'GATE_IN', [
                'pesan' => "Member booking " . FirebaseService::formatPlate($platBooking) . " checked in to Slot {$slotId}" . ($relocatedFrom ? " (Relocated from {$relocatedFrom})" : ''),
                'id_parkir' => $idParkir,
            ]);
            $batch[$gateLog['path']] = $gateLog['data'];

            $this->firebase->patchRoot($batch);

            return [
                'success' => true,
                'status' => 200,
                'is_booking' => true,
                'relocated_from' => $relocatedFrom,
                'message' => $relocatedFrom
                    ? "Booking verified. Slot {$relocatedFrom} was overstay — relocated to Slot {$slotId}."
                    : "Member booking verified. Assigned to Slot {$slotId}.",
                'data' => array_merge($activeBooking, $updateTrx),
            ];
        }

        // JALUR B: KENDARAAN TAMU / REGULER
        if (strlen($cleanPlate) < 4) {
            return ['success' => false, 'status' => 422, 'message' => 'Invalid license plate format.'];
        }

        // Cek apakah pelat sudah parkir aktif di mal mana pun
        $activeIdx = $this->firebase->get("idx_active_plate/{$cleanPlate}");
        if (is_array($activeIdx) && ($activeIdx['status'] ?? '') === 'parkir') {
            return ['success' => false, 'status' => 409, 'message' => 'Plate ' . FirebaseService::formatPlate($cleanPlate) . ' is already parked inside.'];
        }

        // UJI-07: Cari slot hijau terdekat
        $slot = $this->findNearestAvailableSlot($idLokasi, $jenisKendaraan);
        if (!$slot) {
            $typeLabel = strtolower($jenisKendaraan) === 'motor' ? 'Motorcycle' : 'Car';
            return [
                'success' => false,
                'status' => 409,
                'message' => "{$typeLabel} parking is full. No available {$typeLabel} slots right now.",
            ];
        }

        $slotId = $slot['id_slot'];
        $idParkir = 'TRX-' . $now->format('Ymd') . '-' . strtoupper(Str::random(5));
        $guestToken = Str::random(32);

        $existingVehicle = $this->firebase->get("master_kendaraan/{$cleanPlate}");
        $trxData = [
            'id_parkir' => $idParkir,
            'id_lokasi' => $idLokasi,
            'id_slot' => $slotId,
            'plat_nomor_clean' => $cleanPlate,
            'jenis_kendaraan' => strtolower($jenisKendaraan) === 'motor' ? 'motor' : 'mobil',
            'id_user' => is_array($existingVehicle) ? ($existingVehicle['id_owner_utama'] ?? '') : '',
            'guest_token' => $guestToken,
            'waktu_booking_mulai' => '',
            'waktu_booking_selesai' => '',
            'buffer_selesai' => '',
            'waktu_masuk' => $now->toIso8601String(),
            'waktu_keluar' => '',
            'durasi_jam' => 0,
            'biaya_total' => 0,
            'denda_overstay' => 0,
            'status_bayar' => 'belum_bayar',
            'metode_bayar' => '',
            'waktu_bayar_qris' => '',
            'nominal_bayar_qris' => 0,
            'id_shift_masuk' => $idShiftMasuk,
            'id_shift_keluar' => '',
            'status_parkir' => 'parkir',
            'reprint_count' => 0,
            'is_snapshot_locked' => false,
            'relocated_from' => '',
        ];

        $batch = [
            "master_slot_parkir/{$idLokasi}/{$slotId}/status_lampu" => 'merah',
            "master_slot_parkir/{$idLokasi}/{$slotId}/plat_nomor_terisi" => $cleanPlate,
            "trx_parkir/{$idLokasi}/{$idParkir}" => $trxData,
            "idx_active_plate/{$cleanPlate}" => [
                'id_lokasi' => $idLokasi,
                'id_parkir' => $idParkir,
                'status' => 'parkir',
            ],
        ];

        // Pastikan kendaraan tercatat di master_kendaraan (jika belum ada)
        if (!$existingVehicle) {
            $batch["master_kendaraan/{$cleanPlate}"] = [
                'plat_nomor_clean' => $cleanPlate,
                'jenis_kendaraan' => strtolower($jenisKendaraan) === 'motor' ? 'motor' : 'mobil',
                'warna' => '',
                'id_owner_utama' => '',
                'kode_keluarga' => '',
            ];
        }

        $typeLabel = $trxData['jenis_kendaraan'] === 'motor' ? 'motorcycle' : 'car';
        $gateLog = $this->firebase->buildLogEntry($idLokasi, $petugasUser['id_user'] ?? 'PETUGAS', 'GATE_IN', [
            'pesan' => "Vehicle " . FirebaseService::formatPlate($cleanPlate) . " ({$typeLabel}) checked in to Slot {$slotId}",
            'id_parkir' => $idParkir,
        ]);
        $batch[$gateLog['path']] = $gateLog['data'];

        // 1x Atomic PATCH (pangkas 5 HTTP call berurutan -> 1 round-trip)
        $this->firebase->patchRoot($batch);

        return [
            'success' => true,
            'status' => 201,
            'is_booking' => false,
            'message' => "Vehicle checked in to Slot {$slotId} ({$slot['nama_zona']}).",
            'data' => array_merge($trxData, ['nama_zona' => $slot['nama_zona'] ?? '']),
        ];
    }

    /**
     * Hitung argo tagihan berjalan / keluar, termasuk denda overstay & selisih jam QRIS (UJI-21).
     */
    public function calculateBill(string $idLokasi, array $trx): array
    {
        if (!empty($trx['is_snapshot_locked'])) {
            $total = (int)($trx['biaya_total'] ?? 0);
            $denda = (int)($trx['denda_overstay'] ?? 0);
            $sudahQris = (int)($trx['nominal_bayar_qris'] ?? 0);
            return [
                'durasi_jam' => (int)($trx['durasi_jam'] ?? 1),
                'tarif_per_jam' => $this->getTariff($idLokasi, $trx['jenis_kendaraan'] ?? 'mobil')['tarif_per_jam'],
                'biaya_dasar' => max(0, $total - $denda),
                'denda_overstay' => $denda,
                'biaya_total' => $total,
                'nominal_bayar_qris' => $sudahQris,
                'sisa_tagihan' => 0,
                'ada_selisih_qris' => false,
                'is_overstay' => $denda > 0,
            ];
        }

        $now = Carbon::now('Asia/Jakarta');
        $waktuMasuk = !empty($trx['waktu_masuk'])
            ? Carbon::parse($trx['waktu_masuk'], 'Asia/Jakarta')
            : $now;

        $totalMenit = max(1, (int)$waktuMasuk->diffInMinutes($now));
        $durasiJam = max(1, (int)ceil($totalMenit / 60));

        $tarif = $this->getTariff($idLokasi, $trx['jenis_kendaraan'] ?? 'mobil');
        $biayaDasar = $durasiJam * $tarif['tarif_per_jam'];

        // Cek overstay jika transaksi berasal dari booking dengan waktu_booking_selesai
        $dendaOverstay = 0;
        $isOverstay = false;
        if (!empty($trx['waktu_booking_selesai'])) {
            try {
                $bookingEnd = Carbon::parse($trx['waktu_booking_selesai'], 'Asia/Jakarta');
                if ($now->greaterThan($bookingEnd)) {
                    $overMinutes = (int)$bookingEnd->diffInMinutes($now);
                    $overHours = max(1, (int)ceil($overMinutes / 60));
                    $dendaOverstay = $overHours * $tarif['tarif_overstay_per_jam'];
                    $isOverstay = true;
                }
            } catch (\Throwable) {
            }
        }

        $biayaTotal = $biayaDasar + $dendaOverstay;
        $sudahBayarQris = (int)($trx['nominal_bayar_qris'] ?? 0);
        $sisaTagihan = max(0, $biayaTotal - $sudahBayarQris);
        $adaSelisihQris = $sudahBayarQris > 0 && $sisaTagihan > 0;

        return [
            'durasi_menit' => $totalMenit,
            'durasi_jam' => $durasiJam,
            'tarif_per_jam' => $tarif['tarif_per_jam'],
            'biaya_dasar' => $biayaDasar,
            'denda_overstay' => $dendaOverstay,
            'biaya_total' => $biayaTotal,
            'nominal_bayar_qris' => $sudahBayarQris,
            'sisa_tagihan' => $sisaTagihan,
            'ada_selisih_qris' => $adaSelisihQris,
            'is_overstay' => $isOverstay,
        ];
    }

    /**
     * Cari transaksi parkir aktif berdasarkan ID Tiket (QR) ATAU Pelat Nomor (Karcis Hilang, UJI-19).
     */
    public function findActiveParking(string $idLokasi, string $query): ?array
    {
        $raw = trim($query);
        if ($raw === '') return null;

        // Jika input berupa URL karcis QR -> ekstrak id_parkir
        if (preg_match('/(TRX-[A-Z0-9-]+|BKG-[A-Z0-9-]+)/i', $raw, $m)) {
            $raw = strtoupper($m[1]);
        }

        $transactions = $this->firebase->get("trx_parkir/{$idLokasi}") ?? [];
        if (isset($transactions[$raw]) && is_array($transactions[$raw])) {
            return array_merge($transactions[$raw], ['id_parkir' => $raw]);
        }

        // Cari lewat pelat nomor bersih (UJI-19 karcis hilang)
        $cleanPlate = FirebaseService::normalizePlate($raw);
        foreach ($transactions as $idTrx => $trx) {
            if (
                is_array($trx) &&
                ($trx['status_parkir'] ?? '') === 'parkir' &&
                ($trx['plat_nomor_clean'] ?? '') === $cleanPlate
            ) {
                return array_merge($trx, ['id_parkir' => $trx['id_parkir'] ?? $idTrx]);
            }
        }

        return null;
    }

    /**
     * Proses Gerbang Keluar (Gate Out) — mendukung Lunas QRIS, Selisih Jam QRIS (UJI-21), Karcis Hilang (UJI-19), & Snapshot Lock (UJI-15).
     */
    public function processGateOut(
        string $idLokasi,
        string $queryTiketAtauPelat,
        string $metodeBayarSisa,
        array $petugasUser,
        string $idShiftKeluar,
        ?int $uangDiterima = null
    ): array {
        if (($petugasUser['role'] ?? '') === 'petugas' && ($petugasUser['assigned_id_lokasi'] ?? '') !== $idLokasi) {
            return ['success' => false, 'status' => 403, 'message' => 'Staff can only process check-outs at their assigned location.'];
        }

        $trx = $this->findActiveParking($idLokasi, $queryTiketAtauPelat);
        if (!$trx) {
            return ['success' => false, 'status' => 404, 'message' => 'No active parking record found for that QR or plate.'];
        }
        if (($trx['status_parkir'] ?? '') === 'selesai') {
            return ['success' => false, 'status' => 409, 'message' => 'This ticket has already checked out.', 'data' => $trx];
        }
        if (($trx['status_parkir'] ?? '') !== 'parkir') {
            return ['success' => false, 'status' => 422, 'message' => 'Vehicle has not checked in yet.'];
        }

        $idParkir = $trx['id_parkir'];
        $bill = $this->calculateBill($idLokasi, $trx);
        $sisa = $bill['sisa_tagihan'];
        $metodeSisa = strtolower($metodeBayarSisa) === 'qris' ? 'qris' : 'tunai';

        $tunaiMasukShift = 0;
        $qrisMasukShift = $bill['nominal_bayar_qris'];
        $statusBayarAkhir = 'lunas_qris';
        $metodeAkhir = 'qris';
        $kembalianTunai = 0;

        if ($sisa > 0) {
            if ($metodeSisa === 'qris') {
                return [
                    'success' => false,
                    'status' => 422,
                    'message' => 'Unpaid balance cannot be marked as QRIS manually. Have the visitor complete QRIS payment via Midtrans and refresh, or collect Cash.',
                ];
            }

            if ($uangDiterima !== null && $uangDiterima < $sisa) {
                return [
                    'success' => false,
                    'status' => 422,
                    'message' => 'Insufficient cash received (Rp ' . number_format($uangDiterima, 0, ',', '.')
                        . ' of Rp ' . number_format($sisa, 0, ',', '.')
                        . '). Slot remains occupied until payment is completed.',
                ];
            }

            $tunaiMasukShift = $sisa;
            $kembalianTunai = $uangDiterima !== null ? max(0, $uangDiterima - $sisa) : 0;
            $statusBayarAkhir = 'lunas_tunai';
            $metodeAkhir = $bill['nominal_bayar_qris'] > 0 ? 'qris+tunai' : 'tunai';
        }

        $now = Carbon::now('Asia/Jakarta');
        $slotId = $trx['id_slot'] ?? '';
        $platClean = $trx['plat_nomor_clean'] ?? '';

        // 1. Kunci snapshot transaksi keluar + bebaskan slot + lepas idx_active_plate + update shift + log dalam 1x Atomic PATCH
        $updateTrx = [
            'waktu_keluar' => $now->toIso8601String(),
            'durasi_jam' => $bill['durasi_jam'],
            'biaya_total' => $bill['biaya_total'],
            'denda_overstay' => $bill['denda_overstay'],
            'status_bayar' => $statusBayarAkhir,
            'metode_bayar' => $metodeAkhir,
            'id_shift_keluar' => $idShiftKeluar,
            'status_parkir' => 'selesai',
            'is_snapshot_locked' => true,
        ];
        if ($sisa > 0 && $uangDiterima !== null) {
            $updateTrx['uang_diterima_tunai'] = $uangDiterima;
            $updateTrx['kembalian_tunai'] = $kembalianTunai;
        }

        $batch = [];
        foreach ($updateTrx as $field => $val) {
            $batch["trx_parkir/{$idLokasi}/{$idParkir}/{$field}"] = $val;
        }
        if ($slotId !== '') {
            $batch["master_slot_parkir/{$idLokasi}/{$slotId}/status_lampu"] = 'hijau';
            $batch["master_slot_parkir/{$idLokasi}/{$slotId}/plat_nomor_terisi"] = '';
        }
        if ($platClean !== '') {
            $batch["idx_active_plate/{$platClean}"] = null;
        }
        if ($idShiftKeluar !== '') {
            $shift = $this->firebase->get("trx_shift_petugas/{$idLokasi}/{$idShiftKeluar}");
            if (is_array($shift)) {
                $batch["trx_shift_petugas/{$idLokasi}/{$idShiftKeluar}/total_transaksi_keluar"] = (int)($shift['total_transaksi_keluar'] ?? 0) + 1;
                $batch["trx_shift_petugas/{$idLokasi}/{$idShiftKeluar}/total_tunai_sistem"] = (int)($shift['total_tunai_sistem'] ?? 0) + max(0, $tunaiMasukShift);
                $batch["trx_shift_petugas/{$idLokasi}/{$idShiftKeluar}/total_qris_sistem"] = (int)($shift['total_qris_sistem'] ?? 0) + max(0, $qrisMasukShift);
            }
        }

        $methodLabel = match ($metodeAkhir) {
            'tunai' => 'cash',
            'qris' => 'QRIS',
            'qris+tunai' => 'QRIS + cash',
            default => $metodeAkhir,
        };
        $outLog = $this->firebase->buildLogEntry($idLokasi, $petugasUser['id_user'] ?? 'PETUGAS', 'GATE_OUT', [
            'pesan' => "Vehicle " . FirebaseService::formatPlate($platClean) . " checked out from Slot {$slotId} · Total Rp " . number_format($bill['biaya_total'], 0, ',', '.') . " ({$methodLabel})",
            'id_parkir' => $idParkir,
            'biaya_total' => $bill['biaya_total'],
        ]);
        $batch[$outLog['path']] = $outLog['data'];

        $this->firebase->patchRoot($batch);

        return [
            'success' => true,
            'status' => 200,
            'message' => 'Check-out complete. Gate opened and slot is now available.',
            'data' => array_merge($trx, $updateTrx),
            'bill' => $bill,
        ];
    }

    /**
     * Booking Slot Time-First oleh Member (Buffer 30 menit + 1 booking aktif/akun — UJI-05, UJI-12, UJI-20).
     */
    public function processBooking(
        string $idLokasi,
        string $idUser,
        string $platNomor,
        string $waktuMulaiIso,
        int $durasiJam = 2,
        ?string $requestedSlotId = null,
        string $jenisKendaraan = 'mobil'
    ): array {
        $this->syncLocationState($idLokasi, true);

        $cleanPlate = FirebaseService::normalizePlate($platNomor);
        if (strlen($cleanPlate) < 4) {
            return ['success' => false, 'status' => 422, 'message' => 'Invalid license plate.'];
        }

        // Cek apakah pelat sedang parkir atau memiliki booking aktif/menunggu bayar
        $activePlate = $this->firebase->get("idx_active_plate/{$cleanPlate}");
        if (is_array($activePlate) && in_array($activePlate['status'] ?? '', ['parkir', 'booked', 'menunggu_bayar'], true)) {
            return ['success' => false, 'status' => 409, 'message' => 'This license plate is already parked or has an active booking.'];
        }

        // UJI-20: Maksimal 1 booking aktif / menunggu bayar per akun member
        $allLocations = array_keys($this->firebase->get('master_lokasi') ?? [$idLokasi => true]);
        foreach ($allLocations as $locKey) {
            $locTrx = $this->firebase->get("trx_parkir/{$locKey}") ?? [];
            foreach ($locTrx as $t) {
                if (is_array($t) && ($t['id_user'] ?? '') === $idUser && in_array($t['status_parkir'] ?? '', ['booked', 'menunggu_bayar'], true)) {
                    return ['success' => false, 'status' => 409, 'message' => 'You already have an active booking. Complete or cancel it before creating another.'];
                }
            }
        }

        // Validasi kepemilikan kendaraan (Composite Key di master_user_kendaraan)
        $vehicleRelationKey = FirebaseService::userVehicleKey($idUser, $cleanPlate);
        $vehicleRelation = $this->firebase->get("master_user_kendaraan/{$vehicleRelationKey}");
        if (!is_array($vehicleRelation) || empty($vehicleRelation['status_aktif'])) {
            return [
                'success' => false,
                'status' => 403,
                'message' => 'This license plate is not registered to your account. Add or join the vehicle first.',
            ];
        }

        $lokasi = $this->firebase->get("master_lokasi/{$idLokasi}");
        $bufferMenit = (int)($lokasi['buffer_booking_menit'] ?? 30);

        $now = Carbon::now('Asia/Jakarta');
        try {
            $start = Carbon::parse($waktuMulaiIso, 'Asia/Jakarta');
        } catch (\Throwable) {
            return ['success' => false, 'status' => 422, 'message' => 'Invalid booking start time format.'];
        }
        // Tolak waktu booking di masa lalu (toleransi 5 menit untuk selisih jam perangkat)
        if ($start->lt($now->copy()->subMinutes(5))) {
            return ['success' => false, 'status' => 422, 'message' => 'Booking start time cannot be in the past.'];
        }

        $end = $start->copy()->addHours(max(1, $durasiJam));
        $bufferEnd = $end->copy()->addMinutes($bufferMenit);

        $transactions = $this->firebase->get("trx_parkir/{$idLokasi}") ?? [];
        $slotId = $requestedSlotId;

        if ($slotId) {
            $slotData = $this->firebase->get("master_slot_parkir/{$idLokasi}/{$slotId}");
            if (!is_array($slotData) || empty($slotData['status_aktif'])) {
                return ['success' => false, 'status' => 404, 'message' => "Slot {$slotId} not found."];
            }
            if ($this->hasScheduleConflict($slotId, $start, $bufferEnd, $transactions)) {
                return ['success' => false, 'status' => 409, 'message' => "Slot {$slotId} conflicts with another schedule (including the {$bufferMenit}-minute buffer)."];
            }
        } else {
            $nearest = $this->findNearestAvailableSlot($idLokasi, $jenisKendaraan, $start, $bufferEnd);
            if (!$nearest) {
                return ['success' => false, 'status' => 409, 'message' => 'No available slots for the selected time window.'];
            }
            $slotId = $nearest['id_slot'];
        }

        $tarif = $this->getTariff($idLokasi, $jenisKendaraan);
        $now = Carbon::now('Asia/Jakarta');
        $paymentExpiresAt = $now->copy()->addMinutes(self::BOOKING_PAYMENT_TIMEOUT_MINUTES);
        $idParkir = 'BKG-' . $now->format('Ymd') . '-' . strtoupper(Str::random(5));

        $bookingData = [
            'id_parkir' => $idParkir,
            'id_lokasi' => $idLokasi,
            'id_slot' => $slotId,
            'plat_nomor_clean' => $cleanPlate,
            'jenis_kendaraan' => strtolower($jenisKendaraan) === 'motor' ? 'motor' : 'mobil',
            'id_user' => $idUser,
            'guest_token' => Str::random(32),
            'created_at' => $now->toIso8601String(),
            'payment_expires_at' => $paymentExpiresAt->toIso8601String(),
            'waktu_booking_mulai' => $start->toIso8601String(),
            'waktu_booking_selesai' => $end->toIso8601String(),
            'buffer_selesai' => $bufferEnd->toIso8601String(),
            'waktu_masuk' => '',
            'waktu_keluar' => '',
            'durasi_jam' => max(1, $durasiJam),
            'biaya_total' => $tarif['tarif_booking_awal'],
            'denda_overstay' => 0,
            'status_bayar' => 'belum_bayar',
            'metode_bayar' => 'booking_qris',
            'waktu_bayar_qris' => '',
            'nominal_bayar_qris' => 0,
            'id_shift_masuk' => '',
            'id_shift_keluar' => '',
            'status_parkir' => 'menunggu_bayar',
            'alasan_batal' => '',
            'reprint_count' => 0,
            'is_snapshot_locked' => false,
            'relocated_from' => '',
        ];

        // Payment-First (Opsi A): slot TETAP HIJAU sampai QRIS booking terkonfirmasi lunas agar tidak mubazir!
        $batch = [
            "trx_parkir/{$idLokasi}/{$idParkir}" => $bookingData,
            "idx_active_plate/{$cleanPlate}" => [
                'id_lokasi' => $idLokasi,
                'id_parkir' => $idParkir,
                'status' => 'menunggu_bayar',
            ],
        ];

        $bookLog = $this->firebase->buildLogEntry($idLokasi, $idUser, 'BOOKING_CREATE', [
            'pesan' => "Created pending booking {$idParkir} for " . FirebaseService::formatPlate($cleanPlate) . " (Slot {$slotId}, {$start->format('H:i')}–{$end->format('H:i')}, pay within " . self::BOOKING_PAYMENT_TIMEOUT_MINUTES . "m)",
            'id_parkir' => $idParkir,
        ]);
        $batch[$bookLog['path']] = $bookLog['data'];

        $this->firebase->patchRoot($batch);

        return [
            'success' => true,
            'status' => 201,
            'message' => "Booking created for Slot {$slotId}. Complete QRIS payment within " . self::BOOKING_PAYMENT_TIMEOUT_MINUTES . " minutes to lock the slot.",
            'data' => $bookingData,
        ];
    }

    /**
     * Cek otomatis ke Midtrans API jika ada order_id QRIS pending, lalu tandai lunas bila sudah settlement.
     */
    public function syncPendingQrisIfPaid(
        string $idLokasi,
        string $idParkir,
        MidtransService $midtrans,
        ?string $explicitOrderId = null
    ): array {
        $trx = $this->firebase->get("trx_parkir/{$idLokasi}/{$idParkir}");
        if (!is_array($trx)) {
            return ['paid' => false, 'trx' => null, 'midtrans_status' => 'not_found'];
        }
        $trx = array_merge($trx, ['id_parkir' => $idParkir, 'id_lokasi' => $idLokasi]);

        $bill = $this->calculateBill($idLokasi, $trx);
        if ($bill['sisa_tagihan'] <= 0 && ($trx['status_bayar'] ?? '') === 'lunas_qris') {
            return ['paid' => true, 'trx' => $trx, 'midtrans_status' => 'settlement'];
        }

        if (empty(config('midtrans.server_key'))) {
            return ['paid' => false, 'trx' => $trx, 'midtrans_status' => 'no_key'];
        }

        $candidates = array_values(array_unique(array_filter([
            trim((string)$explicitOrderId),
            trim((string)($trx['last_qris_order_id'] ?? '')),
        ])));

        $lastStatus = 'pending';
        foreach ($candidates as $oid) {
            if (!empty($trx['last_paid_qris_order_id']) && $trx['last_paid_qris_order_id'] === $oid) {
                continue;
            }
            $check = $midtrans->checkStatus($oid);
            if (empty($check['success'])) {
                continue;
            }
            $txStatus = strtolower((string)($check['data']['transaction_status'] ?? ''));
            if ($txStatus !== '') {
                $lastStatus = $txStatus;
            }
            if (in_array($txStatus, ['settlement', 'capture'], true)) {
                $paidAmount = (int)round((float)($check['data']['gross_amount'] ?? $bill['sisa_tagihan']));
                $res = $this->markQrisPaid($idLokasi, $idParkir, $paidAmount > 0 ? $paidAmount : $bill['sisa_tagihan'], $oid);
                $updated = array_merge($trx, $res['data'] ?? []);
                return ['paid' => true, 'trx' => $updated, 'midtrans_status' => $txStatus];
            }
        }

        return ['paid' => false, 'trx' => $trx, 'midtrans_status' => $lastStatus];
    }

    /**
     * Tandai pembayaran QRIS berhasil (Webhook Midtrans / Check Status / simulasi sandbox terizinkan)
     * -> simpan waktu_bayar_qris, nominal_bayar_qris, dan kunci idempotency paid_order_ids agar tidak tercatat dobel.
     */
    public function markQrisPaid(string $idLokasi, string $idParkir, int $nominalDibayar, ?string $orderId = null): array
    {
        $trx = $this->firebase->get("trx_parkir/{$idLokasi}/{$idParkir}");
        if (!is_array($trx)) {
            return ['success' => false, 'status' => 404, 'message' => 'Transaction not found.'];
        }

        $cleanOrderKey = $orderId !== null && trim($orderId) !== ''
            ? preg_replace('/[^A-Za-z0-9_-]/', '_', trim($orderId))
            : null;
        $paidOrderIds = is_array($trx['paid_order_ids'] ?? null) ? $trx['paid_order_ids'] : [];

        // Idempotency guard: cegah double-credit jika order_id yang sama diproses ulang (webhook + polling bersamaan)
        $isDuplicate = ($cleanOrderKey !== null && !empty($paidOrderIds[$cleanOrderKey]))
            || ($orderId !== null && $orderId !== '' && ($trx['last_paid_qris_order_id'] ?? '') === $orderId);
        if ($isDuplicate) {
            return [
                'success' => true,
                'status' => 200,
                'duplicate' => true,
                'data' => $trx,
            ];
        }

        $now = Carbon::now('Asia/Jakarta');
        $akumulasiQris = (int)($trx['nominal_bayar_qris'] ?? 0) + max(0, $nominalDibayar);
        $wasPendingBooking = ($trx['status_parkir'] ?? '') === 'menunggu_bayar';
        $isBookingTx = $wasPendingBooking || ($trx['status_parkir'] ?? '') === 'booked';

        $update = [
            'status_bayar' => 'lunas_qris',
            'metode_bayar' => $isBookingTx ? 'booking_qris' : 'qris',
            'waktu_bayar_qris' => $now->toIso8601String(),
            'nominal_bayar_qris' => $akumulasiQris,
            'last_qris_order_id' => '',
            'last_qris_qr_url' => '',
            'last_qris_amount' => 0,
        ];
        if ($orderId !== null && $orderId !== '') {
            $update['last_paid_qris_order_id'] = $orderId;
        }

        $batch = [];

        // Payment-First (Opsi A): promosikan menunggu_bayar -> booked & kunci slot resmi saat QRIS lunas
        if ($wasPendingBooking) {
            $slotId = (string)($trx['id_slot'] ?? '');
            $plat = (string)($trx['plat_nomor_clean'] ?? '');
            $relocatedFrom = '';

            $transactions = $this->firebase->get("trx_parkir/{$idLokasi}") ?? [];
            unset($transactions[$idParkir]);

            $start = !empty($trx['waktu_booking_mulai'])
                ? Carbon::parse($trx['waktu_booking_mulai'], 'Asia/Jakarta')
                : $now;
            $bufferEnd = !empty($trx['buffer_selesai'])
                ? Carbon::parse($trx['buffer_selesai'], 'Asia/Jakarta')
                : $start->copy()->addHours(max(1, (int)($trx['durasi_jam'] ?? 2)))->addMinutes(30);

            $inOrangeWindow = $now->greaterThanOrEqualTo($start->copy()->subMinutes(30));
            $slotNow = $slotId !== '' ? $this->firebase->get("master_slot_parkir/{$idLokasi}/{$slotId}") : null;
            $slotTakenPhysically = $inOrangeWindow && is_array($slotNow)
                && ($slotNow['status_lampu'] ?? 'hijau') !== 'hijau'
                && ($slotNow['plat_nomor_terisi'] ?? '') !== $plat;
            $slotConflict = $slotId === ''
                || $this->hasScheduleConflict($slotId, $start, $bufferEnd, $transactions)
                || $slotTakenPhysically;

            if ($slotConflict) {
                $replacement = $this->findNearestAvailableSlot(
                    $idLokasi,
                    $trx['jenis_kendaraan'] ?? 'mobil',
                    $start,
                    $bufferEnd,
                    is_array($slotNow) ? ($slotNow['id_zona'] ?? null) : null
                ) ?? $this->findNearestAvailableSlot($idLokasi, $trx['jenis_kendaraan'] ?? 'mobil', $start, $bufferEnd);

                if ($replacement) {
                    $relocatedFrom = $slotId;
                    $slotId = $replacement['id_slot'];
                    $slotNow = $replacement;
                }
            }

            $update['status_parkir'] = 'booked';
            $update['id_slot'] = $slotId;
            $update['payment_expires_at'] = '';
            if ($relocatedFrom !== '') {
                $update['relocated_from'] = $relocatedFrom;
            }

            if ($plat !== '') {
                $batch["idx_active_plate/{$plat}"] = [
                    'id_lokasi' => $idLokasi,
                    'id_parkir' => $idParkir,
                    'status' => 'booked',
                ];
            }

            if ($inOrangeWindow && $slotId !== '' && is_array($slotNow) && ($slotNow['status_lampu'] ?? '') === 'hijau') {
                $batch["master_slot_parkir/{$idLokasi}/{$slotId}/status_lampu"] = 'oranye';
                $batch["master_slot_parkir/{$idLokasi}/{$slotId}/plat_nomor_terisi"] = $plat;
            }
        }

        foreach ($update as $field => $val) {
            $batch["trx_parkir/{$idLokasi}/{$idParkir}/{$field}"] = $val;
        }
        if ($cleanOrderKey !== null) {
            $batch["trx_parkir/{$idLokasi}/{$idParkir}/paid_order_ids/{$cleanOrderKey}"] = true;
            $paidOrderIds[$cleanOrderKey] = true;
            $update['paid_order_ids'] = $paidOrderIds;
        }

        $qrisLog = $this->firebase->buildLogEntry($idLokasi, $trx['id_user'] ?: 'GUEST', 'QRIS_PAID', [
            'pesan' => "QRIS payment confirmed: Rp " . number_format($nominalDibayar, 0, ',', '.') . " for {$idParkir}"
                . ($wasPendingBooking ? " (Slot {$update['id_slot']} locked)" : '')
                . ($cleanOrderKey ? " ({$cleanOrderKey})" : ''),
            'id_parkir' => $idParkir,
            'order_id' => $cleanOrderKey ?? '',
        ]);
        $batch[$qrisLog['path']] = $qrisLog['data'];

        $this->firebase->patchRoot($batch);

        return ['success' => true, 'status' => 200, 'duplicate' => false, 'data' => array_merge($trx, $update)];
    }

    /**
     * Batalkan booking secara manual oleh Member sebelum kendaraan masuk gerbang.
     */
    public function cancelBooking(string $idLokasi, string $idParkir, string $idUser): array
    {
        $trx = $this->firebase->get("trx_parkir/{$idLokasi}/{$idParkir}");
        if (!is_array($trx)) {
            return ['success' => false, 'status' => 404, 'message' => 'Booking not found.'];
        }
        if (($trx['id_user'] ?? '') !== $idUser) {
            return ['success' => false, 'status' => 403, 'message' => 'You are not allowed to cancel this booking.'];
        }
        if (!in_array($trx['status_parkir'] ?? '', ['booked', 'menunggu_bayar'], true)) {
            return ['success' => false, 'status' => 422, 'message' => 'Only active or pending bookings can be cancelled.'];
        }

        $now = Carbon::now('Asia/Jakarta');
        $slotId = $trx['id_slot'] ?? '';
        $plat = $trx['plat_nomor_clean'] ?? '';

        $batch = [
            "trx_parkir/{$idLokasi}/{$idParkir}/status_parkir" => 'batal',
            "trx_parkir/{$idLokasi}/{$idParkir}/alasan_batal" => 'cancelled_by_member',
            "trx_parkir/{$idLokasi}/{$idParkir}/waktu_keluar" => $now->toIso8601String(),
        ];

        if ($slotId !== '') {
            $slot = $this->firebase->get("master_slot_parkir/{$idLokasi}/{$slotId}");
            if (is_array($slot) && ($slot['status_lampu'] ?? '') === 'oranye' && ($slot['plat_nomor_terisi'] ?? '') === $plat) {
                $batch["master_slot_parkir/{$idLokasi}/{$slotId}/status_lampu"] = 'hijau';
                $batch["master_slot_parkir/{$idLokasi}/{$slotId}/plat_nomor_terisi"] = '';
            }
        }

        if ($plat !== '') {
            $activeIdx = $this->firebase->get("idx_active_plate/{$plat}");
            if (is_array($activeIdx) && ($activeIdx['id_parkir'] ?? '') === $idParkir) {
                $batch["idx_active_plate/{$plat}"] = null;
            }
        }

        $log = $this->firebase->buildLogEntry($idLokasi, $idUser, 'BOOKING_CANCEL', [
            'pesan' => "Member cancelled booking {$idParkir} (" . FirebaseService::formatPlate($plat) . " · {$slotId})",
            'id_parkir' => $idParkir,
        ]);
        $batch[$log['path']] = $log['data'];

        $this->firebase->patchRoot($batch);

        return [
            'success' => true,
            'status' => 200,
            'message' => 'Booking cancelled and slot released.',
        ];
    }

    /**
     * Tambah reprint_count untuk struk cetak ulang (UJI-15: harga snapshot tetap, otomatis cap [REPRINT]).
     */
    public function incrementReprint(string $idLokasi, string $idParkir, ?string $idUser = null): ?array
    {
        $trx = $this->firebase->get("trx_parkir/{$idLokasi}/{$idParkir}");
        if (!is_array($trx)) return null;

        $count = (int)($trx['reprint_count'] ?? 0) + 1;
        $this->firebase->update("trx_parkir/{$idLokasi}/{$idParkir}", ['reprint_count' => $count]);

        $this->firebase->logActivity($idLokasi, $idUser ?? 'PETUGAS', 'REPRINT_RECEIPT', [
            'pesan' => "Reprinted receipt #{$count} for {$idParkir} (" . FirebaseService::formatPlate($trx['plat_nomor_clean'] ?? '') . ")",
            'id_parkir' => $idParkir,
        ]);

        return array_merge($trx, ['reprint_count' => $count]);
    }
}
