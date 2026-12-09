@extends('layouts.app')

@section('title', 'Master Data')

@section('content')
@php
    $fmtVehicleType = fn(?string $j) => strtolower((string)$j) === 'motor' ? 'Motorcycle' : 'Car';
    $fmtRole = fn(?string $r) => match($r) {
        'petugas' => 'Staff',
        'admin' => 'Admin',
        'owner' => 'Owner',
        'member' => 'Member',
        default => ucfirst((string)$r),
    };
@endphp
<div class="w-full px-6 lg:px-10 py-7 space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-[28px] font-bold tracking-tight text-[#18181B]">Master Data</h1>
        </div>
        <div class="flex flex-wrap items-center gap-3">
            <form method="GET" action="{{ route('admin.master') }}" class="flex items-center gap-2">
                <input type="hidden" name="tab" value="{{ $tab }}">
                <label for="master-lokasi" class="text-xs font-medium text-[#52525B]">Location:</label>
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
            <button type="button" onclick="openLokasiModal()"
                    class="h-10 px-4 rounded-lg bg-[#1B365D] hover:bg-[#152B4A] text-white text-sm font-semibold transition cursor-pointer">
                + Add Location
            </button>
        </div>
    </div>

    <div class="flex items-center gap-7 border-b border-[#E4E4E7] overflow-x-auto">
        <a href="{{ route('admin.master', ['lokasi' => $activeLocId, 'tab' => 'lokasi-tarif']) }}"
           class="pb-3 text-sm whitespace-nowrap border-b-[3px] {{ $tab === 'lokasi-tarif' ? 'border-[#1B365D] text-[#1B365D] font-bold' : 'border-transparent text-[#52525B] font-medium hover:text-[#18181B]' }}">
            Locations &amp; Rates
        </a>
        <a href="{{ route('admin.master', ['lokasi' => $activeLocId, 'tab' => 'area-slot']) }}"
           class="pb-3 text-sm whitespace-nowrap border-b-[3px] {{ $tab === 'area-slot' ? 'border-[#1B365D] text-[#1B365D] font-bold' : 'border-transparent text-[#52525B] font-medium hover:text-[#18181B]' }}">
            Areas &amp; Slots
        </a>
        <a href="{{ route('admin.master', ['lokasi' => $activeLocId, 'tab' => 'kendaraan']) }}"
           class="pb-3 text-sm whitespace-nowrap border-b-[3px] {{ $tab === 'kendaraan' ? 'border-[#1B365D] text-[#1B365D] font-bold' : 'border-transparent text-[#52525B] font-medium hover:text-[#18181B]' }}">
            Vehicles
        </a>
        <a href="{{ route('admin.master', ['lokasi' => $activeLocId, 'tab' => 'user-nfc']) }}"
           class="pb-3 text-sm whitespace-nowrap border-b-[3px] {{ $tab === 'user-nfc' ? 'border-[#1B365D] text-[#1B365D] font-bold' : 'border-transparent text-[#52525B] font-medium hover:text-[#18181B]' }}">
            Users
        </a>
    </div>

    {{-- ================= SUB-TAB 1: LOCATIONS & RATES ================= --}}
    @if($tab === 'lokasi-tarif')
        <div class="space-y-6">
            <div class="rounded-xl bg-white border border-[#E4E4E7] overflow-hidden">
                <div class="px-5 py-4 border-b border-[#E4E4E7] flex items-center justify-between">
                    <h2 class="text-base font-bold text-[#18181B]">Locations</h2>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-[#FAFAF9] text-xs font-semibold text-[#52525B] border-b border-[#E4E4E7]">
                            <tr>
                                <th class="px-5 py-3">Location</th>
                                <th class="px-4 py-3 text-center">Capacity</th>
                                <th class="px-4 py-3 text-center">Booking Buffer</th>
                                <th class="px-4 py-3 text-center">Status</th>
                                <th class="px-5 py-3 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#F4F4F5]">
                            @forelse($locations as $lid => $loc)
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
                                            {{ $stat['zona'] }} zones · {{ $stat['slot'] }} slots
                                        </td>
                                        <td class="px-4 py-3.5 text-center font-mono text-xs font-semibold text-[#18181B]">
                                            {{ $loc['buffer_booking_menit'] ?? 30 }} min
                                        </td>
                                        <td class="px-4 py-3.5 text-center">
                                            @if($aktif)
                                                <span class="inline-flex px-2 py-0.5 rounded-full text-[11px] font-semibold bg-[#F0FDF4] text-[#15803D]">Active</span>
                                            @else
                                                <span class="inline-flex px-2 py-0.5 rounded-full text-[11px] font-semibold bg-[#F4F4F5] text-[#71717A]">Inactive</span>
                                            @endif
                                        </td>
                                        <td class="px-5 py-3.5 text-right whitespace-nowrap space-x-2">
                                            <button type="button"
                                                    onclick='openLokasiModal(@json(array_merge($loc, ["id_lokasi" => $loc["id_lokasi"] ?? $lid])))'
                                                    class="text-xs font-semibold text-[#1B365D] hover:underline cursor-pointer">
                                                Edit
                                            </button>
                                            <form method="POST" action="{{ route('admin.master.lokasi.toggle', $lid) }}" class="inline">
                                                @csrf
                                                <input type="hidden" name="status_aktif" value="{{ $aktif ? 0 : 1 }}">
                                                <button type="submit"
                                                        class="text-xs font-semibold px-2.5 py-1.5 rounded-md border transition cursor-pointer {{ $aktif ? 'border-[#FECACA] text-[#B91C1C] hover:bg-[#FEF2F2]' : 'border-[#BBF7D0] text-[#15803D] hover:bg-[#F0FDF4]' }}">
                                                    {{ $aktif ? 'Disable' : 'Enable' }}
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                @endif
                            @empty
                                <tr><td colspan="5" class="px-5 py-8 text-center text-xs text-[#71717A]">No locations added yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="rounded-xl bg-white border border-[#E4E4E7] overflow-hidden">
                <div class="px-5 py-4 border-b border-[#E4E4E7]">
                    <h2 class="text-base font-bold text-[#18181B]">Parking Rates — {{ $locations[$activeLocId]['nama_lokasi'] ?? $activeLocId }}</h2>
                    <p class="text-xs text-[#71717A] mt-0.5">Rates cannot be disabled while vehicles of that type are parked or booked.</p>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-[#FAFAF9] text-xs font-semibold text-[#52525B] border-b border-[#E4E4E7]">
                            <tr>
                                <th class="px-5 py-3">Vehicle Type</th>
                                <th class="px-4 py-3">Hourly Rate (Rp)</th>
                                <th class="px-4 py-3">Booking Fee (Rp)</th>
                                <th class="px-4 py-3 text-[#C2410C]">Overstay Fine / Hr (Rp)</th>
                                <th class="px-4 py-3 text-center">Status</th>
                                <th class="px-5 py-3 text-right">Save</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#F4F4F5]">
                            @foreach(['mobil', 'motor'] as $jenis)
                                @php
                                    $matchedId = null;
                                    $tData = ['tarif_per_jam' => $jenis === 'mobil' ? 5000 : 2000, 'tarif_booking_awal' => $jenis === 'mobil' ? 5000 : 2000, 'tarif_overstay_per_jam' => $jenis === 'mobil' ? 5000 : 2000, 'status_aktif' => true];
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
                                        <td class="px-5 py-3.5 font-semibold text-[#18181B]">{{ $fmtVehicleType($jenis) }}</td>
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
                                                <option value="1" {{ !empty($tData['status_aktif']) ? 'selected' : '' }}>Active</option>
                                                <option value="0" {{ empty($tData['status_aktif']) ? 'selected' : '' }}>Inactive</option>
                                            </select>
                                        </td>
                                        <td class="px-5 py-3.5 text-right">
                                            <button type="submit"
                                                    class="h-9 px-3.5 rounded-md bg-[#1B365D] hover:bg-[#152B4A] text-white text-xs font-semibold transition cursor-pointer">
                                                Save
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

    {{-- ================= SUB-TAB 2: AREAS & SLOTS ================= --}}
    @elseif($tab === 'area-slot')
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <div class="lg:col-span-7 space-y-5">
                <div class="rounded-xl bg-white border border-[#E4E4E7] overflow-hidden">
                    <div class="px-5 py-4 border-b border-[#E4E4E7]">
                        <h2 class="text-base font-bold text-[#18181B]">Areas / Floors</h2>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm text-left">
                            <thead class="bg-[#FAFAF9] text-xs font-semibold text-[#52525B] border-b border-[#E4E4E7]">
                                <tr>
                                    <th class="px-5 py-3">Area Name</th>
                                    <th class="px-4 py-3 text-center">Status</th>
                                    <th class="px-5 py-3 text-right">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[#F4F4F5]">
                                @forelse($areas as $aid => $a)
                                    @if(is_array($a))
                                        @php $aAktif = !empty($a['status_aktif']); @endphp
                                        <tr>
                                            <td class="px-5 py-3">
                                                <form method="POST" action="{{ route('admin.master.area.update', $aid) }}" class="flex items-center gap-2">
                                                    @csrf
                                                    <input type="hidden" name="id_lokasi" value="{{ $activeLocId }}">
                                                    <input type="text" name="nama_area" value="{{ $a['nama_area'] ?? $aid }}" required
                                                           class="h-8 rounded-md border border-[#D4D4D8] px-2.5 text-sm font-medium text-[#18181B] focus:border-[#1B365D] focus:outline-none">
                                                    <button type="submit" class="h-8 px-2.5 rounded-md border border-[#D4D4D8] hover:border-[#1B365D] text-xs font-semibold text-[#1B365D] cursor-pointer">
                                                        Save
                                                    </button>
                                                </form>
                                            </td>
                                            <td class="px-4 py-3 text-center">
                                                <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold {{ $aAktif ? 'bg-[#F0FDF4] text-[#15803D]' : 'bg-[#F4F4F5] text-[#71717A]' }}">
                                                    {{ $aAktif ? 'Active' : 'Inactive' }}
                                                </span>
                                            </td>
                                            <td class="px-5 py-3 text-right">
                                                <form method="POST" action="{{ route('admin.master.area.toggle', $aid) }}" class="inline">
                                                    @csrf
                                                    <input type="hidden" name="id_lokasi" value="{{ $activeLocId }}">
                                                    <input type="hidden" name="status_aktif" value="{{ $aAktif ? 0 : 1 }}">
                                                    <button type="submit" class="text-xs font-semibold {{ $aAktif ? 'text-[#B91C1C]' : 'text-[#15803D]' }} hover:underline cursor-pointer">
                                                        {{ $aAktif ? 'Disable' : 'Enable' }}
                                                    </button>
                                                </form>
                                            </td>
                                        </tr>
                                    @endif
                                @empty
                                    <tr><td colspan="3" class="px-5 py-6 text-center text-xs text-[#71717A]">No areas at this location yet.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="rounded-xl bg-white border border-[#E4E4E7] overflow-hidden">
                    <div class="px-5 py-4 border-b border-[#E4E4E7]">
                        <h2 class="text-base font-bold text-[#18181B]">Zones — {{ $locations[$activeLocId]['nama_lokasi'] ?? $activeLocId }}</h2>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm text-left">
                            <thead class="bg-[#FAFAF9] text-xs font-semibold text-[#52525B] border-b border-[#E4E4E7]">
                                <tr>
                                    <th class="px-5 py-3">Zone</th>
                                    <th class="px-4 py-3">Area</th>
                                    <th class="px-4 py-3 text-center">Priority</th>
                                    <th class="px-4 py-3 text-center">Slots</th>
                                    <th class="px-4 py-3 text-center">Status</th>
                                    <th class="px-5 py-3 text-right">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[#F4F4F5]">
                                @forelse($zones as $zid => $z)
                                    @if(is_array($z))
                                        @php
                                            $zSlotCount = collect($slots)->filter(fn($s) => is_array($s) && ($s['id_zona'] ?? '') === $zid)->count();
                                            $zAktif = !empty($z['status_aktif']);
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
                                                {{ $zSlotCount }} / 12
                                            </td>
                                            <td class="px-4 py-3.5 text-center">
                                                <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold {{ $zAktif ? 'bg-[#F0FDF4] text-[#15803D]' : 'bg-[#F4F4F5] text-[#71717A]' }}">
                                                    {{ $zAktif ? 'Active' : 'Inactive' }}
                                                </span>
                                            </td>
                                            <td class="px-5 py-3.5 text-right whitespace-nowrap space-x-2">
                                                <button type="button"
                                                        onclick='openEditZonaModal(@json(array_merge($z, ["id_zona" => $z["id_zona"] ?? $zid])))'
                                                        class="text-xs font-semibold text-[#1B365D] hover:underline cursor-pointer">
                                                    Edit
                                                </button>
                                                <form method="POST" action="{{ route('admin.master.zona.toggle', $zid) }}" class="inline">
                                                    @csrf
                                                    <input type="hidden" name="id_lokasi" value="{{ $activeLocId }}">
                                                    <input type="hidden" name="status_aktif" value="{{ $zAktif ? 0 : 1 }}">
                                                    <button type="submit" class="text-xs font-semibold {{ $zAktif ? 'text-[#B91C1C]' : 'text-[#15803D]' }} hover:underline cursor-pointer">
                                                        {{ $zAktif ? 'Disable' : 'Enable' }}
                                                    </button>
                                                </form>
                                                <a href="{{ route('admin.denah', ['lokasi' => $activeLocId, 'zona' => $zid]) }}"
                                                   class="text-xs font-semibold text-[#52525B] hover:text-[#18181B]">
                                                    View Map
                                                </a>
                                            </td>
                                        </tr>
                                    @endif
                                @empty
                                    <tr><td colspan="6" class="px-5 py-6 text-center text-xs text-[#71717A]">No zones at this location yet.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="lg:col-span-5 space-y-5">
                <div class="rounded-xl bg-white border border-[#E4E4E7] p-5 space-y-3">
                    <h2 class="text-base font-bold text-[#18181B]">Add Area</h2>
                    <form method="POST" action="{{ route('admin.master.area') }}" class="flex gap-2">
                        @csrf
                        <input type="hidden" name="id_lokasi" value="{{ $activeLocId }}">
                        <input type="text" name="nama_area" required placeholder="Floor or area name"
                               class="flex-1 h-10 rounded-lg border border-[#D4D4D8] px-3 text-sm focus:border-[#1B365D] focus:outline-none">
                        <button type="submit" class="h-10 px-4 rounded-lg bg-[#1B365D] hover:bg-[#152B4A] text-white text-xs font-semibold cursor-pointer">
                            Add
                        </button>
                    </form>
                </div>

                <div class="rounded-xl bg-white border border-[#E4E4E7] p-5 space-y-4">
                    <div>
                        <h2 class="text-base font-bold text-[#18181B]">Add Zone</h2>
                        <p class="text-xs text-[#71717A]">Maximum 12 slots per zone.</p>
                    </div>
                    <form method="POST" action="{{ route('admin.master.zona') }}" class="space-y-3">
                        @csrf
                        <input type="hidden" name="id_lokasi" value="{{ $activeLocId }}">
                        <div>
                            <label class="block text-xs font-semibold text-[#52525B] mb-1">Area</label>
                            <select name="id_area" required class="w-full h-10 rounded-lg border border-[#D4D4D8] px-3 text-sm bg-white">
                                @foreach($areas as $aid => $a)
                                    @if(is_array($a) && !empty($a['status_aktif']))
                                        <option value="{{ $aid }}">{{ $a['nama_area'] ?? $aid }}</option>
                                    @endif
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-[#52525B] mb-1">Zone Name</label>
                            <input type="text" name="nama_zona" required placeholder="Zone name and landmark"
                                   class="w-full h-10 rounded-lg border border-[#D4D4D8] px-3 text-sm">
                        </div>
                        <div class="grid grid-cols-3 gap-3">
                            <div>
                                <label class="block text-xs font-semibold text-[#52525B] mb-1">Slot Prefix</label>
                                <input type="text" name="prefix_kode" required maxlength="3" placeholder="D"
                                       class="w-full h-10 rounded-lg border border-[#D4D4D8] px-3 font-mono text-sm uppercase">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-[#52525B] mb-1">Priority</label>
                                <input type="number" name="prioritas_jarak_lobby" required min="1" max="20" value="{{ count($zones) + 1 }}"
                                       class="w-full h-10 rounded-lg border border-[#D4D4D8] px-3 font-mono text-sm">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-[#52525B] mb-1">Slot Count</label>
                                <input type="number" name="jumlah_slot" required min="1" max="12" value="12"
                                       class="w-full h-10 rounded-lg border border-[#D4D4D8] px-3 font-mono text-sm">
                            </div>
                        </div>
                        <button type="submit" class="w-full h-10 rounded-lg bg-[#1B365D] hover:bg-[#152B4A] text-white text-sm font-semibold cursor-pointer">
                            Save Zone
                        </button>
                    </form>
                </div>
            </div>
        </div>

    {{-- ================= SUB-TAB 3: VEHICLES ================= --}}
    @elseif($tab === 'kendaraan')
        <div class="grid grid-cols-1 xl:grid-cols-12 gap-6">
            <div class="xl:col-span-8 rounded-xl bg-white border border-[#E4E4E7] overflow-hidden">
                <div class="px-5 py-4 border-b border-[#E4E4E7] flex flex-wrap items-center justify-between gap-3">
                    <h2 class="text-base font-bold text-[#18181B]">Vehicles</h2>
                    <form method="GET" action="{{ route('admin.master') }}" class="flex gap-2">
                        <input type="hidden" name="lokasi" value="{{ $activeLocId }}">
                        <input type="hidden" name="tab" value="kendaraan">
                        <input type="text" name="cari_plat" value="{{ $searchPlate }}" placeholder="Search plate number"
                               class="h-9 rounded-lg border border-[#D4D4D8] px-3 font-mono text-xs uppercase focus:border-[#1B365D] focus:outline-none">
                        <button type="submit" class="h-9 px-3.5 rounded-lg bg-[#1B365D] hover:bg-[#152B4A] text-white text-xs font-semibold cursor-pointer">
                            Search
                        </button>
                        @if($searchPlate !== '')
                            <a href="{{ route('admin.master', ['lokasi' => $activeLocId, 'tab' => 'kendaraan']) }}"
                               class="h-9 px-3 rounded-lg border border-[#D4D4D8] text-xs font-semibold text-[#52525B] inline-flex items-center">
                                Reset
                            </a>
                        @endif
                    </form>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-[#FAFAF9] text-xs font-semibold text-[#52525B] border-b border-[#E4E4E7]">
                            <tr>
                                <th class="px-5 py-3">License Plate</th>
                                <th class="px-4 py-3">Type &amp; Color</th>
                                <th class="px-4 py-3">Owner &amp; Linked Accounts</th>
                                <th class="px-4 py-3">Family Code</th>
                                <th class="px-5 py-3 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#F4F4F5]">
                            @forelse($vehicles as $v)
                                <tr>
                                    <td class="px-5 py-3.5 font-mono font-bold text-[#18181B]">{{ $v['plat_formatted'] }}</td>
                                    <td class="px-4 py-3.5 text-xs text-[#52525B]">
                                        {{ $fmtVehicleType($v['jenis_kendaraan'] ?? 'mobil') }}{{ !empty($v['warna']) ? ' · ' . $v['warna'] : '' }}
                                    </td>
                                    <td class="px-4 py-3.5 text-xs">
                                        <div class="font-semibold text-[#18181B]">{{ $v['owner_nama'] === 'Tamu' ? 'Guest' : $v['owner_nama'] }}</div>
                                        @if(!empty($v['linked_users']))
                                            <div class="text-[11px] text-[#71717A]">
                                                {{ $v['linked_count'] }} linked: {{ collect($v['linked_users'])->pluck('nama')->implode(', ') }}
                                            </div>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3.5 font-mono text-xs text-[#18181B]">
                                        {{ $v['kode_keluarga'] ?: '-' }}
                                    </td>
                                    <td class="px-5 py-3.5 text-right whitespace-nowrap space-x-2">
                                        <button type="button"
                                                onclick='fillVehicleForm(@json($v))'
                                                class="text-xs font-semibold text-[#1B365D] hover:underline cursor-pointer">
                                            Edit
                                        </button>
                                        @if(!empty($v['id_owner_utama']) || $v['linked_count'] > 0)
                                            <form method="POST" action="{{ route('admin.master.reset_plat') }}" class="inline"
                                                  onsubmit="return confirm('Reset ownership for plate {{ $v['plat_formatted'] }}?')">
                                                @csrf
                                                <input type="hidden" name="plat_nomor" value="{{ $v['plat_nomor_clean'] }}">
                                                <input type="hidden" name="id_lokasi" value="{{ $activeLocId }}">
                                                <button type="submit" class="text-xs font-semibold text-[#C2410C] hover:underline cursor-pointer">
                                                    Reset Plate
                                                </button>
                                            </form>
                                        @endif
                                        <form method="POST" action="{{ route('admin.master.kendaraan.delete') }}" class="inline"
                                              onsubmit="return confirm('Delete vehicle {{ $v['plat_formatted'] }}?')">
                                            @csrf
                                            <input type="hidden" name="plat_nomor" value="{{ $v['plat_nomor_clean'] }}">
                                            <input type="hidden" name="id_lokasi" value="{{ $activeLocId }}">
                                            <button type="submit" class="text-xs font-semibold text-[#DC2626] hover:underline cursor-pointer">
                                                Delete
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-5 py-10 text-center text-xs text-[#71717A]">
                                        No vehicles registered yet.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="xl:col-span-4 rounded-xl bg-white border border-[#E4E4E7] p-5 space-y-4">
                <div class="flex items-center justify-between">
                    <h2 id="veh-form-title" class="text-base font-bold text-[#18181B]">Add Vehicle</h2>
                    <button type="button" onclick="resetVehicleForm()" class="text-xs font-semibold text-[#71717A] hover:text-[#18181B] cursor-pointer">Reset</button>
                </div>

                <form method="POST" action="{{ route('admin.master.kendaraan') }}" class="space-y-3" id="veh-form">
                    @csrf
                    <input type="hidden" name="id_lokasi" value="{{ $activeLocId }}">
                    <div>
                        <label class="block text-xs font-semibold text-[#52525B] mb-1">License Plate</label>
                        <input type="text" name="plat_nomor" id="v_plat" required placeholder="B 1234 ABC"
                               class="w-full h-10 rounded-lg border border-[#D4D4D8] px-3 font-mono text-sm uppercase">
                    </div>
                    <div class="grid grid-cols-2 gap-2.5">
                        <div>
                            <label class="block text-xs font-semibold text-[#52525B] mb-1">Type</label>
                            <select name="jenis_kendaraan" id="v_jenis" required class="w-full h-10 rounded-lg border border-[#D4D4D8] px-2.5 text-sm bg-white">
                                <option value="mobil">Car</option>
                                <option value="motor">Motorcycle</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-[#52525B] mb-1">Color</label>
                            <input type="text" name="warna" id="v_warna" placeholder="Optional"
                                   class="w-full h-10 rounded-lg border border-[#D4D4D8] px-3 text-sm">
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-[#52525B] mb-1">Member Owner (Optional)</label>
                        <select name="id_owner_utama" id="v_owner" class="w-full h-10 rounded-lg border border-[#D4D4D8] px-3 text-xs bg-white">
                            <option value="">Guest (unlinked)</option>
                            @foreach($users as $uid => $u)
                                @if(is_array($u) && ($u['role'] ?? '') === 'member' && !empty($u['status_aktif']))
                                    <option value="{{ $u['id_user'] ?? $uid }}">{{ $u['nama_lengkap'] ?? $uid }}</option>
                                @endif
                            @endforeach
                        </select>
                    </div>
                    <button type="submit" class="w-full h-10 rounded-lg bg-[#1B365D] hover:bg-[#152B4A] text-white text-sm font-semibold cursor-pointer">
                        Save Vehicle
                    </button>
                </form>
            </div>
        </div>

    {{-- ================= SUB-TAB 4: USERS ================= --}}
    @elseif($tab === 'user-nfc')
        <div class="grid grid-cols-1 xl:grid-cols-12 gap-6">
            <div class="xl:col-span-8 rounded-xl bg-white border border-[#E4E4E7] overflow-hidden">
                <div class="px-5 py-4 border-b border-[#E4E4E7] flex items-center justify-between">
                    <h2 class="text-base font-bold text-[#18181B]">Users</h2>
                    <span class="text-xs text-[#71717A]">{{ count($users) }} {{ count($users) === 1 ? 'account' : 'accounts' }}</span>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-[#FAFAF9] text-xs font-semibold text-[#52525B] border-b border-[#E4E4E7]">
                            <tr>
                                <th class="px-5 py-3">Name &amp; Account</th>
                                <th class="px-4 py-3">Role</th>
                                <th class="px-4 py-3">Assigned Branch</th>
                                <th class="px-4 py-3">NFC UID</th>
                                <th class="px-4 py-3 text-center">Status</th>
                                <th class="px-5 py-3 text-right">Actions</th>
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
                                            <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold {{ $roleBadge }}">{{ $fmtRole($role) }}</span>
                                        </td>
                                        <td class="px-4 py-3 text-xs text-[#52525B]">
                                            {{ !empty($u['assigned_id_lokasi']) ? ($locations[$u['assigned_id_lokasi']]['nama_lokasi'] ?? $u['assigned_id_lokasi']) : '-' }}
                                        </td>
                                        <td class="px-4 py-3 font-mono text-xs text-[#18181B]">
                                            {{ $u['kartu_uid_nfc'] ?: '-' }}
                                        </td>
                                        <td class="px-4 py-3 text-center">
                                            @if(!empty($u['status_aktif']))
                                                <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-[#F0FDF4] text-[#15803D]">Active</span>
                                            @else
                                                <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-[#FEF2F2] text-[#B91C1C]">Inactive</span>
                                            @endif
                                        </td>
                                        <td class="px-5 py-3 text-right">
                                            @if($role === 'owner')
                                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold bg-[#F4F4F5] text-[#71717A]" title="Owner account cannot be modified by Admin">
                                                    Protected
                                                </span>
                                            @else
                                                <button type="button"
                                                        onclick='fillUserForm(@json(array_merge($u, ["id_user" => $u["id_user"] ?? $uid])))'
                                                        class="text-xs font-semibold text-[#1B365D] hover:underline cursor-pointer">
                                                    Edit
                                                </button>
                                            @endif
                                        </td>
                                    </tr>
                                @endif
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="xl:col-span-4 rounded-xl bg-white border border-[#E4E4E7] p-5 space-y-4">
                <div class="flex items-center justify-between">
                    <h2 id="user-form-title" class="text-base font-bold text-[#18181B]">Add User</h2>
                    <button type="button" onclick="resetUserForm()" class="text-xs font-semibold text-[#71717A] hover:text-[#18181B] cursor-pointer">Reset</button>
                </div>

                <form method="POST" action="{{ route('admin.master.user') }}" class="space-y-3" id="user-form">
                    @csrf
                    <input type="hidden" name="id_user" id="u_id_user">
                    <div>
                        <label class="block text-xs font-semibold text-[#52525B] mb-1">Full Name</label>
                        <input type="text" name="nama_lengkap" id="u_nama" required class="w-full h-9 rounded-lg border border-[#D4D4D8] px-3 text-sm">
                    </div>
                    <div class="grid grid-cols-2 gap-2.5">
                        <div>
                            <label class="block text-xs font-semibold text-[#52525B] mb-1">Username</label>
                            <input type="text" name="username" id="u_username" required class="w-full h-9 rounded-lg border border-[#D4D4D8] px-3 font-mono text-xs">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-[#52525B] mb-1">Role</label>
                            <select name="role" id="u_role" required class="w-full h-9 rounded-lg border border-[#D4D4D8] px-2 text-xs font-semibold bg-white">
                                <option value="petugas">Staff</option>
                                <option value="admin">Admin</option>
                                <option value="member">Member</option>
                            </select>
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-[#52525B] mb-1">Email</label>
                        <input type="email" name="email" id="u_email" required class="w-full h-9 rounded-lg border border-[#D4D4D8] px-3 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-[#52525B] mb-1">Password <span class="font-normal text-[#71717A]">(leave blank to keep current)</span></label>
                        <input type="password" name="password" id="u_password" class="w-full h-9 rounded-lg border border-[#D4D4D8] px-3 text-sm" placeholder="Minimum 6 characters">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-[#52525B] mb-1">Assigned Branch (Staff)</label>
                        <select name="assigned_id_lokasi" id="u_lokasi" class="w-full h-9 rounded-lg border border-[#D4D4D8] px-3 text-xs bg-white">
                            <option value="">All locations (unassigned)</option>
                            @foreach($locations as $lid => $loc)
                                @if(is_array($loc))
                                    <option value="{{ $lid }}">{{ $loc['nama_lokasi'] ?? $lid }}</option>
                                @endif
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <div class="flex items-center justify-between mb-1">
                            <label class="block text-xs font-semibold text-[#52525B]">NFC Card UID</label>
                            <span id="admin-nfc-status" class="inline-flex items-center gap-1.5 text-[11px] font-medium text-[#2E5A88]">
                                <span class="w-1.5 h-1.5 rounded-full bg-[#16A34A] animate-pulse"></span>
                                Ready for phone NFC tap
                            </span>
                        </div>
                        <input type="text" name="kartu_uid_nfc" id="u_nfc" placeholder="Tap card on NFC bridge or enter UID"
                               class="w-full h-9 rounded-lg border border-[#D4D4D8] px-3 font-mono text-xs uppercase transition-colors">
                    </div>
                    <div class="flex items-center gap-2 pt-1">
                        <input type="hidden" name="status_aktif" value="0">
                        <input type="checkbox" name="status_aktif" id="u_aktif" value="1" checked class="w-4 h-4 accent-[#1B365D]">
                        <label for="u_aktif" class="text-xs font-medium text-[#18181B]">Active account</label>
                    </div>
                    <button type="submit" class="w-full h-10 rounded-lg bg-[#1B365D] hover:bg-[#152B4A] text-white text-sm font-semibold cursor-pointer">
                        Save User
                    </button>
                </form>
            </div>
        </div>
    @endif
</div>

<div id="modal-lokasi" class="hidden fixed inset-0 z-50 bg-black/40 flex items-center justify-center p-4">
    <div class="w-full max-w-md rounded-xl bg-white border border-[#E4E4E7] p-6 space-y-4 shadow-xl">
        <div class="flex items-center justify-between">
            <h3 id="modal-lokasi-title" class="text-lg font-bold text-[#18181B]">Add Location</h3>
            <button type="button" onclick="document.getElementById('modal-lokasi').classList.add('hidden')" class="text-[#71717A] hover:text-[#18181B] text-sm font-semibold cursor-pointer">Close</button>
        </div>
        <form method="POST" action="{{ route('admin.master.lokasi') }}" class="space-y-3" id="form-lokasi">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-[#52525B] mb-1">Location Code (Optional)</label>
                <input type="text" name="id_lokasi" id="loc_id" placeholder="Auto-generated if empty" class="w-full h-10 rounded-lg border border-[#D4D4D8] px-3 font-mono text-sm uppercase">
            </div>
            <div>
                <label class="block text-xs font-semibold text-[#52525B] mb-1">Location Name</label>
                <input type="text" name="nama_lokasi" id="loc_nama" required placeholder="Mall or branch name" class="w-full h-10 rounded-lg border border-[#D4D4D8] px-3 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-[#52525B] mb-1">Address</label>
                <input type="text" name="alamat" id="loc_alamat" required placeholder="Full location address" class="w-full h-10 rounded-lg border border-[#D4D4D8] px-3 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-[#52525B] mb-1">Booking Buffer (minutes)</label>
                <input type="number" name="buffer_booking_menit" id="loc_buffer" required min="10" max="120" value="30" class="w-full h-10 rounded-lg border border-[#D4D4D8] px-3 font-mono text-sm">
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="document.getElementById('modal-lokasi').classList.add('hidden')" class="h-10 px-4 rounded-lg border border-[#D4D4D8] text-xs font-semibold text-[#52525B] cursor-pointer">Cancel</button>
                <button type="submit" class="h-10 px-5 rounded-lg bg-[#1B365D] hover:bg-[#152B4A] text-white text-xs font-semibold cursor-pointer">Save</button>
            </div>
        </form>
    </div>
</div>

<div id="modal-edit-zona" class="hidden fixed inset-0 z-50 bg-black/40 flex items-center justify-center p-4">
    <div class="w-full max-w-md rounded-xl bg-white border border-[#E4E4E7] p-6 space-y-4 shadow-xl">
        <div class="flex items-center justify-between">
            <h3 class="text-lg font-bold text-[#18181B]">Edit Zone</h3>
            <button type="button" onclick="document.getElementById('modal-edit-zona').classList.add('hidden')" class="text-[#71717A] hover:text-[#18181B] text-sm font-semibold cursor-pointer">Close</button>
        </div>
        <form method="POST" id="form-edit-zona" action="" class="space-y-3">
            @csrf
            <input type="hidden" name="id_lokasi" value="{{ $activeLocId }}">
            <div>
                <label class="block text-xs font-semibold text-[#52525B] mb-1">Area</label>
                <select name="id_area" id="ez_area" required class="w-full h-10 rounded-lg border border-[#D4D4D8] px-3 text-sm bg-white">
                    @foreach($areas as $aid => $a)
                        @if(is_array($a))
                            <option value="{{ $aid }}">{{ $a['nama_area'] ?? $aid }}</option>
                        @endif
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-[#52525B] mb-1">Zone Name</label>
                <input type="text" name="nama_zona" id="ez_nama" required class="w-full h-10 rounded-lg border border-[#D4D4D8] px-3 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-[#52525B] mb-1">Lobby Distance Priority</label>
                <input type="number" name="prioritas_jarak_lobby" id="ez_prio" required min="1" max="20" class="w-full h-10 rounded-lg border border-[#D4D4D8] px-3 font-mono text-sm">
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="document.getElementById('modal-edit-zona').classList.add('hidden')" class="h-10 px-4 rounded-lg border border-[#D4D4D8] text-xs font-semibold text-[#52525B] cursor-pointer">Cancel</button>
                <button type="submit" class="h-10 px-5 rounded-lg bg-[#1B365D] hover:bg-[#152B4A] text-white text-xs font-semibold cursor-pointer">Save</button>
            </div>
        </form>
    </div>
</div>

<script>
function openLokasiModal(loc) {
    const form = document.getElementById('form-lokasi');
    form.reset();
    if (loc) {
        document.getElementById('modal-lokasi-title').textContent = 'Edit Location';
        document.getElementById('loc_id').value = loc.id_lokasi || '';
        document.getElementById('loc_id').readOnly = true;
        document.getElementById('loc_nama').value = loc.nama_lokasi || '';
        document.getElementById('loc_alamat').value = loc.alamat || '';
        document.getElementById('loc_buffer').value = loc.buffer_booking_menit || 30;
    } else {
        document.getElementById('modal-lokasi-title').textContent = 'Add Location';
        document.getElementById('loc_id').readOnly = false;
        document.getElementById('loc_buffer').value = 30;
    }
    document.getElementById('modal-lokasi').classList.remove('hidden');
}
function openEditZonaModal(z) {
    const baseUrl = "{{ url('/admin/master/zona') }}";
    document.getElementById('form-edit-zona').action = baseUrl + '/' + encodeURIComponent(z.id_zona) + '/update';
    document.getElementById('ez_area').value = z.id_area || '';
    document.getElementById('ez_nama').value = z.nama_zona || '';
    document.getElementById('ez_prio').value = z.prioritas_jarak_lobby || 1;
    document.getElementById('modal-edit-zona').classList.remove('hidden');
}
function fillVehicleForm(v) {
    document.getElementById('veh-form-title').textContent = 'Edit Vehicle';
    document.getElementById('v_plat').value = v.plat_formatted || v.plat_nomor_clean || '';
    document.getElementById('v_jenis').value = v.jenis_kendaraan || 'mobil';
    document.getElementById('v_warna').value = v.warna || '';
    document.getElementById('v_owner').value = v.id_owner_utama || '';
}
function resetVehicleForm() {
    document.getElementById('veh-form-title').textContent = 'Add Vehicle';
    document.getElementById('veh-form').reset();
}
function fillUserForm(u) {
    if (!u || u.role === 'owner') return;
    document.getElementById('user-form-title').textContent = 'Edit User';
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
    document.getElementById('user-form-title').textContent = 'Add User';
    document.getElementById('user-form').reset();
    document.getElementById('u_id_user').value = '';
    document.getElementById('u_aktif').checked = true;
}
(function () {
    const nfcInput = document.getElementById('u_nfc');
    const nfcStatus = document.getElementById('admin-nfc-status');
    if (!nfcInput) return;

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
                    nfcInput.value = d.uid;
                    nfcInput.classList.add('border-[#16A34A]', 'bg-[#F0FDF4]');
                    if (nfcStatus) {
                        nfcStatus.innerHTML = '<span class="w-1.5 h-1.5 rounded-full bg-[#16A34A]"></span> Captured: ' + d.uid;
                    }
                    setTimeout(() => nfcInput.classList.remove('border-[#16A34A]', 'bg-[#F0FDF4]'), 2500);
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
@endsection
