<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <style>
        @page { margin: 6pt 7pt; }
        body {
            font-family: 'DejaVu Sans Mono', 'Courier New', monospace;
            font-size: 7.8pt;
            line-height: 1.35;
            color: #000000;
            margin: 0;
        }
        .center { text-align: center; }
        .bold { font-weight: bold; }
        .small { font-size: 6.8pt; }
        .divider { border-top: 1px dashed #000; margin: 5pt 0; }
        .plate { font-size: 11.5pt; font-weight: bold; margin: 3pt 0; letter-spacing: 0.5pt; }
        .reprint { border: 1px solid #000; padding: 1.5pt 4pt; font-size: 7pt; font-weight: bold; display: inline-block; margin-bottom: 4pt; }
        table { width: 100%; border-collapse: collapse; }
        td { padding: 1pt 0; font-size: 7.4pt; }
        .right { text-align: right; }
    </style>
</head>
<body>
    @if(!empty($r['is_reprint']))
        <div class="center"><span class="reprint">[REPRINT #{{ $r['reprint_count'] }}]</span></div>
    @endif

    @if(!empty($r['logo_mono_base64']))
        <div class="center" style="margin-bottom:2pt;">
            <img src="{{ $r['logo_mono_base64'] }}" style="width:92pt; height:auto;">
        </div>
    @else
        <div class="center bold" style="font-size:10pt;">PARKSPOT</div>
    @endif

    <div class="center small">{{ $r['nama_lokasi'] }}</div>
    <div class="divider"></div>

    <div class="center bold">{{ $r['type'] === 'entry' ? 'PARKING ENTRY TICKET' : 'PARKING EXIT RECEIPT' }}</div>
    <div class="center small">{{ $r['id_parkir'] }}</div>
    <div class="divider"></div>

    <div class="center plate">{{ $r['plat_formatted'] }}</div>

    @if($r['type'] === 'entry')
        <div class="center small">{{ $r['jenis_kendaraan'] }} · {{ $r['tipe_pengunjung'] }}</div>
        <div class="center bold" style="margin-top:2pt;">{{ $r['nama_area'] }} / SLOT {{ $r['id_slot'] }}</div>
        @if(!empty($r['relocated_from']))
            <div class="center small">Relocated from {{ $r['relocated_from'] }}</div>
        @endif
        <div class="center small">{{ $r['waktu_masuk'] }} WIB</div>

        @if(!empty($r['qr_data_uri']))
            <div class="center" style="margin:6pt 0;">
                <img src="{{ $r['qr_data_uri'] }}" style="width:86pt; height:86pt;">
            </div>
        @endif

        <div class="divider"></div>
        <div class="center small">Scan QR to view parking map, charges &amp; pay via QRIS.</div>
        <div class="center small" style="margin-top:2pt;">Keep this ticket until exit. If lost, provide your plate number at the exit gate.</div>
    @else
        <table>
            <tr><td>Slot</td><td class="right bold">{{ $r['id_slot'] }}</td></tr>
            <tr><td>Check-In</td><td class="right">{{ $r['waktu_masuk'] }}</td></tr>
            <tr><td>Check-Out</td><td class="right">{{ $r['waktu_keluar'] }}</td></tr>
            <tr><td>Duration</td><td class="right">{{ $r['durasi_jam'] }} {{ $r['durasi_jam'] === 1 ? 'Hr' : 'Hrs' }}</td></tr>
        </table>
        <div class="divider"></div>
        <table>
            <tr><td>Total Fee</td><td class="right bold">Rp {{ number_format($r['biaya_total'], 0, ',', '.') }}</td></tr>
            @if(($r['nominal_bayar_qris'] ?? 0) > 0 && ($r['sisa_tunai'] ?? 0) > 0)
                <tr><td>Paid QRIS</td><td class="right">-Rp {{ number_format($r['nominal_bayar_qris'], 0, ',', '.') }}</td></tr>
                <tr><td class="bold">Balance</td><td class="right bold">Rp {{ number_format($r['sisa_tunai'], 0, ',', '.') }}</td></tr>
            @endif
            <tr><td class="bold">Method</td><td class="right bold">{{ $r['metode_bayar'] }} PAID</td></tr>
        </table>
        <div class="divider"></div>
        <div class="center small">Staff: {{ $r['petugas'] }}</div>
        <div class="center small" style="margin-top:2pt;">Thank you. Drive safely.</div>
    @endif
</body>
</html>
