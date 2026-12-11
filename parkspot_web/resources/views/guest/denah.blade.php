@extends('layouts.guest')

@section('title', 'Parking Map — Slot ' . ($trx['id_slot'] ?? ''))

@section('content')
<header class="px-5 py-4 border-b border-[#E4E4E7] flex items-center justify-between gap-3 bg-white sticky top-0 z-10">
    <a href="{{ route('guest.ticket', [$trx['id_lokasi'], $trx['id_parkir'], 't' => $token]) }}"
       class="inline-flex items-center gap-1.5 text-sm font-semibold text-[#1B365D] hover:underline">
        <span>←</span>
        <span>Ticket</span>
    </a>
    <div class="text-right">
        <div class="font-mono text-xs font-bold text-[#18181B]">{{ $platFormatted }} · Slot {{ $trx['id_slot'] ?? '-' }}</div>
        <div class="text-[11px] text-[#71717A]">{{ $area['nama_area'] ?? 'Parking Area' }} · {{ $zona['nama_zona'] ?? 'Active Zone' }}</div>
    </div>
</header>

<main class="flex-1 px-5 py-5 space-y-5">
    <div class="rounded-lg bg-[#EEF2F6] border border-[#1B365D]/15 px-4 py-3 flex items-center justify-between">
        <div>
            <div class="text-[11px] font-semibold uppercase tracking-wide text-[#1B365D]">Your Parking Spot</div>
            <div class="text-sm font-bold text-[#18181B] mt-0.5">{{ $lokasi['nama_lokasi'] ?? '-' }}</div>
        </div>
        <div class="px-3 py-1.5 rounded-md bg-[#1B365D] text-white font-mono text-base font-bold">
            {{ $trx['id_slot'] ?? '-' }}
        </div>
    </div>

    <div class="flex flex-wrap items-center justify-between gap-2 text-[11px] font-medium text-[#52525B] px-1">
        <span class="inline-flex items-center gap-1.5">
            <span class="w-3 h-3 rounded-[3px] bg-[#F0FDF4] border border-[#4ADE80]"></span>
            Available ({{ $counts['hijau'] ?? 0 }})
        </span>
        <span class="inline-flex items-center gap-1.5">
            <span class="w-3 h-3 rounded-[3px] bg-[#FFF7ED] border border-[#FB923C]"></span>
            Booked ({{ $counts['oranye'] ?? 0 }})
        </span>
        <span class="inline-flex items-center gap-1.5">
            <span class="w-3 h-3 rounded-[3px] bg-[#FEF2F2] border border-[#F87171]"></span>
            Occupied ({{ $counts['merah'] ?? 0 }})
        </span>
    </div>

    <div class="grid grid-cols-[1fr_40px_1fr] gap-2.5 items-stretch">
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
                            <span class="text-[10px] font-bold px-1.5 py-0.5 rounded bg-white/20 text-white">You</span>
                        @endif
                    </div>
                    <div class="text-[11px] {{ $isMine ? 'text-white/90 font-mono font-semibold' : 'opacity-80' }}">
                        @if($isMine)
                            {{ $s['plat_formatted'] }}
                        @elseif($st === 'hijau')
                            Available
                        @elseif($st === 'oranye')
                            Booked
                        @else
                            Occupied
                        @endif
                    </div>
                </div>
            @endforeach
        </div>

        <div class="rounded-lg bg-[#FAFAF9] border border-[#E4E4E7] flex flex-col items-center justify-between py-2.5 text-[10px] font-medium text-[#71717A]">
            <span class="px-1 py-0.5 rounded bg-[#EEF2F6] text-[#1B365D] font-bold leading-tight text-center">Gate<br>↓</span>
            <span class="[writing-mode:vertical-rl] rotate-180 tracking-widest uppercase">Lane</span>
            <span class="h-3"></span>
        </div>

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
                            <span class="text-[10px] font-bold px-1.5 py-0.5 rounded bg-white/20 text-white">You</span>
                        @endif
                    </div>
                    <div class="text-[11px] {{ $isMine ? 'text-white/90 font-mono font-semibold' : 'opacity-80' }}">
                        @if($isMine)
                            {{ $s['plat_formatted'] }}
                        @elseif($st === 'hijau')
                            Available
                        @elseif($st === 'oranye')
                            Booked
                        @else
                            Occupied
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    <p class="text-[11px] text-[#71717A] text-center leading-relaxed">
        Other license plates are hidden for privacy. Your assigned slot (<strong class="text-[#1B365D]">{{ $trx['id_slot'] ?? '-' }}</strong>) is highlighted in navy.
    </p>
</main>
@endsection
