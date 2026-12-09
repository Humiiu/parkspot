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

            // 2. Register Member 1 & Member 2 + Login
            $reg1 = $this->postJson('/api/v2/auth/register', [
                'nama_lengkap' => 'Andi Pratama',
                'email' => $email1,
                'username' => $uname1,
                'password' => 'secret123',
            ])->assertStatus(201)->assertJsonPath('success', true);
            $user1Id = $reg1->json('user.id_user');

            $reg2 = $this->postJson('/api/v2/auth/register', [
                'nama_lengkap' => 'Siti Rahayu',
                'email' => $email2,
                'username' => $uname2,
                'password' => 'secret123',
            ])->assertStatus(201)->assertJsonPath('success', true);
            $user2Id = $reg2->json('user.id_user');

            $this->postJson('/api/v2/auth/login', [
                'identifier' => $uname1,
                'password' => 'secret123',
            ])->assertStatus(200)->assertJsonPath('user.role', 'member');

            // 3. Add Vehicle (Owner) & Join via Family Code (UJI-13)
            $veh1 = $this->postJson('/api/v2/vehicles', [
                'id_user' => $user1Id,
                'plat_nomor' => $testPlate,
                'jenis_kendaraan' => 'mobil',
                'warna' => 'Silver',
            ])->assertStatus(201)->assertJsonPath('success', true);
            $familyCode = $veh1->json('data.kode_keluarga');
            $this->assertNotEmpty($familyCode);

            $this->postJson('/api/v2/vehicles', [
                'id_user' => $user2Id,
                'plat_nomor' => $testPlate,
                'jenis_kendaraan' => 'mobil',
                'kode_keluarga' => $familyCode,
            ])->assertStatus(200)->assertJsonPath('success', true);

            $this->getJson("/api/v2/users/{$user1Id}/vehicles")
                ->assertStatus(200)
                ->assertJsonPath('data.0.linked_count', 2);

            // 3b. Primary Owner removes Family Member (rotates Family Code) + old code rejected + rejoin & Leave Vehicle
            $remResp = $this->postJson('/api/v2/vehicles/remove', [
                'id_user' => $user1Id,
                'plat_nomor' => $testPlate,
                'target_user_id' => $user2Id,
            ])->assertStatus(200)->assertJsonPath('success', true);
            $newFamilyCode = $remResp->json('data.kode_keluarga');
            $this->assertNotEmpty($newFamilyCode);
            $this->assertNotEquals($familyCode, $newFamilyCode);

            // Kode lama wajib ditolak setelah anggota dikeluarkan
            $this->postJson('/api/v2/vehicles', [
                'id_user' => $user2Id,
                'plat_nomor' => $testPlate,
                'jenis_kendaraan' => 'mobil',
                'kode_keluarga' => $familyCode,
            ])->assertStatus(403);

            // Bergabung lagi dengan kode baru, lalu anggota keluar sendiri (Leave Vehicle)
            $this->postJson('/api/v2/vehicles', [
                'id_user' => $user2Id,
                'plat_nomor' => $testPlate,
                'jenis_kendaraan' => 'mobil',
                'kode_keluarga' => $newFamilyCode,
            ])->assertStatus(200)->assertJsonPath('success', true);

            $this->postJson('/api/v2/vehicles/remove', [
                'id_user' => $user2Id,
                'plat_nomor' => $testPlate,
            ])->assertStatus(200)->assertJsonPath('success', true);

            $this->getJson("/api/v2/users/{$user1Id}/vehicles")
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

            // 5. Create Booking (UJI-05, UJI-12, UJI-20)
            $bookResp = $this->postJson('/api/v2/bookings', [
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
            $this->postJson('/api/v2/bookings', [
                'id_lokasi' => 'LOC_BXC',
                'id_user' => $user1Id,
                'plat_nomor' => 'B 9999 OTH',
                'waktu_mulai' => $startTime,
                'durasi_jam' => 1,
                'jenis_kendaraan' => 'mobil',
            ])->assertStatus(409);

            // 6. Active Ticket + QRIS Charge + Sandbox Confirm
            $this->getJson("/api/v2/users/{$user1Id}/active-ticket")
                ->assertStatus(200)
                ->assertJsonPath('data.active_ticket.id_parkir', $bookingId)
                ->assertJsonPath('data.active_ticket.status_parkir', 'booked');

            $qrisResp = $this->postJson("/api/v2/tickets/LOC_BXC/{$bookingId}/qris")
                ->assertStatus(200)
                ->assertJsonPath('success', true)
                ->assertJsonPath('already_paid', false);
            $this->assertNotEmpty($qrisResp->json('data.qr_string'));

            $this->postJson("/api/v2/tickets/LOC_BXC/{$bookingId}/qris/check", [
                'order_id' => $qrisResp->json('data.order_id'),
                'amount' => $qrisResp->json('data.gross_amount'),
                'simulate' => true,
            ])->assertStatus(200)->assertJsonPath('paid', true);

            // 7. Cancel booking cleanly
            $this->postJson("/api/v2/bookings/LOC_BXC/{$bookingId}/cancel", [
                'id_user' => $user1Id,
            ])->assertStatus(200)->assertJsonPath('success', true);

            $this->getJson("/api/v2/users/{$user1Id}/active-ticket")
                ->assertStatus(200)
                ->assertJsonPath('data.active_ticket', null);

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
