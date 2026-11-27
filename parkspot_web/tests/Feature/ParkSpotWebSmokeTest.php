<?php

namespace Tests\Feature;

use Tests\TestCase;

class ParkSpotWebSmokeTest extends TestCase
{
    public function test_login_page_and_uji10_nonaktif_blocked(): void
    {
        $this->get('/login')->assertStatus(200)->assertSee('Masuk menggunakan akun staf terdaftar.');

        // UJI-10: Akun nonaktif harus ditolak saat login
        $res = $this->post('/login', [
            'identifier' => 'nonaktif',
            'password' => 'member123',
        ]);
        $res->assertRedirect('/login');
        $res->assertSessionHas('error');
    }

    public function test_guest_ticket_anti_idor_and_mobile_flows(): void
    {
        $base = '/guest/LOC_BXC/TRX-20261127-042';
        $token = 'demo_token_b1945kps_32char_aman';

        // UJI-11: Token kosong / salah wajib 403
        $this->get($base)->assertStatus(403);
        $this->get($base . '?t=token_palsu_123')->assertStatus(403);

        // B1 Karcis Digital
        $this->get($base . '?t=' . $token)
            ->assertStatus(200)
            ->assertSee('B 1945 KPS')
            ->assertSee('Bayar Sekarang via QRIS');

        // B2 Denah 2x6 Guest (privasi: slot sendiri terlihat, tanpa overstay/plat lain)
        $this->get($base . '/denah?t=' . $token)
            ->assertStatus(200)
            ->assertSee('B 1945 KPS')
            ->assertDontSee('Overstay');

        // B3a QRIS Sandbox
        $this->get($base . '/qris?t=' . $token)
            ->assertStatus(200)
            ->assertSee('Simulasi Pembayaran Berhasil');

        // Struk 58mm PDF (Guest dengan token sah)
        $pdfRes = $this->get('/receipt/entry/LOC_BXC/TRX-20261127-042/pdf?t=' . $token);
        $pdfRes->assertStatus(200);
        $this->assertStringContainsString('application/pdf', (string)$pdfRes->headers->get('content-type'));
    }

    public function test_petugas_pos_all_pages(): void
    {
        $this->post('/login', [
            'identifier' => 'petugas',
            'password' => 'petugas123',
        ])->assertRedirect(route('pos.gate_in'));

        $this->get(route('pos.gate_in'))->assertStatus(200)->assertSee('Gerbang Masuk');
        $this->get(route('pos.gate_out'))->assertStatus(200)->assertSee('Gerbang Keluar');
        $this->get(route('pos.close_shift'))->assertStatus(200)->assertSee('Ringkasan sesi shift');
        $this->get(route('pos.denah'))->assertStatus(200)->assertSee('Denah slot parkir');

        // Role guard: Petugas ditolak saat membuka halaman Admin atau Owner (redirect + flash error)
        $this->get(route('admin.denah'))->assertRedirect(route('pos.gate_in'))->assertSessionHas('error');
        $this->get(route('owner.rekap'))->assertRedirect(route('pos.gate_in'))->assertSessionHas('error');
    }

    public function test_admin_all_pages_and_tabs(): void
    {
        $this->post('/login', [
            'identifier' => 'admin',
            'password' => 'admin123',
        ])->assertRedirect(route('admin.denah'));

        $this->get(route('admin.denah'))->assertStatus(200)->assertSee('Monitoring denah slot');
        $this->get(route('admin.master', ['tab' => 'lokasi-tarif']))->assertStatus(200)->assertSee('Daftar Lokasi Mall');
        $this->get(route('admin.master', ['tab' => 'area-slot']))->assertStatus(200)->assertSee('Tambah Zona');
        $this->get(route('admin.master', ['tab' => 'user-nfc']))->assertStatus(200)->assertSee('Pengguna & Kartu NFC');
        $this->get(route('admin.shift', ['tab' => 'berjalan']))->assertStatus(200)->assertSee('Petugas Shift Aktif');
        $this->get(route('admin.shift', ['tab' => 'riwayat']))->assertStatus(200)->assertSee('Riwayat Tutup Shift');
        $this->get(route('admin.logs'))
            ->assertStatus(200)
            ->assertSee('Hanya Baca')
            ->assertDontSee('Unduh CSV');
    }

    public function test_owner_pages_and_pdf_excel_exports(): void
    {
        $this->post('/login', [
            'identifier' => 'owner',
            'password' => 'owner123',
        ])->assertRedirect(route('owner.rekap'));

        $this->get(route('owner.rekap'))->assertStatus(200)->assertSee('Rekap pendapatan');
        $this->get(route('owner.shift'))->assertStatus(200)->assertSee('Tutup Paksa Shift Darurat');

        // Ekspor PDF A4 Landscape
        $pdf = $this->get(route('owner.rekap.pdf'));
        $pdf->assertStatus(200);
        $this->assertStringContainsString('application/pdf', (string)$pdf->headers->get('content-type'));

        // Ekspor Excel .xlsx asli (OpenSpout)
        $xlsx = $this->get(route('owner.rekap.excel'));
        $xlsx->assertStatus(200);
        $this->assertStringContainsString('.xlsx', (string)$xlsx->headers->get('content-disposition'));
    }
}
