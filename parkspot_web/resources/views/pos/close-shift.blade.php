@extends('layouts.app')

@section('title', 'Tutup Shift (Blind Cash Closing)')

@section('content')
<div class="flex-1 flex items-center justify-center px-6 lg:px-10 py-10">
    <div class="w-full max-w-[1040px] grid grid-cols-1 lg:grid-cols-12 gap-10">
        {{-- KIRI: RINGKASAN SESI NON-NOMINAL (BLIND CASH CLOSING) --}}
        <div class="lg:col-span-5 lg:border-r lg:border-[#E4E4E7] lg:pr-10">
            <h1 class="text-xl font-bold text-[#18181B]">Ringkasan sesi shift</h1>

            <div class="mt-6 divide-y divide-[#E4E4E7] border-y border-[#E4E4E7] text-sm">
                <div class="py-3.5 flex justify-between gap-4">
                    <span class="text-[#52525B]">Lokasi</span>
                    <span class="font-semibold text-[#18181B]">{{ $lokasi['nama_lokasi'] ?? '-' }}</span>
                </div>
                <div class="py-3.5 flex justify-between gap-4">
                    <span class="text-[#52525B]">Petugas</span>
                    <span class="font-semibold text-[#18181B]">{{ $user['nama_lengkap'] ?? '-' }}</span>
                </div>
                <div class="py-3.5 flex justify-between gap-4">
                    <span class="text-[#52525B]">Shift</span>
                    <span class="font-semibold text-[#18181B]">{{ $jadwal['nama_shift'] ?? 'Shift Aktif' }}</span>
                </div>
                <div class="py-3.5 flex justify-between gap-4">
                    <span class="text-[#52525B]">Dibuka</span>
                    <span class="font-semibold text-[#18181B]">
                        {{ !empty($shift['waktu_buka']) ? \Carbon\Carbon::parse($shift['waktu_buka'], 'Asia/Jakarta')->format('H:i') . ' WIB' : '-' }}
                        via {{ ($shift['metode_absen_buka'] ?? 'nfc') === 'nfc' ? 'NFC' : 'Password Darurat' }}
                    </span>
                </div>
                <div class="py-3.5 flex justify-between gap-4">
                    <span class="text-[#52525B]">Kendaraan dilayani</span>
                    <span class="font-semibold text-[#18181B]">{{ (int)($shift['total_transaksi_keluar'] ?? 0) }} kendaraan</span>
                </div>
            </div>

            <div class="mt-6 rounded-lg bg-[#F7F7F5] border border-[#E4E4E7] p-4 text-xs leading-relaxed text-[#52525B]">
                <strong>Total uang tunai sistem disembunyikan (Blind Cash Closing).</strong>
                Hitung uang fisik di laci lalu masukkan nominal sebenarnya. Sistem akan mencocokkan otomatis dan melaporkan ke Admin &amp; Owner jika ada selisih.
            </div>
        </div>

        {{-- KANAN: FORM SETORAN KAS & VERIFIKASI TUTUP SHIFT --}}
        <div class="lg:col-span-7">
            <h2 class="text-xl font-bold text-[#18181B]">Setoran kas &amp; tutup shift</h2>

            <form method="POST" action="{{ route('pos.close_shift.post') }}" class="mt-6 space-y-5">
                @csrf
                <div>
                    <label class="block text-sm font-medium text-[#18181B] mb-1.5">Uang tunai fisik di laci (Rp)</label>
                    <div class="flex h-14 rounded-lg border-[1.5px] border-[#8A8A93] overflow-hidden focus-within:border-[#1B365D]">
                        <span class="px-4 bg-[#F4F4F5] border-r border-[#E4E4E7] flex items-center text-sm font-bold text-[#52525B]">Rp</span>
                        <input type="number" name="uang_fisik_setor" min="0" step="500" value="{{ old('uang_fisik_setor', 0) }}" required
                               class="flex-1 px-4 font-mono-tabular text-2xl font-bold text-[#18181B] focus:outline-none">
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium text-[#18181B] mb-1.5">Berita acara / catatan kasir (opsional)</label>
                    <textarea name="catatan_berita_acara" rows="3"
                              placeholder="Tulis catatan selisih, kejadian selama shift, atau serah terima laci."
                              class="w-full p-3.5 rounded-lg border-[1.5px] border-[#8A8A93] text-sm focus:outline-none focus:border-[#1B365D]">{{ old('catatan_berita_acara') }}</textarea>
                </div>

                <div>
                    <div class="text-sm font-medium text-[#18181B] mb-2">Verifikasi petugas</div>
                    <div class="grid grid-cols-2 gap-3 mb-3">
                        <label class="cursor-pointer">
                            <input type="radio" name="metode_absen_tutup" value="nfc" checked onchange="toggleCloseVerify('nfc')" class="peer sr-only">
                            <span class="flex items-center justify-center h-11 rounded-lg border-[1.5px] border-[#D4D4D8] text-sm font-medium text-[#52525B] peer-checked:bg-[#EEF2F6] peer-checked:border-[#1B365D] peer-checked:text-[#1B365D] peer-checked:font-bold">
                                Tap Kartu NFC
                            </span>
                        </label>
                        <label class="cursor-pointer">
                            <input type="radio" name="metode_absen_tutup" value="password_darurat" onchange="toggleCloseVerify('darurat')" class="peer sr-only">
                            <span class="flex items-center justify-center h-11 rounded-lg border-[1.5px] border-[#D4D4D8] text-sm font-medium text-[#52525B] peer-checked:bg-[#EEF2F6] peer-checked:border-[#1B365D] peer-checked:text-[#1B365D] peer-checked:font-bold">
                                Password Darurat
                            </span>
                        </label>
                    </div>

                    <div id="close-verify-nfc">
                        <input type="text" name="nfc_uid" value="{{ $user['kartu_uid_nfc'] ?? '' }}" placeholder="Tempelkan kartu NFC / isi UID"
                               class="w-full h-11 px-3.5 rounded-lg border-[1.5px] border-[#8A8A93] font-mono-tabular text-sm font-bold">
                    </div>
                    <div id="close-verify-pass" class="hidden">
                        <input type="password" name="password" placeholder="Masukkan kata sandi akun petugas"
                               class="w-full h-11 px-3.5 rounded-lg border-[1.5px] border-[#8A8A93] text-sm">
                    </div>
                </div>

                <p class="text-xs text-[#71717A]">🔒 Setelah dikunci, laporan shift tidak dapat diubah.</p>

                <button type="submit"
                        class="w-full h-12 rounded-lg bg-[#DC2626] hover:bg-[#B91C1C] text-white font-bold text-[15px] cursor-pointer">
                    Tutup Shift &amp; Kunci Laporan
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
</script>
@endpush
