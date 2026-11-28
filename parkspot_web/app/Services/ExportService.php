<?php

namespace App\Services;

use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;

class ExportService
{
    public function __construct(protected FirebaseService $firebase) {}

    /**
     * Bangun data rekap pendapatan multi-mall (Tunai vs QRIS) + Audit Shift untuk Owner.
     * Mendukung filter rentang tanggal (tanggal_mulai s.d. tanggal_selesai) sesuai Soal P2 & Proposal 3.12.
     */
    public function buildOwnerReport(
        ?string $filterLokasi = 'ALL',
        ?string $tanggalMulai = null,
        ?string $tanggalSelesai = null
    ): array {
        $boot = $this->firebase->getMany(['master_lokasi', 'master_user']);
        $locations = $boot['master_lokasi'] ?? [];
        $users = $boot['master_user'] ?? [];

        $tglStart = $tanggalMulai ? trim($tanggalMulai) : '';
        $tglEnd = $tanggalSelesai ? trim($tanggalSelesai) : '';
        if ($tglStart !== '' && $tglEnd !== '' && $tglStart > $tglEnd) {
            [$tglStart, $tglEnd] = [$tglEnd, $tglStart];
        }

        $inDateRange = static function (string $isoOrDate) use ($tglStart, $tglEnd): bool {
            if ($tglStart === '' && $tglEnd === '') {
                return true;
            }
            $date = substr($isoOrDate, 0, 10);
            if ($date === '') {
                return false;
            }
            if ($tglStart !== '' && $date < $tglStart) {
                return false;
            }
            if ($tglEnd !== '' && $date > $tglEnd) {
                return false;
            }
            return true;
        };

        $targetLocations = ($filterLokasi && $filterLokasi !== 'ALL' && isset($locations[$filterLokasi]))
            ? [$filterLokasi => $locations[$filterLokasi]]
            : $locations;

        // Ambil trx_parkir & trx_shift_petugas semua mall secara PARALEL (1 round-trip!)
        $batchPaths = [];
        foreach (array_keys($targetLocations) as $locId) {
            $batchPaths[] = "trx_parkir/{$locId}";
            $batchPaths[] = "trx_shift_petugas/{$locId}";
        }
        $this->firebase->getMany($batchPaths);

        $totalPendapatan = 0;
        $totalTunai = 0;
        $totalQris = 0;
        $totalTransaksi = 0;
        $totalAnomali = 0;

        $perMall = [];
        $auditShifts = [];
        $activeShifts = [];

        foreach ($targetLocations as $locId => $loc) {
            if (!is_array($loc)) continue;

            $trxList = $this->firebase->get("trx_parkir/{$locId}") ?? [];
            $shiftList = $this->firebase->get("trx_shift_petugas/{$locId}") ?? [];

            $mallTunai = 0;
            $mallQris = 0;
            $mallTrxCount = 0;
            $mallAnomali = 0;

            foreach ($trxList as $t) {
                if (!is_array($t) || ($t['status_parkir'] ?? '') !== 'selesai') continue;
                if (!$inDateRange((string)($t['waktu_keluar'] ?? ''))) continue;

                $biaya = (int)($t['biaya_total'] ?? 0);
                $qrisPart = min($biaya, (int)($t['nominal_bayar_qris'] ?? 0));
                $tunaiPart = (($t['status_bayar'] ?? '') === 'lunas_qris') ? 0 : max(0, $biaya - $qrisPart);
                if (($t['status_bayar'] ?? '') === 'lunas_qris') {
                    $qrisPart = $biaya;
                }

                $mallTunai += $tunaiPart;
                $mallQris += $qrisPart;
                $mallTrxCount++;
            }

            foreach ($shiftList as $shfId => $shf) {
                if (!is_array($shf)) continue;
                $petugas = $users[$shf['id_petugas'] ?? ''] ?? [];
                $namaPetugas = $petugas['nama_lengkap'] ?? ($shf['id_petugas'] ?? '-');
                $selisih = $shf['selisih_kas'] ?? 0;
                $isEmergency = ($shf['metode_absen_buka'] ?? '') === 'password_darurat'
                    || ($shf['metode_absen_tutup'] ?? '') === 'password_darurat'
                    || ($shf['metode_absen_tutup'] ?? '') === 'tutup_paksa';
                $isFlagged = ($shf['status_shift'] ?? '') === 'flag_selisih' || ($selisih !== null && (int)$selisih !== 0) || $isEmergency;

                $enriched = array_merge($shf, [
                    'id_shift' => $shf['id_shift'] ?? $shfId,
                    'nama_lokasi' => $loc['nama_lokasi'] ?? $locId,
                    'nama_petugas' => $namaPetugas,
                    'is_emergency' => $isEmergency,
                    'is_flagged' => $isFlagged,
                ]);

                if (($shf['status_shift'] ?? '') === 'aktif') {
                    $activeShifts[] = $enriched;
                } else {
                    $refTime = (string)($shf['waktu_tutup'] ?: ($shf['waktu_buka'] ?? ''));
                    if (!$inDateRange($refTime)) continue;

                    if ($isFlagged) {
                        $mallAnomali++;
                        $totalAnomali++;
                    }
                    $auditShifts[] = $enriched;
                }
            }

            $mallTotal = $mallTunai + $mallQris;
            $totalTunai += $mallTunai;
            $totalQris += $mallQris;
            $totalPendapatan += $mallTotal;
            $totalTransaksi += $mallTrxCount;

            $perMall[] = [
                'id_lokasi' => $locId,
                'nama_lokasi' => $loc['nama_lokasi'] ?? $locId,
                'transaksi' => $mallTrxCount,
                'kas_tunai' => $mallTunai,
                'non_tunai_qris' => $mallQris,
                'total_pendapatan' => $mallTotal,
                'anomali_count' => $mallAnomali,
            ];
        }

        // Urutkan audit shift terbaru di atas
        usort($auditShifts, fn($a, $b) => strcmp((string)($b['waktu_tutup'] ?? ''), (string)($a['waktu_tutup'] ?? '')));

        $periodeLabel = 'Semua Waktu';
        if ($tglStart !== '' && $tglEnd !== '') {
            $periodeLabel = $tglStart === $tglEnd ? $tglStart : "{$tglStart} s.d. {$tglEnd}";
        } elseif ($tglStart !== '') {
            $periodeLabel = "Mulai {$tglStart}";
        } elseif ($tglEnd !== '') {
            $periodeLabel = "Sampai {$tglEnd}";
        }

        return [
            'generated_at' => Carbon::now('Asia/Jakarta')->format('d M Y H:i') . ' WIB',
            'filter_lokasi' => $filterLokasi ?: 'ALL',
            'filter_tanggal_mulai' => $tglStart,
            'filter_tanggal_selesai' => $tglEnd,
            'periode_label' => $periodeLabel,
            'kpi' => [
                'total_pendapatan' => $totalPendapatan,
                'total_tunai' => $totalTunai,
                'total_qris' => $totalQris,
                'total_transaksi' => $totalTransaksi,
                'total_anomali' => $totalAnomali,
                'persen_tunai' => $totalPendapatan > 0 ? (int)round(($totalTunai / $totalPendapatan) * 100) : 0,
                'persen_qris' => $totalPendapatan > 0 ? (int)round(($totalQris / $totalPendapatan) * 100) : 0,
            ],
            'per_mall' => $perMall,
            'audit_shifts' => $auditShifts,
            'active_shifts' => $activeShifts,
            'locations' => $locations,
        ];
    }

