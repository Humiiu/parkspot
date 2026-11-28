@extends('layouts.guest')

@section('title', 'QRIS Payment — ' . $platFormatted)

@section('content')
<header class="px-5 py-4 border-b border-[#E4E4E7] flex items-center justify-between gap-3 bg-white">
    <a href="{{ route('guest.ticket', [$trx['id_lokasi'], $trx['id_parkir'], 't' => $token]) }}"
       class="inline-flex items-center gap-1.5 text-sm font-semibold text-[#1B365D] hover:underline">
        <span>←</span>
        <span>Back</span>
    </a>
    <span class="font-mono text-xs font-semibold text-[#52525B]">{{ $platFormatted }}</span>
</header>

<main class="flex-1 px-5 py-6 flex flex-col justify-between gap-6">
    <div class="space-y-5 text-center">
        <div>
            <div class="text-xs font-medium text-[#71717A]">Amount Due</div>
            <div class="font-mono text-3xl font-bold text-[#1B365D] mt-1">
                Rp {{ number_format($bill['sisa_tagihan'], 0, ',', '.') }}
            </div>
            <div class="inline-flex items-center gap-1.5 mt-2 px-3 py-1 rounded-full text-[11px] font-semibold bg-[#FFF7ED] text-[#C2410C] border border-[#FED7AA]">
                <span class="w-1.5 h-1.5 rounded-full bg-[#EA580C]"></span>
                Waiting for QRIS Payment
            </div>
        </div>

        <div class="mx-auto max-w-[260px] rounded-xl border border-[#E4E4E7] bg-white p-5 shadow-xs space-y-3">
            <div class="flex items-center justify-between text-[11px] font-bold text-[#1B365D] border-b border-[#F4F4F5] pb-2">
                <span>PARKSPOT QRIS</span>
                <span class="font-mono text-[#71717A] font-medium">{{ $midtransMode === 'midtrans_live_sandbox' ? 'Midtrans' : 'Sandbox' }}</span>
            </div>
            <div class="flex items-center justify-center py-2">
                @if(!empty($qrUrl))
                    <img src="{{ $qrUrl }}" alt="Midtrans QRIS Code" class="w-48 h-48 object-contain">
                @else
                    <img src="{{ $qrDataUri }}" alt="Sandbox QRIS Code" class="w-48 h-48 object-contain">
                @endif
            </div>
            <div class="font-mono text-[10px] text-[#71717A] break-all">Order: {{ $orderId }}</div>
        </div>

        <p class="text-xs text-[#52525B] leading-relaxed px-2">
            Scan the QRIS code using any e-wallet or mobile banking app. Once paid, show the Exit Gate QR to the staff.
        </p>
    </div>

    <div class="space-y-2.5">
        <form method="POST" action="{{ route('guest.qris.simulate', [$trx['id_lokasi'], $trx['id_parkir'], 't' => $token]) }}">
            @csrf
            <button type="submit"
                    class="w-full h-12 rounded-lg bg-[#15803D] hover:bg-[#166534] text-white text-sm font-semibold transition cursor-pointer">
                Confirm Payment (Sandbox)
            </button>
        </form>
        <a href="{{ route('guest.qris', [$trx['id_lokasi'], $trx['id_parkir'], 't' => $token]) }}"
           class="w-full h-10 rounded-lg bg-white hover:bg-[#FAFAF9] text-[#52525B] border border-[#E4E4E7] text-xs font-semibold flex items-center justify-center transition">
            Payment failed? Generate new QR
        </a>
    </div>
</main>
@endsection
