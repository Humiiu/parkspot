@php
    $fmtStatus = static fn(string $s, string $reason = '') => match ($s) {
        'selesai' => ['label' => 'Completed', 'class' => 'bg-[#F0FDF4] text-[#15803D] border-[#BBF7D0]'],
        'parkir' => ['label' => 'Parked', 'class' => 'bg-[#FEF2F2] text-[#B91C1C] border-[#FECACA]'],
        'booked' => ['label' => 'Booked', 'class' => 'bg-[#FFF7ED] text-[#C2410C] border-[#FED7AA]'],
        'menunggu_bayar' => ['label' => 'Pending Payment', 'class' => 'bg-[#FEF3C7] text-[#92400E] border-[#FDE68A]'],
        'batal' => [
            'label' => match ($reason) {
                'payment_timeout' => 'Expired (Unpaid)',
                'no_show' => 'Cancelled (No-Show)',
                default => 'Cancelled',
            },
            'class' => 'bg-[#F4F4F5] text-[#52525B] border-[#D4D4D8]',
        ],
        default => ['label' => ucfirst($s ?: 'Unknown'), 'class' => 'bg-[#F4F4F5] text-[#52525B] border-[#D4D4D8]'],
    };

    $fmtPay = static fn(string $m, string $statusBayar) => match ($m) {
        'tunai' => 'Cash',
        'qris' => 'QRIS',
        'booking_qris' => $statusBayar === 'lunas_qris' ? 'Booking QRIS' : 'Unpaid (QRIS)',
        'qris+tunai' => 'QRIS + Cash',
        default => $statusBayar === 'belum_bayar' ? 'Unpaid' : strtoupper($m ?: '—'),
    };

    $hasActiveFilter = ($filters['lokasi'] ?? 'ALL') !== 'ALL'
        || !empty($filters['tanggal_mulai'])
        || !empty($filters['tanggal_selesai'])
        || ($filters['status_parkir'] ?? 'ALL') !== 'ALL'
        || ($filters['metode_bayar'] ?? 'ALL') !== 'ALL'
        || ($filters['q'] ?? '') !== '';
@endphp

