@extends('layouts.app')

@section('title', 'Rekap')

@section('content')
<div class="w-full px-6 lg:px-10 py-7 space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-[28px] font-bold tracking-tight text-[#18181B]">Rekap pendapatan</h1>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            <form method="GET" action="{{ route('owner.rekap') }}" class="flex flex-wrap items-center gap-2">
                <select name="lokasi" onchange="this.form.submit()" class="h-10 rounded-lg border border-[#D4D4D8] bg-white px-3 text-xs font-semibold text-[#18181B]">
                    <option value="ALL" {{ $report['filter_lokasi'] === 'ALL' ? 'selected' : '' }}>Semua Lokasi</option>
                    @foreach($report['locations'] as $lid => $loc)
                        @if(is_array($loc))
                            <option value="{{ $lid }}" {{ $report['filter_lokasi'] === $lid ? 'selected' : '' }}>
                                {{ $loc['nama_lokasi'] ?? $lid }}
                            </option>
                        @endif
                    @endforeach
                </select>
                <input type="date" name="tanggal_mulai" value="{{ $report['filter_tanggal_mulai'] ?? '' }}" title="Tanggal mulai"
                       class="h-10 rounded-lg border border-[#D4D4D8] bg-white px-3 text-xs font-semibold text-[#18181B]">
                <span class="text-xs text-[#71717A]">s.d.</span>
                <input type="date" name="tanggal_selesai" value="{{ $report['filter_tanggal_selesai'] ?? '' }}" title="Tanggal selesai"
                       class="h-10 rounded-lg border border-[#D4D4D8] bg-white px-3 text-xs font-semibold text-[#18181B]">
                <button type="submit" class="h-10 px-3.5 rounded-lg border border-[#D4D4D8] bg-white hover:bg-[#FAFAF9] text-xs font-semibold text-[#18181B] cursor-pointer">
                    Terapkan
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
                <span>Ekspor PDF</span>
            </a>
            <a href="{{ route('owner.rekap.excel', ['lokasi' => $report['filter_lokasi'], 'tanggal_mulai' => $report['filter_tanggal_mulai'] ?? '', 'tanggal_selesai' => $report['filter_tanggal_selesai'] ?? '']) }}"
               class="h-10 px-4 rounded-lg bg-white hover:bg-[#F0FDF4] text-[#15803D] border border-[#86EFAC] text-xs font-semibold inline-flex items-center gap-1.5 transition">
                <span>Ekspor Excel</span>
            </a>
        </div>
    </div>

    {{-- 4 KOLOM KPI EKSEKUTIF --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="rounded-xl bg-white border border-[#E4E4E7] p-5">
            <div class="text-xs font-medium text-[#71717A]">Total Pendapatan</div>
            <div class="font-mono text-2xl font-bold text-[#1B365D] mt-1">
                Rp {{ number_format($report['kpi']['total_pendapatan'], 0, ',', '.') }}
            </div>
            <div class="text-xs text-[#71717A] mt-1">{{ number_format($report['kpi']['total_transaksi'], 0, ',', '.') }} transaksi selesai</div>
        </div>

        <div class="rounded-xl bg-white border border-[#E4E4E7] p-5">
            <div class="text-xs font-medium text-[#71717A]">Kas Tunai (Setor Laci)</div>
            <div class="font-mono text-2xl font-bold text-[#18181B] mt-1">
                Rp {{ number_format($report['kpi']['total_tunai'], 0, ',', '.') }}
            </div>
            <div class="text-xs text-[#71717A] mt-1">{{ $report['kpi']['persen_tunai'] }}% porsi penerimaan tunai</div>
        </div>

        <div class="rounded-xl bg-white border border-[#E4E4E7] p-5">
            <div class="text-xs font-medium text-[#71717A]">Non-Tunai QRIS (Bank)</div>
            <div class="font-mono text-2xl font-bold text-[#15803D] mt-1">
                Rp {{ number_format($report['kpi']['total_qris'], 0, ',', '.') }}
            </div>
            <div class="text-xs text-[#71717A] mt-1">{{ $report['kpi']['persen_qris'] }}% masuk rekening otomatis</div>
        </div>

        <div class="rounded-xl border p-5 {{ $report['kpi']['total_anomali'] > 0 ? 'bg-[#FEF2F2] border-[#FECACA]' : 'bg-white border-[#E4E4E7]' }}">
            <div class="text-xs font-medium {{ $report['kpi']['total_anomali'] > 0 ? 'text-[#991B1B]' : 'text-[#71717A]' }}">Anomali Shift &amp; Kas</div>
            <div class="font-mono text-2xl font-bold mt-1 {{ $report['kpi']['total_anomali'] > 0 ? 'text-[#DC2626]' : 'text-[#15803D]' }}">
                {{ $report['kpi']['total_anomali'] }} Temuan
            </div>
            <div class="text-xs mt-1 {{ $report['kpi']['total_anomali'] > 0 ? 'text-[#B91C1C]' : 'text-[#71717A]' }}">
                Selisih kas / darurat / tutup paksa
            </div>
        </div>
    </div>

    {{-- TABEL 1: PENDAPATAN PER MALL (TUNAI VS QRIS) --}}
    <div class="rounded-xl bg-white border border-[#E4E4E7] overflow-hidden">
        <div class="px-5 py-4 border-b border-[#E4E4E7] flex items-center justify-between">
            <h2 class="text-base font-bold text-[#18181B]">Pendapatan per Mall (Tunai vs QRIS)</h2>
            <span class="text-xs text-[#71717A]">Pembaruan: {{ $report['generated_at'] }}</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-[#FAFAF9] text-xs font-semibold text-[#52525B] border-b border-[#E4E4E7]">
                    <tr>
                        <th class="px-5 py-3">Lokasi Mall</th>
                        <th class="px-4 py-3 text-right">Transaksi</th>
                        <th class="px-4 py-3 text-right">Kas Tunai (Laci)</th>
                        <th class="px-4 py-3 text-right">Non-Tunai QRIS</th>
                        <th class="px-4 py-3 text-right">Total Pendapatan</th>
                        <th class="px-5 py-3 text-center">Status Audit</th>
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
                                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-[#FEE2E2] text-[#B91C1C]">{{ $m['anomali_count'] }} Temuan</span>
                                @else
                                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-[#F0FDF4] text-[#15803D]">Klop</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-5 py-8 text-center text-xs text-[#71717A]">Belum ada data transaksi pada filter ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="rounded-xl bg-white border border-[#E4E4E7] overflow-hidden">
        <div class="px-5 py-4 border-b border-[#E4E4E7] flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 class="text-base font-bold text-[#18181B]">Audit Shift</h2>
                <p class="text-xs text-[#71717A]">Baris merah menandakan selisih kas, absen darurat, atau tutup paksa.</p>
            </div>
            <a href="{{ route('owner.shift') }}" class="text-xs font-semibold text-[#1B365D] hover:underline">
                Kelola Shift Aktif ({{ count($report['active_shifts']) }})
            </a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-[#FAFAF9] text-xs font-semibold text-[#52525B] border-b border-[#E4E4E7]">
                    <tr>
                        <th class="px-5 py-3">Petugas &amp; Mall</th>
                        <th class="px-4 py-3">Metode Buka / Tutup</th>
                        <th class="px-4 py-3 text-right">Kas Tunai Sistem</th>
                        <th class="px-4 py-3 text-right">Uang Fisik Setor</th>
                        <th class="px-4 py-3 text-right">Selisih Kas</th>
                        <th class="px-5 py-3">Berita Acara / Alasan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#F4F4F5]">
                    @forelse($report['audit_shifts'] as $s)
                        @php $selisih = (int)($s['selisih_kas'] ?? 0); @endphp
                        <tr class="{{ !empty($s['is_flagged']) ? 'bg-[#FEF2F2]' : '' }}">
                            <td class="px-5 py-3.5">
                                <div class="font-semibold text-[#18181B]">{{ $s['nama_petugas'] }}</div>
                                <div class="text-xs text-[#71717A]">{{ $s['nama_lokasi'] }} · <span class="font-mono">{{ $s['id_shift'] }}</span></div>
                            </td>
                            <td class="px-4 py-3.5 text-xs text-[#52525B]">
                                <div>Buka: <strong>{{ $s['metode_absen_buka'] ?? '-' }}</strong></div>
                                <div>Tutup: <strong>{{ $s['metode_absen_tutup'] ?? '-' }}</strong></div>
                            </td>
                            <td class="px-4 py-3.5 text-right font-mono text-xs font-semibold">Rp {{ number_format((int)($s['total_tunai_sistem'] ?? 0), 0, ',', '.') }}</td>
                            <td class="px-4 py-3.5 text-right font-mono text-xs font-semibold">Rp {{ number_format((int)($s['uang_fisik_setor'] ?? 0), 0, ',', '.') }}</td>
                            <td class="px-4 py-3.5 text-right font-mono text-xs font-bold {{ $selisih !== 0 ? 'text-[#DC2626]' : 'text-[#15803D]' }}">
                                @if($selisih === 0)
                                    Rp 0 (Klop)
                                @else
                                    {{ $selisih > 0 ? '+' : '-' }}Rp {{ number_format(abs($selisih), 0, ',', '.') }}
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-xs text-[#52525B]">
                                {{ trim(($s['alasan_absen_darurat'] ?? '') . ' ' . ($s['catatan_berita_acara'] ?? '')) ?: '—' }}
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-5 py-8 text-center text-xs text-[#71717A]">Belum ada riwayat tutup shift pada filter ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
