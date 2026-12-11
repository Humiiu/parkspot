<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Services\FirebaseService;
use App\Services\MidtransService;
use App\Services\ParkingService;
use App\Services\ReceiptService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class GuestWebController extends Controller
{
    public function __construct(
        protected FirebaseService $firebase,
        protected ParkingService $parkingService,
        protected MidtransService $midtrans,
        protected ReceiptService $receiptService
    ) {}

    /**
     * Validasi Anti-IDOR (?t=guest_token) dan penolakan karcis selesai (UJI-11 Proposal).
     */
    protected function loadVerifiedTicket(Request $request, string $idLokasi, string $idParkir, bool $rejectCompleted = true): array
    {
        $trx = $this->firebase->get("trx_parkir/{$idLokasi}/{$idParkir}");
        if (!is_array($trx)) {
            abort(404, 'Parking ticket not found.');
        }

        $token = (string)$request->query('t', '');
        $expected = (string)($trx['guest_token'] ?? '');
        if ($expected === '' || $token === '' || !hash_equals($expected, $token)) {
            abort(403, 'Access denied: invalid or tampered ticket link.');
        }

        if ($rejectCompleted && ($trx['status_parkir'] ?? '') === 'selesai') {
            abort(403, 'Access denied: this parking session is already completed.');
        }

        return array_merge($trx, ['id_parkir' => $idParkir, 'id_lokasi' => $idLokasi]);
    }

    // ===================== B1. KARCIS DIGITAL & ARGO BERJALAN =====================
    public function showTicket(Request $request, string $idLokasi, string $idParkir): View|RedirectResponse
    {
        $this->firebase->getMany([
            "trx_parkir/{$idLokasi}/{$idParkir}",
            "master_lokasi/{$idLokasi}",
            "master_slot_parkir/{$idLokasi}",
            "master_zona_parkir/{$idLokasi}",
            "master_area_parkir/{$idLokasi}",
            "master_tarif/{$idLokasi}",
        ]);
        $trx = $this->loadVerifiedTicket($request, $idLokasi, $idParkir);
        $token = (string)$request->query('t');

        if (($trx['status_parkir'] ?? '') === 'selesai') {
            return redirect()->route('guest.paid', [$idLokasi, $idParkir, 't' => $token]);
        }

        // Jika tamu baru saja bayar di Midtrans lalu menekan Back/Refresh, sinkronkan status otomatis
        if (!empty($trx['last_qris_order_id'])) {
            $sync = $this->parkingService->syncPendingQrisIfPaid($idLokasi, $idParkir, $this->midtrans);
            if (!empty($sync['trx'])) {
                $trx = $sync['trx'];
            }
        }

        $lokasi = $this->firebase->get("master_lokasi/{$idLokasi}") ?? [];
        $slot = $this->firebase->get("master_slot_parkir/{$idLokasi}/{$trx['id_slot']}") ?? [];
        $zona = !empty($slot['id_zona']) ? ($this->firebase->get("master_zona_parkir/{$idLokasi}/{$slot['id_zona']}") ?? []) : [];
        $area = !empty($zona['id_area']) ? ($this->firebase->get("master_area_parkir/{$idLokasi}/{$zona['id_area']}") ?? []) : [];
        $bill = $this->parkingService->calculateBill($idLokasi, $trx);

        if ($bill['sisa_tagihan'] === 0 && ($trx['status_bayar'] ?? '') === 'lunas_qris') {
            return redirect()->route('guest.paid', [$idLokasi, $idParkir, 't' => $token]);
        }

        return view('guest.ticket', [
            'trx' => $trx,
            'token' => $token,
            'platFormatted' => FirebaseService::formatPlate($trx['plat_nomor_clean'] ?? ''),
            'lokasi' => $lokasi,
            'area' => $area,
            'zona' => $zona,
            'bill' => $bill,
        ]);
    }

    // ===================== B2. DENAH PANDUAN 2x6 (3 WARNA + PRIVASI TAMU) =====================
    public function showDenah(Request $request, string $idLokasi, string $idParkir): View
    {
        $this->firebase->getMany([
            "trx_parkir/{$idLokasi}/{$idParkir}",
            "master_lokasi/{$idLokasi}",
            "master_slot_parkir/{$idLokasi}",
            "master_zona_parkir/{$idLokasi}",
            "master_area_parkir/{$idLokasi}",
            "master_tarif/{$idLokasi}",
        ]);
        $trx = $this->loadVerifiedTicket($request, $idLokasi, $idParkir);
        $token = (string)$request->query('t');
        $this->parkingService->syncLocationState($idLokasi);

        $lokasi = $this->firebase->get("master_lokasi/{$idLokasi}") ?? [];
        $mySlot = $this->firebase->get("master_slot_parkir/{$idLokasi}/{$trx['id_slot']}") ?? [];
        $myZonaId = $mySlot['id_zona'] ?? 'ZONA_A';
        $zona = $this->firebase->get("master_zona_parkir/{$idLokasi}/{$myZonaId}") ?? [];
        $area = !empty($zona['id_area']) ? ($this->firebase->get("master_area_parkir/{$idLokasi}/{$zona['id_area']}") ?? []) : [];
        $slots = $this->firebase->get("master_slot_parkir/{$idLokasi}") ?? [];

        $zoneSlots = [];
        $counts = ['hijau' => 0, 'oranye' => 0, 'merah' => 0];
        foreach ($slots as $sid => $s) {
            if (!is_array($s) || ($s['id_zona'] ?? '') !== $myZonaId || empty($s['status_aktif'])) continue;
            $status = $s['status_lampu'] ?? 'hijau';
            if (isset($counts[$status])) $counts[$status]++;
            $isMine = $sid === ($trx['id_slot'] ?? '');

            // PRIVASI TAMU: Hanya tampilkan pelat milik tamu sendiri, TIDAK PERNAH pelat/overstay orang lain!
            $zoneSlots[] = [
                'id_slot' => $sid,
                'posisi_grid' => $s['posisi_grid'] ?? 99,
                'status_lampu' => $status,
                'is_mine' => $isMine,
                'plat_formatted' => $isMine ? FirebaseService::formatPlate($trx['plat_nomor_clean'] ?? '') : '',
            ];
        }
        usort($zoneSlots, fn($a, $b) => $a['posisi_grid'] <=> $b['posisi_grid']);

        return view('guest.denah', [
            'trx' => $trx,
            'token' => $token,
            'platFormatted' => FirebaseService::formatPlate($trx['plat_nomor_clean'] ?? ''),
            'lokasi' => $lokasi,
            'area' => $area,
            'zona' => $zona,
            'leftCol' => array_slice($zoneSlots, 0, 6),
            'rightCol' => array_slice($zoneSlots, 6, 6),
            'counts' => $counts,
        ]);
    }

    // ===================== B3a. PEMBAYARAN QRIS (MIDTRANS SANDBOX) =====================
    public function showQris(Request $request, string $idLokasi, string $idParkir): View|RedirectResponse
    {
        $trx = $this->loadVerifiedTicket($request, $idLokasi, $idParkir);
        $token = (string)$request->query('t');

        // Cek dulu apakah QRIS sebelumnya sudah dibayar di Midtrans sebelum membuat QR baru
        if (!empty($trx['last_qris_order_id'])) {
            $sync = $this->parkingService->syncPendingQrisIfPaid($idLokasi, $idParkir, $this->midtrans);
            if (!empty($sync['paid'])) {
                return redirect()->route('guest.paid', [$idLokasi, $idParkir, 't' => $token]);
            }
            if (!empty($sync['trx'])) {
                $trx = $sync['trx'];
            }
        }

        $bill = $this->parkingService->calculateBill($idLokasi, $trx);

        if ($bill['sisa_tagihan'] <= 0) {
            return redirect()->route('guest.paid', [$idLokasi, $idParkir, 't' => $token]);
        }

        $amount = $bill['sisa_tagihan'];
        $forceNew = $request->boolean('new');
        $orderId = "{$idParkir}-" . time();
        $qrUrl = null;
        $qrDataUri = null;
        $midtransMode = 'sandbox_simulasi';

        // Reuse QR Midtrans yang masih aktif (< 12 menit, nominal sama) agar F5 refresh tidak membuang order_id
        $canReuse = !$forceNew
            && !empty($trx['last_qris_order_id'])
            && !empty($trx['last_qris_qr_url'])
            && (int)($trx['last_qris_amount'] ?? 0) === $amount
            && !empty($trx['last_qris_created_at'])
            && (time() - (int)$trx['last_qris_created_at']) < 720;

        if ($canReuse) {
            $orderId = (string)$trx['last_qris_order_id'];
            $qrUrl = (string)$trx['last_qris_qr_url'];
            $midtransMode = 'midtrans_live_sandbox';
        } elseif (!empty(config('midtrans.server_key'))) {
            $charge = $this->midtrans->createQrisCharge($orderId, $amount);
            if (!empty($charge['success']) && !empty($charge['qr_url'])) {
                $qrUrl = $charge['qr_url'];
                $midtransMode = 'midtrans_live_sandbox';
                $this->firebase->patchRoot([
                    "trx_parkir/{$idLokasi}/{$idParkir}/last_qris_order_id" => $orderId,
                    "trx_parkir/{$idLokasi}/{$idParkir}/last_qris_qr_url" => $qrUrl,
                    "trx_parkir/{$idLokasi}/{$idParkir}/last_qris_amount" => $amount,
                    "trx_parkir/{$idLokasi}/{$idParkir}/last_qris_created_at" => time(),
                ]);
            }
        }

        if (!$qrUrl) {
            // Fallback QRIS Sandbox lokal yang tetap valid untuk pengujian demo sidang
            $qrisPayload = "00020101021226PARKSPOT.ID|{$idLokasi}|{$idParkir}|IDR{$amount}|{$orderId}";
            $qrDataUri = $this->receiptService->generateQrDataUri($qrisPayload);
        }

        return view('guest.qris', [
            'trx' => $trx,
            'token' => $token,
            'platFormatted' => FirebaseService::formatPlate($trx['plat_nomor_clean'] ?? ''),
            'bill' => $bill,
            'qrUrl' => $qrUrl,
            'qrDataUri' => $qrDataUri,
            'orderId' => $orderId,
            'midtransMode' => $midtransMode,
            'allowSandboxFallback' => (bool)config('midtrans.allow_sandbox_fallback', false),
        ]);
    }

    public function checkQrisStatus(Request $request, string $idLokasi, string $idParkir): \Illuminate\Http\JsonResponse
    {
        $this->loadVerifiedTicket($request, $idLokasi, $idParkir);
        $token = (string)$request->query('t');
        $orderId = (string)$request->query('order_id', '');

        $sync = $this->parkingService->syncPendingQrisIfPaid($idLokasi, $idParkir, $this->midtrans, $orderId);
        if (!empty($sync['paid'])) {
            return response()->json([
                'paid' => true,
                'redirect' => route('guest.paid', [$idLokasi, $idParkir, 't' => $token], false),
            ]);
        }

        return response()->json([
            'paid' => false,
            'status' => $sync['midtrans_status'] ?? 'pending',
        ]);
    }

    public function simulateQrisSuccess(Request $request, string $idLokasi, string $idParkir): RedirectResponse
    {
        if (!config('midtrans.allow_sandbox_fallback', false)) {
            abort(403, 'Sandbox payment fallback is disabled.');
        }

        $trx = $this->loadVerifiedTicket($request, $idLokasi, $idParkir);
        $token = (string)$request->query('t');
        $bill = $this->parkingService->calculateBill($idLokasi, $trx);

        if ($bill['sisa_tagihan'] > 0) {
            $orderId = trim((string)$request->input('order_id', '')) ?: ("SIM-{$idParkir}-" . time());
            $this->parkingService->markQrisPaid($idLokasi, $idParkir, $bill['sisa_tagihan'], $orderId);
        }

        return redirect()->route('guest.paid', [$idLokasi, $idParkir, 't' => $token])
            ->with('success', 'QRIS payment confirmed.');
    }

    // ===================== B3b. LUNAS & QR GERBANG KELUAR =====================
    public function showPaid(Request $request, string $idLokasi, string $idParkir): View
    {
        $this->firebase->getMany([
            "trx_parkir/{$idLokasi}/{$idParkir}",
            "master_lokasi/{$idLokasi}",
            "master_slot_parkir/{$idLokasi}",
            "master_zona_parkir/{$idLokasi}",
            "master_area_parkir/{$idLokasi}",
            "master_tarif/{$idLokasi}",
        ]);
        $trx = $this->loadVerifiedTicket($request, $idLokasi, $idParkir);
        $token = (string)$request->query('t');
        $lokasi = $this->firebase->get("master_lokasi/{$idLokasi}") ?? [];
        $slot = $this->firebase->get("master_slot_parkir/{$idLokasi}/{$trx['id_slot']}") ?? [];
        $zona = !empty($slot['id_zona']) ? ($this->firebase->get("master_zona_parkir/{$idLokasi}/{$slot['id_zona']}") ?? []) : [];
        $area = !empty($zona['id_area']) ? ($this->firebase->get("master_area_parkir/{$idLokasi}/{$zona['id_area']}") ?? []) : [];
        $bill = $this->parkingService->calculateBill($idLokasi, $trx);

        return view('guest.paid', [
            'trx' => $trx,
            'token' => $token,
            'platFormatted' => FirebaseService::formatPlate($trx['plat_nomor_clean'] ?? ''),
            'lokasi' => $lokasi,
            'area' => $area,
            'zona' => $zona,
            'bill' => $bill,
            'exitQrUri' => $this->receiptService->generateQrDataUri($idParkir),
        ]);
    }
}
