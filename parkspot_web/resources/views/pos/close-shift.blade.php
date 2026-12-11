@extends('layouts.app')

@section('title', 'Close Shift')

@section('content')
@php
    $shiftLabel = match($jadwal['nama_shift'] ?? null) {
        'Shift 1 Pagi' => 'Morning Shift',
        'Shift 2 Siang' => 'Afternoon Shift',
        default => $jadwal['nama_shift'] ?? 'Active Shift',
    };
@endphp
<div class="flex-1 flex items-center justify-center px-6 lg:px-10 py-10">
    <div class="w-full max-w-[1040px] grid grid-cols-1 lg:grid-cols-12 gap-10">
        <div class="lg:col-span-5 lg:border-r lg:border-[#E4E4E7] lg:pr-10">
            <h1 class="text-xl font-bold text-[#18181B]">Shift Summary</h1>

            <div class="mt-6 divide-y divide-[#E4E4E7] border-y border-[#E4E4E7] text-sm">
                <div class="py-3.5 flex justify-between gap-4">
                    <span class="text-[#52525B]">Location</span>
                    <span class="font-semibold text-[#18181B]">{{ $lokasi['nama_lokasi'] ?? '-' }}</span>
                </div>
                <div class="py-3.5 flex justify-between gap-4">
                    <span class="text-[#52525B]">Staff</span>
                    <span class="font-semibold text-[#18181B]">{{ $user['nama_lengkap'] ?? '-' }}</span>
                </div>
                <div class="py-3.5 flex justify-between gap-4">
                    <span class="text-[#52525B]">Shift</span>
                    <span class="font-semibold text-[#18181B]">{{ $shiftLabel }}</span>
                </div>
                <div class="py-3.5 flex justify-between gap-4">
                    <span class="text-[#52525B]">Opened At</span>
                    <span class="font-semibold text-[#18181B]">
                        {{ !empty($shift['waktu_buka']) ? \Carbon\Carbon::parse($shift['waktu_buka'], 'Asia/Jakarta')->format('H:i') . ' WIB' : '-' }}
                        via {{ ($shift['metode_absen_buka'] ?? 'nfc') === 'nfc' ? 'NFC Card' : 'Emergency Password' }}
                    </span>
                </div>
                <div class="py-3.5 flex justify-between gap-4">
                    <span class="text-[#52525B]">Vehicles Served</span>
                    <span class="font-semibold text-[#18181B]">{{ (int)($shift['total_transaksi_keluar'] ?? 0) }}</span>
                </div>
            </div>

            <div class="mt-6 rounded-lg bg-[#F7F7F5] border border-[#E4E4E7] p-4 text-xs leading-relaxed text-[#52525B]">
                <strong>Expected cash total is hidden.</strong>
                Count the physical cash in your drawer and enter the actual amount. The system automatically checks for discrepancies.
            </div>
        </div>

        <div class="lg:col-span-7">
            <h2 class="text-xl font-bold text-[#18181B]">Cash Deposit &amp; Close Shift</h2>

            <form method="POST" action="{{ route('pos.close_shift.post') }}" class="mt-6 space-y-5">
                @csrf
                <div>
                    <label class="block text-sm font-medium text-[#18181B] mb-1.5">Physical Cash in Drawer (Rp)</label>
                    <div class="flex h-14 rounded-lg border-[1.5px] border-[#8A8A93] overflow-hidden focus-within:border-[#1B365D]">
                        <span class="px-4 bg-[#F4F4F5] border-r border-[#E4E4E7] flex items-center text-sm font-bold text-[#52525B]">Rp</span>
                        <input type="number" name="uang_fisik_setor" min="0" step="500" value="{{ old('uang_fisik_setor', 0) }}" required
                               class="flex-1 px-4 font-mono-tabular text-2xl font-bold text-[#18181B] focus:outline-none">
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium text-[#18181B] mb-1.5">Handover Notes (Optional)</label>
                    <textarea name="catatan_berita_acara" rows="3"
                              placeholder="Note any cash variance, incidents during shift, or drawer handover details."
                              class="w-full p-3.5 rounded-lg border-[1.5px] border-[#8A8A93] text-sm focus:outline-none focus:border-[#1B365D]">{{ old('catatan_berita_acara') }}</textarea>
                </div>

                <div>
                    <div class="text-sm font-medium text-[#18181B] mb-2">Staff Verification</div>
                    <div class="grid grid-cols-2 gap-3 mb-3">
                        <label class="cursor-pointer">
                            <input type="radio" name="metode_absen_tutup" value="nfc" checked onchange="toggleCloseVerify('nfc')" class="peer sr-only">
                            <span class="flex items-center justify-center h-11 rounded-lg border-[1.5px] border-[#D4D4D8] text-sm font-medium text-[#52525B] peer-checked:bg-[#EEF2F6] peer-checked:border-[#1B365D] peer-checked:text-[#1B365D] peer-checked:font-bold">
                                NFC Card
                            </span>
                        </label>
                        <label class="cursor-pointer">
                            <input type="radio" name="metode_absen_tutup" value="password_darurat" onchange="toggleCloseVerify('darurat')" class="peer sr-only">
                            <span class="flex items-center justify-center h-11 rounded-lg border-[1.5px] border-[#D4D4D8] text-sm font-medium text-[#52525B] peer-checked:bg-[#EEF2F6] peer-checked:border-[#1B365D] peer-checked:text-[#1B365D] peer-checked:font-bold">
                                Emergency Password
                            </span>
                        </label>
                    </div>

                    <div id="close-verify-nfc">
                        <input type="text" name="nfc_uid" id="close-nfc-uid" value="{{ old('nfc_uid') }}" placeholder="Tap NFC card on phone bridge or enter UID"
                               class="w-full h-11 px-3.5 rounded-lg border-[1.5px] border-[#8A8A93] font-mono-tabular text-sm font-bold transition-colors">
                        <p id="close-nfc-status" class="mt-1.5 text-[11px] font-medium text-[#2E5A88] flex items-center gap-1.5">
                            <span class="w-1.5 h-1.5 rounded-full bg-[#16A34A] animate-pulse"></span>
                            Listening for phone NFC tap...
                        </p>
                    </div>
                    <div id="close-verify-pass" class="hidden">
                        <input type="password" name="password" placeholder="Enter your account password"
                               class="w-full h-11 px-3.5 rounded-lg border-[1.5px] border-[#8A8A93] text-sm">
                    </div>
                </div>

                <p class="text-xs text-[#52525B]">Once locked, the shift report cannot be modified.</p>

                <button type="submit"
                        class="w-full h-12 rounded-lg bg-[#DC2626] hover:bg-[#B91C1C] text-white font-bold text-[15px] cursor-pointer">
                    Close Shift &amp; Lock Report
                </button>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function toggleCloseVerify(mode) {
        document.getElementById('close-verify-nfc').classList.toggle('hidden', mode !== 'nfc');
        document.getElementById('close-verify-pass').classList.toggle('hidden', mode === 'nfc');
    }

    (function () {
        const input = document.getElementById('close-nfc-uid');
        const status = document.getElementById('close-nfc-status');
        if (!input) return;

        let lastSeq = null;
        let polling = false;
        async function initSeq() {
            try {
                const r = await fetch('/api/v2/nfc/latest', { headers: { 'Accept': 'application/json' } });
                if (r.ok) {
                    const d = await r.json();
                    lastSeq = d.seq || 'init';
                }
            } catch (_) {
                lastSeq = 'init';
            }
        }
        initSeq();

        const pollId = setInterval(async () => {
            if (polling || document.hidden || lastSeq === null) return;
            polling = true;
            try {
                const r = await fetch('/api/v2/nfc/latest?since=' + encodeURIComponent(lastSeq), {
                    headers: { 'Accept': 'application/json' }
                });
                if (r.ok) {
                    const d = await r.json();
                    if (d.has_tap && d.uid) {
                        lastSeq = d.seq;
                        const nfcRadio = document.querySelector('input[name="metode_absen_tutup"][value="nfc"]');
                        if (nfcRadio) {
                            nfcRadio.checked = true;
                            toggleCloseVerify('nfc');
                        }
                        input.value = d.uid;
                        input.classList.add('border-[#16A34A]', 'bg-[#F0FDF4]');
                        if (status) {
                            status.innerHTML = '<span class="w-1.5 h-1.5 rounded-full bg-[#16A34A]"></span> Card UID captured: ' + d.uid;
                        }
                        setTimeout(() => input.classList.remove('border-[#16A34A]', 'bg-[#F0FDF4]'), 2500);
                    }
                }
            } catch (_) {
            } finally {
                polling = false;
            }
        }, 2000);
        if (window.__parkspotRegisterTimer) window.__parkspotRegisterTimer(pollId);
    })();
</script>
@endpush
