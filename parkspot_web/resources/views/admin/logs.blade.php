@extends('layouts.app')

@section('title', 'Activity Log')

@section('content')
<div class="w-full px-6 lg:px-10 py-7 space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-[28px] font-bold tracking-tight text-[#18181B]">Activity Log</h1>
            <p class="text-xs text-[#52525B] mt-1">System audit trail for sign-ins, shift events, alerts, and master data changes.</p>
        </div>
        <div class="flex items-center gap-2.5">
            <a href="{{ route('admin.transactions') }}"
               class="inline-flex items-center px-3 py-1.5 rounded-lg border border-[#D4D4D8] bg-white hover:bg-[#FAFAF9] text-xs font-semibold text-[#1B365D]">
                Open Transaction History
            </a>
            <span class="inline-flex items-center px-3 py-1.5 rounded-lg bg-[#FAFAF9] border border-[#E4E4E7] text-xs font-semibold text-[#52525B]">
                Read-Only
            </span>
        </div>
    </div>

    <form method="GET" action="{{ route('admin.logs') }}" class="rounded-xl bg-white border border-[#E4E4E7] p-4 flex flex-wrap items-center gap-3">
        <select name="lokasi" onchange="this.form.submit()" class="h-10 rounded-lg border border-[#D4D4D8] bg-white px-3 text-xs font-semibold text-[#18181B]">
            <option value="ALL" {{ $filterLokasi === 'ALL' ? 'selected' : '' }}>All Locations</option>
            @foreach($locations as $lid => $loc)
                @if(is_array($loc))
                    <option value="{{ $lid }}" {{ $filterLokasi === $lid ? 'selected' : '' }}>{{ $loc['nama_lokasi'] ?? $lid }}</option>
                @endif
            @endforeach
            <option value="GLOBAL" {{ $filterLokasi === 'GLOBAL' ? 'selected' : '' }}>Global System</option>
        </select>

        <input type="date" name="tanggal" value="{{ $filterTanggal ?? '' }}" onchange="this.form.submit()"
               class="h-10 rounded-lg border border-[#D4D4D8] bg-white px-3 text-xs font-semibold text-[#18181B]">

        <select name="kategori" onchange="this.form.submit()" class="h-10 rounded-lg border border-[#D4D4D8] bg-white px-3 text-xs font-semibold text-[#18181B]">
            <option value="ALL" {{ $filterKategori === 'ALL' ? 'selected' : '' }}>All Actions</option>
            @foreach(['LOGIN', 'LOGOUT', 'GATE_IN', 'GATE_OUT', 'OPEN_SHIFT', 'OPEN_SHIFT_EMERGENCY', 'CLOSE_SHIFT', 'DISCREPANCY_ALERT', 'FORCE_CLOSE_SHIFT', 'BOOKING_CREATE', 'BOOKING_EXPIRED', 'BOOKING_CANCEL', 'RELOCATE_OVERSTAY', 'QRIS_PAID', 'REPRINT_RECEIPT', 'RESET_PLAT', 'MASTER_CRUD'] as $kat)
                <option value="{{ $kat }}" {{ $filterKategori === $kat ? 'selected' : '' }}>{{ $kat }}</option>
            @endforeach
        </select>

        <a href="{{ route('admin.logs', ['lokasi' => $filterLokasi, 'tanggal' => $filterTanggal ?? '', 'kategori' => $filterKategori, 'anomali' => $onlyAnomaly ? 0 : 1, 'q' => $search]) }}"
           class="h-10 px-3.5 rounded-lg text-xs font-semibold inline-flex items-center gap-2 border transition {{ $onlyAnomaly ? 'bg-[#1B365D] border-[#1B365D] text-white' : 'bg-white border-[#D4D4D8] text-[#52525B] hover:bg-[#FAFAF9]' }}">
            <span>Alerts Only</span>
            <span class="px-1.5 py-0.5 rounded font-mono text-[11px] {{ $onlyAnomaly ? 'bg-white/20 text-white' : 'bg-[#FEE2E2] text-[#B91C1C]' }}">
                {{ $anomalyCount }}
            </span>
        </a>

        @if(!empty($filterTanggal) || $filterLokasi !== 'ALL' || $filterKategori !== 'ALL' || $onlyAnomaly || $search !== '')
            <a href="{{ route('admin.logs') }}"
               class="h-10 px-3 rounded-lg border border-[#D4D4D8] bg-white text-xs font-semibold text-[#52525B] inline-flex items-center hover:bg-[#FAFAF9]">
                Reset
            </a>
        @endif

        <div class="flex-1 min-w-[180px] flex gap-2 ml-auto">
            <input type="text" name="q" value="{{ $search }}" placeholder="Search name, plate, or details..."
                   class="flex-1 h-10 rounded-lg border border-[#D4D4D8] px-3 text-xs focus:border-[#1B365D] focus:outline-none">
            @if($onlyAnomaly)
                <input type="hidden" name="anomali" value="1">
            @endif
            <button type="submit" class="h-10 px-4 rounded-lg bg-[#1B365D] hover:bg-[#152B4A] text-white text-xs font-semibold cursor-pointer">
                Filter
            </button>
        </div>
    </form>

    <div class="rounded-xl bg-white border border-[#E4E4E7] overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-[#FAFAF9] text-xs font-semibold text-[#52525B] border-b border-[#E4E4E7]">
                    <tr>
                        <th class="px-5 py-3">Time</th>
                        <th class="px-4 py-3">User</th>
                        <th class="px-4 py-3">Location</th>
                        <th class="px-4 py-3">Action</th>
                        <th class="px-5 py-3">Details</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#F4F4F5]">
                    @forelse($logs as $log)
                        @php
                            $roleDisp = match($log['aktor_role'] ?? '') {
                                'petugas' => 'Staff',
                                'admin' => 'Admin',
                                'owner' => 'Owner',
                                'member' => 'Member',
                                'sistem', 'system' => 'System',
                                default => ucfirst((string)($log['aktor_role'] ?? '')),
                            };
                        @endphp
                        <tr class="{{ $log['is_anomaly'] ? 'bg-[#FEF2F2]' : '' }}">
                            <td class="px-5 py-3 font-mono text-xs text-[#52525B] whitespace-nowrap">{{ $log['waktu_short'] }}</td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                <div class="font-semibold text-[#18181B]">{{ $log['aktor_nama'] }}</div>
                                @if($roleDisp !== '')
                                    <div class="text-[11px] text-[#71717A]">{{ $roleDisp }}</div>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-xs text-[#52525B] whitespace-nowrap">{{ $log['nama_lokasi'] }}</td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                <span class="px-2 py-0.5 rounded font-mono text-[11px] font-semibold {{ $log['is_anomaly'] ? 'bg-[#FEE2E2] text-[#B91C1C]' : 'bg-[#EEF2F6] text-[#1B365D]' }}">
                                    {{ $log['jenis_aksi'] }}
                                </span>
                            </td>
                            <td class="px-5 py-3 text-xs {{ $log['is_anomaly'] ? 'text-[#991B1B] font-medium' : 'text-[#18181B]' }}">
                                {{ $log['pesan'] }}
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-5 py-10 text-center text-xs text-[#71717A]">No activity found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
