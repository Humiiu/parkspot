@extends('layouts.app')

@section('title', 'Gate In')

@section('content')
@php
    $shiftLabel = match($jadwal['nama_shift'] ?? null) {
        'Shift 1 Pagi' => 'Morning Shift',
        'Shift 2 Siang' => 'Afternoon Shift',
        default => $jadwal['nama_shift'] ?? 'Active Shift',
    };
@endphp
<div class="flex-1 grid grid-cols-1 xl:grid-cols-12">
    <div class="xl:col-span-8 px-6 lg:px-10 py-7 flex flex-col gap-6">
        <div class="flex flex-wrap items-center justify-between gap-4 border-b border-[#E4E4E7]">
            <div class="flex items-center gap-6">
                <a href="{{ route('pos.gate_in') }}" class="pb-3 text-[15px] font-bold text-[#1B365D] border-b-2 border-[#1B365D]">
                    Gate In
                </a>
                <a href="{{ route('pos.gate_out') }}" class="pb-3 text-[15px] font-medium text-[#52525B] hover:text-[#18181B] border-b-2 border-transparent">
                    Gate Out
                </a>
            </div>
            <div class="flex items-center gap-4 pb-2.5 text-xs text-[#52525B]">
                <span class="font-medium text-[#18181B]">{{ $lokasi['nama_lokasi'] ?? '-' }}</span>
                <span class="flex items-center gap-1.5">
                    <span class="w-2 h-2 rounded-full bg-[#16A34A]"></span>
                    <strong class="text-[#18181B]">{{ $shiftLabel }}</strong>
                    <span>· {{ ($jadwal['jam_mulai'] ?? '07:00') }}–{{ ($jadwal['jam_selesai'] ?? '15:00') }}</span>
                </span>
            </div>
        </div>

        @php
            $carAvail = (int)($capacity['mobil']['available'] ?? 0);
            $carTotal = (int)($capacity['mobil']['total'] ?? 0);
            $carFull = (bool)($capacity['mobil']['full'] ?? false);
            $motorAvail = (int)($capacity['motor']['available'] ?? 0);
            $motorTotal = (int)($capacity['motor']['total'] ?? 0);
            $motorFull = (bool)($capacity['motor']['full'] ?? false);
            $allFull = (bool)($capacity['all_full'] ?? false);
            $selectedVehicleType = old('jenis_kendaraan', 'mobil');
        @endphp

        <form method="POST" action="{{ route('pos.gate_in.post') }}" class="space-y-4">
            @csrf
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h1 class="text-lg font-bold text-[#18181B]">Vehicle Check-In</h1>
                <div class="flex flex-wrap items-center gap-2 text-xs font-semibold">
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full border {{ $carFull ? 'bg-[#FEF2F2] border-[#FECACA] text-[#B91C1C]' : 'bg-[#F0FDF4] border-[#BBF7D0] text-[#15803D]' }}">
                        <span class="w-1.5 h-1.5 rounded-full {{ $carFull ? 'bg-[#DC2626]' : 'bg-[#16A34A]' }}"></span>
                        Car: {{ $carFull ? 'FULL' : "{$carAvail}/{$carTotal} free" }}
                    </span>
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full border {{ $motorFull ? 'bg-[#FEF2F2] border-[#FECACA] text-[#B91C1C]' : 'bg-[#F0FDF4] border-[#BBF7D0] text-[#15803D]' }}">
                        <span class="w-1.5 h-1.5 rounded-full {{ $motorFull ? 'bg-[#DC2626]' : 'bg-[#16A34A]' }}"></span>
                        Motorcycle: {{ $motorFull ? 'FULL' : "{$motorAvail}/{$motorTotal} free" }}
                    </span>
                </div>
            </div>

            <div id="full-capacity-alert"
                 class="rounded-lg border border-[#FECACA] bg-[#FEF2F2] px-4 py-3 text-xs text-[#991B1B] {{ ($allFull || ($selectedVehicleType === 'mobil' && $carFull) || ($selectedVehicleType === 'motor' && $motorFull)) ? '' : 'hidden' }}">
                <strong class="font-bold">Parking Full:</strong>
                <span id="full-capacity-text">
                    @if($allFull)
                        All car and motorcycle slots are currently occupied. New guest check-ins are blocked; only existing Member Booking QR arrivals can be checked in.
                    @elseif($selectedVehicleType === 'motor' && $motorFull)
                        Motorcycle slots are full (0/{{ $motorTotal }}). New motorcycle guest check-ins are blocked until a slot opens.
                    @else
                        Car slots are full (0/{{ $carTotal }}). New car guest check-ins are blocked until a slot opens.
                    @endif
                </span>
            </div>

            <div class="flex flex-col sm:flex-row gap-3">
                <input id="input-plat-in" type="text" name="plat_or_qr" value="{{ old('plat_or_qr') }}" required autofocus
                       placeholder="B 1234 ABC"
                       class="flex-1 h-14 px-4 rounded-lg border-2 border-[#1B365D] bg-white font-mono-tabular text-[26px] font-bold uppercase tracking-wider text-[#18181B] focus:outline-none">
                <button type="button" onclick="focusQrBooking()"
                        class="h-14 px-5 rounded-lg border-[1.5px] border-[#8A8A93] bg-white hover:bg-[#F4F4F5] text-sm font-semibold text-[#18181B] whitespace-nowrap cursor-pointer">
                    Scan Booking QR
                </button>
            </div>

            <div class="flex items-center gap-3">
                <label class="cursor-pointer">
                    <input type="radio" name="jenis_kendaraan" value="mobil" {{ $selectedVehicleType !== 'motor' ? 'checked' : '' }} onchange="updateCapacityBanner('mobil')" class="peer sr-only">
                    <span class="inline-flex items-center gap-2 h-11 px-5 rounded-lg border-[1.5px] border-[#D4D4D8] text-sm font-medium text-[#52525B] peer-checked:bg-[#EEF2F6] peer-checked:border-[#1B365D] peer-checked:text-[#1B365D] peer-checked:font-bold">
                        <span>Car</span>
                        <span class="font-mono text-xs {{ $carFull ? 'text-[#B91C1C]' : 'text-[#15803D]' }}">{{ $carFull ? 'FULL' : "{$carAvail} free" }}</span>
                    </span>
                </label>
                <label class="cursor-pointer">
                    <input type="radio" name="jenis_kendaraan" value="motor" {{ $selectedVehicleType === 'motor' ? 'checked' : '' }} onchange="updateCapacityBanner('motor')" class="peer sr-only">
                    <span class="inline-flex items-center gap-2 h-11 px-5 rounded-lg border-[1.5px] border-[#D4D4D8] text-sm font-medium text-[#52525B] peer-checked:bg-[#EEF2F6] peer-checked:border-[#1B365D] peer-checked:text-[#1B365D] peer-checked:font-bold">
                        <span>Motorcycle</span>
                        <span class="font-mono text-xs {{ $motorFull ? 'text-[#B91C1C]' : 'text-[#15803D]' }}">{{ $motorFull ? 'FULL' : "{$motorAvail} free" }}</span>
                    </span>
                </label>
            </div>

            <button type="submit"
                    class="w-full h-12 rounded-lg bg-[#1B365D] hover:bg-[#14294A] text-white font-bold text-[15px] transition-colors cursor-pointer">
                Check In &amp; Assign Slot
            </button>
        </form>

        @if($receipt)
            <div class="py-4 border-y border-[#E4E4E7] flex flex-wrap items-center justify-between gap-4">
                <div class="flex items-center gap-5">
                    <span class="font-mono-tabular text-4xl font-bold text-[#1B365D]">{{ $receipt['id_slot'] }}</span>
                    <div class="border-l border-[#E4E4E7] pl-5">
                        <div class="text-sm font-bold text-[#18181B]">{{ $receipt['nama_area'] }} · {{ $receipt['nama_zona'] }}</div>
                        <div class="text-xs text-[#52525B] mt-0.5">
                            {{ $receipt['jenis_kendaraan'] }} ({{ $receipt['tipe_pengunjung'] }}) · In {{ $receipt['waktu_masuk'] }} WIB · Rp {{ number_format($tarifMobil['tarif_per_jam'] ?? 5000, 0, ',', '.') }}/hr
                        </div>
                        @if(!empty($receipt['relocated_from']))
                            <div class="text-xs font-semibold text-[#C2410C] mt-1">
                                Relocated from {{ $receipt['relocated_from'] }} (no extra charge)
                            </div>
                        @endif
                    </div>
                </div>
                <span class="text-xs font-semibold text-[#15803D] flex items-center gap-1.5">
                    <span class="w-2 h-2 rounded-full bg-[#16A34A]"></span>
                    Slot assigned
                </span>
            </div>
        @endif

        <div>
            <h2 class="text-base font-bold text-[#18181B] mb-2">Recent Entries This Shift</h2>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b border-[#E4E4E7] text-xs font-medium text-[#52525B]">
                            <th class="py-2.5 pr-4">Time</th>
                            <th class="py-2.5 pr-4">Plate</th>
                            <th class="py-2.5 pr-4">Type</th>
                            <th class="py-2.5 pr-4">Zone · Slot</th>
                            <th class="py-2.5 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E4E4E7] text-sm">
                        @forelse($recentEntries as $item)
                            <tr class="hover:bg-[#FAFAF9]">
                                <td class="py-3 pr-4 font-mono-tabular text-[#52525B]">{{ $item['jam_masuk_short'] }}</td>
                                <td class="py-3 pr-4 font-mono-tabular font-bold text-[#18181B]">{{ $item['plat_formatted'] }}</td>
                                <td class="py-3 pr-4 text-[#52525B]">
                                    {{ strtolower($item['jenis_kendaraan'] ?? 'mobil') === 'motor' ? 'Motorcycle' : 'Car' }} · {{ !empty($item['waktu_booking_mulai']) ? 'Member Booking' : (!empty($item['id_user']) ? 'Member' : 'Guest') }}
                                </td>
                                <td class="py-3 pr-4 text-[#18181B]">
                                    <div>{{ $item['nama_zona'] }} · <strong>{{ $item['id_slot'] }}</strong></div>
                                    @if(!empty($item['relocated_from']))
                                        <div class="text-xs font-medium text-[#C2410C]">Relocated from {{ $item['relocated_from'] }}</div>
                                    @endif
                                </td>
                                <td class="py-3 text-right">
                                    <button type="button"
                                            onclick="directPrintReceipt('{{ route('receipt.print', ['entry', $lokasi['id_lokasi'] ?? $user['assigned_id_lokasi'], $item['id_parkir'], 'reprint' => 1]) }}')"
                                            class="px-3 py-1.5 rounded-md border border-[#D4D4D8] hover:border-[#1B365D] text-xs font-bold text-[#1B365D] cursor-pointer">
                                        Reprint
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-8 text-center text-sm text-[#71717A]">No vehicles checked in during this shift yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="xl:col-span-4 bg-[#EFEFEC] border-l border-[#E4E4E7] px-8 py-7 flex flex-col items-center">
        <div class="w-full max-w-[340px]">
            <h2 class="text-sm font-bold text-[#18181B] mb-4">Ticket Preview</h2>

            @if($receipt)
                <div class="receipt-paper mx-auto w-[264px] text-[#18181B] font-mono-tabular shadow-xs">
                    <div class="px-5 py-4 text-center space-y-2">
                        @if(!empty($receipt['is_reprint']))
                            <div class="text-[11px] font-bold border border-[#18181B] inline-block px-2 py-0.5">[REPRINT]</div>
                        @endif
                        <div class="text-xs font-bold tracking-wider">PARKSPOT</div>
                        <div class="text-[10px] text-[#52525B]">{{ $receipt['nama_lokasi'] }}</div>
                        <div class="border-t border-dashed border-[#A1A1AA] my-2"></div>
                        <div class="text-[11px] font-bold">PARKING ENTRY TICKET</div>
                        <div class="text-[10px] text-[#52525B]">{{ $receipt['id_parkir'] }}</div>
                        <div class="border-t border-dashed border-[#A1A1AA] my-2"></div>
                        <div class="text-xl font-bold tracking-wider">{{ $receipt['plat_formatted'] }}</div>
                        <div class="text-[11px] text-[#52525B]">{{ $receipt['jenis_kendaraan'] }} · {{ $receipt['tipe_pengunjung'] }}</div>
                        <div class="text-[11px] font-semibold">{{ $receipt['nama_area'] }} / {{ $receipt['id_slot'] }}</div>
                        <div class="text-[10px] text-[#52525B]">{{ $receipt['waktu_masuk'] }} WIB</div>

                        @if(!empty($receipt['qr_data_uri']))
                            <img src="{{ $receipt['qr_data_uri'] }}" alt="Ticket QR" class="w-28 h-28 mx-auto my-2">
                        @endif

                        <div class="border-t border-dashed border-[#A1A1AA] my-2"></div>
                        <p class="text-[10px] text-[#52525B] leading-relaxed">
                            Keep this ticket until exit. If lost, provide your plate number at the exit gate.
                        </p>
                        <a href="{{ $receipt['guest_url'] }}" target="_blank" class="block text-[10px] text-[#2E5A88] underline pt-1">
                            Open digital ticket
                        </a>
                    </div>
                </div>

                <div class="mt-6 space-y-2.5">
                    <button type="button"
                            onclick="directPrintReceipt('{{ route('receipt.print', ['entry', $receipt['id_lokasi'], $receipt['id_parkir']]) }}')"
                            class="w-full h-12 rounded-lg bg-[#1B365D] hover:bg-[#14294A] text-white font-bold text-sm cursor-pointer">
                        Print Ticket
                    </button>
                    <a href="{{ route('receipt.pdf', ['entry', $receipt['id_lokasi'], $receipt['id_parkir']]) }}"
                       class="w-full h-11 rounded-lg border-[1.5px] border-[#8A8A93] bg-white hover:bg-[#F4F4F5] text-[#18181B] font-semibold text-sm flex items-center justify-center">
                        Download PDF
                    </a>
                </div>
            @else
                <div class="rounded-lg border border-dashed border-[#A1A1AA] bg-white/70 p-8 text-center text-xs text-[#52525B]">
                    Ticket preview will appear after a vehicle checks in.
                </div>
            @endif
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function focusQrBooking() {
        const el = document.getElementById('input-plat-in');
        el.value = '';
        el.placeholder = 'Scan Booking QR (BKG-...) or plate';
        el.focus();
    }

    function updateCapacityBanner(type) {
        const alertBox = document.getElementById('full-capacity-alert');
        const alertText = document.getElementById('full-capacity-text');
        if (!alertBox || !alertText) return;

        const carFull = {{ $carFull ? 'true' : 'false' }};
        const motorFull = {{ $motorFull ? 'true' : 'false' }};
        const allFull = {{ $allFull ? 'true' : 'false' }};

        if (allFull) {
            alertBox.classList.remove('hidden');
            alertText.textContent = 'All car and motorcycle slots are currently occupied. New guest check-ins are blocked; only existing Member Booking QR arrivals can be checked in.';
        } else if (type === 'motor' && motorFull) {
            alertBox.classList.remove('hidden');
            alertText.textContent = 'Motorcycle slots are full (0/{{ $motorTotal }}). New motorcycle guest check-ins are blocked until a slot opens.';
        } else if (type === 'mobil' && carFull) {
            alertBox.classList.remove('hidden');
            alertText.textContent = 'Car slots are full (0/{{ $carTotal }}). New car guest check-ins are blocked until a slot opens.';
        } else {
            alertBox.classList.add('hidden');
        }
    }
</script>
@endpush
