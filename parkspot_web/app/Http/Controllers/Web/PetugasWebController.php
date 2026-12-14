<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Services\FirebaseService;
use App\Services\MidtransService;
use App\Services\ParkingService;
use App\Services\ReceiptService;
use App\Services\ShiftService;
use App\Services\TransactionHistoryService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class PetugasWebController extends Controller
{
    public function __construct(
        protected FirebaseService $firebase,
        protected ShiftService $shiftService,
        protected ParkingService $parkingService,
        protected ReceiptService $receiptService,
        protected MidtransService $midtrans,
        protected TransactionHistoryService $transactionHistory
    ) {}

    protected function currentUser(): array
    {
        return session('parkspot_user', []);
    }

    protected function prefetchPosLocation(string $lokasiId): void
    {
        if ($lokasiId === '') return;
        $this->firebase->getMany([
            "trx_shift_petugas/{$lokasiId}",
            "trx_parkir/{$lokasiId}",
            "master_slot_parkir/{$lokasiId}",
            "master_lokasi/{$lokasiId}",
            "master_jadwal_shift/{$lokasiId}",
            "master_area_parkir/{$lokasiId}",
            "master_zona_parkir/{$lokasiId}",
            "master_tarif/{$lokasiId}",
        ]);
    }

    protected function ensureActiveShift(): ?array
    {
        $user = $this->currentUser();
        $lokasi = $user['assigned_id_lokasi'] ?? '';
        if ($lokasi === '') return null;

        $shift = $this->shiftService->getActiveShiftForPetugas($lokasi, $user['id_user']);
        if ($shift) {
            session(['pos_active_shift_id' => $shift['id_shift']]);
        } else {
            session()->forget('pos_active_shift_id');
        }
        return $shift;
    }

    // ===================== A1. BUKA SHIFT KASIR =====================
    public function showOpenShift(): View|RedirectResponse
    {
        $user = $this->currentUser();
        $lokasiId = $user['assigned_id_lokasi'] ?? '';
        if ($lokasiId !== '') {
            $this->firebase->getMany([
                "trx_shift_petugas/{$lokasiId}",
                "master_lokasi/{$lokasiId}",
                "master_jadwal_shift/{$lokasiId}",
            ]);
        }
        if ($active = $this->ensureActiveShift()) {
            return redirect()->route('pos.gate_in');
        }

        $lokasi = $lokasiId ? ($this->firebase->get("master_lokasi/{$lokasiId}") ?? []) : [];
        $jadwal = $lokasiId ? $this->shiftService->getTodayScheduleForPetugas($lokasiId, $user['id_user']) : null;

        return view('pos.open-shift', [
            'user' => $user,
            'lokasi' => $lokasi,
            'jadwal' => $jadwal,
            'todayLabel' => Carbon::now('Asia/Jakarta')->translatedFormat('l, d M Y'),
        ]);
    }

    public function shiftStatus(): \Illuminate\Http\JsonResponse
    {
        $active = $this->ensureActiveShift();
        return response()->json([
            'active' => $active !== null,
            'shift_id' => $active['id_shift'] ?? null,
            'redirect' => $active ? route('pos.gate_in') : null,
        ]);
    }

    public function openShift(Request $request): RedirectResponse
    {
        $user = $this->currentUser();
        $lokasiId = $user['assigned_id_lokasi'] ?? '';

        $validated = $request->validate([
            'metode_absen' => 'required|in:nfc,password_darurat',
            'nfc_uid' => 'nullable|string',
            'password' => 'nullable|string',
            'alasan_darurat' => 'nullable|string|max:200',
            'is_pos_device' => 'nullable|boolean',
        ]);

        $res = $this->shiftService->openShift(
            $user['id_user'],
            $lokasiId,
            $validated['metode_absen'],
            $validated['nfc_uid'] ?? null,
            $validated['password'] ?? null,
            $validated['alasan_darurat'] ?? null,
            $request->boolean('is_pos_device', true)
        );

        if (!$res['success']) {
            return back()->withInput()->with('error', $res['message']);
        }

        session(['pos_active_shift_id' => $res['shift']['id_shift']]);
        return redirect()->route('pos.gate_in')->with('success', $res['message']);
    }

    // ===================== A2a. GERBANG MASUK =====================
    public function showGateIn(Request $request): View|RedirectResponse
    {
        $user = $this->currentUser();
        $this->prefetchPosLocation($user['assigned_id_lokasi'] ?? '');
        $shift = $this->ensureActiveShift();
        if (!$shift) {
            return redirect()->route('pos.shift')->with('error', 'Please open your shift before operating the gate.');
        }

        $lokasiId = $user['assigned_id_lokasi'];
        $this->parkingService->syncLocationState($lokasiId);

        $lokasi = $this->firebase->get("master_lokasi/{$lokasiId}") ?? [];
        $jadwal = !empty($shift['id_jadwal'])
            ? ($this->firebase->get("master_jadwal_shift/{$lokasiId}/{$shift['id_jadwal']}") ?? [])
            : [];
        $zones = $this->firebase->get("master_zona_parkir/{$lokasiId}") ?? [];
        $slots = $this->firebase->get("master_slot_parkir/{$lokasiId}") ?? [];
        $areas = $this->firebase->get("master_area_parkir/{$lokasiId}") ?? [];
        $trxAll = $this->firebase->get("trx_parkir/{$lokasiId}") ?? [];

        // Daftar kendaraan masuk pada shift ini
        $recentEntries = [];
        foreach ($trxAll as $id => $t) {
            if (!is_array($t) || empty($t['waktu_masuk'])) continue;
            if (($t['id_shift_masuk'] ?? '') !== $shift['id_shift'] && ($t['status_parkir'] ?? '') !== 'parkir') continue;
            $slotInfo = $slots[$t['id_slot'] ?? ''] ?? [];
            $zonaInfo = $zones[$slotInfo['id_zona'] ?? ''] ?? [];
            $areaInfo = $areas[$zonaInfo['id_area'] ?? ''] ?? [];
            $recentEntries[] = array_merge($t, [
                'id_parkir' => $t['id_parkir'] ?? $id,
                'plat_formatted' => FirebaseService::formatPlate($t['plat_nomor_clean'] ?? ''),
                'nama_zona' => $zonaInfo['nama_zona'] ?? ($slotInfo['id_zona'] ?? '-'),
                'nama_area' => $areaInfo['nama_area'] ?? 'Lantai B1',
                'jam_masuk_short' => Carbon::parse($t['waktu_masuk'], 'Asia/Jakarta')->format('H:i'),
            ]);
        }
        usort($recentEntries, fn($a, $b) => strcmp((string)$b['waktu_masuk'], (string)$a['waktu_masuk']));
        $recentEntries = array_slice($recentEntries, 0, 8);

        // Transaksi terpilih untuk pratinjau karcis 58mm
        $selectedId = $request->query('preview') ?? session('last_entry_id') ?? ($recentEntries[0]['id_parkir'] ?? null);
        $selectedTrx = ($selectedId && isset($trxAll[$selectedId])) ? $trxAll[$selectedId] : null;
        $receipt = $selectedTrx
            ? $this->receiptService->buildReceiptData('entry', $lokasiId, $selectedTrx, $user['nama_lengkap'])
            : null;
        $tarifMobil = $this->parkingService->getTariff($lokasiId, 'mobil');
        $capacity = $this->parkingService->getLocationCapacitySummary($lokasiId);

        return view('pos.gate-in', [
            'user' => $user,
            'lokasi' => $lokasi,
            'shift' => $shift,
            'jadwal' => $jadwal,
            'recentEntries' => $recentEntries,
            'selectedTrx' => $selectedTrx,
            'receipt' => $receipt,
            'tarifMobil' => $tarifMobil,
            'capacity' => $capacity,
        ]);
    }

    public function processGateIn(Request $request): RedirectResponse
    {
        $shift = $this->ensureActiveShift();
        if (!$shift) {
            return redirect()->route('pos.shift')->with('error', 'No active shift found.');
        }

        $validated = $request->validate([
            'plat_or_qr' => 'required|string|max:64',
            'jenis_kendaraan' => 'required|in:mobil,motor',
        ], [
            'plat_or_qr.required' => 'Enter a license plate or scan a booking QR.',
        ]);

        $user = $this->currentUser();
        $res = $this->parkingService->processGateIn(
            $user['assigned_id_lokasi'],
            $validated['plat_or_qr'],
            $validated['jenis_kendaraan'],
            $user,
            $shift['id_shift']
        );

        if (!$res['success']) {
            return back()->withInput()->with('error', $res['message']);
        }

        session(['last_entry_id' => $res['data']['id_parkir']]);
        return redirect()->route('pos.gate_in', ['preview' => $res['data']['id_parkir']])
            ->with('success', $res['message']);
    }

    // ===================== A2b. GERBANG KELUAR =====================
    public function showGateOut(Request $request): View|RedirectResponse
    {
        $user = $this->currentUser();
        $this->prefetchPosLocation($user['assigned_id_lokasi'] ?? '');
        $shift = $this->ensureActiveShift();
        if (!$shift) {
            return redirect()->route('pos.shift')->with('error', 'Please open your shift first.');
        }

        $lokasiId = $user['assigned_id_lokasi'];
        $lokasi = $this->firebase->get("master_lokasi/{$lokasiId}") ?? [];
        $jadwal = !empty($shift['id_jadwal'])
            ? ($this->firebase->get("master_jadwal_shift/{$lokasiId}/{$shift['id_jadwal']}") ?? [])
            : [];
        $slots = $this->firebase->get("master_slot_parkir/{$lokasiId}") ?? [];
        $zones = $this->firebase->get("master_zona_parkir/{$lokasiId}") ?? [];
        $trxAll = $this->firebase->get("trx_parkir/{$lokasiId}") ?? [];

        // Daftar kendaraan keluar pada shift ini (TANPA kolom Nominal demi Blind Cash Closing!)
        $recentExits = [];
        foreach ($trxAll as $id => $t) {
            if (!is_array($t) || ($t['status_parkir'] ?? '') !== 'selesai') continue;
            if (($t['id_shift_keluar'] ?? '') !== $shift['id_shift']) continue;
            $slotInfo = $slots[$t['id_slot'] ?? ''] ?? [];
            $zonaInfo = $zones[$slotInfo['id_zona'] ?? ''] ?? [];
            $recentExits[] = array_merge($t, [
                'id_parkir' => $t['id_parkir'] ?? $id,
                'plat_formatted' => FirebaseService::formatPlate($t['plat_nomor_clean'] ?? ''),
                'nama_zona' => $zonaInfo['nama_zona'] ?? '-',
                'jam_keluar_short' => !empty($t['waktu_keluar'])
                    ? Carbon::parse($t['waktu_keluar'], 'Asia/Jakarta')->format('H:i')
                    : '-',
            ]);
        }
        usort($recentExits, fn($a, $b) => strcmp((string)($b['waktu_keluar'] ?? ''), (string)($a['waktu_keluar'] ?? '')));
        $recentExits = array_slice($recentExits, 0, 8);

        // Lookup kendaraan aktif untuk diproses keluar
        $lookupQuery = trim((string)$request->query('q', ''));
        $activeLookup = null;
        $lookupBill = null;
        if ($lookupQuery !== '') {
            $found = $this->parkingService->findActiveParking($lokasiId, $lookupQuery);
            if ($found && ($found['status_parkir'] ?? '') === 'parkir') {
                // Sinkronkan status Midtrans QRIS secara otomatis jika tamu/member baru saja bayar sebelum tiba di gerbang
                if (!empty($found['last_qris_order_id'])) {
                    $sync = $this->parkingService->syncPendingQrisIfPaid($lokasiId, $found['id_parkir'], $this->midtrans);
                    if (!empty($sync['trx'])) {
                        $found = $sync['trx'];
                    }
                }
                $slotInfo = $slots[$found['id_slot'] ?? ''] ?? [];
                $zonaInfo = $zones[$slotInfo['id_zona'] ?? ''] ?? [];
                $activeLookup = array_merge($found, [
                    'plat_formatted' => FirebaseService::formatPlate($found['plat_nomor_clean'] ?? ''),
                    'nama_zona' => $zonaInfo['nama_zona'] ?? '-',
                ]);
                $lookupBill = $this->parkingService->calculateBill($lokasiId, $found);
            }
        }

        // Pratinjau struk keluar terakhir
        $previewExitId = $request->query('preview') ?? session('last_exit_id') ?? ($recentExits[0]['id_parkir'] ?? null);
        $previewExitTrx = ($previewExitId && isset($trxAll[$previewExitId]) && ($trxAll[$previewExitId]['status_parkir'] ?? '') === 'selesai')
            ? $trxAll[$previewExitId]
            : null;
        $exitReceipt = $previewExitTrx
            ? $this->receiptService->buildReceiptData('exit', $lokasiId, $previewExitTrx, $user['nama_lengkap'])
            : null;

        return view('pos.gate-out', [
            'user' => $user,
            'lokasi' => $lokasi,
            'shift' => $shift,
            'jadwal' => $jadwal,
            'lookupQuery' => $lookupQuery,
            'activeLookup' => $activeLookup,
            'lookupBill' => $lookupBill,
            'recentExits' => $recentExits,
            'exitReceipt' => $exitReceipt,
        ]);
    }

    public function processGateOut(Request $request): RedirectResponse
    {
        $shift = $this->ensureActiveShift();
        if (!$shift) {
            return redirect()->route('pos.shift')->with('error', 'No active shift found.');
        }

        $validated = $request->validate([
            'query' => 'required|string|max:80',
            'metode_bayar' => 'required|in:tunai,qris',
            'uang_diterima' => 'nullable|numeric|min:0',
        ]);

        $user = $this->currentUser();
        $lokasiId = $user['assigned_id_lokasi'];
        $uangDiterima = $request->filled('uang_diterima') ? (int)$validated['uang_diterima'] : null;

        // Untuk pembayaran tunai di pos kasir, pastikan uang tunai diterima telah diinput & mencukupi tagihan
        if ($validated['metode_bayar'] === 'tunai') {
            $found = $this->parkingService->findActiveParking($lokasiId, $validated['query']);
            if ($found && ($found['status_parkir'] ?? '') === 'parkir') {
                $bill = $this->parkingService->calculateBill($lokasiId, $found);
                if ($bill['sisa_tagihan'] > 0 && $uangDiterima === null) {
                    return back()->withInput()->with('error', 'Enter the cash amount received before confirming check-out. Slot remains occupied until payment is settled.');
                }
            }
        }

        $res = $this->parkingService->processGateOut(
            $lokasiId,
            $validated['query'],
            $validated['metode_bayar'],
            $user,
            $shift['id_shift'],
            $uangDiterima
        );

        if (!$res['success']) {
            return back()->with('error', $res['message']);
        }

        session(['last_exit_id' => $res['data']['id_parkir']]);
        return redirect()->route('pos.gate_out', ['preview' => $res['data']['id_parkir']])
            ->with('success', $res['message']);
    }

    // ===================== A2c. RIWAYAT TRANSAKSI SHIFT (TERPISAH DARI GATE IN / GATE OUT) =====================
    public function showHistory(Request $request): View|RedirectResponse
    {
        $user = $this->currentUser();
        $this->prefetchPosLocation($user['assigned_id_lokasi'] ?? '');
        $shift = $this->ensureActiveShift();
        if (!$shift) {
            return redirect()->route('pos.shift')->with('error', 'Please open your shift first.');
        }

        $lokasiId = $user['assigned_id_lokasi'];
        $lokasi = $this->firebase->get("master_lokasi/{$lokasiId}") ?? [];
        $jadwal = !empty($shift['id_jadwal'])
            ? ($this->firebase->get("master_jadwal_shift/{$lokasiId}/{$shift['id_jadwal']}") ?? [])
            : [];

        $direction = in_array($request->query('tab'), ['all', 'entries', 'exits'], true)
            ? (string)$request->query('tab')
            : 'all';
        $search = trim((string)$request->query('q', ''));

        $result = $this->transactionHistory->query([
            'lokasi' => $lokasiId,
            'shift_id' => $shift['id_shift'],
            'direction' => $direction,
            'q' => $search,
            'limit' => 100,
        ]);

        return view('pos.history', [
            'user' => $user,
            'lokasi' => $lokasi,
            'shift' => $shift,
            'jadwal' => $jadwal,
            'direction' => $direction,
            'search' => $search,
            'transactions' => $result['items'],
            'totalMatched' => $result['total_matched'],
        ]);
    }

    // ===================== A3. TUTUP SHIFT (BLIND CASH CLOSING) =====================
    public function showCloseShift(): View|RedirectResponse
    {
        $user = $this->currentUser();
        $lokasiId = $user['assigned_id_lokasi'] ?? '';
        if ($lokasiId !== '') {
            $this->firebase->getMany([
                "trx_shift_petugas/{$lokasiId}",
                "master_lokasi/{$lokasiId}",
                "master_jadwal_shift/{$lokasiId}",
            ]);
        }
        $shift = $this->ensureActiveShift();
        if (!$shift) {
            return redirect()->route('pos.shift');
        }

        $lokasi = $this->firebase->get("master_lokasi/{$lokasiId}") ?? [];
        $jadwal = !empty($shift['id_jadwal'])
            ? ($this->firebase->get("master_jadwal_shift/{$lokasiId}/{$shift['id_jadwal']}") ?? [])
            : [];

        return view('pos.close-shift', [
            'user' => $user,
            'lokasi' => $lokasi,
            'shift' => $shift,
            'jadwal' => $jadwal,
        ]);
    }

    public function closeShift(Request $request): RedirectResponse
    {
        $shift = $this->ensureActiveShift();
        if (!$shift) {
            return redirect()->route('pos.shift');
        }

        $validated = $request->validate([
            'uang_fisik_setor' => 'required|numeric|min:0',
            'catatan_berita_acara' => 'nullable|string|max:300',
            'metode_absen_tutup' => 'required|in:nfc,password_darurat',
            'nfc_uid' => 'nullable|string',
            'password' => 'nullable|string',
        ]);

        $user = $this->currentUser();
        $res = $this->shiftService->closeShift(
            $user['assigned_id_lokasi'],
            $shift['id_shift'],
            $user['id_user'],
            (int)$validated['uang_fisik_setor'],
            $validated['metode_absen_tutup'],
            $validated['nfc_uid'] ?? null,
            $validated['password'] ?? null,
            $validated['catatan_berita_acara'] ?? ''
        );

        if (!$res['success']) {
            return back()->withInput()->with('error', $res['message']);
        }

        session()->forget('pos_active_shift_id');
        return redirect()->route('pos.shift')->with('success', $res['message']);
    }

    // ===================== A4. DENAH SLOT PARKIR (GRID 2x6 — 3 WARNA) =====================
    public function showDenah(Request $request): View|RedirectResponse
    {
        $user = $this->currentUser();
        $this->prefetchPosLocation($user['assigned_id_lokasi'] ?? '');
        $shift = $this->ensureActiveShift();
        if (!$shift) {
            return redirect()->route('pos.shift');
        }

        $lokasiId = $user['assigned_id_lokasi'];
        $this->parkingService->syncLocationState($lokasiId);

        $lokasi = $this->firebase->get("master_lokasi/{$lokasiId}") ?? [];
        $jadwal = !empty($shift['id_jadwal'])
            ? ($this->firebase->get("master_jadwal_shift/{$lokasiId}/{$shift['id_jadwal']}") ?? [])
            : [];
        $areas = $this->firebase->get("master_area_parkir/{$lokasiId}") ?? [];
        $zones = $this->firebase->get("master_zona_parkir/{$lokasiId}") ?? [];
        $slots = $this->firebase->get("master_slot_parkir/{$lokasiId}") ?? [];
        $trxAll = $this->firebase->get("trx_parkir/{$lokasiId}") ?? [];

        $activeZonaId = $request->query('zona') ?: array_key_first($zones);
        $zoneSlots = [];
        $counts = ['hijau' => 0, 'oranye' => 0, 'merah' => 0, 'overstay' => 0];

        // Index transaksi aktif per slot untuk deteksi overstay & relokasi
        $trxBySlot = [];
        foreach ($trxAll as $t) {
            if (is_array($t) && in_array($t['status_parkir'] ?? '', ['parkir', 'booked'], true)) {
                $trxBySlot[$t['id_slot'] ?? ''] = $t;
            }
        }

        foreach ($slots as $sid => $s) {
            if (!is_array($s) || ($s['id_zona'] ?? '') !== $activeZonaId || empty($s['status_aktif'])) continue;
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

            if (isset($counts[$status])) $counts[$status]++;
            if ($isOverstay) $counts['overstay']++;

            $zoneSlots[] = array_merge($s, [
                'id_slot' => $sid,
                'plat_formatted' => !empty($s['plat_nomor_terisi']) ? FirebaseService::formatPlate($s['plat_nomor_terisi']) : '',
                'is_overstay' => $isOverstay,
                'overstay_minutes' => $overstayMinutes,
                'relocated_from' => $trx['relocated_from'] ?? '',
                'waktu_booking_mulai' => $trx['waktu_booking_mulai'] ?? '',
                'waktu_masuk_short' => ($trx && !empty($trx['waktu_masuk']))
                    ? Carbon::parse($trx['waktu_masuk'], 'Asia/Jakarta')->format('H:i')
                    : '',
                'waktu_booking_short' => ($trx && !empty($trx['waktu_booking_mulai']))
                    ? Carbon::parse($trx['waktu_booking_mulai'], 'Asia/Jakarta')->format('H:i')
                    : '',
                'tipe_pengunjung' => ($trx && !empty($trx['id_user'])) ? 'Member' : 'Tamu',
            ]);
        }

        usort($zoneSlots, fn($a, $b) => ($a['posisi_grid'] ?? 99) <=> ($b['posisi_grid'] ?? 99));

        return view('pos.denah', [
            'user' => $user,
            'lokasi' => $lokasi,
            'shift' => $shift,
            'jadwal' => $jadwal,
            'areas' => $areas,
            'zones' => $zones,
            'activeZonaId' => $activeZonaId,
            'topRow' => array_slice($zoneSlots, 0, 6),
            'bottomRow' => array_slice($zoneSlots, 6, 6),
            'counts' => $counts,
        ]);
    }

    // ===================== DUAL-ACTION STRUK 58MM (DIRECT PRINT & DOMPDF) =====================
    public function printReceipt(Request $request, string $type, string $idLokasi, string $idParkir): View
    {
        $user = $this->currentUser();
        $trx = $this->firebase->get("trx_parkir/{$idLokasi}/{$idParkir}");
        abort_unless(is_array($trx), 404, 'Transaction not found.');

        if ($request->boolean('reprint')) {
            $trx = $this->parkingService->incrementReprint($idLokasi, $idParkir, $user['id_user'] ?? null) ?? $trx;
        }

        $receipt = $this->receiptService->buildReceiptData($type, $idLokasi, $trx, $user['nama_lengkap'] ?? 'Gate Staff');
        return view('receipts.thermal-58mm-print', ['r' => $receipt]);
    }

    public function downloadReceiptPdf(Request $request, string $type, string $idLokasi, string $idParkir): Response
    {
        $user = $this->currentUser();
        $trx = $this->firebase->get("trx_parkir/{$idLokasi}/{$idParkir}");
        abort_unless(is_array($trx), 404, 'Transaction not found.');

        // Untuk akses tamu (tanpa login), wajib cocok guest_token (Anti-IDOR)
        if (empty($user['id_user'])) {
            $token = (string)$request->query('t', '');
            abort_unless($token !== '' && hash_equals((string)($trx['guest_token'] ?? ''), $token), 403, 'Invalid ticket token.');
        } elseif ($request->boolean('reprint')) {
            $trx = $this->parkingService->incrementReprint($idLokasi, $idParkir, $user['id_user']) ?? $trx;
        }

        $receipt = $this->receiptService->buildReceiptData($type, $idLokasi, $trx, $user['nama_lengkap'] ?? 'Gate Staff');
        $pdf = $this->receiptService->generatePdf58mm($receipt);
        $prefix = $type === 'entry' ? 'Ticket' : 'Receipt';

        return $pdf->download("ParkSpot_{$prefix}_{$idParkir}.pdf");
    }
}
