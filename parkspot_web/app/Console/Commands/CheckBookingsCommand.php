<?php

namespace App\Console\Commands;

use App\Services\FirebaseService;
use App\Services\ParkingService;
use Illuminate\Console\Command;

class CheckBookingsCommand extends Command
{
    protected $signature = 'parkspot:check-bookings {--lokasi=ALL : Kode lokasi mall atau ALL}';
    protected $description = 'Sinkronisasi status booking H-30m (oranye) & pembatalan otomatis booking telat >15 menit (On-Demand Lazy Sync)';

    public function handle(FirebaseService $firebase, ParkingService $parking): int
    {
        $target = (string)$this->option('lokasi');
        $locations = $firebase->get('master_lokasi') ?? [];

        $locIds = ($target !== 'ALL' && isset($locations[$target]))
            ? [$target]
            : array_keys($locations);

        foreach ($locIds as $locId) {
            $res = $parking->syncLocationState($locId);
            $this->info("[{$locId}] Oranye aktif: {$res['activated_orange']} | Batal telat >15m: {$res['cancelled_late']}");
        }

        return Command::SUCCESS;
    }
}
