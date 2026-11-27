@extends('layouts.guest')

@section('title', 'Denah Panduan Slot ' . ($trx['id_slot'] ?? ''))

@section('content')
{{-- HEADER NAVIGASI KEMBALI --}}
<header class="px-5 py-4 border-b border-[#E4E4E7] flex items-center justify-between gap-3 bg-white sticky top-0 z-10">
    <a href="{{ route('guest.ticket', [$trx['id_lokasi'], $trx['id_parkir'], 't' => $token]) }}"
       class="inline-flex items-center gap-1.5 text-sm font-semibold text-[#1B365D] hover:underline">
        <span>←</span>
        <span>Karcis</span>
    </a>
    <div class="text-right">
        <div class="font-mono text-xs font-bold text-[#18181B]">{{ $platFormatted }} · Slot {{ $trx['id_slot'] ?? '-' }}</div>
        <div class="text-[11px] text-[#71717A]">{{ $area['nama_area'] ?? 'Area Parkir' }} · {{ $zona['nama_zona'] ?? 'Zona Aktif' }}</div>
    </div>
</header>

<main class="flex-1 px-5 py-5 space-y-5">
    {{-- RINGKASAN POSISI TAMU --}}
    <div class="rounded-lg bg-[#EEF2F6] border border-[#1B365D]/15 px-4 py-3 flex items-center justify-between">
        <div>
            <div class="text-[11px] font-semibold uppercase tracking-wide text-[#1B365D]">Posisi Kendaraan Anda</div>
            <div class="text-sm font-bold text-[#18181B] mt-0.5">{{ $lokasi['nama_lokasi'] ?? '-' }}</div>
        </div>
        <div class="px-3 py-1.5 rounded-md bg-[#1B365D] text-white font-mono text-base font-bold">
            {{ $trx['id_slot'] ?? '-' }}
        </div>
    </div>

    {{-- LEGENDA 3 WARNA RESMI PROPOSAL (TANPA OVERSTAY & TANPA PLAT TAMU LAIN) --}}
    <div class="flex flex-wrap items-center justify-between gap-2 text-[11px] font-medium text-[#52525B] px-1">
        <span class="inline-flex items-center gap-1.5">
            <span class="w-3 h-3 rounded-[3px] bg-[#F0FDF4] border border-[#4ADE80]"></span>
            Kosong ({{ $counts['hijau'] ?? 0 }})
        </span>
        <span class="inline-flex items-center gap-1.5">
            <span class="w-3 h-3 rounded-[3px] bg-[#FFF7ED] border border-[#FB923C]"></span>
            Booking ({{ $counts['oranye'] ?? 0 }})
        </span>
        <span class="inline-flex items-center gap-1.5">
            <span class="w-3 h-3 rounded-[3px] bg-[#FEF2F2] border border-[#F87171]"></span>
            Terisi ({{ $counts['merah'] ?? 0 }})
        </span>
    </div>

    {{-- GRID DENAH 2x6 VERTIKAL DENGAN JALUR KENDARAAN TENGAH --}}
    <div class="grid grid-cols-[1fr_40px_1fr] gap-2.5 items-stretch">
        {{-- KOLOM KIRI (SLOT 1–6) --}}
        <div class="space-y-2.5">
            @foreach($leftCol as $s)
                @php
                    $isMine = !empty($s['is_mine']);
                    $st = $s['status_lampu'] ?? 'hijau';
                    if ($isMine) {
                        $cls = 'bg-[#1B365D] border-[#1B365D] text-white shadow-sm';
                    } elseif ($st === 'hijau') {
                        $cls = 'bg-[#F0FDF4] border-[#4ADE80] text-[#15803D]';
                    } elseif ($st === 'oranye') {
                        $cls = 'bg-[#FFF7ED] border-[#FB923C] text-[#C2410C]';
                    } else {
                        $cls = 'bg-[#FEF2F2] border-[#F87171] text-[#B91C1C]';
                    }
                @endphp
                <div class="rounded-lg border-[1.5px] px-3 py-2.5 min-h-[62px] flex flex-col justify-between {{ $cls }}">
                    <div class="flex items-center justify-between">
                        <span class="font-mono text-sm font-bold">{{ $s['id_slot'] }}</span>
                        @if($isMine)
                            <span class="text-[10px] font-bold px-1.5 py-0.5 rounded bg-white/20 text-white">Anda</span>
                        @endif
                    </div>
                    <div class="text-[11px] {{ $isMine ? 'text-white/90 font-mono font-semibold' : 'opacity-80' }}">
                        @if($isMine)
                            {{ $s['plat_formatted'] }}
                        @elseif($st === 'hijau')
                            Kosong
                        @elseif($st === 'oranye')
                            Booking
                        @else
                            Terisi
                        @endif
                    </div>
                </div>
            @endforeach
        </div>

        {{-- JALUR KENDARAAN TENGAH --}}
        <div class="rounded-lg bg-[#FAFAF9] border border-[#E4E4E7] flex flex-col items-center justify-center py-4 gap-3 text-[11px] font-medium text-[#71717A]">
            <span>↑</span>
            <span class="[writing-mode:vertical-rl] rotate-180 tracking-widest uppercase">Jalur</span>
            <span>↓</span>
        </div>

        {{-- KOLOM KANAN (SLOT 7–12) --}}
        <div class="space-y-2.5">
            @foreach($rightCol as $s)
                @php
                    $isMine = !empty($s['is_mine']);
                    $st = $s['status_lampu'] ?? 'hijau';
                    if ($isMine) {
                        $cls = 'bg-[#1B365D] border-[#1B365D] text-white shadow-sm';
                    } elseif ($st === 'hijau') {
                        $cls = 'bg-[#F0FDF4] border-[#4ADE80] text-[#15803D]';
                    } elseif ($st === 'oranye') {
                        $cls = 'bg-[#FFF7ED] border-[#FB923C] text-[#C2410C]';
                    } else {
                        $cls = 'bg-[#FEF2F2] border-[#F87171] text-[#B91C1C]';
                    }
                @endphp
                <div class="rounded-lg border-[1.5px] px-3 py-2.5 min-h-[62px] flex flex-col justify-between {{ $cls }}">
                    <div class="flex items-center justify-between">
                        <span class="font-mono text-sm font-bold">{{ $s['id_slot'] }}</span>
                        @if($isMine)
                            <span class="text-[10px] font-bold px-1.5 py-0.5 rounded bg-white/20 text-white">Anda</span>
                        @endif
                    </div>
                    <div class="text-[11px] {{ $isMine ? 'text-white/90 font-mono font-semibold' : 'opacity-80' }}">
                        @if($isMine)
                            {{ $s['plat_formatted'] }}
                        @elseif($st === 'hijau')
                            Kosong
                        @elseif($st === 'oranye')
                            Booking
                        @else
                            Terisi
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    <p class="text-[11px] text-[#71717A] text-center leading-relaxed">
        Demi privasi pengunjung, nomor pelat kendaraan lain disembunyikan. Hanya posisi slot Anda (<strong class="text-[#1B365D]">{{ $trx['id_slot'] ?? '-' }}</strong>) yang ditandai biru tua.
    </p>
</main>
@endsection
