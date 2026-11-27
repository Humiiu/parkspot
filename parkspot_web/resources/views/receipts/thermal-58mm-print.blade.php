<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Cetak Struk 58mm — {{ $r['id_parkir'] }}</title>
    <style>
        @page {
            size: 58mm auto;
            margin: 0;
        }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            width: 58mm;
            font-family: 'JetBrains Mono', 'Consolas', 'Courier New', monospace;
            font-size: 9.5pt;
            line-height: 1.35;
            color: #000000;
            background: #FFFFFF;
            padding: 3mm 2.5mm;
        }
        .center { text-align: center; }
        .bold { font-weight: 700; }
        .muted { font-size: 8pt; color: #222; }
        .divider { border-top: 1px dashed #000; margin: 2.5mm 0; }
        .plate { font-size: 13pt; font-weight: 700; letter-spacing: 0.04em; margin: 1.5mm 0; }
        .row { display: flex; justify-content: space-between; font-size: 8.5pt; margin: 0.8mm 0; }
        .reprint { border: 1px solid #000; padding: 0.8mm 2mm; display: inline-block; font-size: 8pt; font-weight: 700; margin-bottom: 2mm; }
        .qr { width: 32mm; height: 32mm; margin: 2mm auto; display: block; }
        .logo { max-width: 34mm; max-height: 9mm; margin: 0 auto 1.5mm; display: block; }
    </style>
</head>
<body>
    @if(!empty($r['is_reprint']))
        <div class="center"><span class="reprint">[CETAK ULANG #{{ $r['reprint_count'] }}]</span></div>
    @endif

    @if(!empty($r['logo_mono_base64']))
        <img src="{{ $r['logo_mono_base64'] }}" alt="PARKSPOT" class="logo">
    @else
        <div class="center bold">PARKSPOT</div>
    @endif
    <div class="center muted">{{ $r['nama_lokasi'] }}</div>
    <div class="divider"></div>

    <div class="center bold">{{ $r['type'] === 'entry' ? 'KARCIS MASUK PARKIR' : 'STRUK KELUAR PARKIR' }}</div>
    <div class="center muted">{{ $r['id_parkir'] }}</div>
    <div class="divider"></div>

    <div class="center plate">{{ $r['plat_formatted'] }}</div>

    @if($r['type'] === 'entry')
        <div class="center muted">{{ $r['jenis_kendaraan'] }} · {{ $r['tipe_pengunjung'] }}</div>
        <div class="center bold" style="margin-top:1mm;">{{ $r['nama_area'] }} / SLOT {{ $r['id_slot'] }}</div>
        @if(!empty($r['relocated_from']))
            <div class="center muted">Relokasi otomatis dari {{ $r['relocated_from'] }}</div>
        @endif
        <div class="center muted">{{ $r['waktu_masuk'] }} WIB</div>

        @if(!empty($r['qr_data_uri']))
            <img src="{{ $r['qr_data_uri'] }}" alt="QR Karcis" class="qr">
        @endif

        <div class="divider"></div>
        <div class="center muted">Scan QR untuk lihat denah, argo &amp; bayar QRIS.</div>
        <div class="center muted" style="margin-top:1mm;">Simpan karcis hingga keluar. Jika hilang, sebutkan pelat nomor di pos keluar.</div>
    @else
        <div class="row"><span>Slot</span><span class="bold">{{ $r['id_slot'] }}</span></div>
        <div class="row"><span>Masuk</span><span>{{ $r['waktu_masuk'] }}</span></div>
        <div class="row"><span>Keluar</span><span>{{ $r['waktu_keluar'] }}</span></div>
        <div class="row"><span>Durasi</span><span>{{ $r['durasi_jam'] }} Jam</span></div>
        <div class="divider"></div>
        <div class="row"><span>Tarif Total</span><span class="bold">Rp {{ number_format($r['biaya_total'], 0, ',', '.') }}</span></div>
        @if(($r['nominal_bayar_qris'] ?? 0) > 0 && ($r['sisa_tunai'] ?? 0) > 0)
            <div class="row"><span>Bayar QRIS</span><span>-Rp {{ number_format($r['nominal_bayar_qris'], 0, ',', '.') }}</span></div>
            <div class="row bold"><span>Selisih</span><span>Rp {{ number_format($r['sisa_tunai'], 0, ',', '.') }}</span></div>
        @endif
        <div class="row bold"><span>Metode</span><span>{{ $r['metode_bayar'] }} LUNAS</span></div>
        <div class="divider"></div>
        <div class="center muted">Petugas: {{ $r['petugas'] }}</div>
        <div class="center muted" style="margin-top:1mm;">Terima kasih, hati-hati di jalan.</div>
    @endif
</body>
</html>
