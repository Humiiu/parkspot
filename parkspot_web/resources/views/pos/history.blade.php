@extends('layouts.app')

@section('title', 'Transaction History')

@section('content')
@php
    $shiftLabel = match($jadwal['nama_shift'] ?? null) {
        'Shift 1 Pagi' => 'Morning Shift',
        'Shift 2 Siang' => 'Afternoon Shift',
        default => $jadwal['nama_shift'] ?? 'Active Shift',
    };
    $fmtPay = static fn(?string $m, string $statusBayar) => match(strtolower((string)$m)) {
        'tunai' => 'CASH',
        'qris' => 'QRIS',
        'booking_qris' => $statusBayar === 'lunas_qris' ? 'BOOKING QRIS' : 'UNPAID',
        'qris+tunai' => 'QRIS + CASH',
        default => $statusBayar === 'belum_bayar' ? 'UNPAID' : strtoupper((string)$m ?: 'CASH'),
    };
@endphp
<div class="w-full px-6 lg:px-10 py-7 space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4 border-b border-[#E4E4E7] pb-4">
        <div>
            <h1 class="text-[28px] font-bold tracking-tight text-[#18181B]">Shift Transaction History</h1>
            <p class="text-xs text-[#52525B] mt-1">
                Separate log of entries and check-outs during your active shift. Cash amounts remain hidden until shift closing.
            </p>
        </div>
        <div class="flex items-center gap-4 text-xs text-[#52525B]">
            <span class="font-medium text-[#18181B]">{{ $lokasi['nama_lokasi'] ?? '-' }}</span>
            <span class="flex items-center gap-1.5">
                <span class="w-2 h-2 rounded-full bg-[#16A34A]"></span>
                <strong class="text-[#18181B]">{{ $shiftLabel }}</strong>
                <span>· {{ ($jadwal['jam_mulai'] ?? '07:00') }}–{{ ($jadwal['jam_selesai'] ?? '15:00') }}</span>
            </span>
        </div>
    </div>

    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="inline-flex rounded-lg border border-[#E4E4E7] bg-[#FAFAF9] p-1">
            @foreach(['all' => 'All Shift Activity', 'entries' => 'Entries', 'exits' => 'Check-Outs'] as $key => $label)
                <a href="{{ route('pos.history', ['tab' => $key, 'q' => $search]) }}"
                   class="px-3.5 py-1.5 rounded-md text-xs font-semibold transition {{ $direction === $key ? 'bg-[#1B365D] text-white' : 'text-[#52525B] hover:text-[#18181B]' }}">
                    {{ $label }}
                </a>
            @endforeach
        </div>

        <form method="GET" action="{{ route('pos.history') }}" class="flex items-center gap-2">
            <input type="hidden" name="tab" value="{{ $direction }}">
            <input type="text" name="q" value="{{ $search }}" placeholder="Search plate, ticket ID, or slot..."
                   class="h-10 w-64 rounded-lg border border-[#D4D4D8] bg-white px-3 text-xs focus:border-[#1B365D] focus:outline-none">
            <button type="submit" class="h-10 px-4 rounded-lg bg-[#1B365D] hover:bg-[#14294A] text-white text-xs font-semibold cursor-pointer">
                Search
            </button>
            @if($search !== '')
                <a href="{{ route('pos.history', ['tab' => $direction]) }}"
                   class="h-10 px-3 rounded-lg border border-[#D4D4D8] bg-white text-xs font-semibold text-[#52525B] inline-flex items-center">
                    Reset
                </a>
            @endif
        </form>
    </div>

    <div class="rounded-xl bg-white border border-[#E4E4E7] overflow-hidden">
        <div class="px-5 py-3.5 border-b border-[#E4E4E7] flex items-center justify-between">
            <h2 class="text-sm font-bold text-[#18181B]">Transactions This Shift</h2>
            <span class="text-xs text-[#71717A]">{{ $totalMatched }} {{ $totalMatched === 1 ? 'record' : 'records' }}</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead class="bg-[#FAFAF9] border-b border-[#E4E4E7] text-xs font-semibold text-[#52525B]">
                    <tr>
                        <th class="px-5 py-3">Time</th>
                        <th class="px-4 py-3">Ticket ID</th>
                        <th class="px-4 py-3">Plate</th>
                        <th class="px-4 py-3">Type</th>
                        <th class="px-4 py-3">Zone · Slot</th>
                        <th class="px-4 py-3">Payment</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-5 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#F4F4F5] text-sm">
                    @forelse($transactions as $item)
                        @php
                            $isCompleted = $item['status_parkir'] === 'selesai';
                            $timeLabel = $isCompleted
                                ? 'Out ' . $item['jam_keluar_short']
                                : 'In ' . $item['jam_masuk_short'];
                        @endphp
                        <tr class="hover:bg-[#FAFAF9]">
                            <td class="px-5 py-3.5 font-mono-tabular text-xs text-[#52525B] whitespace-nowrap">{{ $timeLabel }}</td>
                            <td class="px-4 py-3.5 font-mono-tabular text-xs text-[#18181B] whitespace-nowrap">{{ $item['id_parkir'] }}</td>
                            <td class="px-4 py-3.5 font-mono-tabular font-bold text-[#18181B] whitespace-nowrap">{{ $item['plat_formatted'] }}</td>
                            <td class="px-4 py-3.5 text-xs text-[#52525B] whitespace-nowrap">
                                {{ $item['jenis_kendaraan'] }} · {{ $item['visitor_type'] }}
                            </td>
                            <td class="px-4 py-3.5 text-xs text-[#18181B] whitespace-nowrap">
                                {{ $item['nama_zona'] }} · <strong class="font-mono-tabular">{{ $item['kode_slot'] }}</strong>
                                @if(!empty($item['relocated_from']))
                                    <div class="text-[11px] font-medium text-[#C2410C]">Relocated from {{ $item['relocated_from'] }}</div>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 text-xs font-semibold text-[#18181B] whitespace-nowrap">
                                {{ $fmtPay($item['metode_bayar'], $item['status_bayar']) }}
                            </td>
                            <td class="px-4 py-3.5 whitespace-nowrap">
                                @if($isCompleted)
                                    <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-[#15803D]">
                                        <span class="w-1.5 h-1.5 rounded-full bg-[#16A34A]"></span> Checked Out
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-[#B91C1C]">
                                        <span class="w-1.5 h-1.5 rounded-full bg-[#DC2626]"></span> Parked
                                    </span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-right whitespace-nowrap space-x-1.5">
                                @if($item['has_entry'])
                                    <button type="button"
                                            onclick="directPrintReceipt('{{ route('receipt.print', ['entry', $item['id_lokasi'], $item['id_parkir'], 'reprint' => 1]) }}')"
                                            class="px-2.5 py-1.5 rounded-md border border-[#D4D4D8] hover:border-[#1B365D] text-xs font-bold text-[#1B365D] cursor-pointer">
                                        Reprint Entry
                                    </button>
                                @endif
                                @if($item['has_exit'])
                                    <button type="button"
                                            onclick="directPrintReceipt('{{ route('receipt.print', ['exit', $item['id_lokasi'], $item['id_parkir'], 'reprint' => 1]) }}')"
                                            class="px-2.5 py-1.5 rounded-md border border-[#1B365D] bg-[#EEF2F6] hover:bg-[#1B365D] hover:text-white text-xs font-bold text-[#1B365D] transition-colors cursor-pointer">
                                        Reprint Exit
                                    </button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-5 py-10 text-center text-sm text-[#71717A]">
                                No transactions recorded during this shift yet.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
