@extends('layouts.guest')

@section('title', 'Payment Complete — ' . $platFormatted)

@section('content')
<header class="px-5 py-4 border-b border-[#E4E4E7] flex items-center justify-between gap-3 bg-white">
    <div class="flex items-center gap-2.5 min-w-0">
        <img src="{{ asset('images/logos/parkspot_pin_mark.svg') }}" alt="ParkSpot" class="w-[24px] h-[26px] shrink-0">
        <span class="text-sm font-bold text-[#1B365D] truncate">{{ $lokasi['nama_lokasi'] ?? 'ParkSpot' }}</span>
    </div>
    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-[#F0FDF4] text-[#15803D] border border-[#BBF7D0]">
        Paid · {{ strtoupper($trx['metode_bayar'] ?: 'QRIS') }}
    </span>
</header>

<main class="flex-1 px-5 py-6 flex flex-col justify-between gap-6">
    <div class="space-y-5">
        @if(session('success'))
            <div class="rounded-lg bg-[#F0FDF4] border border-[#BBF7D0] px-3.5 py-2.5 text-xs font-medium text-[#15803D]">
                {{ session('success') }}
            </div>
        @endif

        <div class="text-center space-y-1">
            <div class="w-11 h-11 rounded-full bg-[#F0FDF4] border border-[#86EFAC] text-[#15803D] mx-auto flex items-center justify-center text-lg font-bold">
                ✓
            </div>
            <h1 class="text-xl font-bold text-[#18181B]">Payment Confirmed</h1>
            <div class="font-mono text-sm font-bold text-[#1B365D]">{{ $platFormatted }}</div>
        </div>

        <div class="rounded-xl border border-[#E4E4E7] bg-[#FAFAF9] p-4 text-center space-y-2.5">
            <div class="text-xs font-semibold text-[#1B365D]">
                {{ ($trx['status_parkir'] ?? '') === 'selesai' ? 'Parking Session Completed' : 'Show this QR at the Exit Gate' }}
            </div>
            <div class="bg-white rounded-lg p-3 inline-block border border-[#E4E4E7]">
                <img src="{{ $exitQrUri }}" alt="Exit Gate QR" class="w-40 h-40 object-contain">
            </div>
            <div class="font-mono text-xs font-bold text-[#18181B]">{{ $trx['id_parkir'] }}</div>
        </div>

        <div class="rounded-xl border border-[#E4E4E7] divide-y divide-[#F4F4F5] text-xs">
            <div class="px-4 py-2.5 flex justify-between">
                <span class="text-[#71717A]">Zone &amp; Slot</span>
                <span class="font-semibold text-[#18181B]">{{ $zona['nama_zona'] ?? '-' }} · Slot {{ $trx['id_slot'] ?? '-' }}</span>
            </div>
            <div class="px-4 py-2.5 flex justify-between">
                <span class="text-[#71717A]">Check-In</span>
                <span class="font-mono font-medium text-[#18181B]">
                    {{ !empty($trx['waktu_masuk']) ? \Carbon\Carbon::parse($trx['waktu_masuk'], 'Asia/Jakarta')->format('d/m H:i') : '-' }}
                </span>
            </div>
            <div class="px-4 py-2.5 flex justify-between">
                <span class="text-[#71717A]">Duration</span>
                <span class="font-mono font-medium text-[#18181B]">{{ $bill['durasi_jam'] }} {{ $bill['durasi_jam'] === 1 ? 'hr' : 'hrs' }}</span>
            </div>
            <div class="px-4 py-2.5 flex justify-between">
                <span class="text-[#71717A]">Total Paid</span>
                <span class="font-mono font-bold text-[#15803D]">
                    Rp {{ number_format(max((int)($trx['nominal_bayar_qris'] ?? 0), (int)($trx['biaya_total'] ?? 0), (int)$bill['biaya_total']), 0, ',', '.') }}
                </span>
            </div>
        </div>

        @if(($trx['status_parkir'] ?? '') !== 'selesai')
            <div class="rounded-lg bg-[#FFF7ED] border border-[#FED7AA] px-3.5 py-2.5 text-[11px] text-[#9A3412] leading-relaxed">
                <strong>Exit Gate Notice:</strong> Please proceed to the exit gate promptly. If you pass into the next hour before scanning out, the extra hourly fee will be charged at the exit gate.
            </div>
        @endif
    </div>

    <div class="space-y-2.5">
        <a href="{{ route('receipt.pdf', [($trx['status_parkir'] ?? '') === 'selesai' ? 'exit' : 'entry', $trx['id_lokasi'], $trx['id_parkir'], 't' => $token]) }}"
           class="w-full h-11 rounded-lg bg-[#1B365D] hover:bg-[#152B4A] text-white text-sm font-semibold flex items-center justify-center transition">
            Download PDF Receipt
        </a>
        @if(($trx['status_parkir'] ?? '') !== 'selesai')
            <a href="{{ route('guest.denah', [$trx['id_lokasi'], $trx['id_parkir'], 't' => $token]) }}"
               class="w-full h-10 rounded-lg bg-white hover:bg-[#FAFAF9] text-[#1B365D] border border-[#CBD5E1] text-xs font-semibold flex items-center justify-center transition">
                View My Parking Slot
            </a>
        @endif
    </div>
</main>
@endsection
