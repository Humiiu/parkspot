<?php

namespace App\Console\Commands;

use App\Services\FirebaseService;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class SeedFirebaseData extends Command
{
    protected $signature = 'parkspot:seed-firebase {--fresh : Reset semua 12 entitas baru sebelum seeding}';

    protected $description = 'Seed 12 entitas standar ParkSpot (Multi-Mall, Grid 2x6, Shift, Tarif, Kendaraan) ke Firebase RTDB';

    public function handle(FirebaseService $firebase): int
    {
        $now = Carbon::now('Asia/Jakarta');
        $today = $now->toDateString();

        $this->info('Memulai seeding 12 entitas standar ParkSpot ke Firebase RTDB...');

        // 1. master_lokasi (3 cabang mall)
        $this->comment('1. Seeding master_lokasi (3 mall)...');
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

        // 2. master_user + idx_email
        $this->comment('2. Seeding master_user & idx_email...');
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
                'nama_lengkap' => 'Budi Santoso',
                'email' => 'budi@parkspot.id',
                'username' => 'petugas',
                'password_hash' => Hash::make('petugas123'),
                'kartu_uid_nfc' => 'NFC-PTG-001',
                'role' => 'petugas',
                'assigned_id_lokasi' => 'LOC_BXC',
                'status_aktif' => true,
            ],
            'USR_PTG_002' => [
                'id_user' => 'USR_PTG_002',
                'nama_lengkap' => 'Dewi Lestari',
                'email' => 'dewi@parkspot.id',
                'username' => 'dewi',
                'password_hash' => Hash::make('petugas123'),
                'kartu_uid_nfc' => 'NFC-PTG-002',
                'role' => 'petugas',
                'assigned_id_lokasi' => 'LOC_BXC',
                'status_aktif' => true,
            ],
            'USR_PTG_003' => [
                'id_user' => 'USR_PTG_003',
                'nama_lengkap' => 'Siti Aminah',
                'email' => 'siti.ptg@parkspot.id',
                'username' => 'petugas_aeon',
                'password_hash' => Hash::make('petugas123'),
                'kartu_uid_nfc' => 'NFC-PTG-003',
                'role' => 'petugas',
                'assigned_id_lokasi' => 'LOC_AEON',
                'status_aktif' => true,
            ],
            'USR_PTG_004' => [
                'id_user' => 'USR_PTG_004',
                'nama_lengkap' => 'Raka Pratama',
                'email' => 'raka@parkspot.id',
                'username' => 'raka',
                'password_hash' => Hash::make('petugas123'),
                'kartu_uid_nfc' => 'NFC-PTG-004',
                'role' => 'petugas',
                'assigned_id_lokasi' => 'LOC_BXC',
                'status_aktif' => true,
            ],
            'USR_MEM_001' => [
                'id_user' => 'USR_MEM_001',
                'nama_lengkap' => 'Andi Pratama',
                'email' => 'andi.pratama@email.com',
                'username' => 'andipratama',
                'password_hash' => Hash::make('member123'),
                'kartu_uid_nfc' => '',
                'role' => 'member',
                'assigned_id_lokasi' => '',
                'status_aktif' => true,
            ],
            'USR_MEM_002' => [
                'id_user' => 'USR_MEM_002',
                'nama_lengkap' => 'Siti Rahayu',
                'email' => 'siti.rahayu@email.com',
                'username' => 'sitirahayu',
                'password_hash' => Hash::make('member123'),
                'kartu_uid_nfc' => '',
                'role' => 'member',
                'assigned_id_lokasi' => '',
                'status_aktif' => true,
            ],
            'USR_MEM_NONAKTIF' => [
                'id_user' => 'USR_MEM_NONAKTIF',
                'nama_lengkap' => 'Akun Nonaktif (Uji UJI-10)',
                'email' => 'nonaktif@email.com',
                'username' => 'nonaktif',
                'password_hash' => Hash::make('member123'),
                'kartu_uid_nfc' => '',
                'role' => 'member',
                'assigned_id_lokasi' => '',
                'status_aktif' => false,
            ],
        ];
        $firebase->set('master_user', $users);

        $idxEmail = [];
        foreach ($users as $uid => $u) {
            $idxEmail[FirebaseService::emailIndexKey($u['email'])] = $uid;
        }
        $firebase->set('idx_email', $idxEmail);

        // 3, 4, 5. master_area_parkir, master_zona_parkir (maks 12 slot), master_slot_parkir (grid 2x6)
        $this->comment('3-5. Seeding area, zona (maks 12 slot), dan slot 3 warna per mall...');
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
                    'nama_zona' => 'Zona A — Dekat Lobby Utama',
                    'prioritas_jarak_lobby' => 1,
                    'maks_slot' => 12,
                    'status_aktif' => true,
                ],
                'ZONA_B' => [
                    'id_zona' => 'ZONA_B',
                    'id_area' => 'AREA_B1',
                    'nama_zona' => 'Zona B — Dekat Lift Timur',
                    'prioritas_jarak_lobby' => 2,
                    'maks_slot' => 12,
                    'status_aktif' => true,
                ],
                'ZONA_C' => [
                    'id_zona' => 'ZONA_C',
                    'id_area' => 'AREA_B2',
                    'nama_zona' => 'Zona C — Area Motor',
                    'prioritas_jarak_lobby' => 3,
                    'maks_slot' => 12,
                    'status_aktif' => true,
                ],
            ];

            $locSlots = [];
            $zonePrefixes = [
                'ZONA_A' => 'A',
                'ZONA_B' => 'B',
                'ZONA_C' => 'C',
            ];
            foreach ($zonePrefixes as $zonaId => $prefix) {
                for ($i = 1; $i <= 12; $i++) {
                    $kode = sprintf('%s-%02d', $prefix, $i);
                    $slotId = "{$prefix}" . sprintf('%02d', $i);
                    $locSlots[$slotId] = [
                        'id_slot' => $slotId,
                        'id_zona' => $zonaId,
                        'kode_slot' => $kode,
                        'posisi_grid' => $i,
                        'urutan_jarak' => $i,
                        'status_lampu' => 'hijau',
                        'plat_nomor_terisi' => '',
                        'status_aktif' => true,
                    ];
                }
            }
            $allSlots[$locId] = $locSlots;

            // 6. master_tarif per lokasi (4 field tarif resmi)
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

        // Set contoh kondisi riil di LOC_BXC Zona A agar denah & demo langsung hidup
        $allSlots['LOC_BXC']['A01']['status_lampu'] = 'merah';
        $allSlots['LOC_BXC']['A01']['plat_nomor_terisi'] = 'B2710ZKA';
        $allSlots['LOC_BXC']['A03']['status_lampu'] = 'merah';
        $allSlots['LOC_BXC']['A03']['plat_nomor_terisi'] = 'B8120KPL';
        $allSlots['LOC_BXC']['A04']['status_lampu'] = 'merah';
        $allSlots['LOC_BXC']['A04']['plat_nomor_terisi'] = 'B1945KPS';
        $allSlots['LOC_BXC']['A05']['status_lampu'] = 'merah';
        $allSlots['LOC_BXC']['A05']['plat_nomor_terisi'] = 'B8821TYX';
        $allSlots['LOC_BXC']['A06']['status_lampu'] = 'oranye';
        $allSlots['LOC_BXC']['A06']['plat_nomor_terisi'] = 'B5510KLA';
        $allSlots['LOC_BXC']['B05']['status_lampu'] = 'merah';
        $allSlots['LOC_BXC']['B05']['plat_nomor_terisi'] = 'B1234ABC';

        $firebase->set('master_area_parkir', $allAreas);
        $firebase->set('master_zona_parkir', $allZones);
        $firebase->set('master_slot_parkir', $allSlots);
        $firebase->set('master_tarif', $allTariffs);

        // 7 & 8. master_kendaraan & master_user_kendaraan (Composite Key)
        $this->comment('7-8. Seeding master_kendaraan & master_user_kendaraan (Composite Key)...');
        $vehicles = [
            'B8821TYX' => [
                'plat_nomor_clean' => 'B8821TYX',
                'jenis_kendaraan' => 'mobil',
                'warna' => 'Hitam',
                'id_owner_utama' => 'USR_MEM_001',
                'kode_keluarga' => 'K7M9P2',
            ],
            'B5510KLA' => [
                'plat_nomor_clean' => 'B5510KLA',
                'jenis_kendaraan' => 'mobil',
                'warna' => 'Putih',
                'id_owner_utama' => 'USR_MEM_002',
                'kode_keluarga' => 'M4R8N1',
            ],
            'B1234ABC' => [
                'plat_nomor_clean' => 'B1234ABC',
                'jenis_kendaraan' => 'mobil',
                'warna' => 'Silver',
                'id_owner_utama' => 'USR_MEM_001',
                'kode_keluarga' => 'P2N8Q4',
            ],
            'B1945KPS' => [
                'plat_nomor_clean' => 'B1945KPS',
                'jenis_kendaraan' => 'mobil',
                'warna' => 'Abu-abu',
                'id_owner_utama' => '',
                'kode_keluarga' => '',
            ],
        ];
        $firebase->set('master_kendaraan', $vehicles);

        $userVehicles = [
            FirebaseService::userVehicleKey('USR_MEM_001', 'B8821TYX') => [
                'id_user' => 'USR_MEM_001',
                'plat_nomor_clean' => 'B8821TYX',
                'peran_akses' => 'owner',
                'status_aktif' => true,
            ],
            FirebaseService::userVehicleKey('USR_MEM_002', 'B5510KLA') => [
                'id_user' => 'USR_MEM_002',
                'plat_nomor_clean' => 'B5510KLA',
                'peran_akses' => 'owner',
                'status_aktif' => true,
            ],
            FirebaseService::userVehicleKey('USR_MEM_001', 'B5510KLA') => [
                'id_user' => 'USR_MEM_001',
                'plat_nomor_clean' => 'B5510KLA',
                'peran_akses' => 'family',
                'status_aktif' => true,
            ],
            FirebaseService::userVehicleKey('USR_MEM_001', 'B1234ABC') => [
                'id_user' => 'USR_MEM_001',
                'plat_nomor_clean' => 'B1234ABC',
                'peran_akses' => 'owner',
                'status_aktif' => true,
            ],
        ];
        $firebase->set('master_user_kendaraan', $userVehicles);

        // 9. master_jadwal_shift (termasuk Shift 1 Pagi & Shift 2 Siang hari ini)
        $this->comment('9. Seeding master_jadwal_shift...');
        $schedules = [
            'LOC_BXC' => [
                'JDW_BXC_01' => [
                    'id_jadwal' => 'JDW_BXC_01',
                    'id_lokasi' => 'LOC_BXC',
                    'id_petugas' => 'USR_PTG_001',
                    'nama_shift' => 'Shift 1 Pagi',
                    'jam_mulai' => '07:00',
                    'jam_selesai' => '15:00',
                    'tanggal_tugas' => $today,
                    'status_aktif' => true,
                ],
                'JDW_BXC_02' => [
                    'id_jadwal' => 'JDW_BXC_02',
                    'id_lokasi' => 'LOC_BXC',
                    'id_petugas' => 'USR_PTG_002',
                    'nama_shift' => 'Shift 2 Siang',
                    'jam_mulai' => '15:00',
                    'jam_selesai' => '23:00',
                    'tanggal_tugas' => $today,
                    'status_aktif' => true,
                ],
                'JDW_BXC_03' => [
                    'id_jadwal' => 'JDW_BXC_03',
                    'id_lokasi' => 'LOC_BXC',
                    'id_petugas' => 'USR_PTG_004',
                    'nama_shift' => 'Shift 1 Pagi',
                    'jam_mulai' => '07:00',
                    'jam_selesai' => '15:00',
                    'tanggal_tugas' => $today,
                    'status_aktif' => true,
                ],
            ],
            'LOC_AEON' => [
                'JDW_AEON_01' => [
                    'id_jadwal' => 'JDW_AEON_01',
                    'id_lokasi' => 'LOC_AEON',
                    'id_petugas' => 'USR_PTG_003',
                    'nama_shift' => 'Shift 1 Pagi',
                    'jam_mulai' => '07:00',
                    'jam_selesai' => '15:00',
                    'tanggal_tugas' => $today,
                    'status_aktif' => true,
                ],
            ],
        ];
        $firebase->set('master_jadwal_shift', $schedules);

        // 10. trx_shift_petugas (contoh shift aktif + shift selesai selisih kas untuk demo Audit Owner)
        $this->comment('10. Seeding trx_shift_petugas...');
        $shifts = [
            'LOC_BXC' => [
                'SHF_BXC_AKTIF_01' => [
                    'id_shift' => 'SHF_BXC_AKTIF_01',
                    'id_jadwal' => 'JDW_BXC_01',
                    'id_petugas' => 'USR_PTG_001',
                    'id_lokasi' => 'LOC_BXC',
                    'waktu_buka' => $now->copy()->setTime(6, 58)->toIso8601String(),
                    'metode_absen_buka' => 'nfc',
                    'waktu_tutup' => '',
                    'metode_absen_tutup' => '',
                    'alasan_absen_darurat' => '',
                    'total_transaksi_keluar' => 3,
                    'total_tunai_sistem' => 12000,
                    'total_qris_sistem' => 19000,
                    'uang_fisik_setor' => null,
                    'selisih_kas' => null,
                    'catatan_berita_acara' => '',
                    'status_shift' => 'aktif',
                ],
                'SHF_BXC_DEMO_SELISIH' => [
                    'id_shift' => 'SHF_BXC_DEMO_SELISIH',
                    'id_jadwal' => 'JDW_BXC_03',
                    'id_petugas' => 'USR_PTG_004',
                    'id_lokasi' => 'LOC_BXC',
                    'waktu_buka' => $now->copy()->subDay()->setTime(7, 6)->toIso8601String(),
                    'metode_absen_buka' => 'password_darurat',
                    'waktu_tutup' => $now->copy()->subDay()->setTime(15, 3)->toIso8601String(),
                    'metode_absen_tutup' => 'password_darurat',
                    'alasan_absen_darurat' => 'Kartu NFC tertinggal di rumah',
                    'total_transaksi_keluar' => 28,
                    'total_tunai_sistem' => 1450000,
                    'total_qris_sistem' => 2100000,
                    'uang_fisik_setor' => 1250000,
                    'selisih_kas' => -200000,
                    'catatan_berita_acara' => 'Salah kembalian saat antrean siang',
                    'status_shift' => 'flag_selisih',
                ],
            ],
            'LOC_AEON' => [
                'SHF_AEON_KLOP_01' => [
                    'id_shift' => 'SHF_AEON_KLOP_01',
                    'id_jadwal' => 'JDW_AEON_01',
                    'id_petugas' => 'USR_PTG_003',
                    'id_lokasi' => 'LOC_AEON',
                    'waktu_buka' => $now->copy()->subDay()->setTime(6, 55)->toIso8601String(),
                    'metode_absen_buka' => 'nfc',
                    'waktu_tutup' => $now->copy()->subDay()->setTime(15, 2)->toIso8601String(),
                    'metode_absen_tutup' => 'nfc',
                    'alasan_absen_darurat' => '',
                    'total_transaksi_keluar' => 42,
                    'total_tunai_sistem' => 2150000,
                    'total_qris_sistem' => 3190000,
                    'uang_fisik_setor' => 2150000,
                    'selisih_kas' => 0,
                    'catatan_berita_acara' => 'Setoran klop sesuai kas sistem',
                    'status_shift' => 'selesai',
                ],
            ],
        ];
        $firebase->set('trx_shift_petugas', $shifts);

        // 11. trx_parkir & idx_active_plate
        $this->comment('11. Seeding trx_parkir & idx_active_plate...');
        $guestTokenDemo = 'demo_token_b1945kps_32char_aman';
        $trxBxc = [
            'TRX-20261127-042' => [
                'id_parkir' => 'TRX-20261127-042',
                'id_lokasi' => 'LOC_BXC',
                'id_slot' => 'A04',
                'plat_nomor_clean' => 'B1945KPS',
                'jenis_kendaraan' => 'mobil',
                'id_user' => '',
                'guest_token' => $guestTokenDemo,
                'waktu_booking_mulai' => '',
                'waktu_booking_selesai' => '',
                'buffer_selesai' => '',
                'waktu_masuk' => $now->copy()->subMinutes(95)->toIso8601String(),
                'waktu_keluar' => '',
                'durasi_jam' => 0,
                'biaya_total' => 0,
                'denda_overstay' => 0,
                'status_bayar' => 'belum_bayar',
                'metode_bayar' => '',
                'waktu_bayar_qris' => '',
                'nominal_bayar_qris' => 0,
                'id_shift_masuk' => 'SHF_BXC_AKTIF_01',
                'id_shift_keluar' => '',
                'status_parkir' => 'parkir',
                'reprint_count' => 0,
                'is_snapshot_locked' => false,
                'relocated_from' => '',
            ],
            'TRX-20261127-019' => [
                'id_parkir' => 'TRX-20261127-019',
                'id_lokasi' => 'LOC_BXC',
                'id_slot' => 'B05',
                'plat_nomor_clean' => 'B1234ABC',
                'jenis_kendaraan' => 'mobil',
                'id_user' => 'USR_MEM_001',
                'guest_token' => Str::random(32),
                'waktu_booking_mulai' => '',
                'waktu_booking_selesai' => '',
                'buffer_selesai' => '',
                'waktu_masuk' => $now->copy()->subMinutes(175)->toIso8601String(),
                'waktu_keluar' => '',
                'durasi_jam' => 0,
                'biaya_total' => 0,
                'denda_overstay' => 0,
                'status_bayar' => 'lunas_qris',
                'metode_bayar' => 'qris',
                'waktu_bayar_qris' => $now->copy()->subMinutes(80)->toIso8601String(),
                'nominal_bayar_qris' => 10000,
                'id_shift_masuk' => 'SHF_BXC_AKTIF_01',
                'id_shift_keluar' => '',
                'status_parkir' => 'parkir',
                'reprint_count' => 0,
                'is_snapshot_locked' => false,
                'relocated_from' => '',
            ],
            'TRX-20261127-041' => [
                'id_parkir' => 'TRX-20261127-041',
                'id_lokasi' => 'LOC_BXC',
                'id_slot' => 'A05',
                'plat_nomor_clean' => 'B8821TYX',
                'jenis_kendaraan' => 'mobil',
                'id_user' => 'USR_MEM_001',
                'guest_token' => Str::random(32),
                'waktu_booking_mulai' => $now->copy()->subMinutes(100)->toIso8601String(),
                'waktu_booking_selesai' => $now->copy()->addMinutes(20)->toIso8601String(),
                'buffer_selesai' => $now->copy()->addMinutes(50)->toIso8601String(),
                'waktu_masuk' => $now->copy()->subMinutes(92)->toIso8601String(),
                'waktu_keluar' => '',
                'durasi_jam' => 0,
                'biaya_total' => 0,
                'denda_overstay' => 0,
                'status_bayar' => 'belum_bayar',
                'metode_bayar' => 'booking_qris',
                'waktu_bayar_qris' => $now->copy()->subMinutes(120)->toIso8601String(),
                'nominal_bayar_qris' => 5000,
                'id_shift_masuk' => 'SHF_BXC_AKTIF_01',
                'id_shift_keluar' => '',
                'status_parkir' => 'parkir',
                'reprint_count' => 0,
                'is_snapshot_locked' => false,
                'relocated_from' => 'A03',
            ],
            'TRX-20261127-038' => [
                'id_parkir' => 'TRX-20261127-038',
                'id_lokasi' => 'LOC_BXC',
                'id_slot' => 'A03',
                'plat_nomor_clean' => 'B8120KPL',
                'jenis_kendaraan' => 'mobil',
                'id_user' => '',
                'guest_token' => Str::random(32),
                'waktu_booking_mulai' => $now->copy()->subHours(4)->toIso8601String(),
                'waktu_booking_selesai' => $now->copy()->subMinutes(45)->toIso8601String(),
                'buffer_selesai' => $now->copy()->subMinutes(15)->toIso8601String(),
                'waktu_masuk' => $now->copy()->subHours(4)->toIso8601String(),
                'waktu_keluar' => '',
                'durasi_jam' => 0,
                'biaya_total' => 0,
                'denda_overstay' => 5000,
                'status_bayar' => 'belum_bayar',
                'metode_bayar' => '',
                'waktu_bayar_qris' => '',
                'nominal_bayar_qris' => 0,
                'id_shift_masuk' => 'SHF_BXC_AKTIF_01',
                'id_shift_keluar' => '',
                'status_parkir' => 'parkir',
                'reprint_count' => 0,
                'is_snapshot_locked' => false,
                'relocated_from' => '',
            ],
            'TRX-20261127-030' => [
                'id_parkir' => 'TRX-20261127-030',
                'id_lokasi' => 'LOC_BXC',
                'id_slot' => 'A01',
                'plat_nomor_clean' => 'B2710ZKA',
                'jenis_kendaraan' => 'mobil',
                'id_user' => '',
                'guest_token' => Str::random(32),
                'waktu_booking_mulai' => '',
                'waktu_booking_selesai' => '',
                'buffer_selesai' => '',
                'waktu_masuk' => $now->copy()->subMinutes(130)->toIso8601String(),
                'waktu_keluar' => '',
                'durasi_jam' => 0,
                'biaya_total' => 0,
                'denda_overstay' => 0,
                'status_bayar' => 'belum_bayar',
                'metode_bayar' => '',
                'waktu_bayar_qris' => '',
                'nominal_bayar_qris' => 0,
                'id_shift_masuk' => 'SHF_BXC_AKTIF_01',
                'id_shift_keluar' => '',
                'status_parkir' => 'parkir',
                'reprint_count' => 0,
                'is_snapshot_locked' => false,
                'relocated_from' => '',
            ],
            'BKG-20261127-055' => [
                'id_parkir' => 'BKG-20261127-055',
                'id_lokasi' => 'LOC_BXC',
                'id_slot' => 'A06',
                'plat_nomor_clean' => 'B5510KLA',
                'jenis_kendaraan' => 'mobil',
                'id_user' => 'USR_MEM_002',
                'guest_token' => Str::random(32),
                'waktu_booking_mulai' => $now->copy()->addMinutes(20)->toIso8601String(),
                'waktu_booking_selesai' => $now->copy()->addMinutes(140)->toIso8601String(),
                'buffer_selesai' => $now->copy()->addMinutes(170)->toIso8601String(),
                'waktu_masuk' => '',
                'waktu_keluar' => '',
                'durasi_jam' => 0,
                'biaya_total' => 5000,
                'denda_overstay' => 0,
                'status_bayar' => 'lunas_qris',
                'metode_bayar' => 'booking_qris',
                'waktu_bayar_qris' => $now->copy()->subMinutes(10)->toIso8601String(),
                'nominal_bayar_qris' => 5000,
                'id_shift_masuk' => '',
                'id_shift_keluar' => '',
                'status_parkir' => 'booked',
                'reprint_count' => 0,
                'is_snapshot_locked' => false,
                'relocated_from' => '',
            ],
            'TRX-20261127-011' => [
                'id_parkir' => 'TRX-20261127-011',
                'id_lokasi' => 'LOC_BXC',
                'id_slot' => 'A11',
                'plat_nomor_clean' => 'B2049EFA',
                'jenis_kendaraan' => 'mobil',
                'id_user' => '',
                'guest_token' => Str::random(32),
                'waktu_booking_mulai' => '',
                'waktu_booking_selesai' => '',
                'buffer_selesai' => '',
                'waktu_masuk' => $now->copy()->subHours(4)->toIso8601String(),
                'waktu_keluar' => $now->copy()->subHours(1)->toIso8601String(),
                'durasi_jam' => 3,
                'biaya_total' => 15000,
                'denda_overstay' => 0,
                'status_bayar' => 'lunas_tunai',
                'metode_bayar' => 'tunai',
                'waktu_bayar_qris' => '',
                'nominal_bayar_qris' => 0,
                'id_shift_masuk' => 'SHF_BXC_AKTIF_01',
                'id_shift_keluar' => 'SHF_BXC_AKTIF_01',
                'status_parkir' => 'selesai',
                'reprint_count' => 0,
                'is_snapshot_locked' => true,
                'relocated_from' => '',
            ],
        ];
        $firebase->set('trx_parkir/LOC_BXC', $trxBxc);

        $activePlates = [
            'B1945KPS' => ['id_lokasi' => 'LOC_BXC', 'id_parkir' => 'TRX-20261127-042', 'status' => 'parkir'],
            'B1234ABC' => ['id_lokasi' => 'LOC_BXC', 'id_parkir' => 'TRX-20261127-019', 'status' => 'parkir'],
            'B8821TYX' => ['id_lokasi' => 'LOC_BXC', 'id_parkir' => 'TRX-20261127-041', 'status' => 'parkir'],
            'B8120KPL' => ['id_lokasi' => 'LOC_BXC', 'id_parkir' => 'TRX-20261127-038', 'status' => 'parkir'],
            'B2710ZKA' => ['id_lokasi' => 'LOC_BXC', 'id_parkir' => 'TRX-20261127-030', 'status' => 'parkir'],
            'B5510KLA' => ['id_lokasi' => 'LOC_BXC', 'id_parkir' => 'BKG-20261127-055', 'status' => 'booked'],
        ];
        $firebase->set('idx_active_plate', $activePlates);

        // 12. log_aktivitas
        $this->comment('12. Seeding log_aktivitas...');
        $firebase->logActivity('LOC_BXC', 'USR_PTG_001', 'OPEN_SHIFT', [
            'pesan' => 'Membuka Shift 1 Pagi (07:00-15:00) menggunakan NFC HP',
            'id_shift' => 'SHF_BXC_AKTIF_01',
        ]);
        $firebase->logActivity('LOC_BXC', 'USR_PTG_004', 'OPEN_SHIFT_EMERGENCY', [
            'pesan' => 'Buka shift tanpa NFC — Alasan: Kartu NFC tertinggal di rumah',
            'id_shift' => 'SHF_BXC_DEMO_SELISIH',
        ]);
        $firebase->logActivity('LOC_BXC', 'USR_PTG_004', 'DISCREPANCY_ALERT', [
            'pesan' => 'Tutup shift selisih -Rp 200.000 (Sistem Rp 1.450.000, Setor Rp 1.250.000)',
            'id_shift' => 'SHF_BXC_DEMO_SELISIH',
            'selisih_kas' => -200000,
        ]);
        $firebase->logActivity('LOC_BXC', 'SYSTEM', 'RELOCATE_OVERSTAY', [
            'pesan' => 'Booking B 8821 TYX dipindah otomatis dari Slot A03 ke A05 tanpa biaya tambahan',
            'id_parkir' => 'TRX-20261127-041',
        ]);

        $this->info('✓ Seeding 12 entitas standar ParkSpot selesai 100%!');
        $this->line('  Link Demo Guest Karcis: /guest/LOC_BXC/TRX-20261127-042?t=' . $guestTokenDemo);

        return Command::SUCCESS;
    }
}
