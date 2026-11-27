<?php

namespace App\Console\Commands;

use App\Services\ExportService;
use Illuminate\Console\Command;

class ExportReportCommand extends Command
{
    protected $signature = 'parkspot:export-report {--lokasi=ALL : Kode lokasi mall} {--tanggal= : Filter tanggal YYYY-MM-DD}';
    protected $description = 'Ekspor laporan rekap pendapatan multi-mall Owner ke file Excel (.xlsx)';

    public function handle(ExportService $export): int
    {
        $report = $export->buildOwnerReport(
            (string)$this->option('lokasi'),
            $this->option('tanggal') ?: null
        );
        $path = $export->exportOwnerExcelPath($report);

        $this->info("Total Pendapatan: Rp " . number_format($report['kpi']['total_pendapatan'], 0, ',', '.'));
        $this->info("File Excel tersimpan di: {$path}");

        return Command::SUCCESS;
    }
}
