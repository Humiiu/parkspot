<?php

namespace App\Services;

use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use chillerlan\QRCode\Common\EccLevel;
use chillerlan\QRCode\Output\QRMarkupSVG;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;

class ReceiptService
{
    public const PAPER_WIDTH_PT = 164.41; // 58mm dalam satuan points (DomPDF)

    public function __construct(protected FirebaseService $firebase) {}

    /**
     * Generate QR Code Base64 SVG data URI (tajam di browser & DomPDF tanpa perlu ekstensi GD/Imagick).
     */
    public function generateQrDataUri(string $data): string
    {
        $options = new QROptions([
            'outputInterface' => QRMarkupSVG::class,
            'eccLevel' => EccLevel::M,
            'scale' => 5,
            'outputBase64' => true,
            'svgAddXmlHeader' => true,
        ]);

        return (new QRCode($options))->render($data);
    }

    /**
     * Bangun payload data terstruktur untuk pratinjau/cetak Karcis Masuk & Struk Keluar 58mm.
     */
    public function buildReceiptData(string $type, string $idLokasi, array $trx, ?string $namaPetugas = null): array
    {
        $lokasi = $this->firebase->get("master_lokasi/{$idLokasi}") ?? [];
        $slot = !empty($trx['id_slot'])
            ? ($this->firebase->get("master_slot_parkir/{$idLokasi}/{$trx['id_slot']}") ?? [])
            : [];
        $zona = !empty($slot['id_zona'])
            ? ($this->firebase->get("master_zona_parkir/{$idLokasi}/{$slot['id_zona']}") ?? [])
            : [];
        $area = !empty($zona['id_area'])
            ? ($this->firebase->get("master_area_parkir/{$idLokasi}/{$zona['id_area']}") ?? [])
            : [];

        $idParkir = $trx['id_parkir'] ?? 'TRX-UNKNOWN';
        $guestToken = $trx['guest_token'] ?? '';
        $guestUrl = url("/guest/{$idLokasi}/{$idParkir}") . ($guestToken ? "?t={$guestToken}" : '');

        $waktuMasuk = !empty($trx['waktu_masuk'])
            ? Carbon::parse($trx['waktu_masuk'], 'Asia/Jakarta')->format('d/m/Y H:i')
            : Carbon::now('Asia/Jakarta')->format('d/m/Y H:i');

        $waktuKeluar = !empty($trx['waktu_keluar'])
            ? Carbon::parse($trx['waktu_keluar'], 'Asia/Jakarta')->format('d/m/Y H:i')
            : '';

        $reprintCount = (int)($trx['reprint_count'] ?? 0);
        $isEntry = $type === 'entry';

        $logoMonoSvgPath = public_path('images/logos/parkspot_logo_mono_58mm.svg');
        $logoMonoBase64 = file_exists($logoMonoSvgPath)
            ? 'data:image/svg+xml;base64,' . base64_encode((string)file_get_contents($logoMonoSvgPath))
            : null;

        $rawMethod = strtolower((string)($trx['metode_bayar'] ?? 'tunai'));
        $methodLabel = match ($rawMethod) {
            'tunai' => 'CASH',
            'qris' => 'QRIS',
            'qris+tunai' => 'QRIS + CASH',
            default => strtoupper($rawMethod ?: 'CASH'),
        };

        return [
            'type' => $isEntry ? 'entry' : 'exit',
            'id_parkir' => $idParkir,
            'id_lokasi' => $idLokasi,
            'nama_lokasi' => strtoupper($lokasi['nama_lokasi'] ?? 'BINTARO JAYA XCHANGE MALL'),
            'plat_formatted' => FirebaseService::formatPlate($trx['plat_nomor_clean'] ?? ''),
            'jenis_kendaraan' => strtolower((string)($trx['jenis_kendaraan'] ?? 'mobil')) === 'motor' ? 'Motorcycle' : 'Car',
            'tipe_pengunjung' => !empty($trx['id_user']) ? 'Member' : 'Guest',
            'nama_area' => $area['nama_area'] ?? 'Basement B1',
            'nama_zona' => $zona['nama_zona'] ?? 'Zone A',
            'id_slot' => $trx['id_slot'] ?? '-',
            'waktu_masuk' => $waktuMasuk,
            'waktu_keluar' => $waktuKeluar,
            'durasi_jam' => (int)($trx['durasi_jam'] ?? 1),
            'biaya_total' => (int)($trx['biaya_total'] ?? 0),
            'denda_overstay' => (int)($trx['denda_overstay'] ?? 0),
            'nominal_bayar_qris' => (int)($trx['nominal_bayar_qris'] ?? 0),
            'sisa_tunai' => max(0, (int)($trx['biaya_total'] ?? 0) - (int)($trx['nominal_bayar_qris'] ?? 0)),
            'metode_bayar' => $methodLabel,
            'status_bayar' => strtoupper((string)($trx['status_bayar'] ?? 'PAID')),
            'reprint_count' => $reprintCount,
            'is_reprint' => $reprintCount > 0,
            'relocated_from' => $trx['relocated_from'] ?? '',
            'petugas' => $namaPetugas ?? 'Gate Staff',
            'guest_url' => $guestUrl,
            'qr_data_uri' => $isEntry ? $this->generateQrDataUri($guestUrl) : null,
            'logo_mono_base64' => $logoMonoBase64,
        ];
    }

    /**
     * Generate PDF 58mm tinggi dinamis (lebar 164.41 pt, tinggi dihitung otomatis agar tidak terpotong / boros kertas).
     */
    public function generatePdf58mm(array $receiptData)
    {
        // Hitung tinggi kertas dinamis berdasarkan tipe struk & baris tambahan
        $heightPt = $receiptData['type'] === 'entry' ? 340 : 285;
        if (!empty($receiptData['is_reprint'])) {
            $heightPt += 22;
        }
        if (!empty($receiptData['relocated_from'])) {
            $heightPt += 24;
        }
        if (($receiptData['nominal_bayar_qris'] ?? 0) > 0 && ($receiptData['sisa_tunai'] ?? 0) > 0) {
            $heightPt += 28;
        }

        return Pdf::loadView('receipts.thermal-58mm-pdf', ['r' => $receiptData])
            ->setPaper([0, 0, self::PAPER_WIDTH_PT, $heightPt], 'portrait');
    }
}