<div class="w-full px-6 lg:px-10 py-7 space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-[28px] font-bold tracking-tight text-[#18181B]">{{ $pageHeading }}</h1>
            <p class="text-xs text-[#52525B] mt-1">{{ $pageSubtitle }}</p>
        </div>
        <div class="flex items-center gap-2.5">
            @if(!empty($secondaryLinkRoute) && !empty($secondaryLinkLabel))
                <a href="{{ route($secondaryLinkRoute) }}"
                   class="h-10 px-4 rounded-lg border border-[#D4D4D8] bg-white hover:bg-[#FAFAF9] text-xs font-semibold text-[#18181B] inline-flex items-center">
                    {{ $secondaryLinkLabel }}
                </a>
            @endif
        </div>
    </div>

    {{-- KPI Summary --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="rounded-xl bg-white border border-[#E4E4E7] p-5">
            <div class="text-xs font-medium text-[#71717A]">Matched Transactions</div>
            <div class="font-mono-tabular text-2xl font-bold text-[#18181B] mt-1">
                {{ number_format($summary['total'], 0, ',', '.') }}
            </div>
            <div class="text-xs text-[#71717A] mt-1">
                {{ $summary['completed'] }} completed · {{ $summary['active'] }} active · {{ $summary['cancelled'] }} cancelled
            </div>
        </div>

        <div class="rounded-xl bg-white border border-[#E4E4E7] p-5">
            <div class="text-xs font-medium text-[#71717A]">Total Settled Revenue</div>
            <div class="font-mono-tabular text-2xl font-bold text-[#1B365D] mt-1">
                Rp {{ number_format($summary['total_revenue'], 0, ',', '.') }}
            </div>
            <div class="text-xs text-[#71717A] mt-1">From completed check-outs</div>
        </div>

        <div class="rounded-xl bg-white border border-[#E4E4E7] p-5">
            <div class="text-xs font-medium text-[#71717A]">Cash Payments</div>
            <div class="font-mono-tabular text-2xl font-bold text-[#18181B] mt-1">
                Rp {{ number_format($summary['total_cash'], 0, ',', '.') }}
            </div>
            <div class="text-xs text-[#71717A] mt-1">Collected at exit gate</div>
        </div>

        <div class="rounded-xl bg-white border border-[#E4E4E7] p-5">
            <div class="text-xs font-medium text-[#71717A]">Cashless QRIS</div>
            <div class="font-mono-tabular text-2xl font-bold text-[#15803D] mt-1">
                Rp {{ number_format($summary['total_qris'], 0, ',', '.') }}
            </div>
            <div class="text-xs text-[#71717A] mt-1">Settled via Midtrans QRIS</div>
        </div>
    </div>

    {{-- Filter Bar --}}
    <form method="GET" action="{{ route($routeName) }}" class="rounded-xl bg-white border border-[#E4E4E7] p-4 flex flex-wrap items-center gap-3">
        <select name="lokasi" aria-label="Filter by location" onchange="this.form.submit()" class="h-10 rounded-lg border border-[#D4D4D8] bg-white px-3 text-xs font-semibold text-[#18181B]">
            <option value="ALL" {{ ($filters['lokasi'] ?? 'ALL') === 'ALL' ? 'selected' : '' }}>All Locations</option>
            @foreach($locations as $lid => $loc)
                @if(is_array($loc))
                    <option value="{{ $lid }}" {{ ($filters['lokasi'] ?? 'ALL') === $lid ? 'selected' : '' }}>
                        {{ $loc['nama_lokasi'] ?? $lid }}
                    </option>
                @endif
            @endforeach
        </select>

        <input type="date" name="tanggal_mulai" aria-label="Start date" value="{{ $filters['tanggal_mulai'] ?? '' }}"
               class="h-10 rounded-lg border border-[#D4D4D8] bg-white px-3 text-xs font-semibold text-[#18181B]">
        <span class="text-xs text-[#71717A]">to</span>
        <input type="date" name="tanggal_selesai" aria-label="End date" value="{{ $filters['tanggal_selesai'] ?? '' }}"
               class="h-10 rounded-lg border border-[#D4D4D8] bg-white px-3 text-xs font-semibold text-[#18181B]">

        <select name="status" aria-label="Filter by parking status" onchange="this.form.submit()" class="h-10 rounded-lg border border-[#D4D4D8] bg-white px-3 text-xs font-semibold text-[#18181B]">
            <option value="ALL" {{ ($filters['status_parkir'] ?? 'ALL') === 'ALL' ? 'selected' : '' }}>All Statuses</option>
            <option value="selesai" {{ ($filters['status_parkir'] ?? '') === 'selesai' ? 'selected' : '' }}>Completed</option>
            <option value="parkir" {{ ($filters['status_parkir'] ?? '') === 'parkir' ? 'selected' : '' }}>Parked</option>
            <option value="booked" {{ ($filters['status_parkir'] ?? '') === 'booked' ? 'selected' : '' }}>Booked (Paid)</option>
            <option value="menunggu_bayar" {{ ($filters['status_parkir'] ?? '') === 'menunggu_bayar' ? 'selected' : '' }}>Pending Payment</option>
            <option value="batal" {{ ($filters['status_parkir'] ?? '') === 'batal' ? 'selected' : '' }}>Cancelled / Expired</option>
        </select>

        <select name="metode" aria-label="Filter by payment method" onchange="this.form.submit()" class="h-10 rounded-lg border border-[#D4D4D8] bg-white px-3 text-xs font-semibold text-[#18181B]">
            <option value="ALL" {{ ($filters['metode_bayar'] ?? 'ALL') === 'ALL' ? 'selected' : '' }}>All Methods</option>
            <option value="tunai" {{ ($filters['metode_bayar'] ?? '') === 'tunai' ? 'selected' : '' }}>Cash</option>
            <option value="qris" {{ ($filters['metode_bayar'] ?? '') === 'qris' ? 'selected' : '' }}>QRIS</option>
            <option value="qris+tunai" {{ ($filters['metode_bayar'] ?? '') === 'qris+tunai' ? 'selected' : '' }}>QRIS + Cash</option>
        </select>

        @if($hasActiveFilter)
            <a href="{{ route($routeName) }}"
               class="h-10 px-3 rounded-lg border border-[#D4D4D8] bg-white text-xs font-semibold text-[#52525B] inline-flex items-center hover:bg-[#FAFAF9]">
                Reset
            </a>
        @endif

        <div class="flex-1 min-w-[200px] flex gap-2 ml-auto">
            <input type="text" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Search ticket ID, plate, slot, or member..."
                   class="flex-1 h-10 rounded-lg border border-[#D4D4D8] px-3 text-xs focus:border-[#1B365D] focus:outline-none">
            <button type="submit" class="h-10 px-4 rounded-lg bg-[#1B365D] hover:bg-[#152B4A] text-white text-xs font-semibold cursor-pointer">
                Filter
            </button>
        </div>
    </form>

    {{-- Transactions Table --}}
    <div class="rounded-xl bg-white border border-[#E4E4E7] overflow-hidden">
        <div class="px-5 py-3.5 border-b border-[#E4E4E7] flex items-center justify-between">
            <h2 class="text-sm font-bold text-[#18181B]">Transaction Ledger</h2>
            <span class="text-xs text-[#71717A]">Showing {{ count($transactions) }} of {{ $totalMatched }} records</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-[#FAFAF9] text-xs font-semibold text-[#52525B] border-b border-[#E4E4E7]">
                    <tr>
                        <th class="px-5 py-3">Ticket &amp; Time</th>
                        <th class="px-4 py-3">Location &amp; Slot</th>
                        <th class="px-4 py-3">Vehicle &amp; Visitor</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3">Payment</th>
                        <th class="px-4 py-3 text-right">Amount</th>
                        <th class="px-5 py-3 text-right">Receipt</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#F4F4F5]">
                    @forelse($transactions as $trx)
                        @php $badge = $fmtStatus($trx['status_parkir'], $trx['alasan_batal']); @endphp
                        <tr class="hover:bg-[#FAFAF9]">
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <div class="font-mono-tabular text-xs font-bold text-[#18181B]">{{ $trx['id_parkir'] }}</div>
                                <div class="font-mono-tabular text-[11px] text-[#71717A] mt-0.5">
                                    In: {{ $trx['waktu_masuk_short'] }} · Out: {{ $trx['waktu_keluar_short'] }}
                                </div>
                            </td>
                            <td class="px-4 py-3.5 whitespace-nowrap">
                                <div class="text-xs font-semibold text-[#18181B]">{{ $trx['nama_lokasi'] }}</div>
                                <div class="text-[11px] text-[#52525B] mt-0.5">
                                    {{ $trx['nama_zona'] }} · <strong class="font-mono-tabular">{{ $trx['kode_slot'] }}</strong>
                                </div>
                            </td>
                            <td class="px-4 py-3.5 whitespace-nowrap">
                                <div class="font-mono-tabular text-xs font-bold text-[#18181B]">{{ $trx['plat_formatted'] }}</div>
                                <div class="text-[11px] text-[#52525B] mt-0.5">
                                    {{ $trx['jenis_kendaraan'] }} · {{ $trx['visitor_name'] }}
                                </div>
                            </td>
                            <td class="px-4 py-3.5 whitespace-nowrap">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold border {{ $badge['class'] }}">
                                    {{ $badge['label'] }}
                                </span>
                                @if($trx['durasi_jam'] > 0)
                                    <div class="text-[11px] text-[#71717A] mt-0.5">{{ $trx['durasi_jam'] }} {{ $trx['durasi_jam'] === 1 ? 'hr' : 'hrs' }}</div>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 whitespace-nowrap">
                                <div class="text-xs font-semibold text-[#18181B]">
                                    {{ $fmtPay($trx['metode_bayar'], $trx['status_bayar']) }}
                                </div>
                                <div class="text-[11px] mt-0.5 {{ $trx['status_bayar'] === 'belum_bayar' ? 'text-[#B45309]' : 'text-[#15803D]' }}">
                                    {{ $trx['status_bayar'] === 'belum_bayar' ? 'Unpaid' : 'Paid' }}
                                </div>
                            </td>
                            <td class="px-4 py-3.5 text-right whitespace-nowrap">
                                <div class="font-mono-tabular text-xs font-bold text-[#18181B]">
                                    Rp {{ number_format($trx['biaya_total'], 0, ',', '.') }}
                                </div>
                                @if($trx['denda_overstay'] > 0)
                                    <div class="font-mono-tabular text-[11px] text-[#B91C1C]">
                                        +Rp {{ number_format($trx['denda_overstay'], 0, ',', '.') }} overstay
                                    </div>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                @if($trx['has_exit'])
                                    <a href="{{ route('receipt.pdf', ['exit', $trx['id_lokasi'], $trx['id_parkir']]) }}"
                                       class="inline-flex items-center px-2.5 py-1 rounded-md border border-[#D4D4D8] hover:border-[#1B365D] text-[11px] font-semibold text-[#1B365D]">
                                        Exit PDF
                                    </a>
                                @elseif($trx['has_entry'])
                                    <a href="{{ route('receipt.pdf', ['entry', $trx['id_lokasi'], $trx['id_parkir']]) }}"
                                       class="inline-flex items-center px-2.5 py-1 rounded-md border border-[#D4D4D8] hover:border-[#1B365D] text-[11px] font-semibold text-[#52525B]">
                                        Entry PDF
                                    </a>
                                @else
                                    <span class="text-[11px] text-[#A1A1AA]">—</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-10 text-center text-xs text-[#71717A]">
                                No transactions found for this filter.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
