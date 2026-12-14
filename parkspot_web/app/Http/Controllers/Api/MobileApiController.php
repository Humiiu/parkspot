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
use Illuminate\Support\Facades\Cache;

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

    public function health(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'app' => 'ParkSpot API v2',
            'time' => Carbon::now('Asia/Jakarta')->toIso8601String(),
        ]);
    }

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
        $activeIds = [];
        foreach ($locations as $locId => $loc) {
            if (is_array($loc) && !empty($loc['status_aktif'])) {
                $activeIds[] = $locId;
            }
        }

        // Prefetch seluruh slot, tarif & transaksi aktif semua lokasi dalam 1 round-trip paralel
        $batchPaths = [];
        foreach ($activeIds as $locId) {
            $batchPaths[] = "master_slot_parkir/{$locId}";
            $batchPaths[] = "master_tarif/{$locId}";
            $batchPaths[] = "trx_parkir/{$locId}";
        }
        if (!empty($batchPaths)) {
            $this->firebase->getMany($batchPaths);
        }

        $result = [];
        foreach ($activeIds as $locId) {
            $loc = $locations[$locId];
            $this->parking->syncLocationState($locId);
            $slots = $this->firebase->get("master_slot_parkir/{$locId}") ?? [];
            $tariffs = $this->firebase->get("master_tarif/{$locId}") ?? [];

            $available = 0;
            $totalSlots = 0;
            foreach ($slots as $s) {
                if (is_array($s) && !empty($s['status_aktif'])) {
                    $totalSlots++;
                    if (($s['status_lampu'] ?? '') === 'hijau') {
                        $available++;
                    }
                }
            }

            $result[] = array_merge($loc, [
                'slot_kosong' => $available,
                'total_slot' => $totalSlots,
                'tarif_mobil' => $tariffs['TRF_MOBIL']['tarif_per_jam'] ?? 5000,
                'tarif_booking_mobil' => $tariffs['TRF_MOBIL']['tarif_booking_awal'] ?? 5000,
                'tarif_motor' => $tariffs['TRF_MOTOR']['tarif_per_jam'] ?? 2000,
                'tarif_booking_motor' => $tariffs['TRF_MOTOR']['tarif_booking_awal'] ?? 2000,
            ]);
        }

        return response()->json(['success' => true, 'data' => $result]);
    }

    public function getLocationSlots(Request $request, string $idLokasi): JsonResponse
    {
        $this->firebase->getMany([
            "master_lokasi/{$idLokasi}",
            "master_area_parkir/{$idLokasi}",
            "master_zona_parkir/{$idLokasi}",
            "master_slot_parkir/{$idLokasi}",
            "trx_parkir/{$idLokasi}",
            "master_tarif/{$idLokasi}",
        ]);
        $this->parking->syncLocationState($idLokasi);

        $areas = $this->firebase->get("master_area_parkir/{$idLokasi}") ?? [];
        $zones = $this->firebase->get("master_zona_parkir/{$idLokasi}") ?? [];
        $slots = $this->firebase->get("master_slot_parkir/{$idLokasi}") ?? [];
        $trxAll = $this->firebase->get("trx_parkir/{$idLokasi}") ?? [];
        $lokasi = $this->firebase->get("master_lokasi/{$idLokasi}") ?? [];
        $tariffs = $this->firebase->get("master_tarif/{$idLokasi}") ?? [];

        $reqStart = $request->query('waktu_mulai') ? Carbon::parse($request->query('waktu_mulai'), 'Asia/Jakarta') : null;
        $durasi = max(1, (int)$request->query('durasi_jam', 2));
        $buffer = (int)($lokasi['buffer_booking_menit'] ?? 30);
        $reqEndBuf = $reqStart ? $reqStart->copy()->addHours($durasi)->addMinutes($buffer) : null;

        $sanitizedSlots = [];
        foreach ($slots as $sid => $s) {
            if (!is_array($s) || empty($s['status_aktif'])) continue;
            $status = $s['status_lampu'] ?? 'hijau';
            if ($reqStart && $reqEndBuf && $this->parking->hasScheduleConflict($sid, $reqStart, $reqEndBuf, $trxAll)) {
                $status = 'oranye';
            }
            // Privasi Member: jangan kirim pelat nomor atau flag overstay pengunjung lain
            $posisiGrid = (int)($s['posisi_grid'] ?? 1);
            $sanitizedSlots[] = [
                'id_slot' => $sid,
                'id_zona' => $s['id_zona'] ?? '',
                'kode_slot' => $s['kode_slot'] ?? $sid,
                'posisi_grid' => $posisiGrid,
                'urutan_jarak' => ParkingService::computeGridDistanceRank($posisiGrid),
                'status_lampu' => $status,
            ];
        }

        usort($sanitizedSlots, fn($a, $b) => $a['posisi_grid'] <=> $b['posisi_grid']);

        $activeAreas = array_values(array_filter($areas, fn($a) => is_array($a) && !empty($a['status_aktif'])));
        $activeZones = array_values(array_filter($zones, fn($z) => is_array($z) && !empty($z['status_aktif'])));
        usort($activeZones, fn($a, $b) => ((int)($a['prioritas_jarak_lobby'] ?? 9)) <=> ((int)($b['prioritas_jarak_lobby'] ?? 9)));

        $jenis = $request->query('jenis', 'mobil');
        $nearest = $this->parking->findNearestAvailableSlot(
            $idLokasi,
            $jenis,
            $reqStart,
            $reqEndBuf
        );

        $tarifActive = $this->parking->getTariff($idLokasi, $jenis);

        return response()->json([
            'success' => true,
            'data' => [
                'location' => $lokasi,
                'areas' => $activeAreas,
                'zones' => $activeZones,
                'slots' => $sanitizedSlots,
                'recommended_slot' => $nearest['id_slot'] ?? null,
                'recommended_zone' => $nearest['id_zona'] ?? null,
                'buffer_booking_menit' => $buffer,
                'tariff' => $tarifActive,
                'tariffs' => [
                    'mobil' => $tariffs['TRF_MOBIL'] ?? $this->parking->getTariff($idLokasi, 'mobil'),
                    'motor' => $tariffs['TRF_MOTOR'] ?? $this->parking->getTariff($idLokasi, 'motor'),
                ],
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

    public function cancelBooking(Request $request, string $idLokasi, string $idParkir): JsonResponse
    {
        $validated = $request->validate([
            'id_user' => 'required|string',
        ]);

        $res = $this->parking->cancelBooking($idLokasi, $idParkir, $validated['id_user']);
        return response()->json($res, $res['status'] ?? 200);
    }

    public function getActiveTicket(string $idUser): JsonResponse
    {
        $locations = $this->firebase->get('master_lokasi') ?? [];
        $locIds = array_keys(array_filter($locations, fn($l) => is_array($l)));

        $batchPaths = [];
        foreach ($locIds as $locId) {
            $batchPaths[] = "trx_parkir/{$locId}";
            $batchPaths[] = "master_zona_parkir/{$locId}";
            $batchPaths[] = "master_slot_parkir/{$locId}";
            $batchPaths[] = "master_tarif/{$locId}";
        }
        if (!empty($batchPaths)) {
            $this->firebase->getMany($batchPaths);
        }

        $activeTicket = null;
        $recent = [];

        foreach ($locIds as $locId) {
            $this->parking->syncLocationState($locId);
            $trxList = $this->firebase->get("trx_parkir/{$locId}") ?? [];
            $zones = $this->firebase->get("master_zona_parkir/{$locId}") ?? [];
            $slots = $this->firebase->get("master_slot_parkir/{$locId}") ?? [];
            $locInfo = $locations[$locId] ?? [];

            foreach ($trxList as $idParkir => $trx) {
                if (!is_array($trx) || ($trx['id_user'] ?? '') !== $idUser) {
                    continue;
                }

                $status = $trx['status_parkir'] ?? '';
                $slotId = $trx['id_slot'] ?? '';
                $slotInfo = $slots[$slotId] ?? [];
                $zonaId = $slotInfo['id_zona'] ?? '';
                $zonaInfo = $zones[$zonaId] ?? [];

                $enriched = array_merge($trx, [
                    'id_parkir' => $trx['id_parkir'] ?? $idParkir,
                    'id_lokasi' => $locId,
                    'nama_lokasi' => $locInfo['nama_lokasi'] ?? $locId,
                    'kode_slot' => $slotInfo['kode_slot'] ?? $slotId,
                    'nama_zona' => $zonaInfo['nama_zona'] ?? $zonaId,
                    'plat_formatted' => FirebaseService::formatPlate($trx['plat_nomor_clean'] ?? ''),
                    'buffer_booking_menit' => (int)($locInfo['buffer_booking_menit'] ?? 30),
                ]);

                if (in_array($status, ['menunggu_bayar', 'booked', 'parkir'], true)) {
                    $tarif = $this->parking->getTariff($locId, $trx['jenis_kendaraan'] ?? 'mobil');
                    if ($status === 'parkir') {
                        $enriched['bill'] = $this->parking->calculateBill($locId, $trx);
                    } else {
                        $bookingFee = (int)($trx['biaya_total'] ?? $tarif['tarif_booking_awal']);
                        $paidQris = (int)($trx['nominal_bayar_qris'] ?? 0);
                        $enriched['bill'] = [
                            'durasi_jam' => (int)($trx['durasi_jam'] ?? 1),
                            'tarif_per_jam' => $tarif['tarif_per_jam'],
                            'biaya_dasar' => $bookingFee,
                            'denda_overstay' => 0,
                            'biaya_total' => $bookingFee,
                            'nominal_bayar_qris' => $paidQris,
                            'sisa_tagihan' => max(0, $bookingFee - $paidQris),
                            'ada_selisih_qris' => false,
                            'is_overstay' => false,
                        ];
                        if ($status === 'menunggu_bayar' && !empty($trx['payment_expires_at'])) {
                            try {
                                $exp = Carbon::parse($trx['payment_expires_at'], 'Asia/Jakarta');
                                $now = Carbon::now('Asia/Jakarta');
                                $enriched['payment_remaining_seconds'] = $now->lt($exp) ? (int)$now->diffInSeconds($exp) : 0;
                            } catch (\Throwable) {
                                $enriched['payment_remaining_seconds'] = 0;
                            }
                        }
                    }
                    $activeTicket = $enriched;
                } else {
                    $recent[] = $enriched;
                }
            }
        }

        usort($recent, function ($a, $b) {
            $ta = $a['waktu_keluar'] ?: ($a['waktu_masuk'] ?: ($a['waktu_booking_mulai'] ?? ''));
            $tb = $b['waktu_keluar'] ?: ($b['waktu_masuk'] ?: ($b['waktu_booking_mulai'] ?? ''));
            return strcmp((string)$tb, (string)$ta);
        });

        return response()->json([
            'success' => true,
            'data' => [
                'active_ticket' => $activeTicket,
                'recent_tickets' => array_slice($recent, 0, 5),
            ],
        ]);
    }

    public function getUserTransactions(Request $request, string $idUser): JsonResponse
    {
        $statusFilter = strtolower(trim((string)$request->query('status', 'all')));
        $locations = $this->firebase->get('master_lokasi') ?? [];
        $locIds = array_keys(array_filter($locations, fn($l) => is_array($l)));

        $batchPaths = [];
        foreach ($locIds as $locId) {
            $batchPaths[] = "trx_parkir/{$locId}";
            $batchPaths[] = "master_zona_parkir/{$locId}";
            $batchPaths[] = "master_slot_parkir/{$locId}";
        }
        if (!empty($batchPaths)) {
            $this->firebase->getMany($batchPaths);
        }

        $items = [];
        $completedCount = 0;
        $cancelledCount = 0;
        $totalSpent = 0;

        foreach ($locIds as $locId) {
            $this->parking->syncLocationState($locId);
            $trxList = $this->firebase->get("trx_parkir/{$locId}") ?? [];
            $zones = $this->firebase->get("master_zona_parkir/{$locId}") ?? [];
            $slots = $this->firebase->get("master_slot_parkir/{$locId}") ?? [];
            $locInfo = $locations[$locId] ?? [];

            foreach ($trxList as $idParkir => $trx) {
                if (!is_array($trx) || ($trx['id_user'] ?? '') !== $idUser) {
                    continue;
                }
                $status = $trx['status_parkir'] ?? '';
                if (!in_array($status, ['selesai', 'batal'], true)) {
                    continue;
                }

                if ($status === 'selesai') {
                    $completedCount++;
                    $totalSpent += (int)($trx['biaya_total'] ?? 0);
                } else {
                    $cancelledCount++;
                }

                if ($statusFilter !== 'all' && $statusFilter !== '' && $status !== $statusFilter) {
                    continue;
                }

                $slotId = $trx['id_slot'] ?? '';
                $slotInfo = $slots[$slotId] ?? [];
                $zonaId = $slotInfo['id_zona'] ?? '';
                $zonaInfo = $zones[$zonaId] ?? [];

                $items[] = array_merge($trx, [
                    'id_parkir' => $trx['id_parkir'] ?? $idParkir,
                    'id_lokasi' => $locId,
                    'nama_lokasi' => $locInfo['nama_lokasi'] ?? $locId,
                    'kode_slot' => $slotInfo['kode_slot'] ?? $slotId,
                    'nama_zona' => $zonaInfo['nama_zona'] ?? $zonaId,
                    'plat_formatted' => FirebaseService::formatPlate($trx['plat_nomor_clean'] ?? ''),
                ]);
            }
        }

        usort($items, function ($a, $b) {
            $ta = $a['waktu_keluar'] ?: ($a['waktu_masuk'] ?: ($a['waktu_booking_mulai'] ?: ($a['created_at'] ?? '')));
            $tb = $b['waktu_keluar'] ?: ($b['waktu_masuk'] ?: ($b['waktu_booking_mulai'] ?: ($b['created_at'] ?? '')));
            return strcmp((string)$tb, (string)$ta);
        });

        return response()->json([
            'success' => true,
            'data' => [
                'summary' => [
                    'total' => $completedCount + $cancelledCount,
                    'completed' => $completedCount,
                    'cancelled' => $cancelledCount,
                    'total_spent' => $totalSpent,
                ],
                'transactions' => array_slice($items, 0, 50),
            ],
        ]);
    }

    public function createTicketQris(Request $request, string $idLokasi, string $idParkir): JsonResponse
    {
        $trx = $this->firebase->get("trx_parkir/{$idLokasi}/{$idParkir}");
        if (!is_array($trx)) {
            return response()->json(['success' => false, 'message' => 'Ticket not found.'], 404);
        }

        $authUid = (string)($request->attributes->get('parkspot_api_user')['id_user'] ?? '');
        if ($authUid !== '' && ($trx['id_user'] ?? '') !== $authUid) {
            return response()->json(['success' => false, 'message' => 'Forbidden: this ticket does not belong to your account.'], 403);
        }

        $status = $trx['status_parkir'] ?? '';
        if (!in_array($status, ['menunggu_bayar', 'booked', 'parkir'], true)) {
            return response()->json(['success' => false, 'message' => 'This ticket is no longer active.'], 422);
        }

        if (in_array($status, ['menunggu_bayar', 'booked'], true)) {
            $tarif = $this->parking->getTariff($idLokasi, $trx['jenis_kendaraan'] ?? 'mobil');
            $total = (int)($trx['biaya_total'] ?? $tarif['tarif_booking_awal']);
            $paid = (int)($trx['nominal_bayar_qris'] ?? 0);
            $amountDue = max(0, $total - $paid);
        } else {
            $bill = $this->parking->calculateBill($idLokasi, $trx);
            $amountDue = $bill['sisa_tagihan'];
        }

        if ($amountDue <= 0) {
            return response()->json([
                'success' => true,
                'already_paid' => true,
                'message' => 'This ticket is already paid in full.',
                'data' => [
                    'order_id' => $idParkir,
                    'gross_amount' => 0,
                ],
            ]);
        }

        $orderId = $idParkir . '-' . Carbon::now('Asia/Jakarta')->format('His');
        $charge = $this->midtrans->createQrisCharge($orderId, $amountDue);

        if (!empty($charge['success']) && !empty($charge['qr_url'])) {
            $finalOrderId = $charge['order_id'] ?? $orderId;
            $this->firebase->patchRoot([
                "trx_parkir/{$idLokasi}/{$idParkir}/last_qris_order_id" => $finalOrderId,
                "trx_parkir/{$idLokasi}/{$idParkir}/last_qris_qr_url" => $charge['qr_url'],
                "trx_parkir/{$idLokasi}/{$idParkir}/last_qris_amount" => $amountDue,
                "trx_parkir/{$idLokasi}/{$idParkir}/last_qris_created_at" => time(),
            ]);
        }

        // Fallback QR string sandbox agar demo tidak macet bila jaringan ke Midtrans sedang lambat
        $qrString = $charge['qr_string'] ?? "00020101021226620014ID.PARKSPOT.WWW01189360091400000000010215{$orderId}53033605405{$amountDue}5802ID5908PARKSPOT6007BINTARO6304ABCD";

        return response()->json([
            'success' => true,
            'already_paid' => false,
            'midtrans_live' => (bool)($charge['success'] ?? false),
            'allow_sandbox_fallback' => (bool)config('midtrans.allow_sandbox_fallback', false),
            'data' => [
                'order_id' => $charge['order_id'] ?? $orderId,
                'gross_amount' => $amountDue,
                'qr_string' => $qrString,
                'qr_url' => $charge['qr_url'] ?? null,
                'expiry_time' => $charge['expiry_time'] ?? Carbon::now('Asia/Jakarta')->addMinutes(15)->toIso8601String(),
            ],
        ]);
    }

    public function checkTicketQris(Request $request, string $idLokasi, string $idParkir): JsonResponse
    {
        $validated = $request->validate([
            'order_id' => 'nullable|string',
            'amount' => 'nullable|integer|min:0',
            'simulate' => 'nullable|boolean',
        ]);

        $trx = $this->firebase->get("trx_parkir/{$idLokasi}/{$idParkir}");
        if (!is_array($trx)) {
            return response()->json(['success' => false, 'message' => 'Ticket not found.'], 404);
        }

        $authUid = (string)($request->attributes->get('parkspot_api_user')['id_user'] ?? '');
        if ($authUid !== '' && ($trx['id_user'] ?? '') !== $authUid) {
            return response()->json(['success' => false, 'message' => 'Forbidden: this ticket does not belong to your account.'], 403);
        }

        $status = $trx['status_parkir'] ?? '';
        $amountDue = 0;
        if (in_array($status, ['menunggu_bayar', 'booked'], true)) {
            $tarif = $this->parking->getTariff($idLokasi, $trx['jenis_kendaraan'] ?? 'mobil');
            $amountDue = max(0, (int)($trx['biaya_total'] ?? $tarif['tarif_booking_awal']) - (int)($trx['nominal_bayar_qris'] ?? 0));
        } else {
            $amountDue = $this->parking->calculateBill($idLokasi, $trx)['sisa_tagihan'];
        }

        if ($amountDue <= 0) {
            return response()->json([
                'success' => true,
                'paid' => true,
                'message' => 'Payment already confirmed.',
                'data' => $trx,
            ]);
        }

        $isPaid = false;
        $paidAmount = (int)($validated['amount'] ?? $amountDue);
        if ($paidAmount <= 0) {
            $paidAmount = $amountDue;
        }

        if (!empty($validated['simulate'])) {
            if (!config('midtrans.allow_sandbox_fallback', false)) {
                return response()->json([
                    'success' => false,
                    'paid' => false,
                    'message' => 'Sandbox payment fallback is disabled.',
                ], 403);
            }
            $isPaid = true;
        } elseif (!empty($validated['order_id'])) {
            $check = $this->midtrans->checkStatus($validated['order_id']);
            $txStatus = $check['data']['transaction_status'] ?? '';
            if (!empty($check['success']) && in_array($txStatus, ['settlement', 'capture'], true)) {
                $isPaid = true;
                $paidAmount = (int)round((float)($check['data']['gross_amount'] ?? $paidAmount));
            }
        }

        if (!$isPaid) {
            return response()->json([
                'success' => true,
                'paid' => false,
                'message' => 'Waiting for QRIS payment confirmation.',
            ]);
        }

        $res = $this->parking->markQrisPaid($idLokasi, $idParkir, $paidAmount, $validated['order_id'] ?? null);
        return response()->json([
            'success' => true,
            'paid' => true,
            'message' => 'QRIS payment confirmed.',
            'data' => $res['data'] ?? $trx,
        ]);
    }

    public function getUserVehicles(string $idUser): JsonResponse
    {
        $boot = $this->firebase->getMany(['master_user_kendaraan', 'master_kendaraan', 'master_user']);
        $relasiAll = $boot['master_user_kendaraan'] ?? [];
        $vehicles = $boot['master_kendaraan'] ?? [];
        $users = $boot['master_user'] ?? [];

        // Kelompokkan semua anggota aktif per plat
        $membersByPlate = [];
        foreach ($relasiAll as $r) {
            if (!is_array($r) || empty($r['status_aktif'])) continue;
            $p = $r['plat_nomor_clean'] ?? '';
            $uid = $r['id_user'] ?? '';
            if ($p === '' || $uid === '') continue;
            $uInfo = $users[$uid] ?? [];
            $membersByPlate[$p][] = [
                'id_user' => $uid,
                'nama_lengkap' => $uInfo['nama_lengkap'] ?? $uid,
                'peran_akses' => $r['peran_akses'] ?? 'family',
            ];
        }

        $result = [];
        foreach ($relasiAll as $r) {
            if (!is_array($r) || ($r['id_user'] ?? '') !== $idUser || empty($r['status_aktif'])) continue;
            $plat = $r['plat_nomor_clean'] ?? '';
            $v = $vehicles[$plat] ?? [];
            $linked = $membersByPlate[$plat] ?? [];
            $result[] = array_merge($v, [
                'plat_nomor_clean' => $plat,
                'plat_formatted' => FirebaseService::formatPlate($plat),
                'peran_akses' => $r['peran_akses'] ?? 'family',
                'linked_count' => count($linked),
                'linked_members' => $linked,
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

    public function removeOrLeaveVehicle(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'id_user' => 'required|string',
            'plat_nomor' => 'required|string',
            'target_user_id' => 'nullable|string',
        ]);

        $res = $this->master->removeOrLeaveVehicle(
            $validated['id_user'],
            $validated['plat_nomor'],
            $validated['target_user_id'] ?? null
        );
        return response()->json($res, $res['status'] ?? 200);
    }

    /**
     * NFC Reader Bridge: HP Android murni sebagai alat scanner NFC pengirim UID mentah ke Web Laptop
     * (dipakai oleh Admin daftar kartu, Petugas Open Shift, dan Petugas Close Shift).
     */
    public function nfcBridgeTap(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'uid' => 'required|string|max:64',
        ]);
        $uid = strtoupper(trim($validated['uid']));
        $payload = [
            'uid' => $uid,
            'seq' => uniqid('nfc_', true),
            'ts' => now()->timestamp,
        ];
        Cache::put('parkspot_nfc_bridge_latest', $payload, now()->addSeconds(30));

        return response()->json([
            'success' => true,
            'uid' => $uid,
            'seq' => $payload['seq'],
            'message' => "UID {$uid} sent to Web Laptop.",
        ]);
    }

    public function nfcBridgeLatest(Request $request): JsonResponse
    {
        $since = trim((string)$request->query('since', ''));
        $latest = Cache::get('parkspot_nfc_bridge_latest');

        if (!is_array($latest) || empty($latest['uid'])) {
            return response()->json(['has_tap' => false, 'seq' => $since]);
        }

        $isFresh = (now()->timestamp - (int)($latest['ts'] ?? 0)) <= 20;
        $isNew = $since === '' ? false : (($latest['seq'] ?? '') !== $since);

        return response()->json([
            'has_tap' => $isFresh && $isNew,
            'uid' => $latest['uid'],
            'seq' => $latest['seq'],
            'ts' => $latest['ts'],
        ]);
    }

    /**
     * Endpoint NFC HP Samsung A54 Petugas untuk Buka Shift otomatis dengan tap kartu identitas / NFC.
     */
    public function nfcOpenShift(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'kartu_uid_nfc' => 'required|string',
        ]);
        $uid = strtoupper(trim($validated['kartu_uid_nfc']));
        $boot = $this->firebase->getMany(['master_user', 'master_lokasi']);
        $users = $boot['master_user'] ?? [];
        $locations = $boot['master_lokasi'] ?? [];

        foreach ($users as $idUser => $u) {
            if (is_array($u) && strtoupper(trim((string)($u['kartu_uid_nfc'] ?? ''))) === $uid) {
                $locId = $u['assigned_id_lokasi'] ?? '';
                $res = $this->shift->openShift($idUser, $locId, 'nfc', $uid);
                $res['staff_name'] = $u['nama_lengkap'] ?? $idUser;
                $res['location_name'] = $locations[$locId]['nama_lokasi'] ?? $locId;
                return response()->json($res, $res['status'] ?? 200);
            }
        }

        return response()->json([
            'success' => false,
            'message' => "NFC card UID ({$uid}) is not registered to any staff account. Register it in Admin -> Master Data -> Users.",
        ], 404);
    }

    public function midtransCallback(Request $request): JsonResponse
    {
        $orderId = (string)$request->input('order_id', '');
        $statusCode = (string)$request->input('status_code', '');
        $grossAmountRaw = (string)$request->input('gross_amount', '');
        $signatureKey = (string)$request->input('signature_key', '');
        $status = (string)$request->input('transaction_status', '');

        if (
            empty(config('midtrans.server_key')) ||
            $orderId === '' ||
            $statusCode === '' ||
            $grossAmountRaw === '' ||
            $signatureKey === '' ||
            !$this->midtrans->verifySignature($orderId, $statusCode, $grossAmountRaw, $signatureKey)
        ) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid Midtrans webhook signature.',
            ], 403);
        }

        $gross = (int)round((float)$grossAmountRaw);

        if (in_array($status, ['settlement', 'capture'], true) && preg_match('/^(TRX-[A-Z0-9-]+|BKG-[A-Z0-9-]+)/', $orderId, $m)) {
            $idParkir = $m[1];
            $locations = array_keys($this->firebase->get('master_lokasi') ?? []);
            foreach ($locations as $locId) {
                $trx = $this->firebase->get("trx_parkir/{$locId}/{$idParkir}");
                if (is_array($trx)) {
                    $this->parking->markQrisPaid($locId, $idParkir, $gross, $orderId);
                    break;
                }
            }
        }

        return response()->json(['success' => true]);
    }
}
