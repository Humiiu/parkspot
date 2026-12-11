@extends('layouts.app')

@section('title', 'Reports')

@section('content')
@php
    $fmtMethod = fn(?string $m) => match($m) {
        'nfc' => 'NFC Card',
        'password_darurat' => 'Emergency Password',
        'tutup_paksa' => 'Force Close',
        default => $m ?: '-',
    };
@endphp
<div class="w-full px-6 lg:px-10 py-7 space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-[28px] font-bold tracking-tight text-[#18181B]">Revenue Report</h1>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            <form method="GET" action="{{ route('owner.rekap') }}" class="flex flex-wrap items-center gap-2">
                <label for="owner-rekap-lokasi" class="sr-only">Filter by location</label>
                <select id="owner-rekap-lokasi" name="lokasi" aria-label="Filter by location" onchange="this.form.submit()" class="h-10 rounded-lg border border-[#D4D4D8] bg-white px-3 text-xs font-semibold text-[#18181B]">
                    <option value="ALL" {{ $report['filter_lokasi'] === 'ALL' ? 'selected' : '' }}>All Locations</option>
                    @foreach($report['locations'] as $lid => $loc)
                        @if(is_array($loc))
                            <option value="{{ $lid }}" {{ $report['filter_lokasi'] === $lid ? 'selected' : '' }}>
                                {{ $loc['nama_lokasi'] ?? $lid }}
                            </option>
                        @endif
                    @endforeach
                </select>
                <label for="owner-start-date" class="sr-only">Start date</label>
                <input id="owner-start-date" type="date" name="tanggal_mulai" aria-label="Start date" value="{{ $report['filter_tanggal_mulai'] ?? '' }}" title="Start date"
                       class="h-10 rounded-lg border border-[#D4D4D8] bg-white px-3 text-xs font-semibold text-[#18181B]">
                <span class="text-xs text-[#52525B]" aria-hidden="true">to</span>
                <label for="owner-end-date" class="sr-only">End date</label>
                <input id="owner-end-date" type="date" name="tanggal_selesai" aria-label="End date" value="{{ $report['filter_tanggal_selesai'] ?? '' }}" title="End date"
                       class="h-10 rounded-lg border border-[#D4D4D8] bg-white px-3 text-xs font-semibold text-[#18181B]">
                <button type="submit" class="h-10 px-3.5 rounded-lg border border-[#D4D4D8] bg-white hover:bg-[#FAFAF9] text-xs font-semibold text-[#18181B] cursor-pointer">
                    Apply
                </button>
                @if(!empty($report['filter_tanggal_mulai']) || !empty($report['filter_tanggal_selesai']))
                    <a href="{{ route('owner.rekap', ['lokasi' => $report['filter_lokasi']]) }}"
                       class="h-10 px-3 rounded-lg border border-[#D4D4D8] bg-white text-xs font-semibold text-[#52525B] inline-flex items-center hover:bg-[#FAFAF9]">
                        Reset
                    </a>
                @endif
            </form>

            <a href="{{ route('owner.rekap.pdf', ['lokasi' => $report['filter_lokasi'], 'tanggal_mulai' => $report['filter_tanggal_mulai'] ?? '', 'tanggal_selesai' => $report['filter_tanggal_selesai'] ?? '']) }}"
               class="h-10 px-4 rounded-lg bg-[#1B365D] hover:bg-[#152B4A] text-white text-xs font-semibold inline-flex items-center gap-1.5 transition">
                <span>Export PDF</span>
            </a>
            <a href="{{ route('owner.rekap.excel', ['lokasi' => $report['filter_lokasi'], 'tanggal_mulai' => $report['filter_tanggal_mulai'] ?? '', 'tanggal_selesai' => $report['filter_tanggal_selesai'] ?? '']) }}"
               class="h-10 px-4 rounded-lg bg-white hover:bg-[#F0FDF4] text-[#15803D] border border-[#86EFAC] text-xs font-semibold inline-flex items-center gap-1.5 transition">
                <span>Export Excel</span>
            </a>
        </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="rounded-xl bg-white border border-[#E4E4E7] p-5">
            <div class="text-xs font-medium text-[#71717A]">Total Revenue</div>
            <div class="font-mono text-2xl font-bold text-[#1B365D] mt-1">
                Rp {{ number_format($report['kpi']['total_pendapatan'], 0, ',', '.') }}
            </div>
            <div class="text-xs text-[#71717A] mt-1">{{ number_format($report['kpi']['total_transaksi'], 0, ',', '.') }} completed transactions</div>
        </div>

        <div class="rounded-xl bg-white border border-[#E4E4E7] p-5">
            <div class="text-xs font-medium text-[#71717A]">Cash (Drawer Deposit)</div>
            <div class="font-mono text-2xl font-bold text-[#18181B] mt-1">
                Rp {{ number_format($report['kpi']['total_tunai'], 0, ',', '.') }}
            </div>
            <div class="text-xs text-[#71717A] mt-1">{{ $report['kpi']['persen_tunai'] }}% of total revenue</div>
        </div>

        <div class="rounded-xl bg-white border border-[#E4E4E7] p-5">
            <div class="text-xs font-medium text-[#71717A]">Cashless QRIS (Bank)</div>
            <div class="font-mono text-2xl font-bold text-[#15803D] mt-1">
                Rp {{ number_format($report['kpi']['total_qris'], 0, ',', '.') }}
            </div>
            <div class="text-xs text-[#71717A] mt-1">{{ $report['kpi']['persen_qris'] }}% auto-settled to bank</div>
        </div>

        <div class="rounded-xl border p-5 {{ $report['kpi']['total_anomali'] > 0 ? 'bg-[#FEF2F2] border-[#FECACA]' : 'bg-white border-[#E4E4E7]' }}">
            <div class="text-xs font-medium {{ $report['kpi']['total_anomali'] > 0 ? 'text-[#991B1B]' : 'text-[#52525B]' }}">Shift &amp; Cash Alerts</div>
            <div class="font-mono text-2xl font-bold mt-1 {{ $report['kpi']['total_anomali'] > 0 ? 'text-[#B91C1C]' : 'text-[#15803D]' }}">
                {{ $report['kpi']['total_anomali'] }} {{ $report['kpi']['total_anomali'] === 1 ? 'Flag' : 'Flags' }}
            </div>
            <div class="text-xs mt-1 {{ $report['kpi']['total_anomali'] > 0 ? 'text-[#991B1B]' : 'text-[#52525B]' }}">
                Cash variance / emergency / force close
            </div>
        </div>
    </div>

    <div class="rounded-xl bg-white border border-[#E4E4E7] overflow-hidden">
        <div class="px-5 py-4 border-b border-[#E4E4E7] flex items-center justify-between">
            <h2 class="text-base font-bold text-[#18181B]">Revenue by Location (Cash vs QRIS)</h2>
            <span class="text-xs text-[#71717A]">Updated: {{ $report['generated_at'] }}</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-[#FAFAF9] text-xs font-semibold text-[#52525B] border-b border-[#E4E4E7]">
                    <tr>
                        <th class="px-5 py-3">Location</th>
                        <th class="px-4 py-3 text-right">Transactions</th>
                        <th class="px-4 py-3 text-right">Cash (Drawer)</th>
                        <th class="px-4 py-3 text-right">Cashless QRIS</th>
                        <th class="px-4 py-3 text-right">Total Revenue</th>
                        <th class="px-5 py-3 text-center">Audit Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#F4F4F5]">
                    @forelse($report['per_mall'] as $m)
                        <tr>
                            <td class="px-5 py-3.5">
                                <div class="font-semibold text-[#18181B]">{{ $m['nama_lokasi'] }}</div>
                                <div class="font-mono text-[11px] text-[#71717A]">{{ $m['id_lokasi'] }}</div>
                            </td>
                            <td class="px-4 py-3.5 text-right font-mono text-xs">{{ number_format($m['transaksi'], 0, ',', '.') }}</td>
                            <td class="px-4 py-3.5 text-right font-mono text-xs">Rp {{ number_format($m['kas_tunai'], 0, ',', '.') }}</td>
                            <td class="px-4 py-3.5 text-right font-mono text-xs text-[#15803D] font-semibold">Rp {{ number_format($m['non_tunai_qris'], 0, ',', '.') }}</td>
                            <td class="px-4 py-3.5 text-right font-mono text-xs font-bold text-[#18181B]">Rp {{ number_format($m['total_pendapatan'], 0, ',', '.') }}</td>
                            <td class="px-5 py-3.5 text-center">
                                @if($m['anomali_count'] > 0)
                                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-[#FEE2E2] text-[#B91C1C]">{{ $m['anomali_count'] }} {{ $m['anomali_count'] === 1 ? 'Flag' : 'Flags' }}</span>
                                @else
                                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-[#F0FDF4] text-[#15803D]">Balanced</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-5 py-8 text-center text-xs text-[#71717A]">No transactions for this filter.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="rounded-xl bg-white border border-[#E4E4E7] overflow-hidden">
        <div class="px-5 py-4 border-b border-[#E4E4E7] flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 class="text-base font-bold text-[#18181B]">Shift Audit</h2>
                <p class="text-xs text-[#71717A]">Highlighted rows indicate cash variance, emergency check-in, or force-closed shifts.</p>
            </div>
            <a href="{{ route('owner.shift') }}" class="text-xs font-semibold text-[#1B365D] hover:underline">
                Manage Active Shifts ({{ count($report['active_shifts']) }})
            </a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-[#FAFAF9] text-xs font-semibold text-[#52525B] border-b border-[#E4E4E7]">
                    <tr>
                        <th class="px-5 py-3">Staff &amp; Location</th>
                        <th class="px-4 py-3">Open / Close Method</th>
                        <th class="px-4 py-3 text-right">Expected Cash</th>
                        <th class="px-4 py-3 text-right">Counted Cash</th>
                        <th class="px-4 py-3 text-right">Variance</th>
                        <th class="px-5 py-3">Notes / Reason</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#F4F4F5]">
                    @forelse($report['audit_shifts'] as $s)
                        @php $selisih = (int)($s['selisih_kas'] ?? 0); @endphp
                        <tr class="{{ !empty($s['is_flagged']) ? 'bg-[#FEF2F2]' : '' }}">
                            <td class="px-5 py-3.5">
                                <div class="font-semibold text-[#18181B]">{{ $s['nama_petugas'] }}</div>
                                <div class="text-xs text-[#52525B]">{{ $s['nama_lokasi'] }} · <span class="font-mono">{{ $s['id_shift'] }}</span></div>
                            </td>
                            <td class="px-4 py-3.5 text-xs text-[#52525B]">
                                <div>In: <strong>{{ $fmtMethod($s['metode_absen_buka'] ?? null) }}</strong></div>
                                <div>Out: <strong>{{ $fmtMethod($s['metode_absen_tutup'] ?? null) }}</strong></div>
                            </td>
                            <td class="px-4 py-3.5 text-right font-mono text-xs font-semibold">Rp {{ number_format((int)($s['total_tunai_sistem'] ?? 0), 0, ',', '.') }}</td>
                            <td class="px-4 py-3.5 text-right font-mono text-xs font-semibold">Rp {{ number_format((int)($s['uang_fisik_setor'] ?? 0), 0, ',', '.') }}</td>
                            <td class="px-4 py-3.5 text-right font-mono text-xs font-bold {{ $selisih !== 0 ? 'text-[#B91C1C]' : 'text-[#15803D]' }}">
                                @if($selisih === 0)
                                    Rp 0 (Balanced)
                                @else
                                    {{ $selisih > 0 ? '+' : '-' }}Rp {{ number_format(abs($selisih), 0, ',', '.') }}
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-xs text-[#52525B]">
                                {{ trim(($s['alasan_absen_darurat'] ?? '') . ' ' . ($s['catatan_berita_acara'] ?? '')) ?: '—' }}
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-5 py-8 text-center text-xs text-[#71717A]">No closed shifts for this filter.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
