<?php

namespace App\Console\Commands;

use App\Services\FirebaseService;
use App\Services\ParkingService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;

class SeedFirebaseData extends Command
{
    protected $signature = 'parkspot:seed-firebase';

    protected $description = 'Siapkan data master awal bersih (tanpa data transaksi/operasional dummy) dan hapus node lama tb_* di Firebase RTDB';

    public function handle(FirebaseService $firebase): int
    {
        $this->info('Membersihkan node lama & data dummy operasional di Firebase RTDB...');

        // 0. Hapus seluruh 7 node skema lama (tb_*) dan seluruh data operasional dummy
        $nodesToClear = [
            'tb_slot_parkir',
            'tb_transaksi',
            'tb_log_aktivitas',
            'tb_kendaraan',
            'tb_area_parkir',
            'tb_user',
            'tb_tarif',
            'trx_parkir',
            'trx_shift_petugas',
            'idx_active_plate',
            'log_aktivitas',
            'master_kendaraan',
            'master_user_kendaraan',
            'master_jadwal_shift',
        ];
        foreach ($nodesToClear as $node) {
            $firebase->delete($node);
        }

        // 1. master_lokasi (3 lokasi mall)
        $this->comment('1. Menyiapkan master_lokasi...');
        $locations = [
            'LOC_BXC' => [
                'id_lokasi' => 'LOC_BXC',
                'nama_lokasi' => 'Bintaro Jaya Xchange Mall',
                'alamat' => 'Jl. Sektor VII Bintaro Jaya, Pondok Aren, Tangerang Selatan',
                'buffer_booking_menit' => 30,
                'status_aktif' => true,
            ],
            'LOC_AEON' => [
                'id_lokasi' => 'LOC_AEON',
                'nama_lokasi' => 'AEON Mall BSD City',
                'alamat' => 'Jl. BSD Raya Utama, Pagedangan, Kab. Tangerang',
                'buffer_booking_menit' => 30,
                'status_aktif' => true,
            ],
            'LOC_LW' => [
                'id_lokasi' => 'LOC_LW',
                'nama_lokasi' => 'Living World Alam Sutera',
                'alamat' => 'Jl. Alam Sutera Boulevard, Serpong Utara, Tangerang Selatan',
                'buffer_booking_menit' => 30,
                'status_aktif' => true,
            ],
        ];
        $firebase->set('master_lokasi', $locations);

        // 2. master_user + idx_email (hanya 3 akun inti untuk operasional awal)
        $this->comment('2. Menyiapkan master_user & idx_email (3 akun inti)...');
        $users = [
            'USR_ADMIN' => [
                'id_user' => 'USR_ADMIN',
                'nama_lengkap' => 'Admin Sistem',
                'email' => 'admin@parkspot.id',
                'username' => 'admin',
                'password_hash' => Hash::make('admin123'),
                'kartu_uid_nfc' => '',
                'role' => 'admin',
                'assigned_id_lokasi' => '',
                'status_aktif' => true,
            ],
            'USR_OWNER' => [
                'id_user' => 'USR_OWNER',
                'nama_lengkap' => 'Owner ParkSpot',
                'email' => 'owner@parkspot.id',
                'username' => 'owner',
                'password_hash' => Hash::make('owner123'),
                'kartu_uid_nfc' => '',
                'role' => 'owner',
                'assigned_id_lokasi' => '',
                'status_aktif' => true,
            ],
            'USR_PTG_001' => [
                'id_user' => 'USR_PTG_001',
                'nama_lengkap' => 'Petugas Pos 1',
                'email' => 'petugas@parkspot.id',
                'username' => 'petugas',
                'password_hash' => Hash::make('petugas123'),
                'kartu_uid_nfc' => '44419DAB',
                'role' => 'petugas',
                'assigned_id_lokasi' => 'LOC_BXC',
                'status_aktif' => true,
            ],
        ];
        $firebase->set('master_user', $users);

        $idxEmail = [];
        foreach ($users as $uid => $u) {
            $idxEmail[FirebaseService::emailIndexKey($u['email'])] = $uid;
        }
        $firebase->set('idx_email', $idxEmail);

        // 3, 4, 5, 6. Area, Zona (maks 12 slot), Slot (100% hijau kosong), dan Tarif dasar
        $this->comment('3. Menyiapkan area, zona, slot kosong (100% hijau), dan tarif...');
        $allAreas = [];
        $allZones = [];
        $allSlots = [];
        $allTariffs = [];

        foreach (array_keys($locations) as $locId) {
            $allAreas[$locId] = [
                'AREA_B1' => [
                    'id_area' => 'AREA_B1',
                    'id_lokasi' => $locId,
                    'nama_area' => 'Lantai B1',
                    'status_aktif' => true,
                ],
                'AREA_B2' => [
                    'id_area' => 'AREA_B2',
                    'id_lokasi' => $locId,
                    'nama_area' => 'Lantai B2',
                    'status_aktif' => true,
                ],
            ];

            $allZones[$locId] = [
                'ZONA_A' => [
                    'id_zona' => 'ZONA_A',
                    'id_area' => 'AREA_B1',
                    'nama_zona' => 'Zona A - Dekat Lobby Utama',
                    'prioritas_jarak_lobby' => 1,
                    'maks_slot' => 12,
                    'status_aktif' => true,
                ],
                'ZONA_B' => [
                    'id_zona' => 'ZONA_B',
                    'id_area' => 'AREA_B1',
                    'nama_zona' => 'Zona B - Dekat Lift Timur',
                    'prioritas_jarak_lobby' => 2,
                    'maks_slot' => 12,
                    'status_aktif' => true,
                ],
                'ZONA_C' => [
                    'id_zona' => 'ZONA_C',
                    'id_area' => 'AREA_B2',
                    'nama_zona' => 'Zona C - Area Motor',
                    'prioritas_jarak_lobby' => 3,
                    'maks_slot' => 12,
                    'status_aktif' => true,
                ],
            ];

            $locSlots = [];
            foreach (['ZONA_A' => 'A', 'ZONA_B' => 'B', 'ZONA_C' => 'C'] as $zonaId => $prefix) {
                for ($i = 1; $i <= 12; $i++) {
                    $slotId = $prefix . sprintf('%02d', $i);
                    $locSlots[$slotId] = [
                        'id_slot' => $slotId,
                        'id_zona' => $zonaId,
                        'kode_slot' => sprintf('%s-%02d', $prefix, $i),
                        'posisi_grid' => $i,
                        'urutan_jarak' => ParkingService::computeGridDistanceRank($i),
                        'status_lampu' => 'hijau',
                        'plat_nomor_terisi' => '',
                        'status_aktif' => true,
                    ];
                }
            }
            $allSlots[$locId] = $locSlots;

            $mobilRate = $locId === 'LOC_LW' ? 4000 : 5000;
            $allTariffs[$locId] = [
                'TRF_MOBIL' => [
                    'id_tarif' => 'TRF_MOBIL',
                    'id_lokasi' => $locId,
                    'jenis_kendaraan' => 'mobil',
                    'tarif_per_jam' => $mobilRate,
                    'tarif_booking_awal' => $mobilRate,
                    'tarif_overstay_per_jam' => $mobilRate,
                    'status_aktif' => true,
                ],
                'TRF_MOTOR' => [
                    'id_tarif' => 'TRF_MOTOR',
                    'id_lokasi' => $locId,
                    'jenis_kendaraan' => 'motor',
                    'tarif_per_jam' => 2000,
                    'tarif_booking_awal' => 2000,
                    'tarif_overstay_per_jam' => 2000,
                    'status_aktif' => true,
                ],
            ];
        }

        $firebase->set('master_area_parkir', $allAreas);
        $firebase->set('master_zona_parkir', $allZones);
        $firebase->set('master_slot_parkir', $allSlots);
        $firebase->set('master_tarif', $allTariffs);

        Cache::flush();

        $this->info('Database Firebase bersih: 0 data dummy transaksi/shift/log/kendaraan, semua slot hijau.');
        return Command::SUCCESS;
    }
}
