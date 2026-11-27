@extends('layouts.app')

@section('title', 'Jadwal & Audit Shift')

@section('content')
<div class="w-full px-6 lg:px-10 py-7 space-y-6">
    {{-- BARIS JUDUL, MALL SWITCHER & TAMBAH JADWAL --}}
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-[28px] font-bold tracking-tight text-[#18181B]">Jadwal &amp; audit shift</h1>
            <p class="text-xs text-[#71717A] mt-0.5">Kelola jadwal shift resmi petugas, tutup paksa shift darurat, dan periksa selisih kas setor.</p>
        </div>
        <div class="flex flex-wrap items-center gap-3">
            <form method="GET" action="{{ route('admin.shift') }}" class="flex items-center gap-2">
                <input type="hidden" name="tab" value="{{ $tab }}">
                <label for="shift-lokasi" class="text-xs font-medium text-[#52525B]">Lokasi Mall:</label>
                <select id="shift-lokasi" name="lokasi" onchange="this.form.submit()"
                        class="h-10 rounded-lg border border-[#D4D4D8] bg-white px-3 text-sm font-semibold text-[#18181B] focus:border-[#1B365D] focus:outline-none">
                    @foreach($locations as $lid => $loc)
                        @if(is_array($loc))
                            <option value="{{ $lid }}" {{ $activeLocId === $lid ? 'selected' : '' }}>
                                {{ $loc['nama_lokasi'] ?? $lid }}
                            </option>
                        @endif
                    @endforeach
                </select>
            </form>

            <button type="button" onclick="document.getElementById('modal-jadwal').classList.toggle('hidden')"
                    class="h-10 px-4 rounded-lg bg-[#1B365D] hover:bg-[#152B4A] text-white text-sm font-semibold transition cursor-pointer">
                + Tambah Jadwal
            </button>
        </div>
    </div>

    {{-- 2 SUB-TAB RESMI D3 --}}
    <div class="flex items-center gap-7 border-b border-[#E4E4E7]">
        <a href="{{ route('admin.shift', ['lokasi' => $activeLocId, 'tab' => 'berjalan']) }}"
           class="pb-3 text-sm whitespace-nowrap border-b-[3px] {{ $tab === 'berjalan' ? 'border-[#1B365D] text-[#1B365D] font-bold' : 'border-transparent text-[#52525B] font-medium hover:text-[#18181B]' }}">
            Shift Berjalan &amp; Jadwal ({{ count($activeShifts) }})
        </a>
        <a href="{{ route('admin.shift', ['lokasi' => $activeLocId, 'tab' => 'riwayat']) }}"
           class="pb-3 text-sm whitespace-nowrap border-b-[3px] {{ $tab === 'riwayat' ? 'border-[#1B365D] text-[#1B365D] font-bold' : 'border-transparent text-[#52525B] font-medium hover:text-[#18181B]' }}">
            Riwayat &amp; Pemeriksaan Selisih ({{ count($historyShifts) }})
        </a>
    </div>

    @if($tab === 'berjalan')
        {{-- TABEL SHIFT BERJALAN --}}
        <div class="rounded-xl bg-white border border-[#E4E4E7] overflow-hidden">
            <div class="px-5 py-4 border-b border-[#E4E4E7] flex items-center justify-between">
                <h2 class="text-base font-bold text-[#18181B]">Petugas Shift Aktif — {{ $locations[$activeLocId]['nama_lokasi'] ?? $activeLocId }}</h2>
                <span class="text-xs text-[#71717A]">Baris merah menandakan pembukaan dengan password darurat</span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-[#FAFAF9] text-xs font-semibold text-[#52525B] border-b border-[#E4E4E7]">
                        <tr>
                            <th class="px-5 py-3">Petugas</th>
                            <th class="px-4 py-3">ID Shift</th>
                            <th class="px-4 py-3">Jam Buka</th>
                            <th class="px-4 py-3">Metode Buka</th>
                            <th class="px-4 py-3">Alasan Darurat</th>
                            <th class="px-5 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#F4F4F5]">
                        @forelse($activeShifts as $s)
                            <tr class="{{ !empty($s['is_emergency']) ? 'bg-[#FEF2F2]' : '' }}">
                                <td class="px-5 py-3.5 font-semibold text-[#18181B]">{{ $s['nama_petugas'] }}</td>
                                <td class="px-4 py-3.5 font-mono text-xs text-[#52525B]">{{ $s['id_shift'] }}</td>
                                <td class="px-4 py-3.5 font-mono text-xs font-semibold">{{ $s['jam_buka_short'] }} WIB</td>
                                <td class="px-4 py-3.5">
                                    @if(!empty($s['is_emergency']))
                                        <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-[#FEE2E2] text-[#B91C1C]">Password Darurat</span>
                                    @else
                                        <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-[#F0FDF4] text-[#15803D]">Tap NFC HP</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5 text-xs text-[#52525B]">{{ $s['alasan_absen_darurat'] ?: '—' }}</td>
                                <td class="px-5 py-3.5 text-right">
                                    <button type="button"
                                            onclick="openForceCloseModal('{{ $s['id_shift'] }}', '{{ addslashes($s['nama_petugas']) }}')"
                                            class="h-8 px-3 rounded-md border border-[#DC2626] bg-white hover:bg-[#FEF2F2] text-[#DC2626] text-xs font-semibold transition cursor-pointer">
                                        Tutup Paksa
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-5 py-8 text-center text-xs text-[#71717A]">Tidak ada shift petugas yang sedang aktif di lokasi ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- TABEL JADWAL SHIFT RESMI --}}
        <div class="rounded-xl bg-white border border-[#E4E4E7] overflow-hidden">
            <div class="px-5 py-4 border-b border-[#E4E4E7]">
                <h2 class="text-base font-bold text-[#18181B]">Jadwal Shift Resmi</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-[#FAFAF9] text-xs font-semibold text-[#52525B] border-b border-[#E4E4E7]">
                        <tr>
                            <th class="px-5 py-3">Tanggal</th>
                            <th class="px-4 py-3">Nama Shift</th>
                            <th class="px-4 py-3">Jam Kerja</th>
                            <th class="px-4 py-3">Petugas Terjadwal</th>
                            <th class="px-5 py-3 text-center">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#F4F4F5]">
                        @forelse($schedules as $jid => $j)
                            @if(is_array($j))
                                <tr>
                                    <td class="px-5 py-3 font-mono text-xs text-[#52525B]">{{ $j['tanggal_tugas'] ?? '-' }}</td>
                                    <td class="px-4 py-3 font-semibold text-[#18181B]">{{ $j['nama_shift'] ?? '-' }}</td>
                                    <td class="px-4 py-3 font-mono text-xs">{{ $j['jam_mulai'] ?? '-' }} – {{ $j['jam_selesai'] ?? '-' }}</td>
                                    <td class="px-4 py-3 font-medium text-[#18181B]">{{ $users[$j['id_petugas'] ?? '']['nama_lengkap'] ?? ($j['id_petugas'] ?? '-') }}</td>
                                    <td class="px-5 py-3 text-center">
                                        <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-[#EEF2F6] text-[#1B365D]">Terjadwal</span>
                                    </td>
                                </tr>
                            @endif
                        @empty
                            <tr><td colspan="5" class="px-5 py-6 text-center text-xs text-[#71717A]">Belum ada jadwal shift terdaftar.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @else
        {{-- SUB-TAB RIWAYAT & PEMERIKSAAN SELISIH KAS --}}
        <div class="rounded-xl bg-white border border-[#E4E4E7] overflow-hidden">
            <div class="px-5 py-4 border-b border-[#E4E4E7] flex items-center justify-between">
                <h2 class="text-base font-bold text-[#18181B]">Riwayat Tutup Shift &amp; Pemeriksaan Selisih Kas</h2>
                <span class="text-xs text-[#71717A]">Hasil Blind Cash Closing &amp; Tutup Paksa</span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-[#FAFAF9] text-xs font-semibold text-[#52525B] border-b border-[#E4E4E7]">
                        <tr>
                            <th class="px-5 py-3">Petugas &amp; Shift</th>
                            <th class="px-4 py-3">Metode Buka / Tutup</th>
                            <th class="px-4 py-3 text-right">Kas Tunai Sistem</th>
                            <th class="px-4 py-3 text-right">Uang Fisik Setor</th>
                            <th class="px-4 py-3 text-right">Selisih Kas</th>
                            <th class="px-5 py-3">Berita Acara</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#F4F4F5]">
                        @forelse($historyShifts as $s)
                            @php $selisih = (int)($s['selisih_kas'] ?? 0); @endphp
                            <tr class="{{ !empty($s['is_flagged']) ? 'bg-[#FEF2F2]' : '' }}">
                                <td class="px-5 py-3.5">
                                    <div class="font-semibold text-[#18181B]">{{ $s['nama_petugas'] }}</div>
                                    <div class="font-mono text-[11px] text-[#71717A]">{{ $s['id_shift'] }}</div>
                                </td>
                                <td class="px-4 py-3.5 text-xs text-[#52525B]">
                                    <div>Buka: <span class="font-semibold">{{ $s['metode_absen_buka'] ?? '-' }}</span></div>
                                    <div>Tutup: <span class="font-semibold">{{ $s['metode_absen_tutup'] ?? '-' }}</span></div>
                                </td>
                                <td class="px-4 py-3.5 text-right font-mono text-xs font-semibold">
                                    Rp {{ number_format((int)($s['total_tunai_sistem'] ?? 0), 0, ',', '.') }}
                                </td>
                                <td class="px-4 py-3.5 text-right font-mono text-xs font-semibold">
                                    Rp {{ number_format((int)($s['uang_fisik_setor'] ?? 0), 0, ',', '.') }}
                                </td>
                                <td class="px-4 py-3.5 text-right font-mono text-xs font-bold {{ $selisih !== 0 ? 'text-[#DC2626]' : 'text-[#15803D]' }}">
                                    @if($selisih === 0)
                                        Rp 0 (Klop)
                                    @else
                                        {{ $selisih > 0 ? '+' : '-' }}Rp {{ number_format(abs($selisih), 0, ',', '.') }}
                                    @endif
                                </td>
                                <td class="px-5 py-3.5 text-xs text-[#52525B]">
                                    {{ trim(($s['alasan_absen_darurat'] ?? '') . ' ' . ($s['catatan_berita_acara'] ?? '')) ?: '—' }}
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-5 py-8 text-center text-xs text-[#71717A]">Belum ada riwayat shift yang ditutup.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</div>

{{-- MODAL TAMBAH JADWAL SHIFT --}}
<div id="modal-jadwal" class="hidden fixed inset-0 z-50 bg-black/40 flex items-center justify-center p-4">
    <div class="w-full max-w-md rounded-xl bg-white border border-[#E4E4E7] p-6 space-y-4 shadow-xl">
        <div class="flex items-center justify-between">
            <h3 class="text-lg font-bold text-[#18181B]">Tambah Jadwal Shift Petugas</h3>
            <button type="button" onclick="document.getElementById('modal-jadwal').classList.add('hidden')" class="text-[#71717A] hover:text-[#18181B] text-lg cursor-pointer">✕</button>
        </div>
        <form method="POST" action="{{ route('admin.shift.jadwal') }}" class="space-y-3">
            @csrf
            <input type="hidden" name="id_lokasi" value="{{ $activeLocId }}">
            <div>
                <label class="block text-xs font-semibold text-[#52525B] mb-1">Petugas ({{ $locations[$activeLocId]['nama_lokasi'] ?? $activeLocId }})</label>
                <select name="id_petugas" required class="w-full h-10 rounded-lg border border-[#D4D4D8] px-3 text-sm bg-white">
                    @forelse($petugasList as $pid => $p)
                        <option value="{{ $p['id_user'] ?? $pid }}">{{ $p['nama_lengkap'] ?? $pid }}</option>
                    @empty
                        <option value="">Tidak ada petugas aktif di mall ini</option>
                    @endforelse
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-[#52525B] mb-1">Tanggal Tugas</label>
                <input type="date" name="tanggal_tugas" required value="{{ $today }}" class="w-full h-10 rounded-lg border border-[#D4D4D8] px-3 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-[#52525B] mb-1">Sesi Shift</label>
                <select name="nama_shift" required onchange="syncShiftHours(this.value)" class="w-full h-10 rounded-lg border border-[#D4D4D8] px-3 text-sm bg-white">
                    <option value="Shift 1 Pagi">Shift 1 Pagi (07:00 – 15:00)</option>
                    <option value="Shift 2 Siang">Shift 2 Siang (15:00 – 23:00)</option>
                </select>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-[#52525B] mb-1">Jam Mulai</label>
                    <input type="time" name="jam_mulai" id="adm_jam_mulai" required value="07:00" class="w-full h-10 rounded-lg border border-[#D4D4D8] px-3 font-mono text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-[#52525B] mb-1">Jam Selesai</label>
                    <input type="time" name="jam_selesai" id="adm_jam_selesai" required value="15:00" class="w-full h-10 rounded-lg border border-[#D4D4D8] px-3 font-mono text-sm">
                </div>
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="document.getElementById('modal-jadwal').classList.add('hidden')" class="h-10 px-4 rounded-lg border border-[#D4D4D8] text-xs font-semibold text-[#52525B] cursor-pointer">Batal</button>
                <button type="submit" class="h-10 px-5 rounded-lg bg-[#1B365D] hover:bg-[#152B4A] text-white text-xs font-semibold cursor-pointer">Simpan Jadwal</button>
            </div>
        </form>
    </div>
</div>

{{-- MODAL TUTUP PAKSA SHIFT (UJI-17) --}}
<div id="modal-force-close" class="hidden fixed inset-0 z-50 bg-black/40 flex items-center justify-center p-4">
    <div class="w-full max-w-md rounded-xl bg-white border border-[#E4E4E7] p-6 space-y-4 shadow-xl">
        <div class="flex items-center justify-between">
            <h3 class="text-lg font-bold text-[#DC2626]">Tutup Paksa Shift Darurat</h3>
            <button type="button" onclick="document.getElementById('modal-force-close').classList.add('hidden')" class="text-[#71717A] hover:text-[#18181B] text-lg cursor-pointer">✕</button>
        </div>
        <p class="text-xs text-[#52525B]">Menutup shift milik <strong id="fc_petugas_name" class="text-[#18181B]">-</strong> secara paksa dan mencatatnya ke Log Aktivitas.</p>
        <form method="POST" action="{{ route('admin.shift.force_close') }}" class="space-y-3">
            @csrf
            <input type="hidden" name="id_lokasi" value="{{ $activeLocId }}">
            <input type="hidden" name="id_shift" id="fc_shift_id">
            <div>
                <label class="block text-xs font-semibold text-[#52525B] mb-1">Uang Fisik di Laci (Rp — Opsional)</label>
                <input type="number" name="uang_fisik_setor" min="0" placeholder="Kosongkan jika disamakan sistem sementara"
                       class="w-full h-10 rounded-lg border border-[#D4D4D8] px-3 font-mono text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-[#52525B] mb-1">Berita Acara / Alasan Tutup Paksa (Wajib)</label>
                <textarea name="alasan" required minlength="5" rows="3" placeholder="Contoh: Petugas pulang mendadak karena sakit, laci kas telah dihitung pengawas."
                          class="w-full rounded-lg border border-[#D4D4D8] p-3 text-sm"></textarea>
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="document.getElementById('modal-force-close').classList.add('hidden')" class="h-10 px-4 rounded-lg border border-[#D4D4D8] text-xs font-semibold text-[#52525B] cursor-pointer">Batal</button>
                <button type="submit" class="h-10 px-5 rounded-lg bg-[#DC2626] hover:bg-[#B91C1C] text-white text-xs font-semibold cursor-pointer">Konfirmasi Tutup Paksa</button>
            </div>
        </form>
    </div>
</div>

<script>
function syncShiftHours(val) {
    if (val === 'Shift 2 Siang') {
        document.getElementById('adm_jam_mulai').value = '15:00';
        document.getElementById('adm_jam_selesai').value = '23:00';
    } else {
        document.getElementById('adm_jam_mulai').value = '07:00';
        document.getElementById('adm_jam_selesai').value = '15:00';
    }
}
function openForceCloseModal(shiftId, petugasName) {
    document.getElementById('fc_shift_id').value = shiftId;
    document.getElementById('fc_petugas_name').textContent = petugasName;
    document.getElementById('modal-force-close').classList.remove('hidden');
}
</script>
@endsection
