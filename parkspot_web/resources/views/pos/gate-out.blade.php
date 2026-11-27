@extends('layouts.app')

@section('title', 'Pos Gerbang Keluar')

@section('content')
<div class="flex-1 grid grid-cols-1 xl:grid-cols-12">
    {{-- AREA KERJA KIRI (A2b v2) --}}
    <div class="xl:col-span-8 px-6 lg:px-10 py-7 flex flex-col gap-6">
        {{-- BARIS SUB-TAB & KONTEKS --}}
        <div class="flex flex-wrap items-center justify-between gap-4 border-b border-[#E4E4E7]">
            <div class="flex items-center gap-6">
                <a href="{{ route('pos.gate_in') }}" class="pb-3 text-[15px] font-medium text-[#52525B] hover:text-[#18181B] border-b-2 border-transparent">
                    Gerbang Masuk
                </a>
                <a href="{{ route('pos.gate_out') }}" class="pb-3 text-[15px] font-bold text-[#1B365D] border-b-2 border-[#1B365D]">
                    Gerbang Keluar
                </a>
            </div>
            <div class="flex items-center gap-4 pb-2.5 text-xs text-[#52525B]">
                <span class="font-medium text-[#18181B]">🔒 {{ $lokasi['nama_lokasi'] ?? '-' }}</span>
                <span class="flex items-center gap-1.5">
                    <span class="w-2 h-2 rounded-full bg-[#16A34A]"></span>
                    <strong class="text-[#18181B]">{{ $jadwal['nama_shift'] ?? 'Shift Aktif' }}</strong>
                    <span>· {{ ($jadwal['jam_mulai'] ?? '07:00') }}–{{ ($jadwal['jam_selesai'] ?? '15:00') }}</span>
                </span>
            </div>
        </div>

        {{-- DUA KOLOM: IDENTIFIKASI & PEMBAYARAN --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
            {{-- KOLOM IDENTIFIKASI --}}
            <div class="lg:col-span-7 space-y-4">
                <h1 class="text-lg font-bold text-[#18181B]">Proses kendaraan keluar</h1>

                <form method="GET" action="{{ route('pos.gate_out') }}" class="flex gap-2.5">
                    <button type="submit"
                            class="h-14 px-4 rounded-lg bg-[#EEF2F6] border-[1.5px] border-[#1B365D] text-[#1B365D] font-bold text-sm whitespace-nowrap cursor-pointer">
                        Pindai QR
                    </button>
                    <input type="text" name="q" value="{{ $lookupQuery }}" autofocus
                           placeholder="Scan ID Tiket / ketik pelat (misal B 1234 ABC)"
                           class="flex-1 h-14 px-4 rounded-lg border-2 border-[#18181B] bg-white font-mono-tabular text-xl font-bold uppercase text-[#18181B] focus:outline-none">
                </form>
                <p class="text-xs text-[#52525B]">
                    Karcis kertas hilang atau rusak? Ketik langsung pelat nomor di kolom kanan lalu tekan Enter.
                </p>

                @if($lookupQuery !== '' && !$activeLookup)
                    <div class="rounded-lg border-l-4 border-[#DC2626] bg-[#FEF2F2] p-3.5 text-xs font-medium text-[#991B1B]">
                        Data kendaraan aktif tidak ditemukan untuk "<strong>{{ $lookupQuery }}</strong>".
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
                                    {{ ucfirst($activeLookup['jenis_kendaraan'] ?? 'mobil') }} · {{ !empty($activeLookup['id_user']) ? 'Member' : 'Tamu' }}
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
                                <div class="text-[#52525B]">Masuk</div>
                                <div class="font-bold text-[#18181B] mt-0.5">{{ \Carbon\Carbon::parse($activeLookup['waktu_masuk'], 'Asia/Jakarta')->format('H:i') }} WIB</div>
                            </div>
                            <div>
                                <div class="text-[#52525B]">Keluar</div>
                                <div class="font-bold text-[#18181B] mt-0.5">{{ \Carbon\Carbon::now('Asia/Jakarta')->format('H:i') }} WIB</div>
                            </div>
                            <div>
                                <div class="text-[#52525B]">Durasi</div>
                                <div class="font-bold text-[#18181B] mt-0.5">{{ $lookupBill['durasi_jam'] }} jam</div>
                            </div>
                        </div>

                        {{-- PERINGATAN SELISIH JAM QRIS (UJI-21) --}}
                        @if($lookupBill['ada_selisih_qris'])
                            <div class="rounded-lg border-l-4 border-[#92400E] bg-[#FEF3C7] p-3.5 text-xs font-medium text-[#92400E] leading-relaxed">
                                Sudah bayar QRIS <strong>Rp {{ number_format($lookupBill['nominal_bayar_qris'], 0, ',', '.') }}</strong>.
                                Waktu keluar melewati jam dibayar — tagih selisih <strong>Rp {{ number_format($lookupBill['sisa_tagihan'], 0, ',', '.') }}</strong> sebelum buka palang.
                            </div>
                        @elseif($lookupBill['sisa_tagihan'] === 0)
                            <div class="rounded-lg border-l-4 border-[#16A34A] bg-[#F0FDF4] p-3.5 text-xs font-medium text-[#15803D]">
                                Tagihan sudah lunas via QRIS (Rp {{ number_format($lookupBill['nominal_bayar_qris'], 0, ',', '.') }}). Siap buka palang.
                            </div>
                        @endif
                    </div>
                @endif
            </div>

            {{-- KOLOM PEMBAYARAN --}}
            <div class="lg:col-span-5">
                @if($activeLookup && $lookupBill)
                    <form method="POST" action="{{ route('pos.gate_out.post') }}" class="space-y-5">
                        @csrf
                        <input type="hidden" name="query" value="{{ $activeLookup['id_parkir'] }}">

                        <div>
                            <div class="text-xs font-medium text-[#52525B]">
                                {{ $lookupBill['ada_selisih_qris'] ? 'Sisa tagihan selisih' : ($lookupBill['sisa_tagihan'] === 0 ? 'Status pembayaran' : 'Total tagihan parkir') }}
                            </div>
                            <div class="font-mono-tabular text-[34px] font-bold text-[#18181B] leading-tight mt-1">
                                Rp {{ number_format($lookupBill['sisa_tagihan'], 0, ',', '.') }}
                            </div>
                            <div class="text-xs text-[#52525B] mt-1">
                                Total Rp {{ number_format($lookupBill['biaya_total'], 0, ',', '.') }}
                                @if($lookupBill['nominal_bayar_qris'] > 0)
                                    · Sudah bayar QRIS Rp {{ number_format($lookupBill['nominal_bayar_qris'], 0, ',', '.') }}
                                @endif
                            </div>
                        </div>

                        @if($lookupBill['sisa_tagihan'] > 0)
                            <div>
                                <div class="text-xs font-medium text-[#52525B] mb-2">Metode pembayaran</div>
                                <div class="grid grid-cols-2 gap-3">
                                    <label class="cursor-pointer">
                                        <input type="radio" name="metode_bayar" value="tunai" checked class="peer sr-only">
                                        <span class="flex items-center justify-center h-11 rounded-lg border-[1.5px] border-[#D4D4D8] text-sm font-medium text-[#52525B] peer-checked:bg-[#EEF2F6] peer-checked:border-[#1B365D] peer-checked:text-[#1B365D] peer-checked:font-bold">
                                            Tunai
                                        </span>
                                    </label>
                                    <label class="cursor-pointer">
                                        <input type="radio" name="metode_bayar" value="qris" class="peer sr-only">
                                        <span class="flex items-center justify-center h-11 rounded-lg border-[1.5px] border-[#D4D4D8] text-sm font-medium text-[#52525B] peer-checked:bg-[#EEF2F6] peer-checked:border-[#1B365D] peer-checked:text-[#1B365D] peer-checked:font-bold">
                                            QRIS Loket
                                        </span>
                                    </label>
                                </div>
                            </div>
                        @else
                            <input type="hidden" name="metode_bayar" value="qris">
                        @endif

                        <button type="submit"
                                class="w-full h-12 rounded-lg bg-[#1B365D] hover:bg-[#14294A] text-white font-bold text-[15px] cursor-pointer">
                            Konfirmasi Lunas &amp; Buka Palang
                        </button>
                    </form>
                @else
                    <div class="h-full rounded-lg border border-dashed border-[#D4D4D8] bg-[#FAFAF9] p-6 flex flex-col justify-center text-center text-xs text-[#71717A]">
                        Pindai QR karcis atau ketik pelat nomor di kolom kiri untuk menampilkan rincian tagihan keluar.
                        <div class="mt-3 text-[#52525B]">Contoh uji cepat: <a href="{{ route('pos.gate_out', ['q' => 'B1234ABC']) }}" class="text-[#2E5A88] font-mono-tabular underline">B 1234 ABC</a> (Selisih QRIS)</div>
                    </div>
                @endif
            </div>
        </div>

        {{-- TABEL KENDARAAN KELUAR SHIFT INI (TANPA KOLOM NOMINAL DEMI BLIND CASH CLOSING!) --}}
        <div class="pt-2">
            <h2 class="text-base font-bold text-[#18181B] mb-2">Kendaraan keluar shift ini</h2>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b border-[#E4E4E7] text-xs font-medium text-[#52525B]">
                            <th class="py-2.5 pr-4">Jam</th>
                            <th class="py-2.5 pr-4">Pelat</th>
                            <th class="py-2.5 pr-4">Zona · Slot</th>
                            <th class="py-2.5 pr-4">Metode</th>
                            <th class="py-2.5 pr-4">Status</th>
                            <th class="py-2.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E4E4E7] text-sm">
                        @forelse($recentExits as $ex)
                            <tr class="hover:bg-[#FAFAF9]">
                                <td class="py-3 pr-4 font-mono-tabular text-[#52525B]">{{ $ex['jam_keluar_short'] }}</td>
                                <td class="py-3 pr-4 font-mono-tabular font-bold text-[#18181B]">{{ $ex['plat_formatted'] }}</td>
                                <td class="py-3 pr-4 text-[#18181B]">{{ $ex['nama_zona'] }} · {{ $ex['id_slot'] }}</td>
                                <td class="py-3 pr-4 text-[#18181B] uppercase text-xs font-semibold">{{ $ex['metode_bayar'] ?: 'TUNAI' }}</td>
                                <td class="py-3 pr-4">
                                    <span class="inline-flex items-center gap-1.5 text-xs font-medium text-[#15803D]">
                                        <span class="w-1.5 h-1.5 rounded-full bg-[#16A34A]"></span> Lunas
                                    </span>
                                </td>
                                <td class="py-3 text-right">
                                    <button type="button"
                                            onclick="directPrintReceipt('{{ route('receipt.print', ['exit', $lokasi['id_lokasi'] ?? $user['assigned_id_lokasi'], $ex['id_parkir'], 'reprint' => 1]) }}')"
                                            class="px-3 py-1.5 rounded-md border border-[#D4D4D8] hover:border-[#1B365D] text-xs font-bold text-[#1B365D] cursor-pointer">
                                        Cetak ulang
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-8 text-center text-sm text-[#71717A]">Belum ada kendaraan keluar pada shift ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- PANEL KANAN: PRATINJAU STRUK KELUAR 58MM (#EFEFEC) --}}
    <div class="xl:col-span-4 bg-[#EFEFEC] border-l border-[#E4E4E7] px-8 py-7 flex flex-col items-center">
        <div class="w-full max-w-[340px]">
            <h2 class="text-sm font-bold text-[#18181B] mb-4">Pratinjau struk keluar (58mm)</h2>

            @if($exitReceipt)
                <div class="receipt-paper mx-auto w-[264px] text-[#18181B] font-mono-tabular shadow-xs">
                    <div class="px-5 py-4 space-y-2 text-xs">
                        @if(!empty($exitReceipt['is_reprint']))
                            <div class="text-center"><span class="text-[11px] font-bold border border-[#18181B] px-2 py-0.5">[CETAK ULANG]</span></div>
                        @endif
                        <div class="text-center font-bold">PARKSPOT</div>
                        <div class="text-center text-[10px] text-[#52525B]">{{ $exitReceipt['nama_lokasi'] }}</div>
                        <div class="border-t border-dashed border-[#A1A1AA]"></div>
                        <div class="text-center text-[11px] font-bold">STRUK KELUAR PARKIR</div>
                        <div class="text-center text-[10px] text-[#52525B]">{{ $exitReceipt['id_parkir'] }}</div>
                        <div class="border-t border-dashed border-[#A1A1AA]"></div>
                        <div class="text-center text-xl font-bold">{{ $exitReceipt['plat_formatted'] }}</div>

                        <div class="pt-1 space-y-1 text-[11px]">
                            <div class="flex justify-between"><span>Tarif Total</span><span class="font-bold">Rp {{ number_format($exitReceipt['biaya_total'], 0, ',', '.') }}</span></div>
                            @if($exitReceipt['nominal_bayar_qris'] > 0 && $exitReceipt['sisa_tunai'] > 0)
                                <div class="flex justify-between"><span>Bayar QRIS</span><span>-Rp {{ number_format($exitReceipt['nominal_bayar_qris'], 0, ',', '.') }}</span></div>
                                <div class="flex justify-between font-bold"><span>Selisih</span><span>Rp {{ number_format($exitReceipt['sisa_tunai'], 0, ',', '.') }}</span></div>
                            @endif
                            <div class="flex justify-between font-bold"><span>Metode</span><span>{{ $exitReceipt['metode_bayar'] }} LUNAS</span></div>
                        </div>

                        <div class="border-t border-dashed border-[#A1A1AA]"></div>
                        <div class="text-center text-[10px] text-[#52525B]">Terima kasih, hati-hati di jalan.</div>
                    </div>
                </div>

                <div class="mt-6 space-y-2.5">
                    <button type="button"
                            onclick="directPrintReceipt('{{ route('receipt.print', ['exit', $exitReceipt['id_lokasi'], $exitReceipt['id_parkir']]) }}')"
                            class="w-full h-12 rounded-lg bg-[#1B365D] hover:bg-[#14294A] text-white font-bold text-sm cursor-pointer">
                        Cetak Struk (58mm)
                    </button>
                    <a href="{{ route('receipt.pdf', ['exit', $exitReceipt['id_lokasi'], $exitReceipt['id_parkir']]) }}"
                       class="w-full h-11 rounded-lg border-[1.5px] border-[#8A8A93] bg-white hover:bg-[#F4F4F5] text-[#18181B] font-semibold text-sm flex items-center justify-center">
                        Unduh PDF
                    </a>
                </div>
            @else
                <div class="rounded-lg border border-dashed border-[#A1A1AA] bg-white/70 p-8 text-center text-xs text-[#52525B]">
                    Struk bukti bayar 58mm akan tampil di sini setelah kendaraan keluar dikonfirmasi lunas.
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
