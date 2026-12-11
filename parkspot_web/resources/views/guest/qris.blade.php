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
    <div id="qris-success-view" class="hidden flex-1 flex flex-col items-center justify-center text-center py-14 space-y-3">
        <div class="w-20 h-20 rounded-full bg-[#F0FDF4] border-2 border-[#4ADE80] flex items-center justify-center text-[#16A34A]">
            <svg class="w-11 h-11" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
            </svg>
        </div>
        <h2 class="text-xl font-bold text-[#18181B]">Payment Successful!</h2>
        <div class="font-mono text-2xl font-bold text-[#15803D]">
            Rp {{ number_format($bill['sisa_tagihan'], 0, ',', '.') }}
        </div>
        <p class="text-xs text-[#52525B]">Opening your Exit Gate QR code...</p>
    </div>

    <div id="qris-pending-view" class="space-y-5 text-center">
        <div>
            <div class="text-xs font-medium text-[#71717A]">Amount Due</div>
            <div class="font-mono text-3xl font-bold text-[#1B365D] mt-1">
                Rp {{ number_format($bill['sisa_tagihan'], 0, ',', '.') }}
            </div>
            <div class="inline-flex items-center gap-1.5 mt-2 px-3 py-1 rounded-full text-[11px] font-semibold bg-[#EEF2F6] text-[#1B365D]">
                <span class="w-2 h-2 rounded-full bg-[#16A34A] animate-pulse"></span>
                Waiting for QRIS payment · Auto-checking...
            </div>
        </div>

        <div class="mx-auto max-w-[270px] rounded-xl border border-[#E4E4E7] bg-white p-5 shadow-xs space-y-3">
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
            @if(!empty($qrUrl))
                <button type="button" id="btn-copy-qr-url"
                        onclick="copyMidtransQrUrl()"
                        class="w-full h-9 rounded-lg border border-[#D4D4D8] bg-[#FAFAF9] hover:bg-[#F4F4F5] text-[#1B365D] text-[11px] font-semibold cursor-pointer transition">
                    Copy QR Image URL (Midtrans Simulator)
                </button>
            @endif
        </div>

        <p class="text-xs text-[#52525B] leading-relaxed px-2">
            Scan the QRIS code or paste the QR Image URL into Midtrans QRIS Simulator. This page updates automatically once paid.
        </p>
    </div>

    <div id="qris-actions-view" class="space-y-2.5">
        <a href="{{ route('guest.qris', [$trx['id_lokasi'], $trx['id_parkir'], 't' => $token]) }}"
           class="w-full h-11 rounded-lg bg-white hover:bg-[#FAFAF9] text-[#1B365D] border border-[#D4D4D8] text-xs font-semibold flex items-center justify-center transition">
            Generate New QR
        </a>
        @if(!empty($allowSandboxFallback))
            <form method="POST" action="{{ route('guest.qris.simulate', [$trx['id_lokasi'], $trx['id_parkir'], 't' => $token]) }}">
                @csrf
                <input type="hidden" name="order_id" value="{{ $orderId }}">
                <button type="submit"
                        class="w-full h-10 rounded-lg text-[#71717A] hover:text-[#18181B] text-xs font-semibold transition cursor-pointer">
                    Confirm Payment (Sandbox Fallback)
                </button>
            </form>
        @endif
    </div>
</main>
@php
    $qrisStatusUrl = route('guest.qris.status', [$trx['id_lokasi'], $trx['id_parkir'], 't' => $token, 'order_id' => $orderId]);
@endphp
<script>
    function copyMidtransQrUrl() {
        const url = @json($qrUrl ?? '');
        if (!url) return;
        navigator.clipboard?.writeText(url);
        const btn = document.getElementById('btn-copy-qr-url');
        if (btn) {
            btn.textContent = 'Copied! Paste in Midtrans Simulator';
            setTimeout(() => { btn.textContent = 'Copy QR Image URL (Midtrans Simulator)'; }, 2500);
        }
    }

    (function () {
        const statusUrl = @json($qrisStatusUrl);
        let checking = false;
        const timer = setInterval(async () => {
            if (checking || document.hidden) return;
            checking = true;
            try {
                const res = await fetch(statusUrl, { headers: { 'Accept': 'application/json' } });
                if (res.ok) {
                    const data = await res.json();
                    if (data.paid) {
                        clearInterval(timer);
                        document.getElementById('qris-pending-view')?.classList.add('hidden');
                        document.getElementById('qris-actions-view')?.classList.add('hidden');
                        document.getElementById('qris-success-view')?.classList.remove('hidden');
                        setTimeout(() => { window.location.href = data.redirect; }, 1400);
                    }
                }
            } catch (_) {
            } finally {
                checking = false;
            }
        }, 3000);
    })();
</script>
@endsection
