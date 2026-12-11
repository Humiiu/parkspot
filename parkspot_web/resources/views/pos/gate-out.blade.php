@extends('layouts.app')

@section('title', 'Gate Out')

@section('content')
@php
    $shiftLabel = match($jadwal['nama_shift'] ?? null) {
        'Shift 1 Pagi' => 'Morning Shift',
        'Shift 2 Siang' => 'Afternoon Shift',
        default => $jadwal['nama_shift'] ?? 'Active Shift',
    };
    $fmtPay = fn(?string $m) => match(strtolower((string)$m)) {
        'tunai' => 'CASH',
        'qris' => 'QRIS',
        'qris+tunai' => 'QRIS + CASH',
        default => strtoupper((string)$m ?: 'CASH'),
    };
@endphp
<div class="flex-1 grid grid-cols-1 xl:grid-cols-12">
    <div class="xl:col-span-8 px-6 lg:px-10 py-7 flex flex-col gap-6">
        <div class="flex flex-wrap items-center justify-between gap-4 border-b border-[#E4E4E7]">
            <div class="flex items-center gap-6">
                <a href="{{ route('pos.gate_in') }}" class="pb-3 text-[15px] font-medium text-[#52525B] hover:text-[#18181B] border-b-2 border-transparent">
                    Gate In
                </a>
                <a href="{{ route('pos.gate_out') }}" class="pb-3 text-[15px] font-bold text-[#1B365D] border-b-2 border-[#1B365D]">
                    Gate Out
                </a>
            </div>
            <div class="flex items-center gap-4 pb-2.5 text-xs text-[#52525B]">
                <span class="font-medium text-[#18181B]">{{ $lokasi['nama_lokasi'] ?? '-' }}</span>
                <span class="flex items-center gap-1.5">
                    <span class="w-2 h-2 rounded-full bg-[#16A34A]"></span>
                    <strong class="text-[#18181B]">{{ $shiftLabel }}</strong>
                    <span>{{ ($jadwal['jam_mulai'] ?? '07:00') }}-{{ ($jadwal['jam_selesai'] ?? '15:00') }}</span>
                </span>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
            <div class="lg:col-span-7 space-y-4">
                <h1 class="text-lg font-bold text-[#18181B]">Vehicle Check-Out</h1>

                <form method="GET" action="{{ route('pos.gate_out') }}" class="flex gap-2.5">
                    <button type="submit"
                            class="h-14 px-4 rounded-lg bg-[#EEF2F6] border-[1.5px] border-[#1B365D] text-[#1B365D] font-bold text-sm whitespace-nowrap cursor-pointer">
                        Scan QR
                    </button>
                    <input type="text" name="q" value="{{ $lookupQuery }}" autofocus
                           placeholder="Scan ticket QR or enter plate number"
                           class="flex-1 h-14 px-4 rounded-lg border-2 border-[#18181B] bg-white font-mono-tabular text-xl font-bold uppercase text-[#18181B] focus:outline-none">
                </form>
                <p class="text-xs text-[#52525B]">
                    Lost ticket? Enter the license plate number and press Enter.
                </p>

                @if($lookupQuery !== '' && !$activeLookup)
                    <div class="rounded-lg border-l-4 border-[#DC2626] bg-[#FEF2F2] p-3.5 text-xs font-medium text-[#991B1B]">
                        No active vehicle found for "<strong>{{ $lookupQuery }}</strong>".
                    </div>
                @endif

                @if($activeLookup && $lookupBill)
                    <div class="border-t border-[#E4E4E7] pt-4 space-y-4">
                        <div class="flex items-center justify-between gap-3">
                            <div class="flex items-center gap-3">
                                <span class="px-2.5 py-1 rounded-md bg-[#18181B] text-white font-mono-tabular text-base font-bold">
                                    {{ $activeLookup['plat_formatted'] }}
                                </span>
                                <span class="text-sm font-medium text-[#18181B]">
                                    {{ strtolower($activeLookup['jenis_kendaraan'] ?? 'mobil') === 'motor' ? 'Motorcycle' : 'Car' }} · {{ !empty($activeLookup['id_user']) ? 'Member' : 'Guest' }}
                                </span>
                            </div>
                            <span class="font-mono-tabular text-xs text-[#52525B]">{{ $activeLookup['id_parkir'] }}</span>
                        </div>

                        <div class="grid grid-cols-4 gap-3 text-xs">
                            <div>
                                <div class="text-[#52525B]">Slot</div>
                                <div class="font-bold text-[#18181B] mt-0.5">{{ $activeLookup['id_slot'] }}</div>
                            </div>
                            <div>
                                <div class="text-[#52525B]">Check-In</div>
                                <div class="font-bold text-[#18181B] mt-0.5">{{ \Carbon\Carbon::parse($activeLookup['waktu_masuk'], 'Asia/Jakarta')->format('H:i') }} WIB</div>
                            </div>
                            <div>
                                <div class="text-[#52525B]">Check-Out</div>
                                <div class="font-bold text-[#18181B] mt-0.5">{{ \Carbon\Carbon::now('Asia/Jakarta')->format('H:i') }} WIB</div>
                            </div>
                            <div>
                                <div class="text-[#52525B]">Duration</div>
                                <div class="font-bold text-[#18181B] mt-0.5">{{ $lookupBill['durasi_jam'] }} {{ $lookupBill['durasi_jam'] === 1 ? 'hr' : 'hrs' }}</div>
                            </div>
                        </div>

                        @if($lookupBill['ada_selisih_qris'])
                            <div class="rounded-lg border-l-4 border-[#92400E] bg-[#FEF3C7] p-3.5 text-xs font-medium text-[#92400E] leading-relaxed">
                                Paid via QRIS: <strong>Rp {{ number_format($lookupBill['nominal_bayar_qris'], 0, ',', '.') }}</strong>.
                                Parking exceeded paid hours — collect remaining balance of <strong>Rp {{ number_format($lookupBill['sisa_tagihan'], 0, ',', '.') }}</strong> before opening the barrier.
                            </div>
                        @elseif($lookupBill['sisa_tagihan'] === 0)
                            <div class="rounded-lg border-l-4 border-[#16A34A] bg-[#F0FDF4] p-3.5 text-xs font-medium text-[#15803D]">
                                Already paid in full via QRIS (Rp {{ number_format($lookupBill['nominal_bayar_qris'], 0, ',', '.') }}). Ready to open barrier.
                            </div>
                        @endif
                    </div>
                @endif
            </div>

            <div class="lg:col-span-5">
                @if($activeLookup && $lookupBill)
                    <form method="POST" action="{{ route('pos.gate_out.post') }}" class="space-y-5">
                        @csrf
                        <input type="hidden" name="query" value="{{ $activeLookup['id_parkir'] }}">

                        <div>
                            <div class="text-xs font-medium text-[#52525B]">
                                {{ $lookupBill['ada_selisih_qris'] ? 'Remaining Balance' : ($lookupBill['sisa_tagihan'] === 0 ? 'Payment Status' : 'Total Due') }}
                            </div>
                            <div class="font-mono-tabular text-[34px] font-bold text-[#18181B] leading-tight mt-1">
                                Rp {{ number_format($lookupBill['sisa_tagihan'], 0, ',', '.') }}
                            </div>
                            <div class="text-xs text-[#52525B] mt-1">
                                Total Rp {{ number_format($lookupBill['biaya_total'], 0, ',', '.') }}
                                @if($lookupBill['nominal_bayar_qris'] > 0)
                                    · Paid QRIS Rp {{ number_format($lookupBill['nominal_bayar_qris'], 0, ',', '.') }}
                                @endif
                            </div>
                        </div>

                        @if($lookupBill['sisa_tagihan'] > 0)
                            <div class="space-y-3">
                                <input type="hidden" name="metode_bayar" value="tunai">
                                <div class="rounded-lg border border-[#D4D4D8] bg-[#FAFAF9] p-3 text-xs text-[#52525B] space-y-2">
                                    <div class="font-semibold text-[#18181B]">Cash Settlement at Gate</div>
                                    <p class="leading-relaxed">
                                        Collect cash from the visitor, or let them pay via verified Midtrans QRIS and refresh status below.
                                    </p>
                                    <div class="flex flex-wrap items-center gap-2 pt-1">
                                        @if(!empty($activeLookup['guest_token']))
                                            <a href="{{ route('guest.qris', [$activeLookup['id_lokasi'], $activeLookup['id_parkir'], 't' => $activeLookup['guest_token']]) }}"
                                               target="_blank"
                                               class="inline-flex items-center px-3 py-1.5 rounded-md border border-[#1B365D] bg-white hover:bg-[#EEF2F6] text-[11px] font-semibold text-[#1B365D]">
                                                Show Midtrans QRIS
                                            </a>
                                        @endif
                                        <a href="{{ route('pos.gate_out', ['q' => $activeLookup['id_parkir'], 'refresh' => 1]) }}"
                                           class="inline-flex items-center px-3 py-1.5 rounded-md border border-[#D4D4D8] bg-white hover:bg-[#F4F4F5] text-[11px] font-semibold text-[#18181B]">
                                            Refresh QRIS Status
                                        </a>
                                    </div>
                                </div>
                            </div>
                        @else
                            <input type="hidden" name="metode_bayar" value="qris">
                        @endif

                        <button type="submit"
                                class="w-full h-12 rounded-lg bg-[#1B365D] hover:bg-[#14294A] text-white font-bold text-[15px] cursor-pointer">
                            {{ $lookupBill['sisa_tagihan'] > 0 ? 'Collect Cash & Open Gate' : 'Confirm QRIS Paid & Open Gate' }}
                        </button>
                    </form>
                @else
                    <div class="h-full rounded-lg border border-dashed border-[#D4D4D8] bg-[#FAFAF9] p-6 flex flex-col justify-center text-center text-xs text-[#71717A]">
                        Scan a ticket QR or enter a license plate to view parking charges.
                    </div>
                @endif
            </div>
        </div>

        <div class="pt-2">
            <h2 class="text-base font-bold text-[#18181B] mb-2">Recent Exits This Shift</h2>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b border-[#E4E4E7] text-xs font-medium text-[#52525B]">
                            <th class="py-2.5 pr-4">Time</th>
                            <th class="py-2.5 pr-4">Plate</th>
                            <th class="py-2.5 pr-4">Zone · Slot</th>
                            <th class="py-2.5 pr-4">Method</th>
                            <th class="py-2.5 pr-4">Status</th>
                            <th class="py-2.5 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E4E4E7] text-sm">
                        @forelse($recentExits as $ex)
                            <tr class="hover:bg-[#FAFAF9]">
                                <td class="py-3 pr-4 font-mono-tabular text-[#52525B]">{{ $ex['jam_keluar_short'] }}</td>
                                <td class="py-3 pr-4 font-mono-tabular font-bold text-[#18181B]">{{ $ex['plat_formatted'] }}</td>
                                <td class="py-3 pr-4 text-[#18181B]">{{ $ex['nama_zona'] }} · {{ $ex['id_slot'] }}</td>
                                <td class="py-3 pr-4 text-[#18181B] uppercase text-xs font-semibold">{{ $fmtPay($ex['metode_bayar'] ?? 'tunai') }}</td>
                                <td class="py-3 pr-4">
                                    <span class="inline-flex items-center gap-1.5 text-xs font-medium text-[#15803D]">
                                        <span class="w-1.5 h-1.5 rounded-full bg-[#16A34A]"></span> Paid
                                    </span>
                                </td>
                                <td class="py-3 text-right">
                                    <button type="button"
                                            onclick="directPrintReceipt('{{ route('receipt.print', ['exit', $lokasi['id_lokasi'] ?? $user['assigned_id_lokasi'], $ex['id_parkir'], 'reprint' => 1]) }}')"
                                            class="px-3 py-1.5 rounded-md border border-[#D4D4D8] hover:border-[#1B365D] text-xs font-bold text-[#1B365D] cursor-pointer">
                                        Reprint
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-8 text-center text-sm text-[#71717A]">No vehicles checked out during this shift yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="xl:col-span-4 bg-[#EFEFEC] border-l border-[#E4E4E7] px-8 py-7 flex flex-col items-center">
        <div class="w-full max-w-[340px]">
            <h2 class="text-sm font-bold text-[#18181B] mb-4">Receipt Preview</h2>

            @if($exitReceipt)
                <div class="receipt-paper mx-auto w-[264px] text-[#18181B] font-mono-tabular shadow-xs">
                    <div class="px-5 py-4 space-y-2 text-xs">
                        @if(!empty($exitReceipt['is_reprint']))
                            <div class="text-center"><span class="text-[11px] font-bold border border-[#18181B] px-2 py-0.5">[REPRINT]</span></div>
                        @endif
                        <div class="text-center font-bold">PARKSPOT</div>
                        <div class="text-center text-[10px] text-[#52525B]">{{ $exitReceipt['nama_lokasi'] }}</div>
                        <div class="border-t border-dashed border-[#A1A1AA]"></div>
                        <div class="text-center text-[11px] font-bold">PARKING EXIT RECEIPT</div>
                        <div class="text-center text-[10px] text-[#52525B]">{{ $exitReceipt['id_parkir'] }}</div>
                        <div class="border-t border-dashed border-[#A1A1AA]"></div>
                        <div class="text-center text-xl font-bold">{{ $exitReceipt['plat_formatted'] }}</div>

                        <div class="pt-1 space-y-1 text-[11px]">
                            <div class="flex justify-between"><span>Total Fee</span><span class="font-bold">Rp {{ number_format($exitReceipt['biaya_total'], 0, ',', '.') }}</span></div>
                            @if($exitReceipt['nominal_bayar_qris'] > 0 && $exitReceipt['sisa_tunai'] > 0)
                                <div class="flex justify-between"><span>Paid QRIS</span><span>-Rp {{ number_format($exitReceipt['nominal_bayar_qris'], 0, ',', '.') }}</span></div>
                                <div class="flex justify-between font-bold"><span>Balance</span><span>Rp {{ number_format($exitReceipt['sisa_tunai'], 0, ',', '.') }}</span></div>
                            @endif
                            <div class="flex justify-between font-bold"><span>Method</span><span>{{ $exitReceipt['metode_bayar'] }} PAID</span></div>
                        </div>

                        <div class="border-t border-dashed border-[#A1A1AA]"></div>
                        <div class="text-center text-[10px] text-[#52525B]">Thank you. Drive safely.</div>
                    </div>
                </div>

                <div class="mt-6 space-y-2.5">
                    <button type="button"
                            onclick="directPrintReceipt('{{ route('receipt.print', ['exit', $exitReceipt['id_lokasi'], $exitReceipt['id_parkir']]) }}')"
                            class="w-full h-12 rounded-lg bg-[#1B365D] hover:bg-[#14294A] text-white font-bold text-sm cursor-pointer">
                        Print Receipt
                    </button>
                    <a href="{{ route('receipt.pdf', ['exit', $exitReceipt['id_lokasi'], $exitReceipt['id_parkir']]) }}"
                       class="w-full h-11 rounded-lg border-[1.5px] border-[#8A8A93] bg-white hover:bg-[#F4F4F5] text-[#18181B] font-semibold text-sm flex items-center justify-center">
                        Download PDF
                    </a>
                </div>
            @else
                <div class="rounded-lg border border-dashed border-[#A1A1AA] bg-white/70 p-8 text-center text-xs text-[#52525B]">
                    Payment receipt will appear after a vehicle check-out is confirmed.
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