    /**
     * Ekspor Laporan Rekap Owner ke format PDF (A4 Landscape).
     */
    public function exportOwnerPdf(array $report)
    {
        return Pdf::loadView('owner.report-pdf', ['report' => $report])
            ->setPaper('a4', 'landscape');
    }

    /**
     * Ekspor Laporan Rekap Owner ke format Excel asli (.xlsx) menggunakan OpenSpout.
     */
    public function exportOwnerExcelPath(array $report): string
    {
        $filename = 'ParkSpot_Rekap_Owner_' . Carbon::now('Asia/Jakarta')->format('Ymd_His') . '.xlsx';
        $tempPath = storage_path('app/' . $filename);

        $writer = new Writer();
        $writer->openToFile($tempPath);

        $writer->addRow(Row::fromValues(['LAPORAN REKAP PENDAPATAN & AUDIT SHIFT — PARKSPOT']));
        $writer->addRow(Row::fromValues(['Dicetak pada:', $report['generated_at'], 'Filter Lokasi:', $report['filter_lokasi'], 'Periode:', $report['periode_label'] ?? 'Semua Waktu']));
        $writer->addRow(Row::fromValues([]));

        // Bagian 1: Ringkasan Per Mall
        $writer->addRow(Row::fromValues(['PENDAPATAN PER MALL (TUNAI VS QRIS)']));
        $writer->addRow(Row::fromValues(['Kode Lokasi', 'Nama Lokasi Mall', 'Jumlah Transaksi', 'Kas Tunai (Setor Laci)', 'Non-Tunai QRIS (Bank)', 'Total Pendapatan', 'Anomali Shift']));

        foreach ($report['per_mall'] as $m) {
            $writer->addRow(Row::fromValues([
                $m['id_lokasi'],
                $m['nama_lokasi'],
                $m['transaksi'],
                $m['kas_tunai'],
                $m['non_tunai_qris'],
                $m['total_pendapatan'],
                $m['anomali_count'] > 0 ? "{$m['anomali_count']} Temuan" : 'Klop',
            ]));
        }

        $writer->addRow(Row::fromValues([]));
        $writer->addRow(Row::fromValues(['AUDIT TUTUP SHIFT (BLIND CASH CLOSING)']));
        $writer->addRow(Row::fromValues(['ID Shift', 'Petugas', 'Lokasi Mall', 'Metode Buka', 'Metode Tutup', 'Kas Tunai Sistem', 'Uang Fisik Setor', 'Selisih Kas', 'Berita Acara / Alasan']));

        foreach ($report['audit_shifts'] as $s) {
            $writer->addRow(Row::fromValues([
                $s['id_shift'],
                $s['nama_petugas'],
                $s['nama_lokasi'],
                $s['metode_absen_buka'] ?? '-',
                $s['metode_absen_tutup'] ?? '-',
                (int)($s['total_tunai_sistem'] ?? 0),
                (int)($s['uang_fisik_setor'] ?? 0),
                (int)($s['selisih_kas'] ?? 0),
                trim(($s['alasan_absen_darurat'] ?? '') . ' ' . ($s['catatan_berita_acara'] ?? '')),
            ]));
        }

        $writer->close();
        return $tempPath;
    }
}
