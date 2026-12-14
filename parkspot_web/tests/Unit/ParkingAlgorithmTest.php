<?php

namespace Tests\Unit;

use App\Services\FirebaseService;
use App\Services\ParkingService;
use App\Services\ShiftService;
use PHPUnit\Framework\TestCase;

class ParkingAlgorithmTest extends TestCase
{
    protected function makeParkingServiceWithData(array $data): ParkingService
    {
        $firebase = new class($data) extends FirebaseService {
            public function __construct(private array $store) {}

            public function get(string $path, array $query = []): mixed
            {
                return $this->store[trim($path, '/')] ?? null;
            }
        };

        return new ParkingService($firebase, new ShiftService($firebase));
    }

    protected function buildStandardLocationData(array $slotOverrides = []): array
    {
        $zones = [
            'ZONA_A' => [
                'id_zona' => 'ZONA_A',
                'id_area' => 'AREA_B1',
                'nama_zona' => 'Zona A - Dekat Lobby Utama',
                'prioritas_jarak_lobby' => 1,
                'status_aktif' => true,
            ],
            'ZONA_B' => [
                'id_zona' => 'ZONA_B',
                'id_area' => 'AREA_B1',
                'nama_zona' => 'Zona B - Dekat Lift Timur',
                'prioritas_jarak_lobby' => 2,
                'status_aktif' => true,
            ],
            'ZONA_C' => [
                'id_zona' => 'ZONA_C',
                'id_area' => 'AREA_B2',
                'nama_zona' => 'Zona C - Area Motor',
                'prioritas_jarak_lobby' => 3,
                'status_aktif' => true,
            ],
        ];

        $slots = [];
        foreach (['ZONA_A' => 'A', 'ZONA_B' => 'B', 'ZONA_C' => 'C'] as $zonaId => $prefix) {
            for ($i = 1; $i <= 12; $i++) {
                $id = $prefix . sprintf('%02d', $i);
                $slots[$id] = array_merge([
                    'id_slot' => $id,
                    'id_zona' => $zonaId,
                    'kode_slot' => sprintf('%s-%02d', $prefix, $i),
                    'posisi_grid' => $i,
                    'urutan_jarak' => $i, // sengaja diisi lama untuk uji perhitungan otomatis dari posisi_grid
                    'status_lampu' => 'hijau',
                    'plat_nomor_terisi' => '',
                    'status_aktif' => true,
                ], $slotOverrides[$id] ?? []);
            }
        }

        return [
            'master_zona_parkir/LOC_TEST' => $zones,
            'master_slot_parkir/LOC_TEST' => $slots,
        ];
    }

    public function test_grid_distance_rank_follows_nearest_column_from_left_gate(): void
    {
        $orderedPositions = range(1, 12);
        usort($orderedPositions, fn(int $a, int $b) => ParkingService::computeGridDistanceRank($a) <=> ParkingService::computeGridDistanceRank($b));

        $this->assertSame([1, 7, 2, 8, 3, 9, 4, 10, 5, 11, 6, 12], $orderedPositions);
    }

    public function test_find_nearest_slot_picks_a01_then_a07_then_a02_then_a08(): void
    {
        $svc1 = $this->makeParkingServiceWithData($this->buildStandardLocationData());
        $this->assertSame('A01', $svc1->findNearestAvailableSlot('LOC_TEST', 'mobil')['id_slot']);

        $svc2 = $this->makeParkingServiceWithData($this->buildStandardLocationData([
            'A01' => ['status_lampu' => 'merah'],
        ]));
        $this->assertSame('A07', $svc2->findNearestAvailableSlot('LOC_TEST', 'mobil')['id_slot']);

        $svc3 = $this->makeParkingServiceWithData($this->buildStandardLocationData([
            'A01' => ['status_lampu' => 'merah'],
            'A07' => ['status_lampu' => 'merah'],
        ]));
        $this->assertSame('A02', $svc3->findNearestAvailableSlot('LOC_TEST', 'mobil')['id_slot']);

        $svc4 = $this->makeParkingServiceWithData($this->buildStandardLocationData([
            'A01' => ['status_lampu' => 'merah'],
            'A07' => ['status_lampu' => 'merah'],
            'A02' => ['status_lampu' => 'merah'],
        ]));
        $this->assertSame('A08', $svc4->findNearestAvailableSlot('LOC_TEST', 'mobil')['id_slot']);
    }

    public function test_motorcycle_does_not_overflow_into_car_slots_when_motor_zone_is_full(): void
    {
        $overrides = [];
        for ($i = 1; $i <= 12; $i++) {
            $overrides['C' . sprintf('%02d', $i)] = ['status_lampu' => 'merah'];
        }

        $svc = $this->makeParkingServiceWithData($this->buildStandardLocationData($overrides));
        $this->assertNull($svc->findNearestAvailableSlot('LOC_TEST', 'motor'));
        $this->assertSame('A01', $svc->findNearestAvailableSlot('LOC_TEST', 'mobil')['id_slot']);

        $cap = $svc->getLocationCapacitySummary('LOC_TEST');
        $this->assertTrue($cap['motor']['full']);
        $this->assertSame(0, $cap['motor']['available']);
        $this->assertFalse($cap['mobil']['full']);
        $this->assertSame(24, $cap['mobil']['available']);
        $this->assertFalse($cap['all_full']);
    }

    public function test_capacity_summary_reports_all_full_when_no_green_slots_remain(): void
    {
        $overrides = [];
        foreach (['A', 'B', 'C'] as $prefix) {
            for ($i = 1; $i <= 12; $i++) {
                $overrides[$prefix . sprintf('%02d', $i)] = ['status_lampu' => 'merah'];
            }
        }

        $svc = $this->makeParkingServiceWithData($this->buildStandardLocationData($overrides));
        $this->assertNull($svc->findNearestAvailableSlot('LOC_TEST', 'mobil'));
        $this->assertNull($svc->findNearestAvailableSlot('LOC_TEST', 'motor'));

        $cap = $svc->getLocationCapacitySummary('LOC_TEST');
        $this->assertTrue($cap['mobil']['full']);
        $this->assertTrue($cap['motor']['full']);
        $this->assertTrue($cap['all_full']);
    }

    public function test_unpaid_pending_booking_does_not_block_slot_schedule_for_other_drivers(): void
    {
        $svc = $this->makeParkingServiceWithData($this->buildStandardLocationData());
        $start = \Carbon\Carbon::parse('2026-12-15 10:00:00', 'Asia/Jakarta');
        $endBuf = \Carbon\Carbon::parse('2026-12-15 12:30:00', 'Asia/Jakarta');

        $unpaidTransactions = [
            'BKG-UNPAID-1' => [
                'id_slot' => 'A01',
                'status_parkir' => 'menunggu_bayar',
                'status_bayar' => 'belum_bayar',
                'waktu_booking_mulai' => '2026-12-15T10:00:00+07:00',
                'buffer_selesai' => '2026-12-15T12:30:00+07:00',
            ],
        ];
        $this->assertFalse($svc->hasScheduleConflict('A01', $start, $endBuf, $unpaidTransactions));

        $paidTransactions = [
            'BKG-PAID-1' => [
                'id_slot' => 'A01',
                'status_parkir' => 'booked',
                'status_bayar' => 'lunas_qris',
                'waktu_booking_mulai' => '2026-12-15T10:00:00+07:00',
                'buffer_selesai' => '2026-12-15T12:30:00+07:00',
            ],
        ];
        $this->assertTrue($svc->hasScheduleConflict('A01', $start, $endBuf, $paidTransactions));
    }
}
