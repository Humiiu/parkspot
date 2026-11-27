<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\AuthService;
use App\Services\FirebaseService;
use App\Services\MasterDataService;
use App\Services\MidtransService;
use App\Services\ParkingService;
use App\Services\ShiftService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MobileApiController extends Controller
{
    public function __construct(
        protected FirebaseService $firebase,
        protected AuthService $auth,
        protected ParkingService $parking,
        protected ShiftService $shift,
        protected MasterDataService $master,
        protected MidtransService $midtrans
    ) {}

    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'identifier' => 'required|string',
            'password' => 'required|string',
        ]);
        $res = $this->auth->attemptLogin($validated['identifier'], $validated['password']);
        return response()->json($res, $res['status'] ?? 200);
    }

    public function registerMember(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'nama_lengkap' => 'required|string|max:120',
            'email' => 'required|email|max:120',
            'username' => 'required|string|min:4|max:50',
            'password' => 'required|string|min:6',
        ]);
        $res = $this->auth->registerMember(
            $validated['nama_lengkap'],
            $validated['email'],
            $validated['username'],
            $validated['password']
        );
        return response()->json($res, $res['status'] ?? 201);
    }

    public function getLocations(): JsonResponse
    {
        $locations = $this->firebase->get('master_lokasi') ?? [];
        $result = [];

        foreach ($locations as $locId => $loc) {
            if (!is_array($loc) || empty($loc['status_aktif'])) continue;
            $this->parking->syncLocationState($locId);
            $slots = $this->firebase->get("master_slot_parkir/{$locId}") ?? [];
            $tariffs = $this->firebase->get("master_tarif/{$locId}") ?? [];

            $available = 0;
            foreach ($slots as $s) {
                if (is_array($s) && !empty($s['status_aktif']) && ($s['status_lampu'] ?? '') === 'hijau') {
                    $available++;
                }
            }

            $result[] = array_merge($loc, [
                'slot_kosong' => $available,
                'tarif_mobil' => $tariffs['TRF_MOBIL']['tarif_per_jam'] ?? 5000,
                'tarif_motor' => $tariffs['TRF_MOTOR']['tarif_per_jam'] ?? 2000,
            ]);
        }

        return response()->json(['success' => true, 'data' => $result]);
    }

    public function getLocationSlots(Request $request, string $idLokasi): JsonResponse
    {
        $this->parking->syncLocationState($idLokasi);
        $areas = $this->firebase->get("master_area_parkir/{$idLokasi}") ?? [];
        $zones = $this->firebase->get("master_zona_parkir/{$idLokasi}") ?? [];
        $slots = $this->firebase->get("master_slot_parkir/{$idLokasi}") ?? [];
        $trxAll = $this->firebase->get("trx_parkir/{$idLokasi}") ?? [];

        $reqStart = $request->query('waktu_mulai') ? Carbon::parse($request->query('waktu_mulai'), 'Asia/Jakarta') : null;
        $durasi = max(1, (int)$request->query('durasi_jam', 2));
        $lokasi = $this->firebase->get("master_lokasi/{$idLokasi}") ?? [];
        $buffer = (int)($lokasi['buffer_booking_menit'] ?? 30);
        $reqEndBuf = $reqStart ? $reqStart->copy()->addHours($durasi)->addMinutes($buffer) : null;

        $sanitizedSlots = [];
        foreach ($slots as $sid => $s) {
            if (!is_array($s) || empty($s['status_aktif'])) continue;
            $status = $s['status_lampu'] ?? 'hijau';
            if ($reqStart && $reqEndBuf && $this->parking->hasScheduleConflict($sid, $reqStart, $reqEndBuf, $trxAll)) {
                $status = 'oranye';
            }
            $sanitizedSlots[] = [
                'id_slot' => $sid,
                'id_zona' => $s['id_zona'] ?? '',
                'kode_slot' => $s['kode_slot'] ?? $sid,
                'posisi_grid' => $s['posisi_grid'] ?? 1,
                'urutan_jarak' => $s['urutan_jarak'] ?? 1,
                'status_lampu' => $status,
            ];
        }

        $nearest = $this->parking->findNearestAvailableSlot(
            $idLokasi,
            $request->query('jenis', 'mobil'),
            $reqStart,
            $reqEndBuf
        );

        return response()->json([
            'success' => true,
            'data' => [
                'areas' => array_values($areas),
                'zones' => array_values($zones),
                'slots' => $sanitizedSlots,
                'recommended_slot' => $nearest['id_slot'] ?? null,
            ],
        ]);
    }

    public function createBooking(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'id_lokasi' => 'required|string',
            'id_user' => 'required|string',
            'plat_nomor' => 'required|string',
            'waktu_mulai' => 'required|string',
            'durasi_jam' => 'required|integer|min:1|max:12',
            'id_slot' => 'nullable|string',
            'jenis_kendaraan' => 'nullable|in:mobil,motor',
        ]);

        $res = $this->parking->processBooking(
            $validated['id_lokasi'],
            $validated['id_user'],
            $validated['plat_nomor'],
            $validated['waktu_mulai'],
            (int)$validated['durasi_jam'],
            $validated['id_slot'] ?? null,
            $validated['jenis_kendaraan'] ?? 'mobil'
        );

        return response()->json($res, $res['status'] ?? 201);
    }

    public function getUserVehicles(string $idUser): JsonResponse
    {
        $relasiAll = $this->firebase->get('master_user_kendaraan') ?? [];
        $vehicles = $this->firebase->get('master_kendaraan') ?? [];
        $result = [];

        foreach ($relasiAll as $r) {
            if (!is_array($r) || ($r['id_user'] ?? '') !== $idUser || empty($r['status_aktif'])) continue;
            $plat = $r['plat_nomor_clean'] ?? '';
            $v = $vehicles[$plat] ?? [];
            $result[] = array_merge($v, [
                'plat_formatted' => FirebaseService::formatPlate($plat),
                'peran_akses' => $r['peran_akses'] ?? 'family',
            ]);
        }

        return response()->json(['success' => true, 'data' => $result]);
    }

    public function addOrJoinVehicle(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'id_user' => 'required|string',
            'plat_nomor' => 'required|string',
            'jenis_kendaraan' => 'required|in:mobil,motor',
            'warna' => 'nullable|string|max:40',
            'kode_keluarga' => 'nullable|string|max:12',
        ]);

        $res = $this->master->addOrJoinVehicle(
            $validated['id_user'],
            $validated['plat_nomor'],
            $validated['jenis_kendaraan'],
            $validated['warna'] ?? '',
            $validated['kode_keluarga'] ?? null
        );
        return response()->json($res, $res['status'] ?? 200);
    }

    /**
     * Endpoint NFC HP Samsung A54 Petugas untuk Buka Shift jarak dekat secara otomatis!
     */
    public function nfcOpenShift(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'kartu_uid_nfc' => 'required|string',
        ]);
        $uid = strtoupper(trim($validated['kartu_uid_nfc']));
        $users = $this->firebase->get('master_user') ?? [];

        foreach ($users as $idUser => $u) {
            if (is_array($u) && strtoupper((string)($u['kartu_uid_nfc'] ?? '')) === $uid) {
                $res = $this->shift->openShift($idUser, $u['assigned_id_lokasi'] ?? '', 'nfc', $uid);
                return response()->json($res, $res['status'] ?? 200);
            }
        }

        return response()->json(['success' => false, 'message' => 'Kartu NFC tidak terdaftar di master_user.'], 404);
    }

    public function midtransCallback(Request $request): JsonResponse
    {
        $orderId = (string)$request->input('order_id', '');
        $status = (string)$request->input('transaction_status', '');
        $gross = (int)$request->input('gross_amount', 0);

        if (in_array($status, ['settlement', 'capture'], true) && preg_match('/^(TRX-[A-Z0-9-]+|BKG-[A-Z0-9-]+)/', $orderId, $m)) {
            $idParkir = $m[1];
            $locations = array_keys($this->firebase->get('master_lokasi') ?? []);
            foreach ($locations as $locId) {
                $trx = $this->firebase->get("trx_parkir/{$locId}/{$idParkir}");
                if (is_array($trx)) {
                    $this->parking->markQrisPaid($locId, $idParkir, $gross);
                    break;
                }
            }
        }

        return response()->json(['success' => true]);
    }
}
