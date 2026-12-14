<?php

namespace Tests\Feature;

use App\Services\FirebaseService;
use Carbon\Carbon;
use Tests\TestCase;

class MobileApiTest extends TestCase
{
    public function test_mobile_api_end_to_end_member_booking_qris_and_staff_nfc(): void
    {
        $user1Id = null;
        $user2Id = null;
        $bookingId = null;
        $recommendedSlot = null;
        $suffix = strtolower(substr(md5((string)microtime(true)), 0, 5));
        $email1 = "andi.test.{$suffix}@parkspot.id";
        $email2 = "siti.test.{$suffix}@parkspot.id";
        $uname1 = "anditest{$suffix}";
        $uname2 = "sititest{$suffix}";
        $testPlate = 'B 7788 MOB';
        $testPlateClean = 'B7788MOB';

        try {
            // 1. Health endpoint
            $this->getJson('/api/v2/health')
                ->assertStatus(200)
                ->assertJsonPath('success', true);

            // 2. Register Member 1 & Member 2 + Login (mendapat Signed Bearer Token)
            $reg1 = $this->postJson('/api/v2/auth/register', [
                'nama_lengkap' => 'Andi Pratama',
                'email' => $email1,
                'username' => $uname1,
                'password' => 'secret123',
            ])->assertStatus(201)->assertJsonPath('success', true);
            $user1Id = $reg1->json('user.id_user');
            $token1 = $reg1->json('token');
            $this->assertNotEmpty($token1);

            $reg2 = $this->postJson('/api/v2/auth/register', [
                'nama_lengkap' => 'Siti Rahayu',
                'email' => $email2,
                'username' => $uname2,
                'password' => 'secret123',
            ])->assertStatus(201)->assertJsonPath('success', true);
            $user2Id = $reg2->json('user.id_user');
            $token2 = $reg2->json('token');
            $this->assertNotEmpty($token2);

            $loginResp = $this->postJson('/api/v2/auth/login', [
                'identifier' => $uname1,
                'password' => 'secret123',
            ])->assertStatus(200)->assertJsonPath('user.role', 'member');
            $this->assertNotEmpty($loginResp->json('token'));

            // API Auth guards: tanpa token ditolak 401, akses akun orang lain ditolak 403
            $this->getJson("/api/v2/users/{$user1Id}/vehicles")->assertStatus(401);
            $this->withToken($token2)->getJson("/api/v2/users/{$user1Id}/vehicles")->assertStatus(403);

            // 3. Add Vehicle (Owner) & Join via Family Code (UJI-13)
            $veh1 = $this->withToken($token1)->postJson('/api/v2/vehicles', [
                'id_user' => $user1Id,
                'plat_nomor' => $testPlate,
                'jenis_kendaraan' => 'mobil',
                'warna' => 'Silver',
            ])->assertStatus(201)->assertJsonPath('success', true);
            $familyCode = $veh1->json('data.kode_keluarga');
            $this->assertNotEmpty($familyCode);

            $this->withToken($token2)->postJson('/api/v2/vehicles', [
                'id_user' => $user2Id,
                'plat_nomor' => $testPlate,
                'jenis_kendaraan' => 'mobil',
                'kode_keluarga' => $familyCode,
            ])->assertStatus(200)->assertJsonPath('success', true);

            $this->withToken($token1)->getJson("/api/v2/users/{$user1Id}/vehicles")
                ->assertStatus(200)
                ->assertJsonPath('data.0.linked_count', 2);

            // 3b. Primary Owner removes Family Member (rotates Family Code) + old code rejected + rejoin & Leave Vehicle
            $remResp = $this->withToken($token1)->postJson('/api/v2/vehicles/remove', [
                'id_user' => $user1Id,
                'plat_nomor' => $testPlate,
                'target_user_id' => $user2Id,
            ])->assertStatus(200)->assertJsonPath('success', true);
            $newFamilyCode = $remResp->json('data.kode_keluarga');
            $this->assertNotEmpty($newFamilyCode);
            $this->assertNotEquals($familyCode, $newFamilyCode);

            // Kode lama wajib ditolak setelah anggota dikeluarkan
            $this->withToken($token2)->postJson('/api/v2/vehicles', [
                'id_user' => $user2Id,
                'plat_nomor' => $testPlate,
                'jenis_kendaraan' => 'mobil',
                'kode_keluarga' => $familyCode,
            ])->assertStatus(403);

            // Bergabung lagi dengan kode baru, lalu anggota keluar sendiri (Leave Vehicle)
            $this->withToken($token2)->postJson('/api/v2/vehicles', [
                'id_user' => $user2Id,
                'plat_nomor' => $testPlate,
                'jenis_kendaraan' => 'mobil',
                'kode_keluarga' => $newFamilyCode,
            ])->assertStatus(200)->assertJsonPath('success', true);

            $this->withToken($token2)->postJson('/api/v2/vehicles/remove', [
                'id_user' => $user2Id,
                'plat_nomor' => $testPlate,
            ])->assertStatus(200)->assertJsonPath('success', true);

            $this->withToken($token1)->getJson("/api/v2/users/{$user1Id}/vehicles")
                ->assertStatus(200)
                ->assertJsonPath('data.0.linked_count', 1);

            // 4. Fetch Locations & 2x6 Slots
            $this->getJson('/api/v2/locations')
                ->assertStatus(200)
                ->assertJsonPath('success', true);

            $startTime = Carbon::now('Asia/Jakarta')->addMinutes(20)->toIso8601String();
            $slotsResp = $this->getJson('/api/v2/locations/LOC_BXC/slots?jenis=mobil&durasi_jam=2&waktu_mulai=' . urlencode($startTime))
                ->assertStatus(200)
                ->assertJsonPath('success', true);
            $recommendedSlot = $slotsResp->json('data.recommended_slot');
            $this->assertNotEmpty($recommendedSlot);

            // 5. Security checks on booking: unowned plate (403) & past time (422)
            $this->withToken($token1)->postJson('/api/v2/bookings', [
                'id_lokasi' => 'LOC_BXC',
                'id_user' => $user1Id,
                'plat_nomor' => 'B 9999 UNW',
                'waktu_mulai' => $startTime,
                'durasi_jam' => 1,
                'jenis_kendaraan' => 'mobil',
            ])->assertStatus(403);

            $pastTime = Carbon::now('Asia/Jakarta')->subHours(2)->toIso8601String();
            $this->withToken($token1)->postJson('/api/v2/bookings', [
                'id_lokasi' => 'LOC_BXC',
                'id_user' => $user1Id,
                'plat_nomor' => $testPlate,
                'waktu_mulai' => $pastTime,
                'durasi_jam' => 1,
                'jenis_kendaraan' => 'mobil',
            ])->assertStatus(422);

            // Create Booking (UJI-05, UJI-12, UJI-20)
            $bookResp = $this->withToken($token1)->postJson('/api/v2/bookings', [
                'id_lokasi' => 'LOC_BXC',
                'id_user' => $user1Id,
                'plat_nomor' => $testPlate,
                'waktu_mulai' => $startTime,
                'durasi_jam' => 2,
                'id_slot' => $recommendedSlot,
                'jenis_kendaraan' => 'mobil',
            ])->assertStatus(201)->assertJsonPath('success', true);
            $bookingId = $bookResp->json('data.id_parkir');

            // Second active booking by same member must be rejected (UJI-20)
            $this->withToken($token1)->postJson('/api/v2/bookings', [
                'id_lokasi' => 'LOC_BXC',
                'id_user' => $user1Id,
                'plat_nomor' => 'B 9999 OTH',
                'waktu_mulai' => $startTime,
                'durasi_jam' => 1,
                'jenis_kendaraan' => 'mobil',
            ])->assertStatus(409);

            // 6. Active Ticket (Opsi A Payment-First: status awal menunggu_bayar & slot tetap HIJAU sebelum bayar!)
            $this->withToken($token1)->getJson("/api/v2/users/{$user1Id}/active-ticket")
                ->assertStatus(200)
                ->assertJsonPath('data.active_ticket.id_parkir', $bookingId)
                ->assertJsonPath('data.active_ticket.status_parkir', 'menunggu_bayar');

            $fbCheck = app(FirebaseService::class);
            $fbCheck->setBypassCache(true);
            $slotBeforePay = $fbCheck->get("master_slot_parkir/LOC_BXC/{$recommendedSlot}");
            $this->assertSame('hijau', $slotBeforePay['status_lampu'] ?? null);
            $fbCheck->setBypassCache(false);

            // Booking yang belum dibayar wajib ditolak masuk di Gate In
            $unpaidGateIn = app(\App\Services\ParkingService::class)->processGateIn(
                'LOC_BXC',
                $bookingId,
                'mobil',
                ['id_user' => 'USR_ADMIN', 'role' => 'admin'],
                'SHF_TEST'
            );
            $this->assertFalse($unpaidGateIn['success']);
            $this->assertSame(422, $unpaidGateIn['status']);

            // User 2 tidak boleh membuat QRIS untuk tiket milik User 1 (403)
            $this->withToken($token2)->postJson("/api/v2/tickets/LOC_BXC/{$bookingId}/qris")->assertStatus(403);

            $qrisResp = $this->withToken($token1)->postJson("/api/v2/tickets/LOC_BXC/{$bookingId}/qris")
                ->assertStatus(200)
                ->assertJsonPath('success', true)
                ->assertJsonPath('already_paid', false)
                ->assertJsonPath('allow_sandbox_fallback', false);
            $this->assertNotEmpty($qrisResp->json('data.qr_string'));

            $orderId = $qrisResp->json('data.order_id');
            $grossAmount = (int)$qrisResp->json('data.gross_amount');

            // Sandbox simulate must be rejected by default (403) & forged webhook signature rejected (403)
            $this->withToken($token1)->postJson("/api/v2/tickets/LOC_BXC/{$bookingId}/qris/check", [
                'order_id' => $orderId,
                'amount' => $grossAmount,
                'simulate' => true,
            ])->assertStatus(403);

            $this->postJson('/api/v2/payment/midtrans-callback', [
                'order_id' => $orderId,
                'status_code' => '200',
                'gross_amount' => (string)$grossAmount,
                'transaction_status' => 'settlement',
                'signature_key' => 'forged-signature',
            ])->assertStatus(403);

            // Enable sandbox fallback explicitly for test confirmation + verify promotion to booked & orange slot + anti-double-count idempotency
            config(['midtrans.allow_sandbox_fallback' => true]);
            $this->withToken($token1)->postJson("/api/v2/tickets/LOC_BXC/{$bookingId}/qris/check", [
                'order_id' => $orderId,
                'amount' => $grossAmount,
                'simulate' => true,
            ])->assertStatus(200)->assertJsonPath('paid', true);

            // Setelah lunas QRIS -> status menjadi booked & slot menyala oranye (karena dalam jendela H-30 menit)
            $this->withToken($token1)->getJson("/api/v2/users/{$user1Id}/active-ticket")
                ->assertStatus(200)
                ->assertJsonPath('data.active_ticket.status_parkir', 'booked');

            $fbCheck->setBypassCache(true);
            $slotAfterPay = $fbCheck->get("master_slot_parkir/LOC_BXC/{$recommendedSlot}");
            $this->assertSame('oranye', $slotAfterPay['status_lampu'] ?? null);
            $fbCheck->setBypassCache(false);

            $dup = app(\App\Services\ParkingService::class)->markQrisPaid('LOC_BXC', $bookingId, $grossAmount, $orderId);
            $this->assertTrue($dup['duplicate'] ?? false);
            $this->assertSame($grossAmount, (int)($dup['data']['nominal_bayar_qris'] ?? 0));
            config(['midtrans.allow_sandbox_fallback' => false]);

            // 7. Cancel booking cleanly + cek endpoint khusus riwayat transaksi Member
            $this->withToken($token1)->postJson("/api/v2/bookings/LOC_BXC/{$bookingId}/cancel", [
                'id_user' => $user1Id,
            ])->assertStatus(200)->assertJsonPath('success', true);

            $this->withToken($token1)->getJson("/api/v2/users/{$user1Id}/active-ticket")
                ->assertStatus(200)
                ->assertJsonPath('data.active_ticket', null);

            $this->withToken($token1)->getJson("/api/v2/users/{$user1Id}/transactions")
                ->assertStatus(200)
                ->assertJsonPath('success', true)
                ->assertJsonPath('data.transactions.0.id_parkir', $bookingId);

            // 8. Staff NFC Open Shift via unregistered card returns 404 English message
            $this->postJson('/api/v2/shift/nfc-open', [
                'kartu_uid_nfc' => 'UNREGISTERED-CARD',
            ])->assertStatus(404)->assertJsonPath('success', false);
        } finally {
            // Non-destructive cleanup: hapus HANYA data uji milik test ini, jangan reset database!
            $fb = app(FirebaseService::class);
            $cleanup = [
                'idx_email/' . FirebaseService::emailIndexKey($email1) => null,
                'idx_email/' . FirebaseService::emailIndexKey($email2) => null,
                "master_kendaraan/{$testPlateClean}" => null,
                "idx_active_plate/{$testPlateClean}" => null,
            ];
            if ($user1Id) {
                $cleanup["master_user/{$user1Id}"] = null;
                $cleanup['master_user_kendaraan/' . FirebaseService::userVehicleKey($user1Id, $testPlateClean)] = null;
            }
            if ($user2Id) {
                $cleanup["master_user/{$user2Id}"] = null;
                $cleanup['master_user_kendaraan/' . FirebaseService::userVehicleKey($user2Id, $testPlateClean)] = null;
            }
            if ($bookingId) {
                $cleanup["trx_parkir/LOC_BXC/{$bookingId}"] = null;
            }
            if ($recommendedSlot) {
                $slotNow = $fb->get("master_slot_parkir/LOC_BXC/{$recommendedSlot}");
                if (is_array($slotNow) && ($slotNow['plat_nomor_terisi'] ?? '') === $testPlateClean) {
                    $cleanup["master_slot_parkir/LOC_BXC/{$recommendedSlot}/status_lampu"] = 'hijau';
                    $cleanup["master_slot_parkir/LOC_BXC/{$recommendedSlot}/plat_nomor_terisi"] = '';
                }
            }
            $fb->patchRoot($cleanup);
        }
    }
}
