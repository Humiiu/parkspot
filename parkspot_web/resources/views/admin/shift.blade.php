@extends('layouts.app')

@section('title', 'Shifts')

@section('content')
@php
    $fmtMethod = fn(?string $m) => match($m) {
        'nfc' => 'NFC Card',
        'password_darurat' => 'Emergency Password',
        'tutup_paksa' => 'Force Close',
        default => $m ?: '-',
    };
    $fmtShiftName = fn(?string $n) => match($n) {
        'Shift 1 Pagi' => 'Morning Shift',
        'Shift 2 Siang' => 'Afternoon Shift',
        default => $n ?: '-',
    };
@endphp
<div class="w-full px-6 lg:px-10 py-7 space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-[28px] font-bold tracking-tight text-[#18181B]">Shifts &amp; Schedules</h1>
        </div>
        <div class="flex flex-wrap items-center gap-3">
            <form method="GET" action="{{ route('admin.shift') }}" class="flex items-center gap-2">
                <input type="hidden" name="tab" value="{{ $tab }}">
                <label for="shift-lokasi" class="text-xs font-medium text-[#52525B]">Location:</label>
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
                + Add Schedule
            </button>
        </div>
    </div>

    <div class="flex items-center gap-7 border-b border-[#E4E4E7]">
        <a href="{{ route('admin.shift', ['lokasi' => $activeLocId, 'tab' => 'berjalan']) }}"
           class="pb-3 text-sm whitespace-nowrap border-b-[3px] {{ $tab === 'berjalan' ? 'border-[#1B365D] text-[#1B365D] font-bold' : 'border-transparent text-[#52525B] font-medium hover:text-[#18181B]' }}">
            Active Shifts &amp; Schedules ({{ count($activeShifts) }})
        </a>
        <a href="{{ route('admin.shift', ['lokasi' => $activeLocId, 'tab' => 'riwayat']) }}"
           class="pb-3 text-sm whitespace-nowrap border-b-[3px] {{ $tab === 'riwayat' ? 'border-[#1B365D] text-[#1B365D] font-bold' : 'border-transparent text-[#52525B] font-medium hover:text-[#18181B]' }}">
            Shift History ({{ count($historyShifts) }})
        </a>
    </div>

    @if($tab === 'berjalan')
        <div class="rounded-xl bg-white border border-[#E4E4E7] overflow-hidden">
            <div class="px-5 py-4 border-b border-[#E4E4E7] flex items-center justify-between">
                <h2 class="text-base font-bold text-[#18181B]">Active Shifts — {{ $locations[$activeLocId]['nama_lokasi'] ?? $activeLocId }}</h2>
                <span class="text-xs text-[#71717A]">Highlighted rows indicate emergency password check-in</span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-[#FAFAF9] text-xs font-semibold text-[#52525B] border-b border-[#E4E4E7]">
                        <tr>
                            <th class="px-5 py-3">Staff</th>
                            <th class="px-4 py-3">Shift ID</th>
                            <th class="px-4 py-3">Opened At</th>
                            <th class="px-4 py-3">Check-in Method</th>
                            <th class="px-4 py-3">Emergency Reason</th>
                            <th class="px-5 py-3 text-right">Actions</th>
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
                                        <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-[#FEE2E2] text-[#B91C1C]">Emergency Password</span>
                                    @else
                                        <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-[#F0FDF4] text-[#15803D]">NFC Card</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5 text-xs text-[#52525B]">{{ $s['alasan_absen_darurat'] ?: '—' }}</td>
                                <td class="px-5 py-3.5 text-right">
                                    <button type="button"
                                            onclick="openForceCloseModal('{{ $s['id_shift'] }}', '{{ addslashes($s['nama_petugas']) }}')"
                                            class="h-8 px-3 rounded-md border border-[#DC2626] bg-white hover:bg-[#FEF2F2] text-[#DC2626] text-xs font-semibold transition cursor-pointer">
                                        Force Close
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-5 py-8 text-center text-xs text-[#71717A]">No active shifts at this location.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="rounded-xl bg-white border border-[#E4E4E7] overflow-hidden">
            <div class="px-5 py-4 border-b border-[#E4E4E7]">
                <h2 class="text-base font-bold text-[#18181B]">Shift Schedules</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-[#FAFAF9] text-xs font-semibold text-[#52525B] border-b border-[#E4E4E7]">
                        <tr>
                            <th class="px-5 py-3">Date</th>
                            <th class="px-4 py-3">Shift</th>
                            <th class="px-4 py-3">Hours</th>
                            <th class="px-4 py-3">Assigned Staff</th>
                            <th class="px-5 py-3 text-center">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#F4F4F5]">
                        @forelse($schedules as $jid => $j)
                            @if(is_array($j))
                                <tr>
                                    <td class="px-5 py-3 font-mono text-xs text-[#52525B]">{{ $j['tanggal_tugas'] ?? '-' }}</td>
                                    <td class="px-4 py-3 font-semibold text-[#18181B]">{{ $fmtShiftName($j['nama_shift'] ?? null) }}</td>
                                    <td class="px-4 py-3 font-mono text-xs">{{ $j['jam_mulai'] ?? '-' }} – {{ $j['jam_selesai'] ?? '-' }}</td>
                                    <td class="px-4 py-3 font-medium text-[#18181B]">{{ $users[$j['id_petugas'] ?? '']['nama_lengkap'] ?? ($j['id_petugas'] ?? '-') }}</td>
                                    <td class="px-5 py-3 text-center">
                                        <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-[#EEF2F6] text-[#1B365D]">Scheduled</span>
                                    </td>
                                </tr>
                            @endif
                        @empty
                            <tr><td colspan="5" class="px-5 py-6 text-center text-xs text-[#71717A]">No shift schedules yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @else
        <div class="rounded-xl bg-white border border-[#E4E4E7] overflow-hidden">
            <div class="px-5 py-4 border-b border-[#E4E4E7] flex items-center justify-between">
                <h2 class="text-base font-bold text-[#18181B]">Closed Shifts</h2>
                <span class="text-xs text-[#71717A]">Cash reconciliation &amp; force-closed shifts</span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-[#FAFAF9] text-xs font-semibold text-[#52525B] border-b border-[#E4E4E7]">
                        <tr>
                            <th class="px-5 py-3">Staff &amp; Shift</th>
                            <th class="px-4 py-3">Open / Close Method</th>
                            <th class="px-4 py-3 text-right">Expected Cash</th>
                            <th class="px-4 py-3 text-right">Counted Cash</th>
                            <th class="px-4 py-3 text-right">Variance</th>
                            <th class="px-5 py-3">Notes</th>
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
                                    <div>In: <span class="font-semibold">{{ $fmtMethod($s['metode_absen_buka'] ?? null) }}</span></div>
                                    <div>Out: <span class="font-semibold">{{ $fmtMethod($s['metode_absen_tutup'] ?? null) }}</span></div>
                                </td>
                                <td class="px-4 py-3.5 text-right font-mono text-xs font-semibold">
                                    Rp {{ number_format((int)($s['total_tunai_sistem'] ?? 0), 0, ',', '.') }}
                                </td>
                                <td class="px-4 py-3.5 text-right font-mono text-xs font-semibold">
                                    Rp {{ number_format((int)($s['uang_fisik_setor'] ?? 0), 0, ',', '.') }}
                                </td>
                                <td class="px-4 py-3.5 text-right font-mono text-xs font-bold {{ $selisih !== 0 ? 'text-[#DC2626]' : 'text-[#15803D]' }}">
                                    @if($selisih === 0)
                                        Rp 0 (Balanced)
                                    @else
                                        {{ $selisih > 0 ? '+' : '-' }}Rp {{ number_format(abs($selisih), 0, ',', '.') }}
                                    @endif
                                </td>
                                <td class="px-5 py-3.5 text-xs text-[#52525B]">
                                    {{ trim(($s['alasan_absen_darurat'] ?? '') . ' ' . ($s['catatan_berita_acara'] ?? '')) ?: '—' }}
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-5 py-8 text-center text-xs text-[#71717A]">No closed shifts yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</div>

<div id="modal-jadwal" class="hidden fixed inset-0 z-50 bg-black/40 flex items-center justify-center p-4">
    <div class="w-full max-w-md rounded-xl bg-white border border-[#E4E4E7] p-6 space-y-4 shadow-xl">
        <div class="flex items-center justify-between">
            <h3 class="text-lg font-bold text-[#18181B]">Add Shift Schedule</h3>
            <button type="button" onclick="document.getElementById('modal-jadwal').classList.add('hidden')" class="text-[#71717A] hover:text-[#18181B] text-sm font-semibold cursor-pointer">Close</button>
        </div>
        <form method="POST" action="{{ route('admin.shift.jadwal') }}" class="space-y-3">
            @csrf
            <input type="hidden" name="id_lokasi" value="{{ $activeLocId }}">
            <div>
                <label class="block text-xs font-semibold text-[#52525B] mb-1">Staff ({{ $locations[$activeLocId]['nama_lokasi'] ?? $activeLocId }})</label>
                <select name="id_petugas" required class="w-full h-10 rounded-lg border border-[#D4D4D8] px-3 text-sm bg-white">
                    @forelse($petugasList as $pid => $p)
                        <option value="{{ $p['id_user'] ?? $pid }}">{{ $p['nama_lengkap'] ?? $pid }}</option>
                    @empty
                        <option value="">No active staff assigned to this location</option>
                    @endforelse
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-[#52525B] mb-1">Date</label>
                <input type="date" name="tanggal_tugas" required value="{{ $today }}" class="w-full h-10 rounded-lg border border-[#D4D4D8] px-3 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-[#52525B] mb-1">Shift Session</label>
                <select name="nama_shift" required onchange="syncShiftHours(this.value)" class="w-full h-10 rounded-lg border border-[#D4D4D8] px-3 text-sm bg-white">
                    <option value="Shift 1 Pagi">Morning Shift (07:00 – 15:00)</option>
                    <option value="Shift 2 Siang">Afternoon Shift (15:00 – 23:00)</option>
                </select>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-[#52525B] mb-1">Start Time</label>
                    <input type="time" name="jam_mulai" id="adm_jam_mulai" required value="07:00" class="w-full h-10 rounded-lg border border-[#D4D4D8] px-3 font-mono text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-[#52525B] mb-1">End Time</label>
                    <input type="time" name="jam_selesai" id="adm_jam_selesai" required value="15:00" class="w-full h-10 rounded-lg border border-[#D4D4D8] px-3 font-mono text-sm">
                </div>
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="document.getElementById('modal-jadwal').classList.add('hidden')" class="h-10 px-4 rounded-lg border border-[#D4D4D8] text-xs font-semibold text-[#52525B] cursor-pointer">Cancel</button>
                <button type="submit" class="h-10 px-5 rounded-lg bg-[#1B365D] hover:bg-[#152B4A] text-white text-xs font-semibold cursor-pointer">Save Schedule</button>
            </div>
        </form>
    </div>
</div>

<div id="modal-force-close" class="hidden fixed inset-0 z-50 bg-black/40 flex items-center justify-center p-4">
    <div class="w-full max-w-md rounded-xl bg-white border border-[#E4E4E7] p-6 space-y-4 shadow-xl">
        <div class="flex items-center justify-between">
            <h3 class="text-lg font-bold text-[#DC2626]">Force Close Shift</h3>
            <button type="button" onclick="document.getElementById('modal-force-close').classList.add('hidden')" class="text-[#71717A] hover:text-[#18181B] text-sm font-semibold cursor-pointer">Close</button>
        </div>
        <p class="text-xs text-[#52525B]">This will force close <strong id="fc_petugas_name" class="text-[#18181B]">-</strong>'s shift and record an alert in the Activity Log.</p>
        <form method="POST" action="{{ route('admin.shift.force_close') }}" class="space-y-3">
            @csrf
            <input type="hidden" name="id_lokasi" value="{{ $activeLocId }}">
            <input type="hidden" name="id_shift" id="fc_shift_id">
            <div>
                <label class="block text-xs font-semibold text-[#52525B] mb-1">Counted Cash in Drawer (Rp — Optional)</label>
                <input type="number" name="uang_fisik_setor" min="0" placeholder="Enter counted cash amount"
                       class="w-full h-10 rounded-lg border border-[#D4D4D8] px-3 font-mono text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-[#52525B] mb-1">Reason (Required)</label>
                <textarea name="alasan" required minlength="5" rows="3" placeholder="e.g., Staff left early due to illness, cash drawer counted by supervisor."
                          class="w-full rounded-lg border border-[#D4D4D8] p-3 text-sm"></textarea>
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="document.getElementById('modal-force-close').classList.add('hidden')" class="h-10 px-4 rounded-lg border border-[#D4D4D8] text-xs font-semibold text-[#52525B] cursor-pointer">Cancel</button>
                <button type="submit" class="h-10 px-5 rounded-lg bg-[#DC2626] hover:bg-[#B91C1C] text-white text-xs font-semibold cursor-pointer">Confirm Force Close</button>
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
