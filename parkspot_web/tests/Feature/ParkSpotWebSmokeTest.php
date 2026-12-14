<?php

namespace Tests\Feature;

use App\Services\FirebaseService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ParkSpotWebSmokeTest extends TestCase
{
    public function test_clean_state_login_and_full_end_to_end_ukk_flows(): void
    {
        $fb = app(FirebaseService::class);
        $suffix = strtoupper(substr(md5((string)microtime(true)), 0, 5));
        $smokeStaffId = "USR_PTG_SMK_{$suffix}";
        $smokeStaffEmail = strtolower("smoke.{$suffix}@parkspot.id");
        $smokeStaffUser = strtolower("smokestaff{$suffix}");
        $smokeNfcUid = "NFC-SMK-{$suffix}";
        $idParkir = null;
        $usedSlotId = null;

        try {
            // Non-destructive setup: buat 1 akun petugas uji terisolasi tanpa menyentuh akun/data live!
            $fb->patchRoot([
                "master_user/{$smokeStaffId}" => [
                    'id_user' => $smokeStaffId,
                    'nama_lengkap' => 'Petugas Smoke Test',
                    'email' => $smokeStaffEmail,
                    'username' => $smokeStaffUser,
                    'password_hash' => Hash::make('petugas123'),
                    'kartu_uid_nfc' => $smokeNfcUid,
                    'role' => 'petugas',
                    'assigned_id_lokasi' => 'LOC_BXC',
                    'status_aktif' => true,
                ],
                'idx_email/' . FirebaseService::emailIndexKey($smokeStaffEmail) => $smokeStaffId,
            ]);

            // 1. Login page bersih tanpa blok dummy + uji gagal login
            $this->get('/login')
                ->assertStatus(200)
                ->assertSee('Sign in with your staff account.')
                ->assertDontSee('Akun Uji Cepat');

            $this->post('/login', [
                'identifier' => 'tidakada',
                'password' => 'salah123',
            ])->assertRedirect('/login')->assertSessionHas('error', 'Invalid username or password.');

            // 2. Login Admin -> cek semua halaman utama
            $this->post('/login', [
                'identifier' => 'admin',
                'password' => 'admin123',
            ])->assertRedirect(route('admin.denah'));

            $this->get(route('admin.denah'))->assertStatus(200)->assertSee('Parking Map');
            $this->get(route('admin.transactions'))->assertStatus(200)->assertSee('Transaction History')->assertSee('Transaction Ledger');
            $this->get(route('admin.master', ['tab' => 'lokasi-tarif']))->assertStatus(200)->assertSee('Locations &amp; Rates', false);
            $this->get(route('admin.master', ['tab' => 'area-slot']))->assertStatus(200)->assertSee('Areas / Floors');
            $this->get(route('admin.master', ['tab' => 'kendaraan']))->assertStatus(200)->assertSee('Vehicles');
            $this->get(route('admin.master', ['tab' => 'user-nfc']))
                ->assertStatus(200)
                ->assertSee('Users')
                ->assertSee('Protected')
                ->assertDontSee('<option value="owner">', false);

            // RBAC: Admin tidak boleh mengubah akun Owner atau membuat role Owner
            $this->post(route('admin.master.user'), [
                'id_user' => 'USR_OWNER',
                'nama_lengkap' => 'Owner Dibajak',
                'email' => 'owner@parkspot.id',
                'username' => 'owner',
                'role' => 'admin',
                'status_aktif' => 1,
            ])->assertSessionHas('error', 'Admin cannot modify an Owner account.');

            $this->post(route('admin.master.user'), [
                'nama_lengkap' => 'Fake Owner',
                'email' => 'fake.owner@parkspot.id',
                'username' => 'fakeowner',
                'role' => 'owner',
                'status_aktif' => 1,
            ])->assertSessionHasErrors('role');
            $this->get(route('admin.shift', ['tab' => 'berjalan']))->assertStatus(200)->assertSee('Active Shifts');
            $this->get(route('admin.shift', ['tab' => 'riwayat']))->assertStatus(200)->assertSee('Closed Shifts');

            // Log aktivitas: baca-only, tanpa CSV, filter tanggal jalan
            $this->get(route('admin.logs', ['tanggal' => '2020-01-01']))
                ->assertStatus(200)
                ->assertSee('Read-Only')
                ->assertSee('No activity found.')
                ->assertDontSee('Export CSV');

            // 3. Admin CRUD Kendaraan (Tambah -> Cek -> Hapus)
            $this->post(route('admin.master.kendaraan'), [
                'id_lokasi' => 'LOC_BXC',
                'plat_nomor' => 'B 7788 UJI',
                'jenis_kendaraan' => 'mobil',
                'warna' => 'Putih',
            ])->assertRedirect(route('admin.master', ['lokasi' => 'LOC_BXC', 'tab' => 'kendaraan']));

            $this->get(route('admin.master', ['lokasi' => 'LOC_BXC', 'tab' => 'kendaraan']))
                ->assertStatus(200)
                ->assertSee('B 7788 UJI');

            $this->post(route('admin.master.kendaraan.delete'), [
                'id_lokasi' => 'LOC_BXC',
                'plat_nomor' => 'B7788UJI',
            ])->assertRedirect(route('admin.master', ['lokasi' => 'LOC_BXC', 'tab' => 'kendaraan']));

            // 4. Admin buat jadwal shift hari ini untuk petugas uji + uji validasi anti-bentrok
            $today = Carbon::now('Asia/Jakarta')->toDateString();
            $this->post(route('admin.shift.jadwal'), [
                'id_lokasi' => 'LOC_BXC',
                'id_petugas' => $smokeStaffId,
                'nama_shift' => 'Shift 1 Pagi',
                'jam_mulai' => '07:00',
                'jam_selesai' => '15:00',
                'tanggal_tugas' => $today,
            ])->assertRedirect(route('admin.shift', ['lokasi' => 'LOC_BXC']))->assertSessionHas('success');

            // Jadwal bentrok harus ditolak (Sequence 14 Proposal)
            $this->post(route('admin.shift.jadwal'), [
                'id_lokasi' => 'LOC_BXC',
                'id_petugas' => $smokeStaffId,
                'nama_shift' => 'Shift 1 Pagi',
                'jam_mulai' => '07:00',
                'jam_selesai' => '15:00',
                'tanggal_tugas' => $today,
            ])->assertSessionHas('error');

            // Logout Admin
            $this->post('/logout')->assertRedirect('/login');

            // 5. Login Petugas uji -> karena belum buka shift, diarahkan ke pos.shift
            $this->post('/login', [
                'identifier' => $smokeStaffUser,
                'password' => 'petugas123',
            ])->assertRedirect(route('pos.shift'));

            $this->get(route('pos.shift'))->assertStatus(200)->assertSee('Open Shift');

            // Buka shift via NFC
            $this->post(route('pos.shift.open'), [
                'metode_absen' => 'nfc',
                'nfc_uid' => $smokeNfcUid,
            ])->assertRedirect(route('pos.gate_in'));

            // Cek semua halaman POS + role guard
            $this->get(route('pos.gate_in'))->assertStatus(200)->assertSee('Vehicle Check-In');
            $this->get(route('pos.gate_out'))->assertStatus(200)->assertSee('Vehicle Check-Out')->assertDontSee('Contoh uji cepat');
            $this->get(route('pos.history'))->assertStatus(200)->assertSee('Shift Transaction History');
            $this->get(route('pos.denah'))->assertStatus(200)->assertSee('Parking Map');
            $this->get(route('pos.close_shift'))->assertStatus(200)->assertSee('Shift Summary');
            $this->get(route('admin.denah'))->assertRedirect(route('pos.gate_in'))->assertSessionHas('error');

            // 6. Proses Gate In nyata (UJI-03) -> ambil id_parkir & token dari Firebase
            $this->post(route('pos.gate_in.post'), [
                'plat_or_qr' => 'B 9191 TST',
                'jenis_kendaraan' => 'mobil',
            ])->assertSessionHas('success');

            $fb->setBypassCache(true);
            $trxMap = $fb->get('trx_parkir/LOC_BXC') ?? [];
            $trx = null;
            foreach ($trxMap as $t) {
                if (is_array($t) && ($t['plat_nomor_clean'] ?? '') === 'B9191TST' && ($t['status_parkir'] ?? '') === 'parkir') {
                    $trx = $t;
                    break;
                }
            }
            $this->assertNotNull($trx);
            $idParkir = $trx['id_parkir'];
            $usedSlotId = $trx['id_slot'] ?? null;
            $token = $trx['guest_token'];
            $fb->setBypassCache(false);

            // 7. Uji Guest Anti-IDOR (UJI-11) & Karcis Digital + PDF 58mm
            $guestBase = "/guest/LOC_BXC/{$idParkir}";
            $this->get($guestBase)->assertStatus(403);
            $this->get($guestBase . '?t=salah_token')->assertStatus(403);
            $this->get($guestBase . '?t=' . $token)->assertStatus(200)->assertSee('B 9191 TST');
            $this->get($guestBase . '/denah?t=' . $token)->assertStatus(200)->assertSee('B 9191 TST');
            $this->get($guestBase . '/qris?t=' . $token)
                ->assertStatus(200)
                ->assertSee('PARKSPOT QRIS')
                ->assertDontSee('Confirm Payment (Sandbox Fallback)');
            $this->post($guestBase . '/qris/simulate?t=' . $token)->assertStatus(403);

            $pdfKarcis = $this->get("/receipt/entry/LOC_BXC/{$idParkir}/pdf?t={$token}");
            $pdfKarcis->assertStatus(200);
            $this->assertStringContainsString('application/pdf', (string)$pdfKarcis->headers->get('content-type'));

            // 8. Uji anti-fraud Gate Out: sisa tagihan > 0 tidak boleh ditandai QRIS manual atau tunai kurang/kosong
            $this->post(route('pos.gate_out.post'), [
                'query' => $idParkir,
                'metode_bayar' => 'qris',
            ])->assertSessionHas('error');

            $this->post(route('pos.gate_out.post'), [
                'query' => $idParkir,
                'metode_bayar' => 'tunai',
            ])->assertSessionHas('error');

            $this->post(route('pos.gate_out.post'), [
                'query' => $idParkir,
                'metode_bayar' => 'tunai',
                'uang_diterima' => 1000,
            ])->assertSessionHas('error');

            // Pastikan slot tetap MERAH (tidak boleh kembali hijau sebelum pembayaran selesai!)
            $fb->setBypassCache(true);
            $slotWhileUnpaid = $fb->get("master_slot_parkir/LOC_BXC/{$usedSlotId}");
            $this->assertSame('merah', $slotWhileUnpaid['status_lampu'] ?? null);
            $fb->setBypassCache(false);

            // Proses Gate Out tunai dengan nominal cukup (UJI-06) + cek UJI-11 (karcis selesai ditolak di Guest)
            $this->post(route('pos.gate_out.post'), [
                'query' => $idParkir,
                'metode_bayar' => 'tunai',
                'uang_diterima' => 5000,
            ])->assertSessionHas('success');

            $this->get($guestBase . '?t=' . $token)->assertStatus(403);

            // 9. Tutup Shift (UJI-14)
            $this->post(route('pos.close_shift.post'), [
                'uang_fisik_setor' => 5000,
                'metode_absen_tutup' => 'nfc',
                'nfc_uid' => $smokeNfcUid,
                'catatan_berita_acara' => 'Uji tutup shift',
            ])->assertRedirect(route('pos.shift'));

            $this->post('/logout')->assertRedirect('/login');

            // 10. Login Owner -> Rekap rentang tanggal + Ekspor PDF & Excel
            $this->post('/login', [
                'identifier' => 'owner',
                'password' => 'owner123',
            ])->assertRedirect(route('owner.rekap'));

            $this->get(route('owner.rekap', ['tanggal_mulai' => $today, 'tanggal_selesai' => $today]))
                ->assertStatus(200)
                ->assertSee('Revenue Report');

            $this->get(route('owner.transactions'))
                ->assertStatus(200)
                ->assertSee('Transaction History')
                ->assertSee('Transaction Ledger');

            $this->get(route('owner.shift'))->assertStatus(200)->assertSee('Force Close Shift');

            $pdf = $this->get(route('owner.rekap.pdf', ['tanggal_mulai' => $today, 'tanggal_selesai' => $today]));
            $pdf->assertStatus(200);
            $this->assertStringContainsString('application/pdf', (string)$pdf->headers->get('content-type'));

            $xlsx = $this->get(route('owner.rekap.excel', ['tanggal_mulai' => $today, 'tanggal_selesai' => $today]));
            $xlsx->assertStatus(200);
            $this->assertStringContainsString('spreadsheetml', (string)$xlsx->headers->get('content-type'));
        } finally {
            // Non-destructive cleanup: hapus HANYA data uji yang dibuat test ini, jangan pernah reset Firebase!
            $fb->setBypassCache(true);
            $cleanup = [
                "master_user/{$smokeStaffId}" => null,
                'idx_email/' . FirebaseService::emailIndexKey($smokeStaffEmail) => null,
                'master_kendaraan/B7788UJI' => null,
                'master_kendaraan/B9191TST' => null,
                'idx_active_plate/B9191TST' => null,
            ];
            if ($idParkir) {
                $cleanup["trx_parkir/LOC_BXC/{$idParkir}"] = null;
            }
            if ($usedSlotId) {
                $slotNow = $fb->get("master_slot_parkir/LOC_BXC/{$usedSlotId}");
                if (is_array($slotNow) && ($slotNow['plat_nomor_terisi'] ?? '') === 'B9191TST') {
                    $cleanup["master_slot_parkir/LOC_BXC/{$usedSlotId}/status_lampu"] = 'hijau';
                    $cleanup["master_slot_parkir/LOC_BXC/{$usedSlotId}/plat_nomor_terisi"] = '';
                }
            }
            foreach (($fb->get('master_jadwal_shift/LOC_BXC') ?? []) as $jid => $j) {
                if (is_array($j) && ($j['id_petugas'] ?? '') === $smokeStaffId) {
                    $cleanup["master_jadwal_shift/LOC_BXC/{$jid}"] = null;
                }
            }
            foreach (($fb->get('trx_shift_petugas/LOC_BXC') ?? []) as $sid => $s) {
                if (is_array($s) && ($s['id_petugas'] ?? '') === $smokeStaffId) {
                    $cleanup["trx_shift_petugas/LOC_BXC/{$sid}"] = null;
                }
            }
            $fb->patchRoot($cleanup);
            $fb->setBypassCache(false);
        }
    }
}
