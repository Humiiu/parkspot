@extends('layouts.app')

@section('title', 'Parking Map')

@section('content')
@php
    $activeMallCount = collect($locations)->filter(fn($l) => is_array($l) && !empty($l['status_aktif']))->count();
@endphp
<div class="w-full px-6 lg:px-10 py-7 space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div class="flex flex-wrap items-center gap-3">
            <h1 class="text-[28px] font-bold tracking-tight text-[#18181B]">Parking Map</h1>
            <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-[#EEF2F6] text-[#1B365D]">
                {{ $activeMallCount }} active {{ $activeMallCount === 1 ? 'location' : 'locations' }}
            </span>
        </div>

        <div class="flex flex-wrap items-center gap-3">
            <form method="GET" action="{{ route('admin.denah') }}" class="flex items-center gap-2">
                <label for="lokasi-select" class="text-xs font-medium text-[#52525B]">Location:</label>
                <select id="lokasi-select" name="lokasi" onchange="this.form.submit()"
                        class="h-10 rounded-lg border border-[#D4D4D8] bg-white px-3 text-sm font-semibold text-[#18181B] focus:border-[#1B365D] focus:outline-none">
                    @foreach($locations as $lid => $loc)
                        @if(is_array($loc))
                            <option value="{{ $lid }}" {{ $activeLocId === $lid ? 'selected' : '' }}>
                                {{ $loc['nama_lokasi'] ?? $lid }} {{ empty($loc['status_aktif']) ? '(Inactive)' : '' }}
                            </option>
                        @endif
                    @endforeach
                </select>
            </form>

            <a href="{{ route('admin.master', ['lokasi' => $activeLocId, 'tab' => 'area-slot']) }}"
               class="h-10 px-4 rounded-lg bg-[#1B365D] hover:bg-[#152B4A] text-white text-sm font-semibold inline-flex items-center gap-2 transition">
                <span>Manage Areas</span>
            </a>
        </div>
    </div>

    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="rounded-xl bg-white border border-[#E4E4E7] p-4">
            <div class="text-xs font-medium text-[#71717A]">Available</div>
            <div class="mt-1 flex items-baseline justify-between">
                <span class="font-mono text-2xl font-bold text-[#15803D]">{{ $kpi['hijau'] }}</span>
                <span class="text-xs text-[#71717A]">of {{ $kpi['total'] }} slots</span>
            </div>
        </div>
        <div class="rounded-xl bg-white border border-[#E4E4E7] p-4">
            <div class="text-xs font-medium text-[#71717A]">Booked</div>
            <div class="mt-1 flex items-baseline justify-between">
                <span class="font-mono text-2xl font-bold text-[#C2410C]">{{ $kpi['oranye'] }}</span>
                <span class="text-xs text-[#71717A]">Reserved</span>
            </div>
        </div>
        <div class="rounded-xl bg-white border border-[#E4E4E7] p-4">
            <div class="text-xs font-medium text-[#71717A]">Occupied</div>
            <div class="mt-1 flex items-baseline justify-between">
                <span class="font-mono text-2xl font-bold text-[#B91C1C]">{{ $kpi['merah'] }}</span>
                <span class="text-xs text-[#71717A]">Parked now</span>
            </div>
        </div>
        <div class="rounded-xl border p-4 {{ $kpi['overstay'] > 0 ? 'bg-[#FEF2F2] border-[#FECACA]' : 'bg-white border-[#E4E4E7]' }}">
            <div class="text-xs font-medium {{ $kpi['overstay'] > 0 ? 'text-[#991B1B]' : 'text-[#71717A]' }}">Overstay</div>
            <div class="mt-1 flex items-baseline justify-between">
                <span class="font-mono text-2xl font-bold {{ $kpi['overstay'] > 0 ? 'text-[#DC2626]' : 'text-[#18181B]' }}">{{ $kpi['overstay'] }}</span>
                <span class="text-xs {{ $kpi['overstay'] > 0 ? 'text-[#B91C1C] font-semibold' : 'text-[#71717A]' }}">
                    {{ $kpi['overstay'] > 0 ? 'Fine applied' : 'Normal' }}
                </span>
            </div>
        </div>
    </div>

    <div class="flex flex-wrap items-center justify-between gap-4 border-b border-[#E4E4E7]">
        <div class="flex items-center gap-7 overflow-x-auto">
            @forelse($zones as $zid => $z)
                @if(is_array($z) && !empty($z['status_aktif']))
                    <a href="{{ route('admin.denah', ['lokasi' => $activeLocId, 'zona' => $zid]) }}"
                       class="pb-3 text-sm whitespace-nowrap border-b-[3px] {{ $activeZonaId === $zid ? 'border-[#1B365D] text-[#1B365D] font-bold' : 'border-transparent text-[#52525B] font-medium hover:text-[#18181B]' }}">
                        {{ $z['nama_zona'] }}
                        @if(!empty($z['id_area']) && isset($areas[$z['id_area']]['nama_area']))
                            <span class="text-xs font-normal text-[#71717A]">({{ $areas[$z['id_area']]['nama_area'] }})</span>
                        @endif
                    </a>
                @endif
            @empty
                <span class="pb-3 text-sm text-[#71717A]">No active zones at this location.</span>
            @endforelse
        </div>

        <div class="flex items-center gap-5 pb-3 text-xs font-medium text-[#52525B]">
            <span class="inline-flex items-center gap-2">
                <span class="w-3.5 h-3.5 rounded-[3px] bg-[#F0FDF4] border-[1.5px] border-[#4ADE80]"></span>
                Available ({{ $zoneCounts['hijau'] }})
            </span>
            <span class="inline-flex items-center gap-2">
                <span class="w-3.5 h-3.5 rounded-[3px] bg-[#FFF7ED] border-[1.5px] border-[#FB923C]"></span>
                Booked ({{ $zoneCounts['oranye'] }})
            </span>
            <span class="inline-flex items-center gap-2">
                <span class="w-3.5 h-3.5 rounded-[3px] bg-[#FEF2F2] border-[1.5px] border-[#F87171]"></span>
                Occupied ({{ $zoneCounts['merah'] }}@if($zoneCounts['overstay'] > 0), {{ $zoneCounts['overstay'] }} Overstay @endif)
            </span>
        </div>
    </div>

    @if(count($topRow) === 0 && count($bottomRow) === 0)
        <div class="rounded-xl bg-white border border-[#E4E4E7] p-10 text-center text-sm text-[#71717A]">
            No parking slots in this zone yet. Add a zone in <a href="{{ route('admin.master', ['lokasi' => $activeLocId, 'tab' => 'area-slot']) }}" class="text-[#1B365D] font-semibold underline">Manage Areas</a>.
        </div>
    @else
        <div class="space-y-3">
            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
                @foreach($topRow as $slot)
                    @include('components.slot-card', ['slot' => $slot, 'showPlate' => true])
                @endforeach
            </div>

            <div class="h-12 px-4 rounded-lg bg-[#FAFAF9] border border-[#E4E4E7] flex items-center justify-between text-xs font-medium text-[#71717A]">
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded bg-[#EEF2F6] text-[#1B365D] font-semibold">
                    <span>Gate / Lobby</span>
                    <span aria-hidden="true">→</span>
                </span>
                <span class="truncate px-2">Driving Lane — {{ $zones[$activeZonaId]['nama_zona'] ?? 'Active Zone' }}</span>
                <span class="hidden sm:inline-block text-[11px] text-[#A1A1AA]">Nearest first</span>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
                @foreach($bottomRow as $slot)
                    @include('components.slot-card', ['slot' => $slot, 'showPlate' => true])
                @endforeach
            </div>
        </div>
    @endif
</div>
@endsection
