<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Services\ExportService;
use App\Services\FirebaseService;
use App\Services\MasterDataService;
use App\Services\ShiftService;
use App\Services\TransactionHistoryService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class OwnerWebController extends Controller
{
    public function __construct(
        protected FirebaseService $firebase,
        protected ExportService $exportService,
        protected ShiftService $shiftService,
        protected MasterDataService $masterData,
        protected TransactionHistoryService $transactionHistory
    ) {}

    protected function currentUser(): array
    {
        return session('parkspot_user', []);
    }

    // ===================== E1. REKAP PENDAPATAN MULTI-MALL & AUDIT SHIFT =====================
    public function showRekap(Request $request): View
    {
        $filterLokasi = $request->query('lokasi', 'ALL');
        $tanggalMulai = $request->query('tanggal_mulai') ?: $request->query('tanggal', '');
        $tanggalSelesai = $request->query('tanggal_selesai') ?: $request->query('tanggal', '');

        $report = $this->exportService->buildOwnerReport(
            $filterLokasi,
            $tanggalMulai ?: null,
            $tanggalSelesai ?: null
        );

        return view('owner.rekap', [
            'user' => $this->currentUser(),
            'report' => $report,
        ]);
    }

    public function exportPdf(Request $request): Response
    {
        $tanggalMulai = $request->query('tanggal_mulai') ?: $request->query('tanggal', '');
        $tanggalSelesai = $request->query('tanggal_selesai') ?: $request->query('tanggal', '');
        $report = $this->exportService->buildOwnerReport(
            $request->query('lokasi', 'ALL'),
            $tanggalMulai ?: null,
            $tanggalSelesai ?: null
        );
        $pdf = $this->exportService->exportOwnerPdf($report);
        return $pdf->download('ParkSpot_Owner_Report_' . Carbon::now('Asia/Jakarta')->format('Ymd_His') . '.pdf');
    }

    public function exportExcel(Request $request): BinaryFileResponse
    {
        $tanggalMulai = $request->query('tanggal_mulai') ?: $request->query('tanggal', '');
        $tanggalSelesai = $request->query('tanggal_selesai') ?: $request->query('tanggal', '');
        $report = $this->exportService->buildOwnerReport(
            $request->query('lokasi', 'ALL'),
            $tanggalMulai ?: null,
            $tanggalSelesai ?: null
        );
        $path = $this->exportService->exportOwnerExcelPath($report);
        return response()->download($path)->deleteFileAfterSend(true);
    }

    // ===================== E3. RIWAYAT TRANSAKSI KEUANGAN MULTI-MALL =====================
    public function showTransactions(Request $request): View
    {
        $filters = [
            'lokasi' => $request->query('lokasi', 'ALL'),
            'tanggal_mulai' => trim((string)$request->query('tanggal_mulai', '')),
            'tanggal_selesai' => trim((string)$request->query('tanggal_selesai', '')),
            'status_parkir' => $request->query('status', 'ALL'),
            'metode_bayar' => $request->query('metode', 'ALL'),
            'q' => trim((string)$request->query('q', '')),
            'limit' => 150,
        ];

        $result = $this->transactionHistory->query($filters);

        return view('owner.transactions', [
            'user' => $this->currentUser(),
            'locations' => $result['locations'],
            'transactions' => $result['items'],
            'totalMatched' => $result['total_matched'],
            'summary' => $result['summary'],
            'filters' => $filters,
        ]);
    }

    // ===================== E2. KELOLA JADWAL SHIFT & TUTUP PAKSA (OWNER) =====================
    public function showShift(Request $request): View
    {
        $boot = $this->firebase->getMany(['master_lokasi', 'master_user']);
        $locations = $boot['master_lokasi'] ?? [];
        $users = $boot['master_user'] ?? [];
        $filterLokasi = $request->query('lokasi', 'ALL');

        $targetLocs = ($filterLokasi !== 'ALL' && isset($locations[$filterLokasi]))
            ? [$filterLokasi => $locations[$filterLokasi]]
            : $locations;

        $batchPaths = [];
        foreach (array_keys($targetLocs) as $locId) {
            $batchPaths[] = "trx_shift_petugas/{$locId}";
            $batchPaths[] = "master_jadwal_shift/{$locId}";
        }
        $this->firebase->getMany($batchPaths);

        $activeShifts = [];
        $schedules = [];
        foreach ($targetLocs as $locId => $loc) {
            if (!is_array($loc)) continue;
            $sList = $this->firebase->get("trx_shift_petugas/{$locId}") ?? [];
            foreach ($sList as $sid => $s) {
                if (!is_array($s) || ($s['status_shift'] ?? '') !== 'aktif') continue;
                $u = $users[$s['id_petugas'] ?? ''] ?? [];
                $activeShifts[] = array_merge($s, [
                    'id_shift' => $s['id_shift'] ?? $sid,
                    'id_lokasi' => $locId,
                    'nama_lokasi' => $loc['nama_lokasi'] ?? $locId,
                    'nama_petugas' => $u['nama_lengkap'] ?? ($s['id_petugas'] ?? '-'),
                    'jam_buka_short' => !empty($s['waktu_buka']) ? Carbon::parse($s['waktu_buka'], 'Asia/Jakarta')->format('H:i') : '-',
                    'is_emergency' => ($s['metode_absen_buka'] ?? '') === 'password_darurat',
                ]);
            }

            $jList = $this->firebase->get("master_jadwal_shift/{$locId}") ?? [];
            foreach ($jList as $jid => $j) {
                if (!is_array($j) || empty($j['status_aktif'])) continue;
                $u = $users[$j['id_petugas'] ?? ''] ?? [];
                $schedules[] = array_merge($j, [
                    'id_jadwal' => $j['id_jadwal'] ?? $jid,
                    'nama_lokasi' => $loc['nama_lokasi'] ?? $locId,
                    'nama_petugas' => $u['nama_lengkap'] ?? ($j['id_petugas'] ?? '-'),
                ]);
            }
        }

        $selectedShiftId = $request->query('pilih') ?: ($activeShifts[0]['id_shift'] ?? null);
        $selectedShift = collect($activeShifts)->firstWhere('id_shift', $selectedShiftId);
        $allPetugas = array_filter($users, fn($u) => is_array($u) && ($u['role'] ?? '') === 'petugas' && !empty($u['status_aktif']));

        return view('owner.shift', [
            'user' => $this->currentUser(),
            'locations' => $locations,
            'filterLokasi' => $filterLokasi,
            'activeShifts' => $activeShifts,
            'selectedShift' => $selectedShift,
            'schedules' => $schedules,
            'allPetugas' => $allPetugas,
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
        return redirect()->route('owner.shift')->with('success', 'Shift schedule saved.');
    }

    public function forceCloseShift(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'id_lokasi' => 'required|string',
            'id_shift' => 'required|string',
            'uang_fisik_setor' => 'required|numeric|min:0',
            'alasan' => 'required|string|min:5|max:250',
        ]);

        $res = $this->shiftService->forceCloseShift(
            $validated['id_lokasi'],
            $validated['id_shift'],
            $this->currentUser(),
            $validated['alasan'],
            (int)$validated['uang_fisik_setor']
        );

        if (!$res['success']) {
            return back()->with('error', $res['message']);
        }

        return redirect()->route('owner.shift')->with('success', $res['message']);
    }
}
