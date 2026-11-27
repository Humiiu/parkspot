@extends('layouts.app')

@section('title', 'Denah Slot Parkir (2×6)')

@section('content')
<div class="w-full px-6 lg:px-10 py-7 space-y-6">
    {{-- BARIS JUDUL & KONTEKS --}}
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div class="flex items-center gap-4">
            <h1 class="text-[28px] font-bold tracking-tight text-[#18181B]">Denah slot parkir</h1>
        </div>
        <div class="flex items-center gap-4 text-xs text-[#52525B]">
            <span class="font-medium text-[#18181B]">🔒 {{ $lokasi['nama_lokasi'] ?? '-' }}</span>
            <span class="flex items-center gap-1.5">
                <span class="w-2 h-2 rounded-full bg-[#16A34A]"></span>
                <strong class="text-[#18181B]">{{ $jadwal['nama_shift'] ?? 'Shift Aktif' }}</strong>
                <span>· {{ ($jadwal['jam_mulai'] ?? '07:00') }}–{{ ($jadwal['jam_selesai'] ?? '15:00') }}</span>
            </span>
        </div>
    </div>

    {{-- TAB ZONA & LEGENDA 3 WARNA RESMI PROPOSAL --}}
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
                Kosong ({{ $counts['hijau'] }})
            </span>
            <span class="inline-flex items-center gap-2">
                <span class="w-3.5 h-3.5 rounded-[3px] bg-[#FFF7ED] border-[1.5px] border-[#FB923C]"></span>
                Booking H-30m ({{ $counts['oranye'] }})
            </span>
            <span class="inline-flex items-center gap-2">
                <span class="w-3.5 h-3.5 rounded-[3px] bg-[#FEF2F2] border-[1.5px] border-[#F87171]"></span>
                Terisi ({{ $counts['merah'] }}@if($counts['overstay'] > 0) · {{ $counts['overstay'] }} Overstay @endif)
            </span>
        </div>
    </div>

    {{-- GRID DENAH 2x6 (MAKSIMAL 12 SLOT / ZONA) --}}
    <div class="space-y-3">
        {{-- BARIS ATAS (SLOT 1–6) --}}
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
            @foreach($topRow as $slot)
                @include('components.slot-card', ['slot' => $slot, 'showPlate' => true])
            @endforeach
        </div>

        {{-- JALUR KENDARAAN TENGAH --}}
        <div class="h-14 rounded-lg bg-[#FAFAF9] border border-[#E4E4E7] flex items-center justify-center gap-4 text-xs font-medium text-[#71717A]">
            <span>←</span>
            <span>Jalur kendaraan · {{ $zones[$activeZonaId]['nama_zona'] ?? 'Zona Aktif' }}</span>
            <span>→</span>
        </div>

        {{-- BARIS BAWAH (SLOT 7–12) --}}
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
            @foreach($bottomRow as $slot)
                @include('components.slot-card', ['slot' => $slot, 'showPlate' => true])
            @endforeach
        </div>
    </div>
</div>
@endsection
