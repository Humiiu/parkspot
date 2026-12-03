@extends('layouts.app', ['hideNav' => true])

@section('title', 'Open Shift')

@section('content')
@php
    $shiftName = match($jadwal['nama_shift'] ?? null) {
        'Shift 1 Pagi' => 'Morning Shift',
        'Shift 2 Siang' => 'Afternoon Shift',
        default => $jadwal['nama_shift'] ?? 'Not scheduled',
    };
@endphp
<div class="flex-1 grid grid-cols-1 lg:grid-cols-12 min-h-[calc(100vh-64px)]">
    <div class="lg:col-span-5 bg-[#F7F7F5] border-r border-[#E4E4E7] px-8 lg:px-14 py-12 flex flex-col justify-center">
        <div class="max-w-md w-full mx-auto">
            <h1 class="text-[28px] font-bold tracking-tight text-[#18181B]">Today's Schedule</h1>
            @if($jadwal)
                <p class="mt-2 text-sm font-medium text-[#15803D] flex items-center gap-2">
                    <span class="w-2 h-2 rounded-full bg-[#16A34A]"></span>
                    Scheduled for today
                </p>
            @else
                <p class="mt-2 text-sm font-medium text-[#B91C1C] flex items-center gap-2">
                    <span class="w-2 h-2 rounded-full bg-[#DC2626]"></span>
                    No shift scheduled for your account today
                </p>
            @endif

            <div class="mt-8 divide-y divide-[#E4E4E7] border-y border-[#E4E4E7] text-sm">
                <div class="py-3.5 flex justify-between gap-4">
                    <span class="text-[#52525B]">Location</span>
                    <span class="font-semibold text-[#18181B] text-right">{{ $lokasi['nama_lokasi'] ?? ($user['assigned_id_lokasi'] ?? '-') }}</span>
                </div>
                <div class="py-3.5 flex justify-between gap-4">
                    <span class="text-[#52525B]">Staff</span>
                    <span class="font-semibold text-[#18181B]">{{ $user['nama_lengkap'] ?? '-' }}</span>
                </div>
                <div class="py-3.5 flex justify-between gap-4">
                    <span class="text-[#52525B]">Shift</span>
                    <span class="font-semibold text-[#18181B]">{{ $shiftName }}</span>
                </div>
                <div class="py-3.5 flex justify-between gap-4">
                    <span class="text-[#52525B]">Date</span>
                    <span class="font-semibold text-[#18181B]">{{ $todayLabel }}</span>
                </div>
                <div class="py-3.5 flex justify-between gap-4">
                    <span class="text-[#52525B]">Hours</span>
                    <span class="font-mono-tabular font-bold text-[#18181B]">
                        {{ $jadwal ? ($jadwal['jam_mulai'] . ' - ' . $jadwal['jam_selesai'] . ' WIB') : '-' }}
                    </span>
                </div>
            </div>

            <p class="mt-6 text-xs leading-relaxed text-[#71717A]">
                Gate In and Gate Out are locked until your shift check-in is verified.
            </p>
        </div>
    </div>

    <div class="lg:col-span-7 bg-white px-8 lg:px-16 py-12 flex items-center justify-center">
        <div class="max-w-[480px] w-full">
            <h2 class="text-2xl font-bold text-[#18181B]">Open Shift</h2>
            <p class="mt-1 text-sm text-[#52525B]">Choose a check-in method to unlock the gate POS.</p>

            <div class="mt-6 flex border-b border-[#E4E4E7]">
                <button type="button" id="tab-btn-nfc" onclick="switchOpenTab('nfc')"
                        class="flex-1 pb-3 text-sm font-bold border-b-2 border-[#1B365D] text-[#1B365D] cursor-pointer">
                    NFC Card
                </button>
                <button type="button" id="tab-btn-darurat" onclick="switchOpenTab('darurat')"
                        class="flex-1 pb-3 text-sm font-medium border-b-2 border-transparent text-[#52525B] hover:text-[#18181B] cursor-pointer">
                    Emergency Password
                </button>
            </div>

            <form id="form-open-nfc" method="POST" action="{{ route('pos.shift.open') }}" class="mt-8 text-center">
                @csrf
                <input type="hidden" name="metode_absen" value="nfc">
                <div class="w-20 h-20 mx-auto rounded-full border-2 border-[#1B365D] bg-[#EEF2F6] flex items-center justify-center text-[#1B365D]">
                    <svg class="w-9 h-9" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8.5 16.5a5 5 0 0 1 0-9m3.5 12a9 9 0 0 1 0-15m3.5 17.5a13 13 0 0 1 0-20"/>
                    </svg>
                </div>
                <h3 class="mt-5 text-base font-bold text-[#18181B]">Tap your NFC card</h3>
                <p class="mt-1.5 text-sm text-[#52525B] max-w-sm mx-auto">
                    Tap your staff ID card on the NFC reader phone or enter your card UID below.
                </p>
                <p class="mt-2 inline-flex items-center gap-2 text-xs font-medium text-[#2E5A88] bg-[#EEF2F6] px-3 py-1 rounded-full">
                    <span class="w-2 h-2 rounded-full bg-[#16A34A] animate-pulse"></span>
                    Listening for staff phone NFC check-in...
                </p>

                <div class="mt-6 text-left">
                    <label class="block text-xs font-medium text-[#52525B] mb-1.5">NFC Card UID</label>
                    <input type="text" name="nfc_uid" value="{{ old('nfc_uid') }}" required
                           placeholder="Enter NFC card UID"
                           class="w-full h-12 px-4 rounded-lg border-[1.5px] border-[#8A8A93] font-mono-tabular font-bold text-[#18181B] focus:outline-none focus:border-[#1B365D]">
                </div>

                <button type="submit"
                        class="mt-5 w-full h-12 rounded-lg bg-[#1B365D] hover:bg-[#14294A] text-white font-bold text-sm transition-colors cursor-pointer">
                    Open Shift
                </button>

                <div class="mt-6 pt-5 border-t border-[#E4E4E7] text-xs text-[#71717A]">
                    Forgot your card or NFC reader unavailable?
                    <button type="button" onclick="switchOpenTab('darurat')" class="text-[#2E5A88] font-semibold underline cursor-pointer">
                        Use emergency password
                    </button>
                </div>
            </form>

            <form id="form-open-darurat" method="POST" action="{{ route('pos.shift.open') }}" class="mt-6 hidden space-y-4">
                @csrf
                <input type="hidden" name="metode_absen" value="password_darurat">
                <input type="hidden" name="is_pos_device" value="1">

                <div class="rounded-lg border-l-4 border-[#DC2626] bg-[#FEF2F2] px-4 py-3 text-xs text-[#991B1B] leading-relaxed">
                    Emergency check-ins are flagged in the <strong>Activity Log</strong> and Owner audit report, and are only allowed from registered POS terminals.
                </div>

                <div>
                    <label class="block text-sm font-medium text-[#18181B] mb-1.5">Staff Account Password</label>
                    <input type="password" name="password" required placeholder="Enter your account password"
                           class="w-full h-12 px-3.5 rounded-lg border-[1.5px] border-[#8A8A93] text-sm focus:outline-none focus:border-[#1B365D]">
                </div>

                <div>
                    <label class="block text-sm font-medium text-[#18181B] mb-1.5">Emergency Reason (Required)</label>
                    <textarea name="alasan_darurat" rows="3" required
                              placeholder="e.g., Left NFC card at home / NFC reader not responding"
                              class="w-full p-3.5 rounded-lg border-[1.5px] border-[#8A8A93] text-sm focus:outline-none focus:border-[#1B365D]">{{ old('alasan_darurat') }}</textarea>
                </div>

                <button type="submit"
                        class="w-full h-12 rounded-lg bg-[#1B365D] hover:bg-[#14294A] text-white font-bold text-sm transition-colors cursor-pointer">
                    Open Shift with Emergency Password
                </button>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function switchOpenTab(mode) {
        const isNfc = mode === 'nfc';
        document.getElementById('form-open-nfc').classList.toggle('hidden', !isNfc);
        document.getElementById('form-open-darurat').classList.toggle('hidden', isNfc);

        const btnNfc = document.getElementById('tab-btn-nfc');
        const btnDarurat = document.getElementById('tab-btn-darurat');
        btnNfc.className = isNfc
            ? 'flex-1 pb-3 text-sm font-bold border-b-2 border-[#1B365D] text-[#1B365D] cursor-pointer'
            : 'flex-1 pb-3 text-sm font-medium border-b-2 border-transparent text-[#52525B] cursor-pointer';
        btnDarurat.className = !isNfc
            ? 'flex-1 pb-3 text-sm font-bold border-b-2 border-[#1B365D] text-[#1B365D] cursor-pointer'
            : 'flex-1 pb-3 text-sm font-medium border-b-2 border-transparent text-[#52525B] cursor-pointer';
    }
    // Auto-detect ketika kartu NFC ditempel ke HP NFC Bridge -> auto-isi UID & langsung submit buka shift
    (function () {
        let lastSeq = null;
        let polling = false;
        let submitted = false;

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
            if (polling || submitted || document.hidden || lastSeq === null) return;
            polling = true;
            try {
                const res = await fetch('/api/v2/nfc/latest?since=' + encodeURIComponent(lastSeq), {
                    headers: { 'Accept': 'application/json' }
                });
                if (res.ok) {
                    const data = await res.json();
                    if (data.has_tap && data.uid) {
                        lastSeq = data.seq;
                        submitted = true;
                        switchOpenTab('nfc');
                        const form = document.getElementById('form-open-nfc');
                        const input = form?.querySelector('input[name="nfc_uid"]');
                        if (input) input.value = data.uid;
                        if (form) form.submit();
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
