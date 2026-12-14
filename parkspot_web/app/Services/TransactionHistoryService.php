<?php

namespace App\Services;

use Carbon\Carbon;

class TransactionHistoryService
{
    public function __construct(
        protected FirebaseService $firebase,
        protected ParkingService $parkingService
    ) {}

    /**
     * Ambil daftar riwayat transaksi parkir (trx_parkir) terpisah dari log aktivitas sistem.
     */
    public function query(array $filters = []): array
    {
        $filterLokasi = trim((string)($filters['lokasi'] ?? 'ALL')) ?: 'ALL';
        $tanggalMulai = trim((string)($filters['tanggal_mulai'] ?? ''));
        $tanggalSelesai = trim((string)($filters['tanggal_selesai'] ?? ''));
        $filterStatus = trim((string)($filters['status_parkir'] ?? 'ALL')) ?: 'ALL';
        $filterMetode = trim((string)($filters['metode_bayar'] ?? 'ALL')) ?: 'ALL';
        $shiftId = trim((string)($filters['shift_id'] ?? ''));
        $direction = trim((string)($filters['direction'] ?? 'all')) ?: 'all';
        $search = strtolower(trim((string)($filters['q'] ?? '')));
        $limit = max(1, (int)($filters['limit'] ?? 100));

        $boot = $this->firebase->getMany(['master_lokasi', 'master_user']);
        $locations = $boot['master_lokasi'] ?? [];
        $users = $boot['master_user'] ?? [];

        $targetLocs = ($filterLokasi !== 'ALL' && isset($locations[$filterLokasi]))
            ? [$filterLokasi]
            : array_keys(array_filter($locations, fn($l) => is_array($l)));

        $batchPaths = [];
        foreach ($targetLocs as $locId) {
            $batchPaths[] = "trx_parkir/{$locId}";
            $batchPaths[] = "master_slot_parkir/{$locId}";
            $batchPaths[] = "master_zona_parkir/{$locId}";
        }
        if (!empty($batchPaths)) {
            $this->firebase->getMany($batchPaths);
        }

        $items = [];
        $summary = [
            'total' => 0,
            'completed' => 0,
            'active' => 0,
            'pending_payment' => 0,
            'cancelled' => 0,
            'total_revenue' => 0,
            'total_cash' => 0,
            'total_qris' => 0,
        ];

        foreach ($targetLocs as $locId) {
            $this->parkingService->syncLocationState($locId);

            $locInfo = $locations[$locId] ?? [];
            $trxList = $this->firebase->get("trx_parkir/{$locId}") ?? [];
            $slots = $this->firebase->get("master_slot_parkir/{$locId}") ?? [];
            $zones = $this->firebase->get("master_zona_parkir/{$locId}") ?? [];

            foreach ($trxList as $idParkir => $trx) {
                if (!is_array($trx)) continue;

                $statusParkir = (string)($trx['status_parkir'] ?? '');
                $statusBayar = (string)($trx['status_bayar'] ?? 'belum_bayar');
                $metodeBayar = strtolower((string)($trx['metode_bayar'] ?? ''));
                $idShiftMasuk = (string)($trx['id_shift_masuk'] ?? '');
                $idShiftKeluar = (string)($trx['id_shift_keluar'] ?? '');

                // Filter shift untuk Petugas POS
                if ($shiftId !== '') {
                    $inThisShift = $idShiftMasuk === $shiftId;
                    $outThisShift = $idShiftKeluar === $shiftId && $statusParkir === 'selesai';
                    if ($direction === 'entries' && !$inThisShift) continue;
                    if ($direction === 'exits' && !$outThisShift) continue;
                    if ($direction === 'all' && !$inThisShift && !$outThisShift) continue;
                }

                // Tentukan timestamp acuan transaksi
                $sortTs = (string)(
                    ($trx['waktu_keluar'] ?? '')
                    ?: (($trx['waktu_masuk'] ?? '')
                    ?: (($trx['created_at'] ?? '')
                    ?: ($trx['waktu_booking_mulai'] ?? '')))
                );
                $dateKey = strlen($sortTs) >= 10 ? substr($sortTs, 0, 10) : '';

                if ($tanggalMulai !== '' && ($dateKey === '' || $dateKey < $tanggalMulai)) continue;
                if ($tanggalSelesai !== '' && ($dateKey === '' || $dateKey > $tanggalSelesai)) continue;

                if ($filterStatus !== 'ALL' && $statusParkir !== $filterStatus) continue;
                if ($filterMetode !== 'ALL') {
                    if ($filterMetode === 'qris') {
                        if (!in_array($metodeBayar, ['qris', 'booking_qris'], true)) continue;
                    } elseif ($metodeBayar !== $filterMetode) {
                        continue;
                    }
                }

                $platClean = (string)($trx['plat_nomor_clean'] ?? '');
                $platFormatted = FirebaseService::formatPlate($platClean);
                $slotId = (string)($trx['id_slot'] ?? '');
                $slotInfo = $slots[$slotId] ?? [];
                $zonaInfo = $zones[$slotInfo['id_zona'] ?? ''] ?? [];
                $namaZona = (string)($zonaInfo['nama_zona'] ?? ($slotInfo['id_zona'] ?? '-'));
                $namaLokasi = (string)($locInfo['nama_lokasi'] ?? $locId);

                $userId = (string)($trx['id_user'] ?? '');
                $userInfo = $userId !== '' ? ($users[$userId] ?? []) : [];
                $visitorName = !empty($userInfo['nama_lengkap'])
                    ? (string)$userInfo['nama_lengkap']
                    : ($userId !== '' ? $userId : 'Guest');
                $visitorType = !empty($trx['waktu_booking_mulai'])
                    ? 'Member Booking'
                    : ($userId !== '' ? 'Member' : 'Guest');

                if ($search !== '') {
                    $haystack = strtolower(implode(' ', [
                        $trx['id_parkir'] ?? $idParkir,
                        $platClean,
                        $platFormatted,
                        $slotId,
                        $namaZona,
                        $namaLokasi,
                        $visitorName,
                        $statusParkir,
                        $metodeBayar,
                    ]));
                    if (!str_contains($haystack, $search)) continue;
                }

                $biayaTotal = (int)($trx['biaya_total'] ?? 0);
                $nominalQris = (int)($trx['nominal_bayar_qris'] ?? 0);

                // Agregasi ringkasan keuangan (hanya untuk transaksi lunas/selesai)
                $summary['total']++;
                if ($statusParkir === 'selesai') {
                    $summary['completed']++;
                    $summary['total_revenue'] += $biayaTotal;
                    if ($metodeBayar === 'qris' || $metodeBayar === 'booking_qris') {
                        $summary['total_qris'] += $biayaTotal;
                    } elseif ($metodeBayar === 'qris+tunai') {
                        $qrisPart = min($biayaTotal, $nominalQris);
                        $summary['total_qris'] += $qrisPart;
                        $summary['total_cash'] += max(0, $biayaTotal - $qrisPart);
                    } else {
                        $summary['total_cash'] += $biayaTotal;
                    }
                } elseif (in_array($statusParkir, ['parkir', 'booked'], true)) {
                    $summary['active']++;
                } elseif ($statusParkir === 'menunggu_bayar') {
                    $summary['pending_payment']++;
                } elseif ($statusParkir === 'batal') {
                    $summary['cancelled']++;
                }

                $fmtShort = static function (?string $iso): string {
                    if (empty($iso)) return '—';
                    try {
                        return Carbon::parse($iso, 'Asia/Jakarta')->format('d/m H:i');
                    } catch (\Throwable) {
                        return '—';
                    }
                };
                $fmtTime = static function (?string $iso): string {
                    if (empty($iso)) return '—';
                    try {
                        return Carbon::parse($iso, 'Asia/Jakarta')->format('H:i');
                    } catch (\Throwable) {
                        return '—';
                    }
                };

                $items[] = [
                    'id_parkir' => (string)($trx['id_parkir'] ?? $idParkir),
                    'id_lokasi' => $locId,
                    'nama_lokasi' => $namaLokasi,
                    'id_slot' => $slotId,
                    'kode_slot' => (string)($slotInfo['kode_slot'] ?? $slotId),
                    'nama_zona' => $namaZona,
                    'plat_nomor_clean' => $platClean,
                    'plat_formatted' => $platFormatted,
                    'jenis_kendaraan' => strtolower((string)($trx['jenis_kendaraan'] ?? 'mobil')) === 'motor' ? 'Motorcycle' : 'Car',
                    'visitor_name' => $visitorName,
                    'visitor_type' => $visitorType,
                    'waktu_booking_short' => $fmtShort($trx['waktu_booking_mulai'] ?? null),
                    'waktu_masuk_short' => $fmtShort($trx['waktu_masuk'] ?? null),
                    'waktu_keluar_short' => $fmtShort($trx['waktu_keluar'] ?? null),
                    'jam_masuk_short' => $fmtTime($trx['waktu_masuk'] ?? null),
                    'jam_keluar_short' => $fmtTime($trx['waktu_keluar'] ?? null),
                    'sort_ts' => $sortTs,
                    'durasi_jam' => (int)($trx['durasi_jam'] ?? 0),
                    'biaya_total' => $biayaTotal,
                    'denda_overstay' => (int)($trx['denda_overstay'] ?? 0),
                    'nominal_bayar_qris' => $nominalQris,
                    'status_parkir' => $statusParkir,
                    'status_bayar' => $statusBayar,
                    'metode_bayar' => $metodeBayar,
                    'alasan_batal' => (string)($trx['alasan_batal'] ?? ''),
                    'relocated_from' => (string)($trx['relocated_from'] ?? ''),
                    'id_shift_masuk' => $idShiftMasuk,
                    'id_shift_keluar' => $idShiftKeluar,
                    'has_entry' => !empty($trx['waktu_masuk']),
                    'has_exit' => $statusParkir === 'selesai',
                ];
            }
        }

        usort($items, fn($a, $b) => strcmp($b['sort_ts'], $a['sort_ts']));

        return [
            'locations' => $locations,
            'items' => array_slice($items, 0, $limit),
            'total_matched' => count($items),
            'summary' => $summary,
        ];
    }
}
