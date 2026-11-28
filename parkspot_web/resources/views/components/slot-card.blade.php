@php
    $status = $slot['status_lampu'] ?? 'hijau';
    $isOverstay = !empty($slot['is_overstay']);
    $showPlate = $showPlate ?? true;

    if ($status === 'hijau') {
        $bgClass = 'bg-[#F0FDF4] border-[#4ADE80]';
        $codeClass = 'text-[#15803D]';
        $dotClass = 'bg-[#16A34A]';
        $statusText = 'Available';
    } elseif ($status === 'oranye') {
        $bgClass = 'bg-[#FFF7ED] border-[#FB923C]';
        $codeClass = 'text-[#C2410C]';
        $dotClass = 'bg-[#EA580C]';
        $statusText = 'Booked';
    } elseif ($isOverstay) {
        $bgClass = 'bg-[#FEE2E2] border-[#DC2626]';
        $codeClass = 'text-[#991B1B]';
        $dotClass = 'bg-[#DC2626]';
        $statusText = 'Overstay';
    } else {
        $bgClass = 'bg-[#FEF2F2] border-[#F87171]';
        $codeClass = 'text-[#B91C1C]';
        $dotClass = 'bg-[#EF4444]';
        $statusText = 'Occupied';
    }

    $visitorLabel = ($slot['tipe_pengunjung'] ?? '') === 'Tamu' ? 'Guest' : ($slot['tipe_pengunjung'] ?? '');
@endphp

<div class="rounded-lg border-[1.5px] p-3.5 min-h-[112px] flex flex-col justify-between transition {{ $bgClass }}">
    <div class="flex items-start justify-between gap-2">
        <span class="font-mono text-base font-bold leading-none {{ $codeClass }}">{{ $slot['id_slot'] ?? '-' }}</span>
        @if($isOverstay)
            <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-bold bg-[#DC2626] text-white leading-none">
                Overstay
            </span>
        @else
            <span class="w-2.5 h-2.5 rounded-full shrink-0 mt-0.5 {{ $dotClass }}"></span>
        @endif
    </div>

    <div class="mt-2 space-y-1">
        @if($status === 'hijau')
            <div class="text-xs font-medium text-[#15803D]">Available</div>
        @elseif($status === 'oranye')
            @if($showPlate && !empty($slot['plat_formatted']))
                <div class="font-mono text-xs font-bold text-[#18181B] truncate">{{ $slot['plat_formatted'] }}</div>
            @endif
            <div class="text-[11px] font-medium text-[#C2410C]">
                Booked {{ !empty($slot['waktu_booking_short']) ? $slot['waktu_booking_short'] : '' }}
            </div>
        @else
            @if($showPlate && !empty($slot['plat_formatted']))
                <div class="font-mono text-xs font-bold text-[#18181B] truncate">{{ $slot['plat_formatted'] }}</div>
            @endif
            <div class="flex items-center justify-between text-[11px] {{ $isOverstay ? 'text-[#991B1B] font-semibold' : 'text-[#52525B]' }}">
                <span>
                    @if($isOverstay && !empty($slot['overstay_minutes']))
                        +{{ $slot['overstay_minutes'] }} min
                    @elseif(!empty($slot['waktu_masuk_short']))
                        In {{ $slot['waktu_masuk_short'] }}
                    @else
                        {{ $statusText }}
                    @endif
                </span>
                @if($visitorLabel !== '')
                    <span class="text-[10px] px-1.5 py-0.5 rounded bg-white/80 text-[#52525B] font-medium">{{ $visitorLabel }}</span>
                @endif
            </div>
            @if(!empty($slot['relocated_from']))
                <div class="text-[10px] font-medium text-[#1B365D] bg-white/80 rounded px-1.5 py-0.5 truncate" title="Relocated from {{ $slot['relocated_from'] }}">
                    Moved from {{ $slot['relocated_from'] }}
                </div>
            @endif
        @endif
    </div>
</div>
