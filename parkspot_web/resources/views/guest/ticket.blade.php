@extends('layouts.guest')

@section('title', 'Karcis Digital — ' . $platFormatted)

@section('content')
{{-- HEADER BRANDING LOGO KONSEP 1 --}}
<header class="px-5 py-4 border-b border-[#E4E4E7] flex items-center justify-between gap-3 bg-white">
    <div class="flex items-center gap-2.5 min-w-0">
        <img src="{{ asset('images/logos/parkspot_pin_mark.svg') }}" alt="ParkSpot" class="w-[26px] h-[28px] shrink-0">
        <div class="min-w-0">
            <div class="text-sm font-bold text-[#1B365D] leading-tight truncate">{{ $lokasi['nama_lokasi'] ?? 'ParkSpot Mall' }}</div>
            <div class="font-mono text-[11px] text-[#71717A] truncate">{{ $trx['id_parkir'] }}</div>
        </div>
    </div>
    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-[#F0FDF4] text-[#15803D] border border-[#BBF7D0] shrink-0">
        <span class="w-1.5 h-1.5 rounded-full bg-[#16A34A]"></span>
        Sedang Parkir
    </span>
</header>

<main class="flex-1 px-5 py-6 flex flex-col justify-between gap-6">
    <div class="space-y-5">
        @if(session('error'))
            <div class="rounded-lg bg-[#FEF2F2] border border-[#FECACA] px-3.5 py-2.5 text-xs font-medium text-[#B91C1C]">
                {{ session('error') }}
            </div>
        @endif

        {{-- IDENTITAS PLAT & SLOT UTAMA --}}
        <div class="rounded-xl bg-[#FAFAF9] border border-[#E4E4E7] p-5 flex items-center justify-between gap-3">
            <div>
                <div class="text-[11px] font-semibold uppercase tracking-wide text-[#71717A]">Nomor Kendaraan</div>
                <div class="font-mono text-2xl font-bold text-[#18181B] tracking-tight mt-1">{{ $platFormatted }}</div>
                <div class="text-xs text-[#52525B] mt-1 capitalize">{{ $trx['jenis_kendaraan'] ?? 'Mobil' }} · Pengunjung Tamu</div>
            </div>
            <div class="text-center px-4 py-2.5 rounded-lg bg-[#1B365D] text-white shrink-0">
                <div class="text-[10px] uppercase tracking-wider text-white/75 font-medium">Slot</div>
                <div class="font-mono text-2xl font-bold leading-tight">{{ $trx['id_slot'] ?? '-' }}</div>
            </div>
        </div>

        {{-- INFO TERSTRUKTUR 2x2 --}}
        <div class="grid grid-cols-2 gap-3">
            <div class="rounded-lg border border-[#E4E4E7] px-3.5 py-3">
                <div class="text-[11px] text-[#71717A]">Area / Lantai</div>
                <div class="text-sm font-semibold text-[#18181B] mt-0.5 truncate">{{ $area['nama_area'] ?? '-' }}</div>
            </div>
            <div class="rounded-lg border border-[#E4E4E7] px-3.5 py-3">
                <div class="text-[11px] text-[#71717A]">Zona Parkir</div>
                <div class="text-sm font-semibold text-[#18181B] mt-0.5 truncate">{{ $zona['nama_zona'] ?? '-' }}</div>
            </div>
            <div class="rounded-lg border border-[#E4E4E7] px-3.5 py-3">
                <div class="text-[11px] text-[#71717A]">Waktu Masuk</div>
                <div class="font-mono text-sm font-semibold text-[#18181B] mt-0.5">
                    {{ !empty($trx['waktu_masuk']) ? \Carbon\Carbon::parse($trx['waktu_masuk'], 'Asia/Jakarta')->format('H:i') . ' WIB' : '-' }}
                </div>
            </div>
            <div class="rounded-lg border border-[#E4E4E7] px-3.5 py-3">
                <div class="text-[11px] text-[#71717A]">Durasi Berjalan</div>
                <div class="font-mono text-sm font-semibold text-[#18181B] mt-0.5">
                    {{ $bill['durasi_jam'] }} jam
                    @if(!empty($bill['durasi_menit']))
                        <span class="text-[11px] font-normal text-[#71717A]">({{ $bill['durasi_menit'] }} mnt)</span>
                    @endif
                </div>
            </div>
        </div>

        {{-- ARGO TAGIHAN BERJALAN --}}
        <div class="rounded-xl border border-[#1B365D]/20 bg-[#EEF2F6]/60 p-4 space-y-2.5">
            <div class="flex items-center justify-between text-xs text-[#52525B]">
                <span>Tarif {{ ucfirst($trx['jenis_kendaraan'] ?? 'mobil') }} ({{ $bill['durasi_jam'] }} jam × Rp {{ number_format($bill['tarif_per_jam'], 0, ',', '.') }})</span>
                <span class="font-mono font-semibold text-[#18181B]">Rp {{ number_format($bill['biaya_dasar'], 0, ',', '.') }}</span>
            </div>
            @if($bill['denda_overstay'] > 0)
                <div class="flex items-center justify-between text-xs text-[#B91C1C]">
                    <span>Denda Overstay</span>
                    <span class="font-mono font-semibold">Rp {{ number_format($bill['denda_overstay'], 0, ',', '.') }}</span>
                </div>
            @endif
            @if($bill['nominal_bayar_qris'] > 0)
                <div class="flex items-center justify-between text-xs text-[#15803D]">
                    <span>Sudah Dibayar (QRIS)</span>
                    <span class="font-mono font-semibold">-Rp {{ number_format($bill['nominal_bayar_qris'], 0, ',', '.') }}</span>
                </div>
            @endif
            <div class="pt-2.5 border-t border-[#1B365D]/15 flex items-baseline justify-between">
                <span class="text-xs font-semibold text-[#1B365D]">
                    {{ $bill['ada_selisih_qris'] ? 'Sisa Selisih Tagihan' : 'Total Tagihan Berjalan' }}
                </span>
                <span class="font-mono text-2xl font-bold text-[#1B365D]">
                    Rp {{ number_format($bill['sisa_tagihan'], 0, ',', '.') }}
                </span>
            </div>
            @if($bill['ada_selisih_qris'])
                <p class="text-[11px] text-[#C2410C] bg-[#FFF7ED] border border-[#FED7AA] rounded px-2.5 py-1.5">
                    Waktu parkir telah bertambah sejak pembayaran QRIS sebelumnya. Silakan lunasi sisa selisih jam di bawah atau di pos keluar.
                </p>
            @endif
        </div>
    </div>

    {{-- AKSI UTAMA TAMU --}}
    <div class="space-y-2.5 pt-2">
        <a href="{{ route('guest.qris', [$trx['id_lokasi'], $trx['id_parkir'], 't' => $token]) }}"
           class="w-full h-12 rounded-lg bg-[#1B365D] hover:bg-[#152B4A] text-white text-sm font-semibold flex items-center justify-center transition">
            {{ $bill['ada_selisih_qris'] ? 'Bayar Sisa via QRIS' : 'Bayar Sekarang via QRIS' }}
        </a>
        <a href="{{ route('guest.denah', [$trx['id_lokasi'], $trx['id_parkir'], 't' => $token]) }}"
           class="w-full h-11 rounded-lg bg-white hover:bg-[#FAFAF9] text-[#1B365D] border border-[#CBD5E1] text-sm font-semibold flex items-center justify-center transition">
            Lihat Denah Panduan (2×6)
        </a>
        <p class="text-[11px] text-[#71717A] text-center pt-1">
            Atau bayar tunai langsung dengan menunjukkan struk fisik kepada petugas di gerbang keluar.
        </p>
    </div>
</main>
@endsection
