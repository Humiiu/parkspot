@extends('layouts.app')

@section('title', 'Jadwal & Tutup Paksa Shift')

@section('content')
<div class="w-full px-6 lg:px-10 py-7 space-y-6">
    {{-- BARIS JUDUL, FILTER MALL & TAMBAH JADWAL --}}
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-[28px] font-bold tracking-tight text-[#18181B]">Jadwal &amp; tutup shift</h1>
            <p class="text-xs text-[#71717A] mt-0.5">Pantau shift aktif lintas mall, atur jadwal tugas petugas, atau lakukan tutup paksa shift darurat.</p>
        </div>

        <div class="flex flex-wrap items-center gap-3">
            <form method="GET" action="{{ route('owner.shift') }}" class="flex items-center gap-2">
                <select name="lokasi" onchange="this.form.submit()" class="h-10 rounded-lg border border-[#D4D4D8] bg-white px-3 text-xs font-semibold text-[#18181B]">
                    <option value="ALL" {{ $filterLokasi === 'ALL' ? 'selected' : '' }}>Semua Mall</option>
                    @foreach($locations as $lid => $loc)
                        @if(is_array($loc))
                            <option value="{{ $lid }}" {{ $filterLokasi === $lid ? 'selected' : '' }}>{{ $loc['nama_lokasi'] ?? $lid }}</option>
                        @endif
                    @endforeach
                </select>
            </form>

            <button type="button" onclick="document.getElementById('modal-owner-jadwal').classList.toggle('hidden')"
                    class="h-10 px-4 rounded-lg bg-[#1B365D] hover:bg-[#152B4A] text-white text-sm font-semibold transition cursor-pointer">
                + Tambah Jadwal
            </button>
        </div>
    </div>

    {{-- LAYOUT 2 KOLOM: DAFTAR SHIFT BERJALAN & JADWAL (KIRI) + FORM TUTUP PAKSA (KANAN) --}}
    <div class="grid grid-cols-1 xl:grid-cols-12 gap-6 items-start">
        <div class="xl:col-span-7 space-y-6">
            {{-- SHIFT BERJALAN LINTAS MALL --}}
            <div class="rounded-xl bg-white border border-[#E4E4E7] overflow-hidden">
                <div class="px-5 py-4 border-b border-[#E4E4E7] flex items-center justify-between">
                    <h2 class="text-base font-bold text-[#18181B]">Shift Berjalan Lintas Mall ({{ count($activeShifts) }})</h2>
                    <span class="text-xs text-[#71717A]">Klik shift untuk memilih target tutup paksa</span>
                </div>
                <div class="divide-y divide-[#F4F4F5]">
                    @forelse($activeShifts as $s)
                        @php $isSelected = $selectedShift && ($selectedShift['id_shift'] === $s['id_shift']); @endphp
                        <a href="{{ route('owner.shift', ['lokasi' => $filterLokasi, 'pilih' => $s['id_shift']]) }}"
                           class="block px-5 py-4 transition {{ $isSelected ? 'bg-[#EEF2F6] border-l-4 border-l-[#1B365D]' : (!empty($s['is_emergency']) ? 'bg-[#FEF2F2]/70 hover:bg-[#FEF2F2]' : 'hover:bg-[#FAFAF9]') }}">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div>
                                    <div class="font-semibold text-[#18181B]">{{ $s['nama_petugas'] }}</div>
                                    <div class="text-xs text-[#52525B]">{{ $s['nama_lokasi'] }} · <span class="font-mono">{{ $s['id_shift'] }}</span></div>
                                </div>
                                <div class="text-right">
                                    <div class="font-mono text-xs font-semibold text-[#18181B]">Buka {{ $s['jam_buka_short'] }} WIB</div>
                                    @if(!empty($s['is_emergency']))
                                        <span class="inline-block mt-1 px-2 py-0.5 rounded-full text-[10px] font-semibold bg-[#FEE2E2] text-[#B91C1C]">Password Darurat</span>
                                    @else
                                        <span class="inline-block mt-1 px-2 py-0.5 rounded-full text-[10px] font-semibold bg-[#F0FDF4] text-[#15803D]">Tap NFC HP</span>
                                    @endif
                                </div>
                            </div>
                        </a>
                    @empty
                        <div class="px-5 py-8 text-center text-xs text-[#71717A]">Tidak ada shift petugas yang sedang aktif.</div>
                    @endforelse
                </div>
            </div>

            {{-- JADWAL SHIFT RESMI --}}
            <div class="rounded-xl bg-white border border-[#E4E4E7] overflow-hidden">
                <div class="px-5 py-4 border-b border-[#E4E4E7]">
                    <h2 class="text-base font-bold text-[#18181B]">Jadwal Shift Resmi</h2>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-[#FAFAF9] text-xs font-semibold text-[#52525B] border-b border-[#E4E4E7]">
                            <tr>
                                <th class="px-5 py-3">Tanggal &amp; Mall</th>
                                <th class="px-4 py-3">Sesi Shift</th>
                                <th class="px-4 py-3">Petugas</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#F4F4F5]">
                            @forelse($schedules as $j)
                                <tr>
                                    <td class="px-5 py-3">
                                        <div class="font-mono text-xs font-semibold text-[#18181B]">{{ $j['tanggal_tugas'] ?? '-' }}</div>
                                        <div class="text-[11px] text-[#71717A]">{{ $j['nama_lokasi'] }}</div>
                                    </td>
                                    <td class="px-4 py-3 text-xs">
                                        <div class="font-semibold text-[#18181B]">{{ $j['nama_shift'] ?? '-' }}</div>
                                        <div class="font-mono text-[#71717A]">{{ $j['jam_mulai'] ?? '-' }}–{{ $j['jam_selesai'] ?? '-' }}</div>
                                    </td>
                                    <td class="px-4 py-3 text-xs font-semibold text-[#18181B]">{{ $j['nama_petugas'] }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="px-5 py-6 text-center text-xs text-[#71717A]">Belum ada jadwal shift terdaftar.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- KOLOM KANAN: FORM TUTUP PAKSA SHIFT DARURAT (UJI-17) --}}
        <div class="xl:col-span-5 rounded-xl bg-white border border-[#E4E4E7] p-6 space-y-5 sticky top-20">
            <div>
                <h2 class="text-lg font-bold text-[#18181B]">Tutup Paksa Shift Darurat</h2>
                <p class="text-xs text-[#71717A] mt-0.5">Gunakan fitur ini jika petugas berhalangan menutup shift sendiri. Sistem akan menghitung ulang kas tunai dan mencatat berita acara.</p>
            </div>

            @if($selectedShift)
                <div class="rounded-lg bg-[#FEF2F2] border border-[#FECACA] p-4 space-y-1">
                    <div class="text-[11px] font-semibold uppercase tracking-wide text-[#991B1B]">Shift Terpilih</div>
                    <div class="text-base font-bold text-[#18181B]">{{ $selectedShift['nama_petugas'] }}</div>
                    <div class="text-xs text-[#52525B]">
                        {{ $selectedShift['nama_lokasi'] }} · <span class="font-mono">{{ $selectedShift['id_shift'] }}</span> · Buka {{ $selectedShift['jam_buka_short'] }} WIB
                    </div>
                </div>

                <form method="POST" action="{{ route('owner.shift.force_close') }}" class="space-y-4"
                      onsubmit="return confirm('Yakin ingin menutup paksa shift milik {{ addslashes($selectedShift['nama_petugas']) }}?')">
                    @csrf
                    <input type="hidden" name="id_lokasi" value="{{ $selectedShift['id_lokasi'] }}">
                    <input type="hidden" name="id_shift" value="{{ $selectedShift['id_shift'] }}">

                    <div>
                        <label class="block text-xs font-semibold text-[#18181B] mb-1.5">Uang Fisik di Laci (Rp)</label>
                        <input type="number" name="uang_fisik_setor" required min="0" placeholder="Masukkan hasil hitung uang fisik di laci"
                               class="w-full h-11 rounded-lg border border-[#D4D4D8] px-3.5 font-mono text-base font-bold focus:border-[#DC2626] focus:outline-none">
                        <p class="text-[11px] text-[#71717A] mt-1">Sistem akan membandingkan nominal ini dengan total kas tunai transaksi keluar shift tersebut.</p>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-[#18181B] mb-1.5">Berita Acara / Alasan Tutup Paksa (Wajib)</label>
                        <textarea name="alasan" required minlength="5" rows="3"
                                  placeholder="Contoh: Petugas mengalami keadaan darurat dan tidak sempat tap NFC tutup shift. Kas sudah dihitung bersama supervisor."
                                  class="w-full rounded-lg border border-[#D4D4D8] p-3 text-sm focus:border-[#DC2626] focus:outline-none"></textarea>
                    </div>

                    <button type="submit"
                            class="w-full h-11 rounded-lg bg-[#DC2626] hover:bg-[#B91C1C] text-white text-sm font-semibold transition cursor-pointer">
                        Konfirmasi Tutup Paksa Shift
                    </button>
                </form>
            @else
                <div class="rounded-lg bg-[#FAFAF9] border border-[#E4E4E7] p-6 text-center text-xs text-[#71717A]">
                    Tidak ada shift aktif yang dapat ditutup paksa saat ini.
                </div>
            @endif
        </div>
    </div>
</div>

{{-- MODAL TAMBAH JADWAL OWNER --}}
<div id="modal-owner-jadwal" class="hidden fixed inset-0 z-50 bg-black/40 flex items-center justify-center p-4">
    <div class="w-full max-w-md rounded-xl bg-white border border-[#E4E4E7] p-6 space-y-4 shadow-xl">
        <div class="flex items-center justify-between">
            <h3 class="text-lg font-bold text-[#18181B]">Tambah Jadwal Shift Petugas</h3>
            <button type="button" onclick="document.getElementById('modal-owner-jadwal').classList.add('hidden')" class="text-[#71717A] hover:text-[#18181B] text-lg cursor-pointer">✕</button>
        </div>
        <form method="POST" action="{{ route('owner.shift.jadwal') }}" class="space-y-3">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-[#52525B] mb-1">Lokasi Mall</label>
                <select name="id_lokasi" required class="w-full h-10 rounded-lg border border-[#D4D4D8] px-3 text-sm bg-white">
                    @foreach($locations as $lid => $loc)
                        @if(is_array($loc))
                            <option value="{{ $lid }}">{{ $loc['nama_lokasi'] ?? $lid }}</option>
                        @endif
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-[#52525B] mb-1">Petugas POS</label>
                <select name="id_petugas" required class="w-full h-10 rounded-lg border border-[#D4D4D8] px-3 text-sm bg-white">
                    @foreach($allPetugas as $pid => $p)
                        <option value="{{ $p['id_user'] ?? $pid }}">
                            {{ $p['nama_lengkap'] ?? $pid }} ({{ $locations[$p['assigned_id_lokasi'] ?? '']['nama_lokasi'] ?? ($p['assigned_id_lokasi'] ?? '-') }})
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-[#52525B] mb-1">Tanggal Tugas</label>
                <input type="date" name="tanggal_tugas" required value="{{ $today }}" class="w-full h-10 rounded-lg border border-[#D4D4D8] px-3 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-[#52525B] mb-1">Sesi Shift</label>
                <select name="nama_shift" required onchange="syncOwnerShiftHours(this.value)" class="w-full h-10 rounded-lg border border-[#D4D4D8] px-3 text-sm bg-white">
                    <option value="Shift 1 Pagi">Shift 1 Pagi (07:00 – 15:00)</option>
                    <option value="Shift 2 Siang">Shift 2 Siang (15:00 – 23:00)</option>
                </select>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-[#52525B] mb-1">Jam Mulai</label>
                    <input type="time" name="jam_mulai" id="own_jam_mulai" required value="07:00" class="w-full h-10 rounded-lg border border-[#D4D4D8] px-3 font-mono text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-[#52525B] mb-1">Jam Selesai</label>
                    <input type="time" name="jam_selesai" id="own_jam_selesai" required value="15:00" class="w-full h-10 rounded-lg border border-[#D4D4D8] px-3 font-mono text-sm">
                </div>
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="document.getElementById('modal-owner-jadwal').classList.add('hidden')" class="h-10 px-4 rounded-lg border border-[#D4D4D8] text-xs font-semibold text-[#52525B] cursor-pointer">Batal</button>
                <button type="submit" class="h-10 px-5 rounded-lg bg-[#1B365D] hover:bg-[#152B4A] text-white text-xs font-semibold cursor-pointer">Simpan Jadwal</button>
            </div>
        </form>
    </div>
</div>

<script>
function syncOwnerShiftHours(val) {
    if (val === 'Shift 2 Siang') {
        document.getElementById('own_jam_mulai').value = '15:00';
        document.getElementById('own_jam_selesai').value = '23:00';
    } else {
        document.getElementById('own_jam_mulai').value = '07:00';
        document.getElementById('own_jam_selesai').value = '15:00';
    }
}
</script>
@endsection
