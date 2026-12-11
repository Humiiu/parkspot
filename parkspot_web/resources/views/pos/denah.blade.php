@extends('layouts.app')

@section('title', 'Parking Map')

@section('content')
@php
    $shiftLabel = match($jadwal['nama_shift'] ?? null) {
        'Shift 1 Pagi' => 'Morning Shift',
        'Shift 2 Siang' => 'Afternoon Shift',
        default => $jadwal['nama_shift'] ?? 'Active Shift',
    };
@endphp
<div class="w-full px-6 lg:px-10 py-7 space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div class="flex items-center gap-4">
            <h1 class="text-[28px] font-bold tracking-tight text-[#18181B]">Parking Map</h1>
        </div>
        <div class="flex items-center gap-4 text-xs text-[#52525B]">
            <span class="font-medium text-[#18181B]">{{ $lokasi['nama_lokasi'] ?? '-' }}</span>
            <span class="flex items-center gap-1.5">
                <span class="w-2 h-2 rounded-full bg-[#16A34A]"></span>
                <strong class="text-[#18181B]">{{ $shiftLabel }}</strong>
                <span>{{ ($jadwal['jam_mulai'] ?? '07:00') }}-{{ ($jadwal['jam_selesai'] ?? '15:00') }}</span>
            </span>
        </div>
    </div>

    <div class="flex flex-wrap items-center justify-between gap-4 border-b border-[#E4E4E7]">
        <div class="flex items-center gap-7 overflow-x-auto">
            @foreach($zones as $zid => $z)
                @if(!empty($z['status_aktif']))
                    <a href="{{ route('pos.denah', ['zona' => $zid]) }}"
                       class="pb-3 text-sm whitespace-nowrap border-b-[3px] {{ $activeZonaId === $zid ? 'border-[#1B365D] text-[#1B365D] font-bold' : 'border-transparent text-[#52525B] font-medium hover:text-[#18181B]' }}">
                        {{ $z['nama_zona'] }}
                    </a>
                @endif
            @endforeach
        </div>
        <div class="flex items-center gap-5 pb-3 text-xs font-medium text-[#52525B]">
            <span class="inline-flex items-center gap-2">
                <span class="w-3.5 h-3.5 rounded-[3px] bg-[#F0FDF4] border-[1.5px] border-[#4ADE80]"></span>
                Available ({{ $counts['hijau'] }})
            </span>
            <span class="inline-flex items-center gap-2">
                <span class="w-3.5 h-3.5 rounded-[3px] bg-[#FFF7ED] border-[1.5px] border-[#FB923C]"></span>
                Booked ({{ $counts['oranye'] }})
            </span>
            <span class="inline-flex items-center gap-2">
                <span class="w-3.5 h-3.5 rounded-[3px] bg-[#FEF2F2] border-[1.5px] border-[#F87171]"></span>
                Occupied ({{ $counts['merah'] }}@if($counts['overstay'] > 0), {{ $counts['overstay'] }} Overstay @endif)
            </span>
        </div>
    </div>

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
</div>
@endsection
