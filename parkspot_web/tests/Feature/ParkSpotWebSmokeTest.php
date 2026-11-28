<?php

namespace Tests\Feature;

use App\Services\FirebaseService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class ParkSpotWebSmokeTest extends TestCase
{
    protected function tearDown(): void
    {
        // Kembalikan Firebase ke state bersih (0 data dummy) setelah seluruh test selesai
        parent::tearDown();
    }

    public function test_clean_state_login_and_full_end_to_end_ukk_flows(): void
    {
        try {
            // Pastikan mulai dari state bersih murni (0 transaksi/shift/log/kendaraan dummy)
            Artisan::call('parkspot:seed-firebase');

            // 1. Login page bersih tanpa blok dummy + uji gagal login (Pseudocode 1 Proposal)
            $this->get('/login')
                ->assertStatus(200)
                ->assertSee('Masuk menggunakan akun staf terdaftar.')
                ->assertDontSee('Akun Uji Cepat');

            $this->post('/login', [
                'identifier' => 'tidakada',
                'password' => 'salah123',
            ])->assertRedirect('/login')->assertSessionHas('error', 'Username atau password salah.');

            // 2. Login Admin -> cek semua halaman & empty state riil
            $this->post('/login', [
                'identifier' => 'admin',
                'password' => 'admin123',
            ])->assertRedirect(route('admin.denah'));

            $this->get(route('admin.denah'))->assertStatus(200)->assertSee('Denah');
            $this->get(route('admin.master', ['tab' => 'lokasi-tarif']))->assertStatus(200)->assertSee('Daftar Lokasi Mal');
            $this->get(route('admin.master', ['tab' => 'area-slot']))->assertStatus(200)->assertSee('Daftar Area / Lantai');
            $this->get(route('admin.master', ['tab' => 'kendaraan']))->assertStatus(200)->assertSee('Belum ada data kendaraan terdaftar.');
            $this->get(route('admin.master', ['tab' => 'user-nfc']))->assertStatus(200)->assertSee('Daftar Pengguna');
            $this->get(route('admin.shift', ['tab' => 'berjalan']))->assertStatus(200)->assertSee('Petugas Shift Aktif');
            $this->get(route('admin.shift', ['tab' => 'riwayat']))->assertStatus(200)->assertSee('Riwayat Tutup Shift');

            // Log aktivitas: baca-only, tanpa CSV, filter tanggal jalan
            $this->get(route('admin.logs', ['tanggal' => '2020-01-01']))
                ->assertStatus(200)
                ->assertSee('Hanya Baca')
                ->assertSee('Tidak ada aktivitas.')
                ->assertDontSee('Unduh CSV');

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

            // 4. Admin buat jadwal shift hari ini untuk petugas + uji validasi anti-bentrok
            $today = Carbon::now('Asia/Jakarta')->toDateString();
            $this->post(route('admin.shift.jadwal'), [
                'id_lokasi' => 'LOC_BXC',
                'id_petugas' => 'USR_PTG_001',
                'nama_shift' => 'Shift 1 Pagi',
                'jam_mulai' => '07:00',
                'jam_selesai' => '15:00',
                'tanggal_tugas' => $today,
            ])->assertRedirect(route('admin.shift', ['lokasi' => 'LOC_BXC']))->assertSessionHas('success');

            // Jadwal bentrok harus ditolak (Sequence 14 Proposal)
            $this->post(route('admin.shift.jadwal'), [
                'id_lokasi' => 'LOC_BXC',
                'id_petugas' => 'USR_PTG_001',
                'nama_shift' => 'Shift 1 Pagi',
                'jam_mulai' => '07:00',
                'jam_selesai' => '15:00',
                'tanggal_tugas' => $today,
            ])->assertSessionHas('error');

            // Logout Admin
            $this->post('/logout')->assertRedirect('/login');

            // 5. Login Petugas -> karena belum buka shift, diarahkan ke pos.shift
            $this->post('/login', [
                'identifier' => 'petugas',
                'password' => 'petugas123',
            ])->assertRedirect(route('pos.shift'));

            $this->get(route('pos.shift'))->assertStatus(200)->assertSee('Buka shift kasir');

            // Buka shift via NFC
            $this->post(route('pos.shift.open'), [
                'metode_absen' => 'nfc',
                'nfc_uid' => 'NFC-PTG-001',
            ])->assertRedirect(route('pos.gate_in'));

            // Cek semua halaman POS + role guard
            $this->get(route('pos.gate_in'))->assertStatus(200)->assertSee('Catat kendaraan masuk');
            $this->get(route('pos.gate_out'))->assertStatus(200)->assertSee('Proses kendaraan keluar')->assertDontSee('Contoh uji cepat');
            $this->get(route('pos.denah'))->assertStatus(200)->assertSee('Denah');
            $this->get(route('pos.close_shift'))->assertStatus(200)->assertSee('Ringkasan sesi shift');
            $this->get(route('admin.denah'))->assertRedirect(route('pos.gate_in'))->assertSessionHas('error');

            // 6. Proses Gate In nyata (UJI-03) -> ambil id_parkir & token dari Firebase
            $this->post(route('pos.gate_in.post'), [
                'plat_or_qr' => 'B 9191 TST',
                'jenis_kendaraan' => 'mobil',
            ])->assertSessionHas('success');

            $fb = app(FirebaseService::class);
            $fb->setBypassCache(true);
            $trxMap = $fb->get('trx_parkir/LOC_BXC') ?? [];
            $this->assertNotEmpty($trxMap);
            $trx = reset($trxMap);
            $idParkir = $trx['id_parkir'];
            $token = $trx['guest_token'];
            $fb->setBypassCache(false);

            // 7. Uji Guest Anti-IDOR (UJI-11) & Karcis Digital + PDF 58mm
            $guestBase = "/guest/LOC_BXC/{$idParkir}";
            $this->get($guestBase)->assertStatus(403);
            $this->get($guestBase . '?t=salah_token')->assertStatus(403);
            $this->get($guestBase . '?t=' . $token)->assertStatus(200)->assertSee('B 9191 TST');
            $this->get($guestBase . '/denah?t=' . $token)->assertStatus(200)->assertSee('B 9191 TST');
            $this->get($guestBase . '/qris?t=' . $token)->assertStatus(200)->assertSee('Konfirmasi Pembayaran (Sandbox)');

            $pdfKarcis = $this->get("/receipt/entry/LOC_BXC/{$idParkir}/pdf?t={$token}");
            $pdfKarcis->assertStatus(200);
            $this->assertStringContainsString('application/pdf', (string)$pdfKarcis->headers->get('content-type'));

            // 8. Proses Gate Out tunai (UJI-06) + cek UJI-11 (karcis selesai ditolak di Guest)
            $this->post(route('pos.gate_out.post'), [
                'query' => $idParkir,
                'metode_bayar' => 'tunai',
            ])->assertSessionHas('success');

            $this->get($guestBase . '?t=' . $token)->assertStatus(403);

            // 9. Tutup Shift (UJI-14)
            $this->post(route('pos.close_shift.post'), [
                'uang_fisik_setor' => 5000,
                'metode_absen_tutup' => 'nfc',
                'nfc_uid' => 'NFC-PTG-001',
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
                ->assertSee('Rekap pendapatan')
                ->assertSee('5.000');

            $this->get(route('owner.shift'))->assertStatus(200)->assertSee('Tutup Paksa Shift Darurat');

            $pdf = $this->get(route('owner.rekap.pdf', ['tanggal_mulai' => $today, 'tanggal_selesai' => $today]));
            $pdf->assertStatus(200);
            $this->assertStringContainsString('application/pdf', (string)$pdf->headers->get('content-type'));

            $xlsx = $this->get(route('owner.rekap.excel', ['tanggal_mulai' => $today, 'tanggal_selesai' => $today]));
            $xlsx->assertStatus(200);
            $this->assertStringContainsString('.xlsx', (string)$xlsx->headers->get('content-disposition'));
        } finally {
            // Selalu kembalikan Firebase ke state bersih (0 data uji tertinggal)
            Artisan::call('parkspot:seed-firebase');
        }
    }
}
