@extends('layouts.app')

@section('title', 'Master Data & Tarif')

@section('content')
<div class="w-full px-6 lg:px-10 py-7 space-y-6">
    {{-- BARIS JUDUL, MALL SWITCHER & TAMBAH LOKASI --}}
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-[28px] font-bold tracking-tight text-[#18181B]">Master data &amp; tarif</h1>
            <p class="text-xs text-[#71717A] mt-0.5">Kelola lokasi mall, tarif dasar &amp; denda overstay, area/zona 2×6, akun pengguna, dan reset pelat.</p>
        </div>
        <div class="flex flex-wrap items-center gap-3">
            <form method="GET" action="{{ route('admin.master') }}" class="flex items-center gap-2">
                <input type="hidden" name="tab" value="{{ $tab }}">
                <label for="master-lokasi" class="text-xs font-medium text-[#52525B]">Mall Aktif:</label>
                <select id="master-lokasi" name="lokasi" onchange="this.form.submit()"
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
            <button type="button" onclick="document.getElementById('modal-lokasi').classList.toggle('hidden')"
                    class="h-10 px-4 rounded-lg bg-[#1B365D] hover:bg-[#152B4A] text-white text-sm font-semibold transition cursor-pointer">
                + Tambah Lokasi
            </button>
        </div>
    </div>

    {{-- 3 SUB-TAB RESMI D2 --}}
    <div class="flex items-center gap-7 border-b border-[#E4E4E7] overflow-x-auto">
        <a href="{{ route('admin.master', ['lokasi' => $activeLocId, 'tab' => 'lokasi-tarif']) }}"
           class="pb-3 text-sm whitespace-nowrap border-b-[3px] {{ $tab === 'lokasi-tarif' ? 'border-[#1B365D] text-[#1B365D] font-bold' : 'border-transparent text-[#52525B] font-medium hover:text-[#18181B]' }}">
            Lokasi, Tarif &amp; Reset Pelat
        </a>
        <a href="{{ route('admin.master', ['lokasi' => $activeLocId, 'tab' => 'area-slot']) }}"
           class="pb-3 text-sm whitespace-nowrap border-b-[3px] {{ $tab === 'area-slot' ? 'border-[#1B365D] text-[#1B365D] font-bold' : 'border-transparent text-[#52525B] font-medium hover:text-[#18181B]' }}">
            Area, Zona &amp; Slot (2×6)
        </a>
        <a href="{{ route('admin.master', ['lokasi' => $activeLocId, 'tab' => 'user-nfc']) }}"
           class="pb-3 text-sm whitespace-nowrap border-b-[3px] {{ $tab === 'user-nfc' ? 'border-[#1B365D] text-[#1B365D] font-bold' : 'border-transparent text-[#52525B] font-medium hover:text-[#18181B]' }}">
            Pengguna &amp; Kartu NFC
        </a>
    </div>

    {{-- ================= SUB-TAB 1: LOKASI, TARIF & RESET PELAT ================= --}}
    @if($tab === 'lokasi-tarif')
        <div class="grid grid-cols-1 xl:grid-cols-12 gap-6">
            {{-- DAFTAR LOKASI MALL + SOFT DELETE --}}
            <div class="xl:col-span-7 rounded-xl bg-white border border-[#E4E4E7] overflow-hidden">
                <div class="px-5 py-4 border-b border-[#E4E4E7] flex items-center justify-between">
                    <h2 class="text-base font-bold text-[#18181B]">Daftar Lokasi Mall</h2>
                    <span class="text-xs text-[#71717A]">Nonaktifkan menggunakan Soft Delete</span>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-[#FAFAF9] text-xs font-semibold text-[#52525B] border-b border-[#E4E4E7]">
                            <tr>
                                <th class="px-5 py-3">Kode &amp; Nama Mall</th>
                                <th class="px-4 py-3 text-center">Kapasitas</th>
                                <th class="px-4 py-3 text-center">Buffer</th>
                                <th class="px-4 py-3 text-center">Status</th>
                                <th class="px-5 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#F4F4F5]">
                            @foreach($locations as $lid => $loc)
                                @if(is_array($loc))
                                    @php
                                        $aktif = !empty($loc['status_aktif']);
                                        $stat = $locationStats[$lid] ?? ['zona' => 0, 'slot' => 0];
                                    @endphp
                                    <tr class="{{ $activeLocId === $lid ? 'bg-[#EEF2F6]/40' : '' }}">
                                        <td class="px-5 py-3.5">
                                            <div class="font-semibold text-[#18181B]">{{ $loc['nama_lokasi'] ?? $lid }}</div>
                                            <div class="text-xs text-[#71717A]">
                                                <span class="font-mono">{{ $lid }}</span> · {{ $loc['alamat'] ?? '-' }}
                                            </div>
                                        </td>
                                        <td class="px-4 py-3.5 text-center font-mono text-xs text-[#52525B]">
                                            {{ $stat['zona'] }} zona · {{ $stat['slot'] }} slot
                                        </td>
                                        <td class="px-4 py-3.5 text-center font-mono text-xs font-semibold text-[#18181B]">
                                            {{ $loc['buffer_booking_menit'] ?? 30 }} mnt
                                        </td>
                                        <td class="px-4 py-3.5 text-center">
                                            @if($aktif)
                                                <span class="inline-flex px-2 py-0.5 rounded-full text-[11px] font-semibold bg-[#F0FDF4] text-[#15803D]">Aktif</span>
                                            @else
                                                <span class="inline-flex px-2 py-0.5 rounded-full text-[11px] font-semibold bg-[#F4F4F5] text-[#71717A]">Nonaktif</span>
                                            @endif
                                        </td>
                                        <td class="px-5 py-3.5 text-right">
                                            <form method="POST" action="{{ route('admin.master.lokasi.toggle', $lid) }}" class="inline">
                                                @csrf
                                                <input type="hidden" name="status_aktif" value="{{ $aktif ? 0 : 1 }}">
                                                <button type="submit"
                                                        class="text-xs font-semibold px-2.5 py-1.5 rounded-md border transition cursor-pointer {{ $aktif ? 'border-[#FECACA] text-[#B91C1C] hover:bg-[#FEF2F2]' : 'border-[#BBF7D0] text-[#15803D] hover:bg-[#F0FDF4]' }}">
                                                    {{ $aktif ? 'Nonaktifkan' : 'Aktifkan' }}
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                @endif
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- RESET KEPEMILIKAN PELAT ANTI-TROLL (UJI-13) --}}
            <div class="xl:col-span-5 rounded-xl bg-white border border-[#E4E4E7] p-5 space-y-4">
                <div>
                    <h2 class="text-base font-bold text-[#18181B]">Reset Kepemilikan Pelat (Anti-Salah Klaim)</h2>
                    <p class="text-xs text-[#71717A] mt-0.5">Lepas pemilik utama &amp; putuskan tautan keluarga apabila ada member yang salah klaim pelat nomor.</p>
                </div>

                <form method="GET" action="{{ route('admin.master') }}" class="flex gap-2">
                    <input type="hidden" name="lokasi" value="{{ $activeLocId }}">
                    <input type="hidden" name="tab" value="lokasi-tarif">
                    <input type="text" name="cari_plat" value="{{ $searchPlate }}" placeholder="Cari pelat, misal: B 1234 ABC"
                           class="flex-1 h-10 rounded-lg border border-[#D4D4D8] px-3 font-mono text-sm uppercase focus:border-[#1B365D] focus:outline-none">
                    <button type="submit"
                            class="h-10 px-4 rounded-lg bg-[#1B365D] hover:bg-[#152B4A] text-white text-sm font-semibold transition cursor-pointer">
                        Cari
                    </button>
                </form>

                @if($searchPlate !== '')
                    @if($foundPlate)
                        <div class="rounded-lg border border-[#E4E4E7] bg-[#FAFAF9] p-4 space-y-3">
                            <div class="flex items-start justify-between gap-3">
                                <div>
                                    <div class="font-mono text-lg font-bold text-[#18181B]">{{ $foundPlate['plat_formatted'] }}</div>
                                    <div class="text-xs text-[#52525B] capitalize">{{ $foundPlate['jenis_kendaraan'] ?? 'mobil' }} · Pemilik Utama: <strong>{{ $foundPlate['owner_nama'] }}</strong></div>
                                </div>
                                <span class="px-2 py-0.5 rounded text-[11px] font-mono font-semibold bg-[#EEF2F6] text-[#1B365D]">
                                    {{ $foundPlate['linked_count'] }} akun tertaut
                                </span>
                            </div>

                            @if(!empty($foundPlate['linked_users']))
                                <div class="flex flex-wrap gap-1.5">
                                    @foreach($foundPlate['linked_users'] as $lu)
                                        <span class="px-2 py-0.5 rounded bg-white border border-[#E4E4E7] text-[11px] text-[#52525B]">
                                            {{ $lu['nama'] }} ({{ $lu['peran'] }})
                                        </span>
                                    @endforeach
                                </div>
                            @endif

                            <form method="POST" action="{{ route('admin.master.reset_plat') }}"
                                  onsubmit="return confirm('Reset kepemilikan pelat {{ $foundPlate['plat_formatted'] }}? Semua tautan akun member pada pelat ini akan dilepas.')">
                                @csrf
                                <input type="hidden" name="plat_nomor" value="{{ $foundPlate['plat_nomor_clean'] }}">
                                <input type="hidden" name="id_lokasi" value="{{ $activeLocId }}">
                                <button type="submit"
                                        class="w-full h-10 rounded-lg bg-[#DC2626] hover:bg-[#B91C1C] text-white text-xs font-semibold transition cursor-pointer">
                                    Reset Kepemilikan &amp; Lepas Semua Akun
                                </button>
                            </form>
                        </div>
                    @else
                        <div class="rounded-lg border border-[#E4E4E7] bg-[#FAFAF9] p-4 text-xs text-[#71717A]">
                            Pelat <strong class="font-mono text-[#18181B]">{{ strtoupper($searchPlate) }}</strong> belum terdaftar di database kendaraan.
                        </div>
                    @endif
                @endif
            </div>

            {{-- TARIF PARKIR & DENDA OVERSTAY (KOLOM OVERSTAY ORANYE #C2410C) --}}
            <div class="xl:col-span-12 rounded-xl bg-white border border-[#E4E4E7] overflow-hidden">
                <div class="px-5 py-4 border-b border-[#E4E4E7] flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 class="text-base font-bold text-[#18181B]">Tarif Parkir — {{ $locations[$activeLocId]['nama_lokasi'] ?? $activeLocId }}</h2>
                        <p class="text-xs text-[#71717A]">Tarif tidak dapat dinonaktifkan selama masih ada kendaraan jenis tersebut yang parkir aktif.</p>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-[#FAFAF9] text-xs font-semibold text-[#52525B] border-b border-[#E4E4E7]">
                            <tr>
                                <th class="px-5 py-3">Jenis Kendaraan</th>
                                <th class="px-4 py-3">Tarif Dasar / Jam (Rp)</th>
                                <th class="px-4 py-3">Biaya Booking Awal (Rp)</th>
                                <th class="px-4 py-3 text-[#C2410C]">Denda Overstay / Jam (Rp)</th>
                                <th class="px-4 py-3 text-center">Status</th>
                                <th class="px-5 py-3 text-right">Simpan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#F4F4F5]">
                            @foreach(['mobil', 'motor'] as $jenis)
                                @php
                                    $matchedId = null;
                                    $tData = ['tarif_per_jam' => $jenis === 'mobil' ? 5000 : 3000, 'tarif_booking_awal' => $jenis === 'mobil' ? 5000 : 3000, 'tarif_overstay_per_jam' => $jenis === 'mobil' ? 10000 : 5000, 'status_aktif' => true];
                                    foreach ($tariffs as $tid => $t) {
                                        if (is_array($t) && strtolower($t['jenis_kendaraan'] ?? '') === $jenis) {
                                            $matchedId = $t['id_tarif'] ?? $tid;
                                            $tData = $t;
                                            break;
                                        }
                                    }
                                @endphp
                                <tr>
                                    <form method="POST" action="{{ route('admin.master.tarif') }}">
                                        @csrf
                                        <input type="hidden" name="id_lokasi" value="{{ $activeLocId }}">
                                        <input type="hidden" name="id_tarif" value="{{ $matchedId }}">
                                        <input type="hidden" name="jenis_kendaraan" value="{{ $jenis }}">
                                        <td class="px-5 py-3.5 font-semibold text-[#18181B] capitalize">{{ $jenis }}</td>
                                        <td class="px-4 py-3.5">
                                            <input type="number" name="tarif_per_jam" min="0" step="500" value="{{ (int)($tData['tarif_per_jam'] ?? 0) }}"
                                                   class="w-36 h-9 rounded-md border border-[#D4D4D8] px-2.5 font-mono text-sm font-semibold focus:border-[#1B365D] focus:outline-none">
                                        </td>
                                        <td class="px-4 py-3.5">
                                            <input type="number" name="tarif_booking_awal" min="0" step="500" value="{{ (int)($tData['tarif_booking_awal'] ?? 0) }}"
                                                   class="w-36 h-9 rounded-md border border-[#D4D4D8] px-2.5 font-mono text-sm font-semibold focus:border-[#1B365D] focus:outline-none">
                                        </td>
                                        <td class="px-4 py-3.5">
                                            <input type="number" name="tarif_overstay_per_jam" min="0" step="500" value="{{ (int)($tData['tarif_overstay_per_jam'] ?? 0) }}"
                                                   class="w-36 h-9 rounded-md border border-[#FED7AA] bg-[#FFF7ED] px-2.5 font-mono text-sm font-bold text-[#C2410C] focus:border-[#EA580C] focus:outline-none">
                                        </td>
                                        <td class="px-4 py-3.5 text-center">
                                            <select name="status_aktif" class="h-9 rounded-md border border-[#D4D4D8] px-2 text-xs font-semibold">
                                                <option value="1" {{ !empty($tData['status_aktif']) ? 'selected' : '' }}>Aktif</option>
                                                <option value="0" {{ empty($tData['status_aktif']) ? 'selected' : '' }}>Nonaktif</option>
                                            </select>
                                        </td>
                                        <td class="px-5 py-3.5 text-right">
                                            <button type="submit"
                                                    class="h-9 px-3.5 rounded-md bg-[#1B365D] hover:bg-[#152B4A] text-white text-xs font-semibold transition cursor-pointer">
                                                Simpan Tarif
                                            </button>
                                        </td>
                                    </form>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

    {{-- ================= SUB-TAB 2: AREA, ZONA & SLOT (2x6) ================= --}}
    @elseif($tab === 'area-slot')
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <div class="lg:col-span-7 space-y-5">
                <div class="rounded-xl bg-white border border-[#E4E4E7] overflow-hidden">
                    <div class="px-5 py-4 border-b border-[#E4E4E7]">
                        <h2 class="text-base font-bold text-[#18181B]">Daftar Zona &amp; Kapasitas Slot — {{ $locations[$activeLocId]['nama_lokasi'] ?? $activeLocId }}</h2>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm text-left">
                            <thead class="bg-[#FAFAF9] text-xs font-semibold text-[#52525B] border-b border-[#E4E4E7]">
                                <tr>
                                    <th class="px-5 py-3">Zona</th>
                                    <th class="px-4 py-3">Area / Lantai</th>
                                    <th class="px-4 py-3 text-center">Prioritas Lobi</th>
                                    <th class="px-4 py-3 text-center">Jumlah Slot</th>
                                    <th class="px-5 py-3 text-right">Lihat Denah</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[#F4F4F5]">
                                @forelse($zones as $zid => $z)
                                    @if(is_array($z))
                                        @php
                                            $zSlotCount = collect($slots)->filter(fn($s) => is_array($s) && ($s['id_zona'] ?? '') === $zid)->count();
                                        @endphp
                                        <tr>
                                            <td class="px-5 py-3.5">
                                                <div class="font-semibold text-[#18181B]">{{ $z['nama_zona'] ?? $zid }}</div>
                                                <div class="font-mono text-[11px] text-[#71717A]">{{ $zid }}</div>
                                            </td>
                                            <td class="px-4 py-3.5 text-[#52525B]">
                                                {{ $areas[$z['id_area'] ?? '']['nama_area'] ?? ($z['id_area'] ?? '-') }}
                                            </td>
                                            <td class="px-4 py-3.5 text-center font-mono font-bold text-[#1B365D]">
                                                #{{ $z['prioritas_jarak_lobby'] ?? 1 }}
                                            </td>
                                            <td class="px-4 py-3.5 text-center font-mono text-xs font-semibold">
                                                {{ $zSlotCount }} / 12 slot
                                            </td>
                                            <td class="px-5 py-3.5 text-right">
                                                <a href="{{ route('admin.denah', ['lokasi' => $activeLocId, 'zona' => $zid]) }}"
                                                   class="text-xs font-semibold text-[#1B365D] hover:underline">
                                                    Buka Denah →
                                                </a>
                                            </td>
                                        </tr>
                                    @endif
                                @empty
                                    <tr><td colspan="5" class="px-5 py-6 text-center text-xs text-[#71717A]">Belum ada zona di mall ini.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="lg:col-span-5 space-y-5">
                {{-- FORM TAMBAH AREA/LANTAI --}}
                <div class="rounded-xl bg-white border border-[#E4E4E7] p-5 space-y-3">
                    <h2 class="text-base font-bold text-[#18181B]">Tambah Area / Lantai</h2>
                    <form method="POST" action="{{ route('admin.master.area') }}" class="flex gap-2">
                        @csrf
                        <input type="hidden" name="id_lokasi" value="{{ $activeLocId }}">
                        <input type="text" name="nama_area" required placeholder="Contoh: Basement 2 (B2)"
                               class="flex-1 h-10 rounded-lg border border-[#D4D4D8] px-3 text-sm focus:border-[#1B365D] focus:outline-none">
                        <button type="submit" class="h-10 px-4 rounded-lg bg-[#1B365D] hover:bg-[#152B4A] text-white text-xs font-semibold cursor-pointer">
                            Tambah
                        </button>
                    </form>
                </div>

                {{-- FORM TAMBAH ZONA + SLOT 2x6 --}}
                <div class="rounded-xl bg-white border border-[#E4E4E7] p-5 space-y-4">
                    <div>
                        <h2 class="text-base font-bold text-[#18181B]">Tambah Zona &amp; Generate Slot (2×6)</h2>
                        <p class="text-xs text-[#71717A]">Setiap zona dibatasi maksimal 12 slot agar tampilan denah tetap rapi.</p>
                    </div>
                    <form method="POST" action="{{ route('admin.master.zona') }}" class="space-y-3">
                        @csrf
                        <input type="hidden" name="id_lokasi" value="{{ $activeLocId }}">
                        <div>
                            <label class="block text-xs font-semibold text-[#52525B] mb-1">Area / Lantai</label>
                            <select name="id_area" required class="w-full h-10 rounded-lg border border-[#D4D4D8] px-3 text-sm bg-white">
                                @foreach($areas as $aid => $a)
                                    @if(is_array($a))
                                        <option value="{{ $aid }}">{{ $a['nama_area'] ?? $aid }}</option>
                                    @endif
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-[#52525B] mb-1">Nama Zona</label>
                            <input type="text" name="nama_zona" required placeholder="Contoh: Zona D (Dekat Lift Selatan)"
                                   class="w-full h-10 rounded-lg border border-[#D4D4D8] px-3 text-sm">
                        </div>
                        <div class="grid grid-cols-3 gap-3">
                            <div>
                                <label class="block text-xs font-semibold text-[#52525B] mb-1">Prefix Slot</label>
                                <input type="text" name="prefix_kode" required maxlength="3" placeholder="D"
                                       class="w-full h-10 rounded-lg border border-[#D4D4D8] px-3 font-mono text-sm uppercase">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-[#52525B] mb-1">Prioritas Lobi</label>
                                <input type="number" name="prioritas_jarak_lobby" required min="1" max="20" value="{{ count($zones) + 1 }}"
                                       class="w-full h-10 rounded-lg border border-[#D4D4D8] px-3 font-mono text-sm">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-[#52525B] mb-1">Jml Slot (≤12)</label>
                                <input type="number" name="jumlah_slot" required min="1" max="12" value="12"
                                       class="w-full h-10 rounded-lg border border-[#D4D4D8] px-3 font-mono text-sm">
                            </div>
                        </div>
                        <button type="submit" class="w-full h-10 rounded-lg bg-[#1B365D] hover:bg-[#152B4A] text-white text-sm font-semibold cursor-pointer">
                            Simpan Zona &amp; Buat Slot Otomatis
                        </button>
                    </form>
                </div>
            </div>
        </div>

    {{-- ================= SUB-TAB 3: PENGGUNA & KARTU NFC ================= --}}
    @elseif($tab === 'user-nfc')
        <div class="grid grid-cols-1 xl:grid-cols-12 gap-6">
            <div class="xl:col-span-8 rounded-xl bg-white border border-[#E4E4E7] overflow-hidden">
                <div class="px-5 py-4 border-b border-[#E4E4E7] flex items-center justify-between">
                    <h2 class="text-base font-bold text-[#18181B]">Daftar Pengguna &amp; Kartu NFC</h2>
                    <span class="text-xs text-[#71717A]">{{ count($users) }} akun terdaftar</span>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-[#FAFAF9] text-xs font-semibold text-[#52525B] border-b border-[#E4E4E7]">
                            <tr>
                                <th class="px-5 py-3">Nama &amp; Akun</th>
                                <th class="px-4 py-3">Peran</th>
                                <th class="px-4 py-3">Lokasi Tugas</th>
                                <th class="px-4 py-3">UID Kartu NFC</th>
                                <th class="px-4 py-3 text-center">Status</th>
                                <th class="px-5 py-3 text-right">Edit</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#F4F4F5]">
                            @foreach($users as $uid => $u)
                                @if(is_array($u))
                                    @php
                                        $role = $u['role'] ?? 'member';
                                        $roleBadge = match($role) {
                                            'admin' => 'bg-[#EEF2F6] text-[#1B365D]',
                                            'owner' => 'bg-[#FEF3C7] text-[#92400E]',
                                            'petugas' => 'bg-[#F0FDF4] text-[#15803D]',
                                            default => 'bg-[#F4F4F5] text-[#52525B]',
                                        };
                                    @endphp
                                    <tr>
                                        <td class="px-5 py-3">
                                            <div class="font-semibold text-[#18181B]">{{ $u['nama_lengkap'] ?? '-' }}</div>
                                            <div class="text-xs text-[#71717A]">{{ $u['email'] ?? '-' }} · <span class="font-mono">{{ '@' . ($u['username'] ?? '-') }}</span></div>
                                        </td>
                                        <td class="px-4 py-3">
                                            <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold capitalize {{ $roleBadge }}">{{ $role }}</span>
                                        </td>
                                        <td class="px-4 py-3 text-xs text-[#52525B]">
                                            {{ !empty($u['assigned_id_lokasi']) ? ($locations[$u['assigned_id_lokasi']]['nama_lokasi'] ?? $u['assigned_id_lokasi']) : 'Lintas Mall / Member' }}
                                        </td>
                                        <td class="px-4 py-3 font-mono text-xs text-[#18181B]">
                                            {{ $u['kartu_uid_nfc'] ?: '—' }}
                                        </td>
                                        <td class="px-4 py-3 text-center">
                                            @if(!empty($u['status_aktif']))
                                                <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-[#F0FDF4] text-[#15803D]">Aktif</span>
                                            @else
                                                <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-[#FEF2F2] text-[#B91C1C]">Nonaktif</span>
                                            @endif
                                        </td>
                                        <td class="px-5 py-3 text-right">
                                            <button type="button"
                                                    onclick='fillUserForm(@json(array_merge($u, ["id_user" => $u["id_user"] ?? $uid])))'
                                                    class="text-xs font-semibold text-[#1B365D] hover:underline cursor-pointer">
                                                Edit
                                            </button>
                                        </td>
                                    </tr>
                                @endif
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- FORM TAMBAH / EDIT PENGGUNA --}}
            <div class="xl:col-span-4 rounded-xl bg-white border border-[#E4E4E7] p-5 space-y-4">
                <div class="flex items-center justify-between">
                    <h2 id="user-form-title" class="text-base font-bold text-[#18181B]">Tambah / Edit Pengguna</h2>
                    <button type="button" onclick="resetUserForm()" class="text-xs font-semibold text-[#71717A] hover:text-[#18181B] cursor-pointer">Reset Form</button>
                </div>

                <form method="POST" action="{{ route('admin.master.user') }}" class="space-y-3" id="user-form">
                    @csrf
                    <input type="hidden" name="id_user" id="u_id_user">
                    <div>
                        <label class="block text-xs font-semibold text-[#52525B] mb-1">Nama Lengkap</label>
                        <input type="text" name="nama_lengkap" id="u_nama" required class="w-full h-9 rounded-lg border border-[#D4D4D8] px-3 text-sm">
                    </div>
                    <div class="grid grid-cols-2 gap-2.5">
                        <div>
                            <label class="block text-xs font-semibold text-[#52525B] mb-1">Username</label>
                            <input type="text" name="username" id="u_username" required class="w-full h-9 rounded-lg border border-[#D4D4D8] px-3 font-mono text-xs">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-[#52525B] mb-1">Peran</label>
                            <select name="role" id="u_role" required class="w-full h-9 rounded-lg border border-[#D4D4D8] px-2 text-xs font-semibold bg-white">
                                <option value="petugas">Petugas POS</option>
                                <option value="admin">Admin</option>
                                <option value="owner">Owner</option>
                                <option value="member">Member</option>
                            </select>
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-[#52525B] mb-1">Email</label>
                        <input type="email" name="email" id="u_email" required class="w-full h-9 rounded-lg border border-[#D4D4D8] px-3 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-[#52525B] mb-1">Password <span class="font-normal text-[#71717A]">(kosongkan jika tidak ubah)</span></label>
                        <input type="password" name="password" id="u_password" class="w-full h-9 rounded-lg border border-[#D4D4D8] px-3 text-sm" placeholder="Min. 6 karakter">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-[#52525B] mb-1">Lokasi Tugas (Khusus Petugas)</label>
                        <select name="assigned_id_lokasi" id="u_lokasi" class="w-full h-9 rounded-lg border border-[#D4D4D8] px-3 text-xs bg-white">
                            <option value="">— Tidak dikunci ke 1 mall —</option>
                            @foreach($locations as $lid => $loc)
                                @if(is_array($loc))
                                    <option value="{{ $lid }}">{{ $loc['nama_lokasi'] ?? $lid }}</option>
                                @endif
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-[#52525B] mb-1">UID Kartu NFC Petugas</label>
                        <input type="text" name="kartu_uid_nfc" id="u_nfc" placeholder="Contoh: NFC-PTG-004"
                               class="w-full h-9 rounded-lg border border-[#D4D4D8] px-3 font-mono text-xs uppercase">
                    </div>
                    <div class="flex items-center gap-2 pt-1">
                        <input type="hidden" name="status_aktif" value="0">
                        <input type="checkbox" name="status_aktif" id="u_aktif" value="1" checked class="w-4 h-4 accent-[#1B365D]">
                        <label for="u_aktif" class="text-xs font-medium text-[#18181B]">Akun Aktif (dapat login)</label>
                    </div>
                    <button type="submit" class="w-full h-10 rounded-lg bg-[#1B365D] hover:bg-[#152B4A] text-white text-sm font-semibold cursor-pointer">
                        Simpan Data Pengguna
                    </button>
                </form>
            </div>
        </div>
    @endif
</div>

{{-- MODAL TAMBAH LOKASI MALL --}}
<div id="modal-lokasi" class="hidden fixed inset-0 z-50 bg-black/40 flex items-center justify-center p-4">
    <div class="w-full max-w-md rounded-xl bg-white border border-[#E4E4E7] p-6 space-y-4 shadow-xl">
        <div class="flex items-center justify-between">
            <h3 class="text-lg font-bold text-[#18181B]">Tambah Lokasi Mall Baru</h3>
            <button type="button" onclick="document.getElementById('modal-lokasi').classList.add('hidden')" class="text-[#71717A] hover:text-[#18181B] text-lg cursor-pointer">✕</button>
        </div>
        <form method="POST" action="{{ route('admin.master.lokasi') }}" class="space-y-3">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-[#52525B] mb-1">Kode Lokasi (Opsional)</label>
                <input type="text" name="id_lokasi" placeholder="Contoh: LOC_SMS" class="w-full h-10 rounded-lg border border-[#D4D4D8] px-3 font-mono text-sm uppercase">
            </div>
            <div>
                <label class="block text-xs font-semibold text-[#52525B] mb-1">Nama Lokasi Mall</label>
                <input type="text" name="nama_lokasi" required placeholder="Contoh: Summarecon Mall Serpong" class="w-full h-10 rounded-lg border border-[#D4D4D8] px-3 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-[#52525B] mb-1">Alamat Lengkap</label>
                <input type="text" name="alamat" required placeholder="Jl. Boulevard Gading Serpong, Tangerang" class="w-full h-10 rounded-lg border border-[#D4D4D8] px-3 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-[#52525B] mb-1">Jeda Buffer Booking (menit)</label>
                <input type="number" name="buffer_booking_menit" required min="10" max="120" value="30" class="w-full h-10 rounded-lg border border-[#D4D4D8] px-3 font-mono text-sm">
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="document.getElementById('modal-lokasi').classList.add('hidden')" class="h-10 px-4 rounded-lg border border-[#D4D4D8] text-xs font-semibold text-[#52525B] cursor-pointer">Batal</button>
                <button type="submit" class="h-10 px-5 rounded-lg bg-[#1B365D] hover:bg-[#152B4A] text-white text-xs font-semibold cursor-pointer">Simpan Lokasi</button>
            </div>
        </form>
    </div>
</div>

<script>
function fillUserForm(u) {
    document.getElementById('user-form-title').textContent = 'Edit Pengguna: ' + (u.nama_lengkap || '');
    document.getElementById('u_id_user').value = u.id_user || '';
    document.getElementById('u_nama').value = u.nama_lengkap || '';
    document.getElementById('u_username').value = u.username || '';
    document.getElementById('u_email').value = u.email || '';
    document.getElementById('u_role').value = u.role || 'petugas';
    document.getElementById('u_lokasi').value = u.assigned_id_lokasi || '';
    document.getElementById('u_nfc').value = u.kartu_uid_nfc || '';
    document.getElementById('u_aktif').checked = !!u.status_aktif;
    document.getElementById('u_password').value = '';
}
function resetUserForm() {
    document.getElementById('user-form-title').textContent = 'Tambah / Edit Pengguna';
    document.getElementById('user-form').reset();
    document.getElementById('u_id_user').value = '';
    document.getElementById('u_aktif').checked = true;
}
</script>
@endsection
