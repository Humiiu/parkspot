<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Services\FirebaseService;
use App\Services\MasterDataService;
use App\Services\ParkingService;
use App\Services\ShiftService;
use App\Services\TransactionHistoryService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminWebController extends Controller
{
    public function __construct(
        protected FirebaseService $firebase,
        protected ParkingService $parkingService,
        protected MasterDataService $masterData,
        protected ShiftService $shiftService,
        protected TransactionHistoryService $transactionHistory
    ) {}

    protected function currentUser(): array
    {
        return session('parkspot_user', []);
    }

    // ===================== D1. DASHBOARD MONITORING DENAH (2x6 — 3 WARNA) =====================
    public function showDenah(Request $request): View
    {
        $requestedLoc = trim((string)$request->query('lokasi', ''));
        $prefetchLoc = $requestedLoc !== '' ? $requestedLoc : 'LOC_AEON';

        // 1 round-trip paralel (gabung master_lokasi + data denah lokasi target)
        $this->firebase->getMany([
            'master_lokasi',
            "master_area_parkir/{$prefetchLoc}",
            "master_zona_parkir/{$prefetchLoc}",
            "master_slot_parkir/{$prefetchLoc}",
            "trx_parkir/{$prefetchLoc}",
        ]);

        $locations = $this->firebase->get('master_lokasi') ?? [];
        $activeLocId = $requestedLoc !== '' ? $requestedLoc : (array_key_first($locations) ?: 'LOC_BXC');

        if ($activeLocId !== $prefetchLoc) {
            $this->firebase->getMany([
                "master_area_parkir/{$activeLocId}",
                "master_zona_parkir/{$activeLocId}",
                "master_slot_parkir/{$activeLocId}",
                "trx_parkir/{$activeLocId}",
            ]);
        }
        $this->parkingService->syncLocationState($activeLocId);

        $areas = $this->firebase->get("master_area_parkir/{$activeLocId}") ?? [];
        $zones = $this->firebase->get("master_zona_parkir/{$activeLocId}") ?? [];
        $slots = $this->firebase->get("master_slot_parkir/{$activeLocId}") ?? [];
        $trxAll = $this->firebase->get("trx_parkir/{$activeLocId}") ?? [];

        $activeZonaId = $request->query('zona') ?: array_key_first($zones);

        // Index transaksi aktif per slot
        $trxBySlot = [];
        foreach ($trxAll as $t) {
            if (is_array($t) && in_array($t['status_parkir'] ?? '', ['parkir', 'booked'], true)) {
                $trxBySlot[$t['id_slot'] ?? ''] = $t;
            }
        }

        // KPI keseluruhan mall aktif
        $kpi = ['total' => 0, 'hijau' => 0, 'oranye' => 0, 'merah' => 0, 'overstay' => 0];
        $zoneCounts = ['hijau' => 0, 'oranye' => 0, 'merah' => 0, 'overstay' => 0];
        $zoneSlots = [];

        foreach ($slots as $sid => $s) {
            if (!is_array($s) || empty($s['status_aktif'])) continue;
            $status = $s['status_lampu'] ?? 'hijau';
            $trx = $trxBySlot[$sid] ?? null;
            $isOverstay = false;
            $overstayMinutes = 0;

            if ($status === 'merah' && $trx && !empty($trx['waktu_booking_selesai'])) {
                try {
                    $end = Carbon::parse($trx['waktu_booking_selesai'], 'Asia/Jakarta');
                    if (Carbon::now('Asia/Jakarta')->greaterThan($end)) {
                        $isOverstay = true;
                        $overstayMinutes = (int)$end->diffInMinutes(Carbon::now('Asia/Jakarta'));
                    }
                } catch (\Throwable) {
                }
            }

            $kpi['total']++;
            if ($status === 'hijau') $kpi['hijau']++;
            elseif ($status === 'oranye') $kpi['oranye']++;
            elseif ($status === 'merah') {
                if ($isOverstay) $kpi['overstay']++;
                else $kpi['merah']++;
            }

            if (($s['id_zona'] ?? '') === $activeZonaId) {
                if (isset($zoneCounts[$status])) $zoneCounts[$status]++;
                if ($isOverstay) $zoneCounts['overstay']++;

                $zoneSlots[] = array_merge($s, [
                    'id_slot' => $sid,
                    'plat_formatted' => !empty($s['plat_nomor_terisi']) ? FirebaseService::formatPlate($s['plat_nomor_terisi']) : '',
                    'is_overstay' => $isOverstay,
                    'overstay_minutes' => $overstayMinutes,
                    'relocated_from' => $trx['relocated_from'] ?? '',
                    'waktu_masuk_short' => ($trx && !empty($trx['waktu_masuk']))
                        ? Carbon::parse($trx['waktu_masuk'], 'Asia/Jakarta')->format('H:i')
                        : '',
                    'waktu_booking_short' => ($trx && !empty($trx['waktu_booking_mulai']))
                        ? Carbon::parse($trx['waktu_booking_mulai'], 'Asia/Jakarta')->format('H:i')
                        : '',
                    'tipe_pengunjung' => ($trx && !empty($trx['id_user'])) ? 'Member' : 'Guest',
                ]);
            }
        }
        usort($zoneSlots, fn($a, $b) => ($a['posisi_grid'] ?? 99) <=> ($b['posisi_grid'] ?? 99));

        return view('admin.denah', [
            'user' => $this->currentUser(),
            'locations' => $locations,
            'activeLocId' => $activeLocId,
            'areas' => $areas,
            'zones' => $zones,
            'activeZonaId' => $activeZonaId,
            'kpi' => $kpi,
            'zoneCounts' => $zoneCounts,
            'topRow' => array_slice($zoneSlots, 0, 6),
            'bottomRow' => array_slice($zoneSlots, 6, 6),
        ]);
    }

    // ===================== D2. MASTER DATA (3 SUB-TAB: LOKASI/TARIF/RESET, AREA/ZONA/SLOT, USER/NFC) =====================
    public function showMaster(Request $request): View
    {
        $requestedLoc = trim((string)$request->query('lokasi', ''));
        $prefetchLoc = $requestedLoc !== '' ? $requestedLoc : 'LOC_AEON';
        $tab = $request->query('tab', 'lokasi-tarif');

        $bootPaths = ['master_lokasi', 'master_user'];
        if ($tab === 'lokasi-tarif') {
            $bootPaths[] = "master_tarif/{$prefetchLoc}";
            $bootPaths[] = "master_zona_parkir/{$prefetchLoc}";
            $bootPaths[] = "master_slot_parkir/{$prefetchLoc}";
        } elseif ($tab === 'area-slot') {
            $bootPaths[] = "master_area_parkir/{$prefetchLoc}";
            $bootPaths[] = "master_zona_parkir/{$prefetchLoc}";
            $bootPaths[] = "master_slot_parkir/{$prefetchLoc}";
        } elseif ($tab === 'kendaraan') {
            $bootPaths[] = 'master_kendaraan';
            $bootPaths[] = 'master_user_kendaraan';
        }

        $boot = $this->firebase->getMany($bootPaths);
        $locations = $boot['master_lokasi'] ?? [];
        $activeLocId = $requestedLoc !== '' ? $requestedLoc : (array_key_first($locations) ?: 'LOC_BXC');

        $tariffs = [];
        $areas = [];
        $zones = [];
        $slots = [];
        $locationStats = [];
        $vehicles = [];
        $searchPlate = trim((string)$request->query('cari_plat', ''));
        $users = $boot['master_user'] ?? [];

        if ($tab === 'lokasi-tarif') {
            $batchPaths = ["master_tarif/{$activeLocId}"];
            foreach (array_keys($locations) as $locKey) {
                $batchPaths[] = "master_zona_parkir/{$locKey}";
                $batchPaths[] = "master_slot_parkir/{$locKey}";
            }
            $this->firebase->getMany(array_unique($batchPaths));

            $tariffs = $this->firebase->get("master_tarif/{$activeLocId}") ?? [];
            foreach (array_keys($locations) as $locKey) {
                $zList = $this->firebase->get("master_zona_parkir/{$locKey}") ?? [];
                $sList = $this->firebase->get("master_slot_parkir/{$locKey}") ?? [];
                $locationStats[$locKey] = [
                    'zona' => is_array($zList) ? count($zList) : 0,
                    'slot' => is_array($sList) ? count($sList) : 0,
                ];
            }
        } elseif ($tab === 'area-slot') {
            $this->firebase->getMany([
                "master_area_parkir/{$activeLocId}",
                "master_zona_parkir/{$activeLocId}",
                "master_slot_parkir/{$activeLocId}",
            ]);
            $areas = $this->firebase->get("master_area_parkir/{$activeLocId}") ?? [];
            $zones = $this->firebase->get("master_zona_parkir/{$activeLocId}") ?? [];
            $slots = $this->firebase->get("master_slot_parkir/{$activeLocId}") ?? [];
        } elseif ($tab === 'kendaraan') {
            $vehBoot = $this->firebase->getMany(['master_kendaraan', 'master_user_kendaraan']);
            $rawVeh = $vehBoot['master_kendaraan'] ?? [];
            $relAll = $vehBoot['master_user_kendaraan'] ?? [];
            $cleanFilter = $searchPlate !== '' ? FirebaseService::normalizePlate($searchPlate) : '';

            $linksByPlate = [];
            foreach ($relAll as $r) {
                if (is_array($r) && !empty($r['status_aktif'])) {
                    $p = $r['plat_nomor_clean'] ?? '';
                    $uInfo = $users[$r['id_user'] ?? ''] ?? [];
                    $linksByPlate[$p][] = [
                        'id_user' => $r['id_user'] ?? '',
                        'nama' => $uInfo['nama_lengkap'] ?? ($r['id_user'] ?? '-'),
                        'peran' => $r['peran_akses'] ?? 'family',
                    ];
                }
            }

            foreach ($rawVeh as $platKey => $v) {
                if (!is_array($v)) continue;
                $clean = $v['plat_nomor_clean'] ?? $platKey;
                if ($cleanFilter !== '' && !str_contains($clean, $cleanFilter)) continue;
                $ownerId = $v['id_owner_utama'] ?? '';
                $ownerInfo = $ownerId !== '' ? ($users[$ownerId] ?? []) : [];
                $linked = $linksByPlate[$clean] ?? [];
                $vehicles[] = array_merge($v, [
                    'plat_nomor_clean' => $clean,
                    'plat_formatted' => FirebaseService::formatPlate($clean),
                    'owner_nama' => $ownerInfo['nama_lengkap'] ?? ($ownerId !== '' ? $ownerId : 'Guest'),
                    'linked_count' => count($linked),
                    'linked_users' => $linked,
                ]);
            }
            usort($vehicles, fn($a, $b) => strcmp($a['plat_nomor_clean'], $b['plat_nomor_clean']));
        }

        return view('admin.master', [
            'user' => $this->currentUser(),
            'locations' => $locations,
            'locationStats' => $locationStats,
            'activeLocId' => $activeLocId,
            'tab' => $tab,
            'tariffs' => $tariffs,
            'areas' => $areas,
            'zones' => $zones,
            'slots' => $slots,
            'users' => $users,
            'vehicles' => $vehicles,
            'searchPlate' => $searchPlate,
        ]);
    }

    public function saveLokasi(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'id_lokasi' => 'nullable|string|max:24',
            'nama_lokasi' => 'required|string|max:120',
            'alamat' => 'required|string|max:250',
            'buffer_booking_menit' => 'required|integer|min:10|max:120',
        ]);
        $this->masterData->saveLokasi($validated, $this->currentUser());
        return back()->with('success', 'Location saved.');
    }

    public function toggleLokasi(Request $request, string $idLokasi): RedirectResponse
    {
        $status = $request->boolean('status_aktif');
        $this->masterData->toggleLokasiStatus($idLokasi, $status, $this->currentUser());
        return back()->with('success', 'Location status updated.');
    }

    public function saveTarif(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'id_lokasi' => 'required|string',
            'id_tarif' => 'nullable|string',
            'jenis_kendaraan' => 'required|in:mobil,motor',
            'tarif_per_jam' => 'required|integer|min:0',
            'tarif_booking_awal' => 'required|integer|min:0',
            'tarif_overstay_per_jam' => 'required|integer|min:0',
            'status_aktif' => 'nullable|boolean',
        ]);
        $res = $this->masterData->saveTarif($validated['id_lokasi'], $validated, $this->currentUser());
        if (!$res['success']) {
            return back()->with('error', $res['message']);
        }
        return back()->with('success', 'Parking rates updated.');
    }

    public function resetPlate(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'plat_nomor' => 'required|string|max:24',
            'id_lokasi' => 'nullable|string',
        ]);
        $res = $this->masterData->resetPlateOwnership($validated['plat_nomor'], $this->currentUser(), $validated['id_lokasi'] ?? 'GLOBAL');
        if (!$res['success']) {
            return back()->with('error', $res['message']);
        }
        return redirect()->route('admin.master', ['lokasi' => $validated['id_lokasi'] ?? 'LOC_BXC', 'tab' => 'kendaraan'])
            ->with('success', $res['message']);
    }

    public function saveVehicle(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'plat_nomor' => 'required|string|max:24',
            'jenis_kendaraan' => 'required|in:mobil,motor',
            'warna' => 'nullable|string|max:40',
            'id_owner_utama' => 'nullable|string|max:60',
            'id_lokasi' => 'nullable|string',
        ]);
        $res = $this->masterData->saveVehicleByAdmin($validated, $this->currentUser(), $validated['id_lokasi'] ?? 'GLOBAL');
        if (!$res['success']) {
            return back()->withInput()->with('error', $res['message']);
        }
        return redirect()->route('admin.master', ['lokasi' => $validated['id_lokasi'] ?? 'LOC_BXC', 'tab' => 'kendaraan'])
            ->with('success', $res['message']);
    }

    public function deleteVehicle(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'plat_nomor' => 'required|string|max:24',
            'id_lokasi' => 'nullable|string',
        ]);
        $res = $this->masterData->deleteVehicleByAdmin($validated['plat_nomor'], $this->currentUser(), $validated['id_lokasi'] ?? 'GLOBAL');
        if (!$res['success']) {
            return back()->with('error', $res['message']);
        }
        return redirect()->route('admin.master', ['lokasi' => $validated['id_lokasi'] ?? 'LOC_BXC', 'tab' => 'kendaraan'])
            ->with('success', $res['message']);
    }

    public function createArea(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'id_lokasi' => 'required|string',
            'nama_area' => 'required|string|max:80',
        ]);
        $this->masterData->createArea($validated['id_lokasi'], $validated['nama_area'], $this->currentUser());
        return redirect()->route('admin.master', ['lokasi' => $validated['id_lokasi'], 'tab' => 'area-slot'])
            ->with('success', 'Area added.');
    }

    public function updateArea(Request $request, string $idArea): RedirectResponse
    {
        $validated = $request->validate([
            'id_lokasi' => 'required|string',
            'nama_area' => 'required|string|max:80',
        ]);
        $res = $this->masterData->updateArea($validated['id_lokasi'], $idArea, $validated['nama_area'], $this->currentUser());
        if (!$res['success']) {
            return back()->with('error', $res['message']);
        }
        return redirect()->route('admin.master', ['lokasi' => $validated['id_lokasi'], 'tab' => 'area-slot'])
            ->with('success', 'Area updated.');
    }

    public function toggleArea(Request $request, string $idArea): RedirectResponse
    {
        $validated = $request->validate(['id_lokasi' => 'required|string']);
        $res = $this->masterData->toggleAreaStatus($validated['id_lokasi'], $idArea, $request->boolean('status_aktif'), $this->currentUser());
        if (!$res['success']) {
            return back()->with('error', $res['message']);
        }
        return redirect()->route('admin.master', ['lokasi' => $validated['id_lokasi'], 'tab' => 'area-slot'])
            ->with('success', 'Area status updated.');
    }

    public function createZona(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'id_lokasi' => 'required|string',
            'id_area' => 'required|string',
            'nama_zona' => 'required|string|max:100',
            'prioritas_jarak_lobby' => 'required|integer|min:1|max:20',
            'prefix_kode' => 'required|string|max:3',
            'jumlah_slot' => 'required|integer|min:1|max:12',
        ]);
        $res = $this->masterData->createZonaWithSlots(
            $validated['id_lokasi'],
            $validated['id_area'],
            $validated['nama_zona'],
            (int)$validated['prioritas_jarak_lobby'],
            $validated['prefix_kode'],
            (int)$validated['jumlah_slot'],
            $this->currentUser()
        );
        if (!$res['success']) {
            return back()->with('error', $res['message']);
        }
        return redirect()->route('admin.master', ['lokasi' => $validated['id_lokasi'], 'tab' => 'area-slot'])
            ->with('success', 'Zone and parking slots created.');
    }

    public function updateZona(Request $request, string $idZona): RedirectResponse
    {
        $validated = $request->validate([
            'id_lokasi' => 'required|string',
            'id_area' => 'required|string',
            'nama_zona' => 'required|string|max:100',
            'prioritas_jarak_lobby' => 'required|integer|min:1|max:20',
        ]);
        $res = $this->masterData->updateZona($validated['id_lokasi'], $idZona, $validated, $this->currentUser());
        if (!$res['success']) {
            return back()->with('error', $res['message']);
        }
        return redirect()->route('admin.master', ['lokasi' => $validated['id_lokasi'], 'tab' => 'area-slot'])
            ->with('success', 'Zone updated.');
    }

    public function toggleZona(Request $request, string $idZona): RedirectResponse
    {
        $validated = $request->validate(['id_lokasi' => 'required|string']);
        $res = $this->masterData->toggleZonaStatus($validated['id_lokasi'], $idZona, $request->boolean('status_aktif'), $this->currentUser());
        if (!$res['success']) {
            return back()->with('error', $res['message']);
        }
        return redirect()->route('admin.master', ['lokasi' => $validated['id_lokasi'], 'tab' => 'area-slot'])
            ->with('success', 'Zone status updated.');
    }

    public function saveUser(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'id_user' => 'nullable|string',
            'nama_lengkap' => 'required|string|max:120',
            'email' => 'required|email|max:120',
            'username' => 'required|string|max:50',
            'password' => 'nullable|string|min:6',
            'role' => 'required|in:admin,petugas,member',
            'assigned_id_lokasi' => 'nullable|string',
            'kartu_uid_nfc' => 'nullable|string|max:60',
            'status_aktif' => 'nullable|boolean',
        ]);
        $validated['status_aktif'] = $request->has('status_aktif') ? $request->boolean('status_aktif') : true;

        $res = $this->masterData->saveUser($validated, $this->currentUser());
        if (!$res['success']) {
            return back()->withInput()->with('error', $res['message']);
        }
        return redirect()->route('admin.master', ['tab' => 'user-nfc'])
            ->with('success', 'User saved.');
    }

    // ===================== D3. JADWAL SHIFT, TUTUP PAKSA & AUDIT SELISIH KAS =====================
    public function showShift(Request $request): View
    {
        $requestedLoc = trim((string)$request->query('lokasi', ''));
        $prefetchLoc = $requestedLoc !== '' ? $requestedLoc : 'LOC_AEON';

        $boot = $this->firebase->getMany([
            'master_lokasi',
            'master_user',
            "master_jadwal_shift/{$prefetchLoc}",
            "trx_shift_petugas/{$prefetchLoc}",
        ]);
        $locations = $boot['master_lokasi'] ?? [];
        $activeLocId = $requestedLoc !== '' ? $requestedLoc : (array_key_first($locations) ?: 'LOC_BXC');
        $tab = $request->query('tab', 'berjalan');

        if ($activeLocId !== $prefetchLoc) {
            $this->firebase->getMany([
                "master_jadwal_shift/{$activeLocId}",
                "trx_shift_petugas/{$activeLocId}",
            ]);
        }
        $users = $boot['master_user'] ?? [];
        $schedules = $this->firebase->get("master_jadwal_shift/{$activeLocId}") ?? [];
        $shifts = $this->firebase->get("trx_shift_petugas/{$activeLocId}") ?? [];

        $petugasList = array_filter($users, fn($u) => is_array($u) && ($u['role'] ?? '') === 'petugas' && ($u['assigned_id_lokasi'] ?? '') === $activeLocId && !empty($u['status_aktif']));

        $activeShifts = [];
        $historyShifts = [];
        foreach ($shifts as $sid => $s) {
            if (!is_array($s)) continue;
            $u = $users[$s['id_petugas'] ?? ''] ?? [];
            $item = array_merge($s, [
                'id_shift' => $s['id_shift'] ?? $sid,
                'nama_petugas' => $u['nama_lengkap'] ?? ($s['id_petugas'] ?? '-'),
                'jam_buka_short' => !empty($s['waktu_buka']) ? Carbon::parse($s['waktu_buka'], 'Asia/Jakarta')->format('H:i') : '-',
                'is_emergency' => ($s['metode_absen_buka'] ?? '') === 'password_darurat',
                'is_flagged' => ($s['status_shift'] ?? '') === 'flag_selisih'
                    || (($s['selisih_kas'] ?? 0) !== null && (int)($s['selisih_kas'] ?? 0) !== 0)
                    || ($s['metode_absen_buka'] ?? '') === 'password_darurat'
                    || ($s['metode_absen_tutup'] ?? '') === 'tutup_paksa',
            ]);
            if (($s['status_shift'] ?? '') === 'aktif') {
                $activeShifts[] = $item;
            } else {
                $historyShifts[] = $item;
            }
        }
        usort($historyShifts, fn($a, $b) => strcmp((string)($b['waktu_tutup'] ?? ''), (string)($a['waktu_tutup'] ?? '')));

        return view('admin.shift', [
            'user' => $this->currentUser(),
            'locations' => $locations,
            'activeLocId' => $activeLocId,
            'tab' => $tab,
            'petugasList' => $petugasList,
            'users' => $users,
            'schedules' => $schedules,
            'activeShifts' => $activeShifts,
            'historyShifts' => $historyShifts,
            'today' => Carbon::now('Asia/Jakarta')->toDateString(),
        ]);
    }

    public function saveJadwal(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'id_lokasi' => 'required|string',
            'id_petugas' => 'required|string',
            'nama_shift' => 'required|in:Shift 1 Pagi,Shift 2 Siang',
            'jam_mulai' => 'required|string',
            'jam_selesai' => 'required|string',
            'tanggal_tugas' => 'required|date',
        ]);
        $res = $this->masterData->saveJadwalShift($validated['id_lokasi'], $validated, $this->currentUser());
        if (empty($res['success'])) {
            return back()->with('error', $res['message'] ?? 'Failed to save shift schedule.');
        }
        return redirect()->route('admin.shift', ['lokasi' => $validated['id_lokasi']])
            ->with('success', 'Shift schedule added.');
    }

    public function forceCloseShift(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'id_lokasi' => 'required|string',
            'id_shift' => 'required|string',
            'alasan' => 'required|string|min:5|max:250',
            'uang_fisik_setor' => 'nullable|numeric|min:0',
        ]);
        $res = $this->shiftService->forceCloseShift(
            $validated['id_lokasi'],
            $validated['id_shift'],
            $this->currentUser(),
            $validated['alasan'],
            $request->filled('uang_fisik_setor') ? (int)$validated['uang_fisik_setor'] : null
        );
        if (!$res['success']) {
            return back()->with('error', $res['message']);
        }
        return redirect()->route('admin.shift', ['lokasi' => $validated['id_lokasi']])
            ->with('success', $res['message']);
    }

    // ===================== D5. RIWAYAT TRANSAKSI PARKIR & KEUANGAN (TERPISAH DARI LOG AKTIVITAS) =====================
    public function showTransactions(Request $request): View
    {
        $filters = [
            'lokasi' => $request->query('lokasi', 'ALL'),
            'tanggal_mulai' => trim((string)$request->query('tanggal_mulai', '')),
            'tanggal_selesai' => trim((string)$request->query('tanggal_selesai', '')),
            'status_parkir' => $request->query('status', 'ALL'),
            'metode_bayar' => $request->query('metode', 'ALL'),
            'q' => trim((string)$request->query('q', '')),
            'limit' => 120,
        ];

        $result = $this->transactionHistory->query($filters);

        return view('admin.transactions', [
            'user' => $this->currentUser(),
            'locations' => $result['locations'],
            'transactions' => $result['items'],
            'totalMatched' => $result['total_matched'],
            'summary' => $result['summary'],
            'filters' => $filters,
        ]);
    }

    // ===================== D4. LOG AKTIVITAS (READ-ONLY MURNI TANPA CSV) =====================
    public function showLogs(Request $request): View
    {
        $filterLokasi = $request->query('lokasi', 'ALL');
        $bootPaths = ['master_lokasi', 'master_user'];
        if ($filterLokasi !== 'ALL') {
            $bootPaths[] = "log_aktivitas/{$filterLokasi}";
        } else {
            $bootPaths[] = 'log_aktivitas/GLOBAL';
        }
        $boot = $this->firebase->getMany($bootPaths);
        $locations = $boot['master_lokasi'] ?? [];
        $users = $boot['master_user'] ?? [];

        $filterKategori = $request->query('kategori', 'ALL');
        $filterTanggal = trim((string)$request->query('tanggal', ''));
        $onlyAnomaly = $request->boolean('anomali');
        $search = strtolower(trim((string)$request->query('q', '')));

        $allLogs = [];
        $anomalyAksi = ['DISCREPANCY_ALERT', 'FORCE_CLOSE_SHIFT', 'OPEN_SHIFT_EMERGENCY'];

        $targetLocs = $filterLokasi !== 'ALL'
            ? [$filterLokasi]
            : array_merge(array_keys($locations), ['GLOBAL']);

        $this->firebase->getMany(array_map(fn($k) => "log_aktivitas/{$k}", $targetLocs));

        foreach ($targetLocs as $locKey) {
            $locLogs = $this->firebase->get("log_aktivitas/{$locKey}") ?? [];
            foreach ($locLogs as $logId => $log) {
                if (!is_array($log)) continue;
                $aksi = strtoupper($log['jenis_aksi'] ?? 'INFO');
                $isAnomaly = in_array($aksi, $anomalyAksi, true);

                if ($onlyAnomaly && !$isAnomaly) continue;
                if ($filterKategori !== 'ALL' && $aksi !== $filterKategori) continue;
                if ($filterTanggal !== '' && substr((string)($log['created_at'] ?? ''), 0, 10) !== $filterTanggal) continue;

                $payload = json_decode((string)($log['detail_payload'] ?? '{}'), true) ?: [];
                $pesan = $payload['pesan'] ?? ($log['detail_payload'] ?? '-');
                $uInfo = $users[$log['id_user'] ?? ''] ?? [];
                $aktorNama = ($log['id_user'] ?? '') === 'SYSTEM'
                    ? 'ParkSpot System'
                    : ($uInfo['nama_lengkap'] ?? ($log['id_user'] ?? 'Guest'));
                $aktorRole = $uInfo['role'] ?? (($log['id_user'] ?? '') === 'SYSTEM' ? 'system' : '');

                if ($search !== '') {
                    $haystack = strtolower("{$aktorNama} {$aksi} {$pesan} {$locKey}");
                    if (!str_contains($haystack, $search)) continue;
                }

                $allLogs[] = [
                    'id_log' => $log['id_log'] ?? $logId,
                    'created_at' => $log['created_at'] ?? '',
                    'waktu_short' => !empty($log['created_at'])
                        ? Carbon::parse($log['created_at'], 'Asia/Jakarta')->format('d/m H:i:s')
                        : '-',
                    'aktor_nama' => $aktorNama,
                    'aktor_role' => $aktorRole,
                    'nama_lokasi' => $locations[$locKey]['nama_lokasi'] ?? ($locKey === 'GLOBAL' ? 'Global System' : $locKey),
                    'jenis_aksi' => $aksi,
                    'pesan' => $pesan,
                    'is_anomaly' => $isAnomaly,
                ];
            }
        }

        usort($allLogs, fn($a, $b) => strcmp($b['created_at'], $a['created_at']));
        $anomalyCount = count(array_filter($allLogs, fn($l) => $l['is_anomaly']));

        return view('admin.logs', [
            'user' => $this->currentUser(),
            'locations' => $locations,
            'logs' => array_slice($allLogs, 0, 80),
            'anomalyCount' => $anomalyCount,
            'filterLokasi' => $filterLokasi,
            'filterKategori' => $filterKategori,
            'filterTanggal' => $filterTanggal,
            'onlyAnomaly' => $onlyAnomaly,
            'search' => $search,
        ]);
    }
}
