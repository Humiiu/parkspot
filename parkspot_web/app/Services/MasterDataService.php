<?php

namespace App\Services;

use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class MasterDataService
{
    public function __construct(protected FirebaseService $firebase) {}

    // ===================== 1. MASTER LOKASI =====================
    public function saveLokasi(array $data, array $actor): array
    {
        $id = !empty($data['id_lokasi'])
            ? strtoupper(preg_replace('/[^A-Za-z0-9_]/', '', $data['id_lokasi']))
            : 'LOC_' . strtoupper(Str::random(4));

        $payload = [
            'id_lokasi' => $id,
            'nama_lokasi' => trim($data['nama_lokasi']),
            'alamat' => trim($data['alamat']),
            'buffer_booking_menit' => max(10, (int)($data['buffer_booking_menit'] ?? 30)),
            'status_aktif' => isset($data['status_aktif']) ? (bool)$data['status_aktif'] : true,
        ];

        $this->firebase->set("master_lokasi/{$id}", $payload);
        $this->firebase->logActivity($id, $actor['id_user'] ?? 'ADMIN', 'MASTER_CRUD', [
            'pesan' => "Saved location {$payload['nama_lokasi']} ({$id})",
        ]);

        return ['success' => true, 'data' => $payload];
    }

    public function toggleLokasiStatus(string $idLokasi, bool $statusAktif, array $actor): array
    {
        $this->firebase->update("master_lokasi/{$idLokasi}", ['status_aktif' => $statusAktif]);
        $this->firebase->logActivity($idLokasi, $actor['id_user'] ?? 'ADMIN', 'MASTER_CRUD', [
            'pesan' => ($statusAktif ? 'Enabled' : 'Disabled') . " location {$idLokasi}",
        ]);
        return ['success' => true];
    }

    // ===================== 2. MASTER TARIF (UJI-23) =====================
    public function saveTarif(string $idLokasi, array $data, array $actor): array
    {
        $jenis = strtolower($data['jenis_kendaraan']) === 'motor' ? 'motor' : 'mobil';
        $idTarif = $data['id_tarif'] ?? ('TRF_' . strtoupper($jenis));
        $statusAktif = isset($data['status_aktif']) ? (bool)$data['status_aktif'] : true;
        $typeLabel = $jenis === 'motor' ? 'motorcycle' : 'car';

        // UJI-23: Cegah nonaktifkan tarif saat masih ada kendaraan jenis itu yang parkir/booking aktif
        if (!$statusAktif) {
            $trxList = $this->firebase->get("trx_parkir/{$idLokasi}") ?? [];
            foreach ($trxList as $t) {
                if (
                    is_array($t) &&
                    strtolower($t['jenis_kendaraan'] ?? '') === $jenis &&
                    in_array($t['status_parkir'] ?? '', ['parkir', 'booked'], true)
                ) {
                    return [
                        'success' => false,
                        'status' => 422,
                        'message' => "Cannot disable {$typeLabel} rate while {$typeLabel}s are currently parked or booked at this location.",
                    ];
                }
            }
        }

        $payload = [
            'id_tarif' => $idTarif,
            'id_lokasi' => $idLokasi,
            'jenis_kendaraan' => $jenis,
            'tarif_per_jam' => max(0, (int)$data['tarif_per_jam']),
            'tarif_booking_awal' => max(0, (int)$data['tarif_booking_awal']),
            'tarif_overstay_per_jam' => max(0, (int)$data['tarif_overstay_per_jam']),
            'status_aktif' => $statusAktif,
        ];

        $this->firebase->set("master_tarif/{$idLokasi}/{$idTarif}", $payload);
        $this->firebase->logActivity($idLokasi, $actor['id_user'] ?? 'ADMIN', 'MASTER_CRUD', [
            'pesan' => "Updated {$typeLabel} rate at {$idLokasi} (Rp " . number_format($payload['tarif_per_jam'], 0, ',', '.') . "/hr)",
        ]);

        return ['success' => true, 'status' => 200, 'data' => $payload];
    }

    // ===================== 3. MASTER AREA, ZONA (MAKS 12 SLOT) & SLOT =====================
    public function createArea(string $idLokasi, string $namaArea, array $actor): array
    {
        $idArea = 'AREA_' . strtoupper(Str::random(4));
        $payload = [
            'id_area' => $idArea,
            'id_lokasi' => $idLokasi,
            'nama_area' => trim($namaArea),
            'status_aktif' => true,
        ];
        $this->firebase->set("master_area_parkir/{$idLokasi}/{$idArea}", $payload);
        $this->firebase->logActivity($idLokasi, $actor['id_user'] ?? 'ADMIN', 'MASTER_CRUD', [
            'pesan' => "Added area {$payload['nama_area']} at {$idLokasi}",
        ]);
        return ['success' => true, 'data' => $payload];
    }

    public function updateArea(string $idLokasi, string $idArea, string $namaArea, array $actor): array
    {
        $existing = $this->firebase->get("master_area_parkir/{$idLokasi}/{$idArea}");
        if (!is_array($existing)) {
            return ['success' => false, 'status' => 404, 'message' => 'Area not found.'];
        }
        $nama = trim($namaArea);
        $this->firebase->update("master_area_parkir/{$idLokasi}/{$idArea}", ['nama_area' => $nama]);
        $this->firebase->logActivity($idLokasi, $actor['id_user'] ?? 'ADMIN', 'MASTER_CRUD', [
            'pesan' => "Renamed area {$idArea} to {$nama} at {$idLokasi}",
        ]);
        return ['success' => true, 'status' => 200];
    }

    public function toggleAreaStatus(string $idLokasi, string $idArea, bool $statusAktif, array $actor): array
    {
        if (!$statusAktif) {
            $zones = $this->firebase->get("master_zona_parkir/{$idLokasi}") ?? [];
            $areaZoneIds = [];
            foreach ($zones as $zid => $z) {
                if (is_array($z) && ($z['id_area'] ?? '') === $idArea) {
                    $areaZoneIds[] = $zid;
                }
            }
            $slots = $this->firebase->get("master_slot_parkir/{$idLokasi}") ?? [];
            foreach ($slots as $s) {
                if (is_array($s) && in_array($s['id_zona'] ?? '', $areaZoneIds, true) && ($s['status_lampu'] ?? 'hijau') !== 'hijau') {
                    return ['success' => false, 'status' => 422, 'message' => 'Cannot disable area while slots are still occupied or booked.'];
                }
            }
        }

        $this->firebase->update("master_area_parkir/{$idLokasi}/{$idArea}", ['status_aktif' => $statusAktif]);
        $this->firebase->logActivity($idLokasi, $actor['id_user'] ?? 'ADMIN', 'MASTER_CRUD', [
            'pesan' => ($statusAktif ? 'Enabled' : 'Disabled') . " area {$idArea} at {$idLokasi}",
        ]);
        return ['success' => true, 'status' => 200];
    }

    public function updateZona(string $idLokasi, string $idZona, array $data, array $actor): array
    {
        $existing = $this->firebase->get("master_zona_parkir/{$idLokasi}/{$idZona}");
        if (!is_array($existing)) {
            return ['success' => false, 'status' => 404, 'message' => 'Zone not found.'];
        }
        $update = [
            'nama_zona' => trim($data['nama_zona']),
            'id_area' => $data['id_area'] ?? ($existing['id_area'] ?? ''),
            'prioritas_jarak_lobby' => max(1, (int)($data['prioritas_jarak_lobby'] ?? ($existing['prioritas_jarak_lobby'] ?? 1))),
        ];
        $this->firebase->update("master_zona_parkir/{$idLokasi}/{$idZona}", $update);
        $this->firebase->logActivity($idLokasi, $actor['id_user'] ?? 'ADMIN', 'MASTER_CRUD', [
            'pesan' => "Updated zone {$update['nama_zona']} ({$idZona}) at {$idLokasi}",
        ]);
        return ['success' => true, 'status' => 200];
    }

    public function toggleZonaStatus(string $idLokasi, string $idZona, bool $statusAktif, array $actor): array
    {
        if (!$statusAktif) {
            $slots = $this->firebase->get("master_slot_parkir/{$idLokasi}") ?? [];
            foreach ($slots as $s) {
                if (is_array($s) && ($s['id_zona'] ?? '') === $idZona && ($s['status_lampu'] ?? 'hijau') !== 'hijau') {
                    return ['success' => false, 'status' => 422, 'message' => 'Cannot disable zone while slots are still occupied or booked.'];
                }
            }
        }

        $this->firebase->update("master_zona_parkir/{$idLokasi}/{$idZona}", ['status_aktif' => $statusAktif]);
        $this->firebase->logActivity($idLokasi, $actor['id_user'] ?? 'ADMIN', 'MASTER_CRUD', [
            'pesan' => ($statusAktif ? 'Enabled' : 'Disabled') . " zone {$idZona} at {$idLokasi}",
        ]);
        return ['success' => true, 'status' => 200];
    }

    public function createZonaWithSlots(
        string $idLokasi,
        string $idArea,
        string $namaZona,
        int $prioritasJarak,
        string $prefixKode,
        int $jumlahSlot,
        array $actor
    ): array {
        // Validasi keras Proposal Poin 4: MAKSIMAL 12 SLOT PER ZONA (Grid 2x6)
        if ($jumlahSlot < 1 || $jumlahSlot > 12) {
            return ['success' => false, 'status' => 422, 'message' => 'Slot count per zone must be between 1 and 12.'];
        }

        $idZona = 'ZONA_' . strtoupper(Str::random(4));
        $prefix = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $prefixKode) ?: 'Z');

        $zonaData = [
            'id_zona' => $idZona,
            'id_area' => $idArea,
            'nama_zona' => trim($namaZona),
            'prioritas_jarak_lobby' => max(1, $prioritasJarak),
            'maks_slot' => 12,
            'status_aktif' => true,
        ];
        $this->firebase->set("master_zona_parkir/{$idLokasi}/{$idZona}", $zonaData);

        for ($i = 1; $i <= $jumlahSlot; $i++) {
            $slotId = $prefix . sprintf('%02d', $i);
            $this->firebase->set("master_slot_parkir/{$idLokasi}/{$slotId}", [
                'id_slot' => $slotId,
                'id_zona' => $idZona,
                'kode_slot' => "{$prefix}-" . sprintf('%02d', $i),
                'posisi_grid' => $i,
                'urutan_jarak' => ParkingService::computeGridDistanceRank($i),
                'status_lampu' => 'hijau',
                'plat_nomor_terisi' => '',
                'status_aktif' => true,
            ]);
        }

        $this->firebase->logActivity($idLokasi, $actor['id_user'] ?? 'ADMIN', 'MASTER_CRUD', [
            'pesan' => "Added zone {$zonaData['nama_zona']} ({$jumlahSlot} slots) at {$idLokasi}",
        ]);

        return ['success' => true, 'status' => 201, 'data' => $zonaData];
    }

    // ===================== 4. MASTER USER & KARTU NFC (UJI-22) =====================
    public function saveUser(array $data, array $actor): array
    {
        $users = $this->firebase->get('master_user') ?? [];
        $editingId = trim((string)($data['id_user'] ?? ''));
        $existing = $editingId !== '' ? ($users[$editingId] ?? []) : [];
        $actorRole = strtolower((string)($actor['role'] ?? 'admin'));
        $requestedRole = strtolower((string)($data['role'] ?? 'petugas'));

        // Proteksi RBAC: Admin tidak boleh mengubah akun Owner atau membuat/menaikkan role menjadi Owner
        if ($actorRole !== 'owner') {
            if (($existing['role'] ?? '') === 'owner') {
                return ['success' => false, 'status' => 403, 'message' => 'Admin cannot modify an Owner account.'];
            }
            if ($requestedRole === 'owner') {
                return ['success' => false, 'status' => 403, 'message' => 'Admin cannot assign or create an Owner role.'];
            }
        }

        $email = strtolower(trim($data['email']));
        $username = strtolower(trim($data['username']));
        $nfcUid = strtoupper(trim((string)($data['kartu_uid_nfc'] ?? '')));
        $statusAktif = isset($data['status_aktif']) ? (bool)$data['status_aktif'] : true;

        // UJI-22: Validasi duplikasi email, username, & kartu_uid_nfc
        foreach ($users as $uid => $u) {
            if (!is_array($u) || $uid === $editingId) continue;
            if (strtolower($u['email'] ?? '') === $email) {
                return ['success' => false, 'status' => 422, 'message' => 'Email is already in use by another account.'];
            }
            if (strtolower($u['username'] ?? '') === $username) {
                return ['success' => false, 'status' => 422, 'message' => 'Username is already in use by another account.'];
            }
            if ($nfcUid !== '' && strtoupper($u['kartu_uid_nfc'] ?? '') === $nfcUid) {
                return ['success' => false, 'status' => 422, 'message' => 'NFC Card UID is already assigned to another staff member.'];
            }
        }

        // Cegah menonaktifkan petugas yang masih memiliki shift aktif
        if ($editingId !== '' && !$statusAktif && isset($users[$editingId])) {
            $locTugas = $users[$editingId]['assigned_id_lokasi'] ?? '';
            if ($locTugas !== '') {
                $shifts = $this->firebase->get("trx_shift_petugas/{$locTugas}") ?? [];
                foreach ($shifts as $s) {
                    if (is_array($s) && ($s['id_petugas'] ?? '') === $editingId && ($s['status_shift'] ?? '') === 'aktif') {
                        return ['success' => false, 'status' => 422, 'message' => 'Cannot disable a staff member who currently has an active shift.'];
                    }
                }
            }
        }

        $idUser = $editingId !== '' ? $editingId : 'USR_' . strtoupper(Str::random(6));

        $passwordHash = !empty($data['password'])
            ? Hash::make($data['password'])
            : ($existing['password_hash'] ?? Hash::make('parkspot123'));

        $allowedRoles = $actorRole === 'owner'
            ? ['admin', 'petugas', 'owner', 'member']
            : ['admin', 'petugas', 'member'];
        $finalRole = in_array($requestedRole, $allowedRoles, true) ? $requestedRole : 'petugas';

        $payload = [
            'id_user' => $idUser,
            'nama_lengkap' => trim($data['nama_lengkap']),
            'email' => $email,
            'username' => $username,
            'password_hash' => $passwordHash,
            'kartu_uid_nfc' => $nfcUid,
            'role' => $finalRole,
            'assigned_id_lokasi' => $finalRole === 'petugas' ? trim((string)($data['assigned_id_lokasi'] ?? '')) : '',
            'status_aktif' => $statusAktif,
        ];

        // Bersihkan indeks email lama jika email berubah
        if (!empty($existing['email']) && strtolower($existing['email']) !== $email) {
            $this->firebase->delete('idx_email/' . FirebaseService::emailIndexKey($existing['email']));
        }

        $this->firebase->set("master_user/{$idUser}", $payload);
        $this->firebase->set('idx_email/' . FirebaseService::emailIndexKey($email), $idUser);

        $this->firebase->logActivity($payload['assigned_id_lokasi'] ?: 'GLOBAL', $actor['id_user'] ?? 'ADMIN', 'MASTER_CRUD', [
            'pesan' => ($editingId ? 'Updated' : 'Added') . " user {$payload['nama_lengkap']} ({$payload['role']})",
            'target_user' => $idUser,
        ]);

        unset($payload['password_hash']);
        return ['success' => true, 'status' => 200, 'data' => $payload];
    }

    // ===================== 5. KENDARAAN, KODE KELUARGA & RESET PELAT (UJI-13) =====================
    public function addOrJoinVehicle(string $idUser, string $platNomor, string $jenis, string $warna = '', ?string $kodeKeluargaInput = null): array
    {
        $clean = FirebaseService::normalizePlate($platNomor);
        if (strlen($clean) < 4) {
            return ['success' => false, 'status' => 422, 'message' => 'Invalid license plate format.'];
        }

        $vehicle = $this->firebase->get("master_kendaraan/{$clean}");
        $relasiAll = $this->firebase->get('master_user_kendaraan') ?? [];

        // Hitung berapa akun aktif yang sudah terhubung ke pelat ini
        $linkedUsers = [];
        foreach ($relasiAll as $r) {
            if (is_array($r) && ($r['plat_nomor_clean'] ?? '') === $clean && !empty($r['status_aktif'])) {
                $linkedUsers[] = $r['id_user'];
            }
        }

        if (in_array($idUser, $linkedUsers, true)) {
            return ['success' => false, 'status' => 422, 'message' => 'This vehicle is already linked to your account.'];
        }

        if (is_array($vehicle) && !empty($vehicle['id_owner_utama'])) {
            // Pelat sudah punya pemilik -> wajib Kode Keluarga 6 digit & maksimal 2 akun (UJI-13)
            if (count($linkedUsers) >= 2) {
                return ['success' => false, 'status' => 422, 'message' => 'This license plate has reached the maximum of 2 linked family accounts.'];
            }
            $expectedCode = strtoupper(trim((string)($vehicle['kode_keluarga'] ?? '')));
            if ($expectedCode === '' || strtoupper(trim((string)$kodeKeluargaInput)) !== $expectedCode) {
                return ['success' => false, 'status' => 403, 'message' => 'This plate is already registered. Enter the valid 6-character Family Code to join.'];
            }

            $ck = FirebaseService::userVehicleKey($idUser, $clean);
            $this->firebase->set("master_user_kendaraan/{$ck}", [
                'id_user' => $idUser,
                'plat_nomor_clean' => $clean,
                'peran_akses' => 'family',
                'status_aktif' => true,
            ]);

            return ['success' => true, 'status' => 200, 'message' => 'Joined as a family member for plate ' . FirebaseService::formatPlate($clean) . '.', 'data' => $vehicle];
        }

        // Pendaftar pertama -> Owner Utama + terbitkan Kode Keluarga 6 karakter
        $kodeKeluarga = strtoupper(Str::random(6));
        $vehicleData = [
            'plat_nomor_clean' => $clean,
            'jenis_kendaraan' => strtolower($jenis) === 'motor' ? 'motor' : 'mobil',
            'warna' => trim($warna),
            'id_owner_utama' => $idUser,
            'kode_keluarga' => $kodeKeluarga,
        ];
        $this->firebase->set("master_kendaraan/{$clean}", $vehicleData);

        $ck = FirebaseService::userVehicleKey($idUser, $clean);
        $this->firebase->set("master_user_kendaraan/{$ck}", [
            'id_user' => $idUser,
            'plat_nomor_clean' => $clean,
            'peran_akses' => 'owner',
            'status_aktif' => true,
        ]);

        return ['success' => true, 'status' => 201, 'message' => "Vehicle registered. Your Family Code: {$kodeKeluarga}", 'data' => $vehicleData];
    }

    /**
     * Primary Owner menghapus anggota keluarga (auto-rotasi Kode Keluarga) ATAU
     * Anggota keluarga keluar sendiri (Leave Vehicle), selama tidak ada booking/parkir aktif (UJI-13).
     */
    public function removeOrLeaveVehicle(string $actorUserId, string $platNomor, ?string $targetUserId = null): array
    {
        $clean = FirebaseService::normalizePlate($platNomor);
        if (strlen($clean) < 4) {
            return ['success' => false, 'status' => 422, 'message' => 'Invalid license plate format.'];
        }

        $boot = $this->firebase->getMany([
            "master_kendaraan/{$clean}",
            'master_user_kendaraan',
            'master_lokasi',
        ]);
        $vehicle = $boot["master_kendaraan/{$clean}"] ?? null;
        if (!is_array($vehicle)) {
            return ['success' => false, 'status' => 404, 'message' => 'License plate not found.'];
        }

        $relasiAll = $boot['master_user_kendaraan'] ?? [];
        $actorKey = FirebaseService::userVehicleKey($actorUserId, $clean);
        $actorRel = $relasiAll[$actorKey] ?? null;
        if (!is_array($actorRel) || empty($actorRel['status_aktif'])) {
            return ['success' => false, 'status' => 403, 'message' => 'You do not have active access to this vehicle.'];
        }

        $actorRole = $actorRel['peran_akses'] ?? 'family';
        $targetId = trim((string)($targetUserId ?? ''));
        $isSelfLeave = false;

        if ($actorRole === 'family') {
            if ($targetId !== '' && $targetId !== $actorUserId) {
                return ['success' => false, 'status' => 403, 'message' => 'Family members can only leave their own vehicle access.'];
            }
            $targetId = $actorUserId;
            $targetKey = $actorKey;
            $isSelfLeave = true;
        } else {
            if ($targetId === '' || $targetId === $actorUserId) {
                return [
                    'success' => false,
                    'status' => 422,
                    'message' => 'Primary owners cannot leave directly. Remove a family member or contact Admin with your STNK to reset ownership.',
                ];
            }
            $targetKey = FirebaseService::userVehicleKey($targetId, $clean);
            $targetRel = $relasiAll[$targetKey] ?? null;
            if (!is_array($targetRel) || empty($targetRel['status_aktif']) || ($targetRel['peran_akses'] ?? '') !== 'family') {
                return ['success' => false, 'status' => 404, 'message' => 'Active family member not found for this vehicle.'];
            }
        }

        // Pengaman: cegah pencabutan bila akun target masih punya booking atau sesi parkir aktif untuk plat ini
        $locations = $boot['master_lokasi'] ?? [];
        $trxPaths = [];
        foreach ($locations as $locId => $loc) {
            if (is_array($loc)) {
                $trxPaths[] = "trx_parkir/{$locId}";
            }
        }
        if (!empty($trxPaths)) {
            $trxByLoc = $this->firebase->getMany($trxPaths);
            foreach ($trxByLoc as $trxList) {
                if (!is_array($trxList)) continue;
                foreach ($trxList as $t) {
                    if (
                        is_array($t) &&
                        ($t['id_user'] ?? '') === $targetId &&
                        ($t['plat_nomor_clean'] ?? '') === $clean &&
                        in_array($t['status_parkir'] ?? '', ['menunggu_bayar', 'booked', 'parkir'], true)
                    ) {
                        $msg = $isSelfLeave
                            ? 'Cannot leave vehicle while you have an active booking or parking session for this plate.'
                            : 'Cannot remove this member while they have an active booking or parking session for this plate.';
                        return ['success' => false, 'status' => 422, 'message' => $msg];
                    }
                }
            }
        }

        $platFmt = FirebaseService::formatPlate($clean);
        if ($isSelfLeave) {
            $log = $this->firebase->buildLogEntry('GLOBAL', $actorUserId, 'FAMILY_LEAVE', [
                'pesan' => "Family member left shared vehicle {$platFmt}",
                'plat_nomor_clean' => $clean,
            ]);
            $this->firebase->patchRoot([
                "master_user_kendaraan/{$targetKey}/status_aktif" => false,
                $log['path'] => $log['data'],
            ]);

            return [
                'success' => true,
                'status' => 200,
                'message' => "You have left vehicle {$platFmt}.",
            ];
        }

        // Primary Owner mengeluarkan anggota -> otomatis rotasi Kode Keluarga baru 6 karakter
        $newCode = strtoupper(Str::random(6));
        $log = $this->firebase->buildLogEntry('GLOBAL', $actorUserId, 'FAMILY_REMOVE', [
            'pesan' => "Primary owner removed family member {$targetId} from {$platFmt} and rotated Family Code",
            'plat_nomor_clean' => $clean,
            'target_user' => $targetId,
        ]);
        $this->firebase->patchRoot([
            "master_user_kendaraan/{$targetKey}/status_aktif" => false,
            "master_kendaraan/{$clean}/kode_keluarga" => $newCode,
            $log['path'] => $log['data'],
        ]);

        return [
            'success' => true,
            'status' => 200,
            'message' => "Family member removed from {$platFmt}. New Family Code: {$newCode}",
            'data' => [
                'plat_nomor_clean' => $clean,
                'kode_keluarga' => $newCode,
            ],
        ];
    }

    /**
     * Reset / Cabut Kepemilikan Plat oleh Admin setelah verifikasi STNK asli (UJI-13).
     */
    public function resetPlateOwnership(string $platNomor, array $actor, string $idLokasi = 'GLOBAL'): array
    {
        $clean = FirebaseService::normalizePlate($platNomor);
        $vehicle = $this->firebase->get("master_kendaraan/{$clean}");
        if (!is_array($vehicle)) {
            return ['success' => false, 'status' => 404, 'message' => 'License plate not found.'];
        }

        // Nonaktifkan seluruh relasi kepemilikan lama pada master_user_kendaraan
        $relasiAll = $this->firebase->get('master_user_kendaraan') ?? [];
        foreach ($relasiAll as $ck => $r) {
            if (is_array($r) && ($r['plat_nomor_clean'] ?? '') === $clean) {
                $this->firebase->update("master_user_kendaraan/{$ck}", ['status_aktif' => false]);
            }
        }

        // Lepaskan owner utama & kode keluarga di master_kendaraan
        $this->firebase->update("master_kendaraan/{$clean}", [
            'id_owner_utama' => '',
            'kode_keluarga' => '',
        ]);

        $this->firebase->logActivity($idLokasi ?: 'GLOBAL', $actor['id_user'] ?? 'ADMIN', 'RESET_PLAT', [
            'pesan' => "Reset ownership for plate " . FirebaseService::formatPlate($clean),
            'plat_nomor_clean' => $clean,
        ]);

        return ['success' => true, 'status' => 200, 'message' => 'Ownership reset for plate ' . FirebaseService::formatPlate($clean) . '.'];
    }

    /**
     * Tambah atau ubah data kendaraan oleh Admin (CRUD Kendaraan Soal UKK P2 & Proposal 3.5).
     */
    public function saveVehicleByAdmin(array $data, array $actor, string $idLokasi = 'GLOBAL'): array
    {
        $clean = FirebaseService::normalizePlate((string)($data['plat_nomor'] ?? ''));
        if (strlen($clean) < 4) {
            return ['success' => false, 'status' => 422, 'message' => 'Invalid license plate format (minimum 4 characters).'];
        }

        $existing = $this->firebase->get("master_kendaraan/{$clean}");
        $isEdit = is_array($existing);
        $jenis = strtolower((string)($data['jenis_kendaraan'] ?? 'mobil')) === 'motor' ? 'motor' : 'mobil';
        $warna = trim((string)($data['warna'] ?? ''));
        $idOwner = trim((string)($data['id_owner_utama'] ?? ''));

        $kodeKeluarga = $existing['kode_keluarga'] ?? '';
        if ($idOwner !== '' && $kodeKeluarga === '') {
            $kodeKeluarga = strtoupper(Str::random(6));
        } elseif ($idOwner === '') {
            $kodeKeluarga = '';
        }

        $payload = [
            'plat_nomor_clean' => $clean,
            'jenis_kendaraan' => $jenis,
            'warna' => $warna,
            'id_owner_utama' => $idOwner,
            'kode_keluarga' => $kodeKeluarga,
        ];

        $this->firebase->set("master_kendaraan/{$clean}", $payload);

        if ($idOwner !== '') {
            $ck = FirebaseService::userVehicleKey($idOwner, $clean);
            $this->firebase->set("master_user_kendaraan/{$ck}", [
                'id_user' => $idOwner,
                'plat_nomor_clean' => $clean,
                'peran_akses' => 'owner',
                'status_aktif' => true,
            ]);
        }

        $typeLabel = $jenis === 'motor' ? 'motorcycle' : 'car';
        $this->firebase->logActivity($idLokasi ?: 'GLOBAL', $actor['id_user'] ?? 'ADMIN', 'MASTER_CRUD', [
            'pesan' => ($isEdit ? 'Updated' : 'Added') . ' vehicle ' . FirebaseService::formatPlate($clean) . " ({$typeLabel})",
            'plat_nomor_clean' => $clean,
        ]);

        return [
            'success' => true,
            'status' => 200,
            'message' => ($isEdit ? 'Vehicle updated.' : 'Vehicle added.'),
            'data' => $payload,
        ];
    }

    /**
     * Hapus data kendaraan oleh Admin (ditolak jika kendaraan sedang parkir/booking aktif).
     */
    public function deleteVehicleByAdmin(string $platNomor, array $actor, string $idLokasi = 'GLOBAL'): array
    {
        $clean = FirebaseService::normalizePlate($platNomor);
        $activeIdx = $this->firebase->get("idx_active_plate/{$clean}");
        if (is_array($activeIdx) && in_array($activeIdx['status'] ?? '', ['parkir', 'booked', 'menunggu_bayar'], true)) {
            return ['success' => false, 'status' => 422, 'message' => 'Cannot delete a vehicle that is currently parked or booked.'];
        }

        $relasiAll = $this->firebase->get('master_user_kendaraan') ?? [];
        foreach ($relasiAll as $ck => $r) {
            if (is_array($r) && ($r['plat_nomor_clean'] ?? '') === $clean) {
                $this->firebase->delete("master_user_kendaraan/{$ck}");
            }
        }
        $this->firebase->delete("master_kendaraan/{$clean}");

        $this->firebase->logActivity($idLokasi ?: 'GLOBAL', $actor['id_user'] ?? 'ADMIN', 'MASTER_CRUD', [
            'pesan' => 'Deleted vehicle ' . FirebaseService::formatPlate($clean),
            'plat_nomor_clean' => $clean,
        ]);

        return ['success' => true, 'status' => 200, 'message' => 'Vehicle ' . FirebaseService::formatPlate($clean) . ' deleted.'];
    }

    // ===================== 6. MASTER JADWAL SHIFT (Admin & Owner) =====================
    public function saveJadwalShift(string $idLokasi, array $data, array $actor): array
    {
        $idJadwal = !empty($data['id_jadwal']) ? $data['id_jadwal'] : 'JDW_' . strtoupper(Str::random(6));
        $namaShift = $data['nama_shift'] === 'Shift 2 Siang' ? 'Shift 2 Siang' : 'Shift 1 Pagi';
        $jamMulai = $data['jam_mulai'] ?? ($namaShift === 'Shift 2 Siang' ? '15:00' : '07:00');
        $jamSelesai = $data['jam_selesai'] ?? ($namaShift === 'Shift 2 Siang' ? '23:00' : '15:00');
        $tanggal = $data['tanggal_tugas'];
        $idPetugas = $data['id_petugas'];

        // Validasi anti-bentrok jadwal shift (Sequence 14 Proposal)
        $existingSchedules = $this->firebase->get("master_jadwal_shift/{$idLokasi}") ?? [];
        foreach ($existingSchedules as $jid => $jdw) {
            if (!is_array($jdw) || empty($jdw['status_aktif']) || $jid === $idJadwal) continue;
            if (($jdw['id_petugas'] ?? '') !== $idPetugas) continue;
            if (($jdw['tanggal_tugas'] ?? '') !== $tanggal) continue;

            $exStart = (string)($jdw['jam_mulai'] ?? '00:00');
            $exEnd = (string)($jdw['jam_selesai'] ?? '23:59');
            $sameShift = ($jdw['nama_shift'] ?? '') === $namaShift;
            $overlap = ($jamMulai < $exEnd && $jamSelesai > $exStart);
            if ($sameShift || $overlap) {
                return [
                    'success' => false,
                    'status' => 422,
                    'message' => "Schedule conflict: this staff member is already scheduled on {$tanggal} ({$exStart}–{$exEnd}).",
                ];
            }
        }

        $payload = [
            'id_jadwal' => $idJadwal,
            'id_lokasi' => $idLokasi,
            'id_petugas' => $idPetugas,
            'nama_shift' => $namaShift,
            'jam_mulai' => $jamMulai,
            'jam_selesai' => $jamSelesai,
            'tanggal_tugas' => $tanggal,
            'status_aktif' => true,
        ];

        $shiftLabel = $namaShift === 'Shift 2 Siang' ? 'Afternoon Shift' : 'Morning Shift';
        $this->firebase->set("master_jadwal_shift/{$idLokasi}/{$idJadwal}", $payload);
        $this->firebase->logActivity($idLokasi, $actor['id_user'] ?? 'ADMIN', 'MASTER_CRUD', [
            'pesan' => "Scheduled {$shiftLabel} ({$jamMulai}-{$jamSelesai}) on {$payload['tanggal_tugas']} for {$payload['id_petugas']}",
        ]);

        return ['success' => true, 'status' => 201, 'data' => $payload];
    }
}
