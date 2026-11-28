<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Owner Revenue Report — ParkSpot</title>
    <style>
        @page { margin: 14mm 16mm; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 9.5pt; color: #18181B; margin: 0; }
        .header { border-bottom: 2px solid #1B365D; padding-bottom: 10px; margin-bottom: 14px; }
        .title { font-size: 15pt; font-weight: bold; color: #1B365D; margin: 0 0 3px 0; }
        .subtitle { font-size: 8.5pt; color: #52525B; margin: 0; }
        .kpi-table { width: 100%; border-collapse: separate; border-spacing: 8px 0; margin: 0 -8px 16px -8px; }
        .kpi-cell { width: 25%; border: 1px solid #E4E4E7; background: #FAFAF9; padding: 10px 12px; border-radius: 4px; }
        .kpi-label { font-size: 8pt; color: #52525B; margin-bottom: 4px; }
        .kpi-val { font-size: 13pt; font-weight: bold; color: #18181B; }
        .kpi-sub { font-size: 7.5pt; color: #71717A; margin-top: 3px; }
        .kpi-red .kpi-val { color: #DC2626; }
        h2 { font-size: 10.5pt; color: #1B365D; margin: 14px 0 6px 0; }
        table.data { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        table.data th { background: #EEF2F6; color: #1B365D; text-align: left; font-size: 8pt; font-weight: bold; padding: 7px 8px; border-bottom: 1.5px solid #CBD5E1; }
        table.data td { padding: 6.5px 8px; border-bottom: 1px solid #E4E4E7; font-size: 8.5pt; vertical-align: top; }
        .num { text-align: right; font-family: DejaVu Sans Mono, monospace; }
        .row-flag { background: #FEF2F2; }
        .badge-ok { color: #15803D; font-weight: bold; }
        .badge-err { color: #DC2626; font-weight: bold; }
        .footer { font-size: 7.5pt; color: #71717A; margin-top: 12px; border-top: 1px solid #E4E4E7; padding-top: 6px; }
    </style>
</head>
<body>
    @php
        $fmtMethod = fn(?string $m) => match($m) {
            'nfc' => 'NFC Card',
            'password_darurat' => 'Emergency Password',
            'tutup_paksa' => 'Force Close',
            default => $m ?: '-',
        };
    @endphp
    <div class="header">
        <p class="title">REVENUE &amp; SHIFT AUDIT REPORT — PARKSPOT</p>
        <p class="subtitle">
            Generated: {{ $report['generated_at'] }}
            &nbsp;|&nbsp; Location: {{ $report['filter_lokasi'] === 'ALL' ? 'All Locations' : ($report['locations'][$report['filter_lokasi']]['nama_lokasi'] ?? $report['filter_lokasi']) }}
            &nbsp;|&nbsp; Period: {{ $report['periode_label'] ?? 'All Time' }}
        </p>
    </div>

    <table class="kpi-table">
        <tr>
            <td class="kpi-cell">
                <div class="kpi-label">Total Revenue</div>
                <div class="kpi-val">Rp {{ number_format($report['kpi']['total_pendapatan'], 0, ',', '.') }}</div>
                <div class="kpi-sub">{{ $report['kpi']['total_transaksi'] }} completed transactions</div>
            </td>
            <td class="kpi-cell">
                <div class="kpi-label">Cash (Drawer Deposit)</div>
                <div class="kpi-val">Rp {{ number_format($report['kpi']['total_tunai'], 0, ',', '.') }}</div>
                <div class="kpi-sub">{{ $report['kpi']['persen_tunai'] }}% of total</div>
            </td>
            <td class="kpi-cell">
                <div class="kpi-label">Cashless QRIS (Bank)</div>
                <div class="kpi-val">Rp {{ number_format($report['kpi']['total_qris'], 0, ',', '.') }}</div>
                <div class="kpi-sub">{{ $report['kpi']['persen_qris'] }}% of total</div>
            </td>
            <td class="kpi-cell {{ $report['kpi']['total_anomali'] > 0 ? 'kpi-red' : '' }}">
                <div class="kpi-label">Shift &amp; Cash Alerts</div>
                <div class="kpi-val">{{ $report['kpi']['total_anomali'] }} {{ $report['kpi']['total_anomali'] === 1 ? 'Flag' : 'Flags' }}</div>
                <div class="kpi-sub">Variance / emergency / force close</div>
            </td>
        </tr>
    </table>

    <h2>1. Revenue by Location (Cash vs QRIS)</h2>
    <table class="data">
        <thead>
            <tr>
                <th>Code</th>
                <th>Location</th>
                <th class="num">Transactions</th>
                <th class="num">Cash (Drawer)</th>
                <th class="num">Cashless QRIS</th>
                <th class="num">Total Revenue</th>
                <th>Audit Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse($report['per_mall'] as $m)
                <tr>
                    <td>{{ $m['id_lokasi'] }}</td>
                    <td><strong>{{ $m['nama_lokasi'] }}</strong></td>
                    <td class="num">{{ number_format($m['transaksi'], 0, ',', '.') }}</td>
                    <td class="num">Rp {{ number_format($m['kas_tunai'], 0, ',', '.') }}</td>
                    <td class="num">Rp {{ number_format($m['non_tunai_qris'], 0, ',', '.') }}</td>
                    <td class="num"><strong>Rp {{ number_format($m['total_pendapatan'], 0, ',', '.') }}</strong></td>
                    <td>
                        @if($m['anomali_count'] > 0)
                            <span class="badge-err">{{ $m['anomali_count'] }} {{ $m['anomali_count'] === 1 ? 'Flag' : 'Flags' }}</span>
                        @else
                            <span class="badge-ok">Balanced</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="7">No revenue records for this filter.</td></tr>
            @endforelse
        </tbody>
    </table>

    <h2>2. Shift Audit</h2>
    <table class="data">
        <thead>
            <tr>
                <th>Shift ID</th>
                <th>Staff</th>
                <th>Location</th>
                <th>Open / Close Method</th>
                <th class="num">Expected Cash</th>
                <th class="num">Counted Cash</th>
                <th class="num">Variance</th>
                <th>Notes</th>
            </tr>
        </thead>
        <tbody>
            @forelse($report['audit_shifts'] as $s)
                @php $selisih = (int)($s['selisih_kas'] ?? 0); @endphp
                <tr class="{{ !empty($s['is_flagged']) ? 'row-flag' : '' }}">
                    <td>{{ $s['id_shift'] }}</td>
                    <td><strong>{{ $s['nama_petugas'] }}</strong></td>
                    <td>{{ $s['nama_lokasi'] }}</td>
                    <td>{{ $fmtMethod($s['metode_absen_buka'] ?? null) }} / {{ $fmtMethod($s['metode_absen_tutup'] ?? null) }}</td>
                    <td class="num">Rp {{ number_format((int)($s['total_tunai_sistem'] ?? 0), 0, ',', '.') }}</td>
                    <td class="num">Rp {{ number_format((int)($s['uang_fisik_setor'] ?? 0), 0, ',', '.') }}</td>
                    <td class="num">
                        @if($selisih === 0)
                            <span class="badge-ok">Rp 0 (Balanced)</span>
                        @else
                            <span class="badge-err">{{ $selisih > 0 ? '+' : '-' }}Rp {{ number_format(abs($selisih), 0, ',', '.') }}</span>
                        @endif
                    </td>
                    <td>{{ trim(($s['alasan_absen_darurat'] ?? '') . ' ' . ($s['catatan_berita_acara'] ?? '')) ?: '-' }}</td>
                </tr>
            @empty
                <tr><td colspan="8">No closed shifts for this filter.</td></tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer">
        Generated automatically by ParkSpot Parking Management System — Owner Report.
    </div>
</body>
</html>
