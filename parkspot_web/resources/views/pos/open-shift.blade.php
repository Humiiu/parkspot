@extends('layouts.app', ['hideNav' => true])

@section('title', 'Buka Shift Kasir')

@section('content')
<div class="flex-1 grid grid-cols-1 lg:grid-cols-12 min-h-[calc(100vh-64px)]">
    {{-- PANEL KIRI: JADWAL TUGAS HARI INI (#F7F7F5) --}}
    <div class="lg:col-span-5 bg-[#F7F7F5] border-r border-[#E4E4E7] px-8 lg:px-14 py-12 flex flex-col justify-center">
        <div class="max-w-md w-full mx-auto">
            <h1 class="text-[28px] font-bold tracking-tight text-[#18181B]">Jadwal tugas hari ini</h1>
            @if($jadwal)
                <p class="mt-2 text-sm font-medium text-[#15803D] flex items-center gap-2">
                    <span class="w-2 h-2 rounded-full bg-[#16A34A]"></span>
                    Terjadwal sesuai master shift
                </p>
            @else
                <p class="mt-2 text-sm font-medium text-[#B91C1C] flex items-center gap-2">
                    <span class="w-2 h-2 rounded-full bg-[#DC2626]"></span>
                    Belum ada jadwal shift hari ini untuk akun Anda
                </p>
            @endif

            <div class="mt-8 divide-y divide-[#E4E4E7] border-y border-[#E4E4E7] text-sm">
                <div class="py-3.5 flex justify-between gap-4">
                    <span class="text-[#52525B]">Lokasi</span>
                    <span class="font-semibold text-[#18181B] text-right">{{ $lokasi['nama_lokasi'] ?? ($user['assigned_id_lokasi'] ?? '-') }}</span>
                </div>
                <div class="py-3.5 flex justify-between gap-4">
                    <span class="text-[#52525B]">Petugas</span>
                    <span class="font-semibold text-[#18181B]">{{ $user['nama_lengkap'] ?? '-' }}</span>
                </div>
                <div class="py-3.5 flex justify-between gap-4">
                    <span class="text-[#52525B]">Shift</span>
                    <span class="font-semibold text-[#18181B]">{{ $jadwal['nama_shift'] ?? 'Tidak terjadwal' }}</span>
                </div>
                <div class="py-3.5 flex justify-between gap-4">
                    <span class="text-[#52525B]">Tanggal</span>
                    <span class="font-semibold text-[#18181B]">{{ $todayLabel }}</span>
                </div>
                <div class="py-3.5 flex justify-between gap-4">
                    <span class="text-[#52525B]">Jam kerja</span>
                    <span class="font-mono-tabular font-bold text-[#18181B]">
                        {{ $jadwal ? ($jadwal['jam_mulai'] . ' – ' . $jadwal['jam_selesai'] . ' WIB') : '—' }}
                    </span>
                </div>
            </div>

            <p class="mt-6 text-xs leading-relaxed text-[#71717A]">
                Pos gerbang masuk dan keluar terkunci hingga absensi buka shift diverifikasi.
            </p>
        </div>
    </div>

    {{-- PANEL KANAN: ABSENSI BUKA SHIFT (OPSI B: NFC HP vs PASSWORD DARURAT) --}}
    <div class="lg:col-span-7 bg-white px-8 lg:px-16 py-12 flex items-center justify-center">
        <div class="max-w-[480px] w-full">
            <h2 class="text-2xl font-bold text-[#18181B]">Buka shift kasir</h2>
            <p class="mt-1 text-sm text-[#52525B]">Pilih metode absensi untuk mengaktifkan pos gerbang.</p>

            {{-- TAB OPSI B --}}
            <div class="mt-6 flex border-b border-[#E4E4E7]">
                <button type="button" id="tab-btn-nfc" onclick="switchOpenTab('nfc')"
                        class="flex-1 pb-3 text-sm font-bold border-b-2 border-[#1B365D] text-[#1B365D] cursor-pointer">
                    Tap Kartu NFC
                </button>
                <button type="button" id="tab-btn-darurat" onclick="switchOpenTab('darurat')"
                        class="flex-1 pb-3 text-sm font-medium border-b-2 border-transparent text-[#52525B] hover:text-[#18181B] cursor-pointer">
                    Password Darurat
                </button>
            </div>

            {{-- FORM 1: TAP KARTU NFC HP --}}
            <form id="form-open-nfc" method="POST" action="{{ route('pos.shift.open') }}" class="mt-8 text-center">
                @csrf
                <input type="hidden" name="metode_absen" value="nfc">
                <div class="w-20 h-20 mx-auto rounded-full border-2 border-[#1B365D] bg-[#EEF2F6] flex items-center justify-center text-[#1B365D]">
                    <svg class="w-9 h-9" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8.5 16.5a5 5 0 0 1 0-9m3.5 12a9 9 0 0 1 0-15m3.5 17.5a13 13 0 0 1 0-20"/>
                    </svg>
                </div>
                <h3 class="mt-5 text-base font-bold text-[#18181B]">Tempelkan kartu identitas ke HP NFC kasir</h3>
                <p class="mt-1.5 text-sm text-[#52525B] max-w-sm mx-auto">
                    Pastikan pembaca NFC di HP petugas aktif, atau masukkan UID kartu NFC untuk simulasi pengujian UKK.
                </p>

                <div class="mt-6 text-left">
                    <label class="block text-xs font-medium text-[#52525B] mb-1.5">UID Kartu NFC Petugas</label>
                    <input type="text" name="nfc_uid" value="{{ old('nfc_uid', $user['kartu_uid_nfc'] ?? '') }}" required
                           placeholder="Contoh: NFC-PTG-001"
                           class="w-full h-12 px-4 rounded-lg border-[1.5px] border-[#8A8A93] font-mono-tabular font-bold text-[#18181B] focus:outline-none focus:border-[#1B365D]">
                </div>

                <button type="submit"
                        class="mt-5 w-full h-12 rounded-lg bg-[#1B365D] hover:bg-[#14294A] text-white font-bold text-sm transition-colors cursor-pointer">
                    Verifikasi Kartu NFC &amp; Buka Shift
                </button>

                <div class="mt-6 pt-5 border-t border-[#E4E4E7] text-xs text-[#71717A]">
                    Kartu tertinggal atau NFC bermasalah?
                    <button type="button" onclick="switchOpenTab('darurat')" class="text-[#2E5A88] font-semibold underline cursor-pointer">
                        Gunakan password darurat
                    </button>
                </div>
            </form>

            {{-- FORM 2: PASSWORD DARURAT (+ 3 PENGAMAN ANTI-ABUSE) --}}
            <form id="form-open-darurat" method="POST" action="{{ route('pos.shift.open') }}" class="mt-6 hidden space-y-4">
                @csrf
                <input type="hidden" name="metode_absen" value="password_darurat">
                <input type="hidden" name="is_pos_device" value="1">

                <div class="rounded-lg border-l-4 border-[#DC2626] bg-[#FEF2F2] px-4 py-3 text-xs text-[#991B1B] leading-relaxed">
                    Absensi darurat otomatis dicatat merah ke <strong>Log Aktivitas</strong> &amp; laporan audit Owner, serta hanya diizinkan dari perangkat komputer Pos Kasir terdaftar.
                </div>

                <div>
                    <label class="block text-sm font-medium text-[#18181B] mb-1.5">Kata Sandi Akun Petugas</label>
                    <input type="password" name="password" required placeholder="Masukkan kata sandi akun Anda"
                           class="w-full h-12 px-3.5 rounded-lg border-[1.5px] border-[#8A8A93] text-sm focus:outline-none focus:border-[#1B365D]">
                </div>

                <div>
                    <label class="block text-sm font-medium text-[#18181B] mb-1.5">Alasan Darurat (Wajib)</label>
                    <textarea name="alasan_darurat" rows="3" required
                              placeholder="Contoh: Kartu NFC tertinggal di rumah / sensor NFC HP bermasalah"
                              class="w-full p-3.5 rounded-lg border-[1.5px] border-[#8A8A93] text-sm focus:outline-none focus:border-[#1B365D]">{{ old('alasan_darurat') }}</textarea>
                </div>

                <button type="submit"
                        class="w-full h-12 rounded-lg bg-[#1B365D] hover:bg-[#14294A] text-white font-bold text-sm transition-colors cursor-pointer">
                    Buka Shift dengan Password Darurat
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
</script>
@endpush
