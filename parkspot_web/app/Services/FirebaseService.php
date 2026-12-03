<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Http\Client\Pool;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class FirebaseService
{
    protected string $baseUrl;
    protected ?string $secret;

    /**
     * Cache memori per 1 request HTTP (mencegah panggilan duplikat ke path atau sub-path yang sama).
     * @var array<string, mixed>
     */
    protected array $memoryCache = [];

    /**
     * Jika true (mis. query ?refresh=1), baca langsung dari Firebase tanpa cache lintas request.
     */
    protected bool $bypassCache = false;

    /**
     * Node master yang relatif jarang berubah -> di-cache 120 detik di file cache lokal
     * dan otomatis di-invalidate tiap kali ada operasi set/update/push/delete.
     */
    protected const MASTER_CACHEABLE_PREFIXES = [
        'master_lokasi',
        'master_area_parkir',
        'master_zona_parkir',
        'master_tarif',
        'master_user',
        'master_jadwal_shift',
        'master_kendaraan',
        'master_user_kendaraan',
    ];

    /**
     * Node operasional -> cache singkat (10 detik) agar pindah antar tab/halaman instan (<50ms),
     * dan langsung dibersihkan seketika setiap kali ada operasi write (masuk/keluar/bayar/shift/booking).
     * Indeks unik (idx_*) TIDAK PERNAH di-cache lintas request.
     */
    protected const OPERATIONAL_CACHEABLE_PREFIXES = [
        'master_slot_parkir',
        'trx_parkir',
        'trx_shift_petugas',
        'log_aktivitas',
    ];

    protected const MASTER_CACHE_TTL = 900;
    protected const OPERATIONAL_CACHE_TTL = 180;

    public function __construct()
    {
        $url = config(
            'firebase.database_url',
            'https://parkspot-f925f-default-rtdb.asia-southeast1.firebasedatabase.app/'
        );
        $this->baseUrl = rtrim($url, '/') . '/';
        $this->secret = config('firebase.database_secret');
    }

    public function setBypassCache(bool $bypass): void
    {
        $this->bypassCache = $bypass;
    }

    protected function shouldBypassPersistentCache(): bool
    {
        if ($this->bypassCache) {
            return true;
        }
        try {
            return !app()->runningInConsole() && request()->boolean('refresh');
        } catch (\Throwable) {
            return false;
        }
    }

    protected function normalizePath(string $path): string
    {
        return trim($path, '/');
    }

    protected function cacheTtlFor(string $cleanPath): int
    {
        $root = explode('/', $cleanPath, 2)[0] ?? '';
        if (in_array($root, self::MASTER_CACHEABLE_PREFIXES, true)) {
            return self::MASTER_CACHE_TTL;
        }
        if (in_array($root, self::OPERATIONAL_CACHEABLE_PREFIXES, true)) {
            return self::OPERATIONAL_CACHE_TTL;
        }
        return 0;
    }

    protected function isPartitionedOperational(string $cleanPath): bool
    {
        $root = explode('/', $cleanPath, 2)[0] ?? '';
        return in_array($root, self::OPERATIONAL_CACHEABLE_PREFIXES, true);
    }

    protected function cacheKey(string $cleanPath): string
    {
        return 'fb_cache:' . $cleanPath;
    }

    /**
     * Coba baca data dari memori request (termasuk sub-path dari parent yang sudah diunduh).
     */
    protected function readFromMemory(string $cleanPath, bool &$hit): mixed
    {
        if (array_key_exists($cleanPath, $this->memoryCache)) {
            $hit = true;
            return $this->memoryCache[$cleanPath];
        }

        // Cek apakah parent path sudah ada di memoryCache (mis. master_slot_parkir/LOC_BXC -> ambil A04)
        $segments = explode('/', $cleanPath);
        for ($i = count($segments) - 1; $i >= 1; $i--) {
            $parent = implode('/', array_slice($segments, 0, $i));
            if (array_key_exists($parent, $this->memoryCache)) {
                $hit = true;
                $cursor = $this->memoryCache[$parent];
                foreach (array_slice($segments, $i) as $seg) {
                    if (!is_array($cursor) || !array_key_exists($seg, $cursor)) {
                        return null;
                    }
                    $cursor = $cursor[$seg];
                }
                return $cursor;
            }
        }

        $hit = false;
        return null;
    }

    /**
     * Coba baca data dari Laravel Cache (master 300s / operasional 30s, termasuk nilai null & sub-path).
     * Nilai dibungkus ['v' => $data] agar node kosong (null) tidak dianggap cache miss oleh Laravel.
     */
    protected function readFromPersistentCache(string $cleanPath, bool &$hit): mixed
    {
        if ($this->shouldBypassPersistentCache() || $this->cacheTtlFor($cleanPath) <= 0) {
            $hit = false;
            return null;
        }

        $exact = Cache::get($this->cacheKey($cleanPath));
        if (is_array($exact) && array_key_exists('v', $exact)) {
            $hit = true;
            $this->memoryCache[$cleanPath] = $exact['v'];
            return $exact['v'];
        }

        // Untuk path yang punya parent (mis. trx_parkir/LOC_BXC/TRX-01 -> cek trx_parkir/LOC_BXC)
        $segments = explode('/', $cleanPath);
        $minDepth = $this->isPartitionedOperational($cleanPath) ? 2 : 1;
        for ($i = count($segments) - 1; $i >= $minDepth; $i--) {
            $parent = implode('/', array_slice($segments, 0, $i));
            $parentBox = Cache::get($this->cacheKey($parent));
            if (is_array($parentBox) && array_key_exists('v', $parentBox)) {
                $hit = true;
                $parentVal = $parentBox['v'];
                $this->memoryCache[$parent] = $parentVal;
                $cursor = $parentVal;
                foreach (array_slice($segments, $i) as $seg) {
                    if (!is_array($cursor) || !array_key_exists($seg, $cursor)) {
                        return null;
                    }
                    $cursor = $cursor[$seg];
                }
                return $cursor;
            }
        }

        $hit = false;
        return null;
    }

    /**
     * Simpan hasil GET ke cache lokal sesuai TTL dalam pembungkus ['v' => $data].
     */
    protected function storeInPersistentCache(string $cleanPath, mixed $data): void
    {
        $ttl = $this->cacheTtlFor($cleanPath);
        if ($ttl > 0) {
            Cache::put($this->cacheKey($cleanPath), ['v' => $data], $ttl);
        }
    }

    /**
     * Write-through cache update: perbarui container cache lokal secara in-place bila sudah ada di cache,
     * sehingga redirect pasca-submit langsung 0ms cache hit tanpa perlu unduh ulang dari Firebase.
     */
    protected function syncWriteToCache(string $path, mixed $value, bool $isMerge = false): void
    {
        $cleanPath = $this->normalizePath($path);
        if ($cleanPath === '') return;
        $segments = explode('/', $cleanPath);

        // Bersihkan semua key overlap di memoryCache request saat ini
        foreach (array_keys($this->memoryCache) as $cachedKey) {
            if (
                $cachedKey === $cleanPath ||
                str_starts_with($cachedKey, $cleanPath . '/') ||
                str_starts_with($cleanPath, $cachedKey . '/')
            ) {
                unset($this->memoryCache[$cachedKey]);
            }
        }
        if (!$isMerge) {
            $this->memoryCache[$cleanPath] = $value;
        }

        $ttl = $this->cacheTtlFor($cleanPath);
        if ($ttl <= 0) {
            return;
        }

        // Perbarui exact key di persistent cache
        if (!$isMerge) {
            if ($value === null) {
                Cache::forget($this->cacheKey($cleanPath));
            } else {
                Cache::put($this->cacheKey($cleanPath), ['v' => $value], $ttl);
            }
        } else {
            $existingExact = Cache::get($this->cacheKey($cleanPath));
            if (is_array($existingExact) && array_key_exists('v', $existingExact) && is_array($existingExact['v']) && is_array($value)) {
                $merged = array_merge($existingExact['v'], $value);
                foreach ($value as $mk => $mv) {
                    if ($mv === null) unset($merged[$mk]);
                }
                Cache::put($this->cacheKey($cleanPath), ['v' => $merged], $ttl);
            } else {
                Cache::forget($this->cacheKey($cleanPath));
            }
        }

        // Perbarui ancestor container yang mungkin sudah tersimpan di cache lokal (depth 1 dan depth 2)
        $maxAncestorDepth = min(2, count($segments) - 1);
        for ($depth = 1; $depth <= $maxAncestorDepth; $depth++) {
            $ancestorPath = implode('/', array_slice($segments, 0, $depth));
            $box = Cache::get($this->cacheKey($ancestorPath));
            if (!is_array($box) || !array_key_exists('v', $box)) {
                continue;
            }

            $rel = array_slice($segments, $depth);
            $rootVal = is_array($box['v']) ? $box['v'] : [];
            $this->applyNestedWrite($rootVal, $rel, $value, $isMerge);
            Cache::put($this->cacheKey($ancestorPath), ['v' => empty($rootVal) ? null : $rootVal], $ttl);
        }

        // Jika menulis pada path level 4+ (mis. master_slot_parkir/LOC_BXC/A01/status_lampu),
        // perbarui juga cache level 3 (master_slot_parkir/LOC_BXC/A01) jika ada.
        if (count($segments) >= 4) {
            $itemPath = implode('/', array_slice($segments, 0, 3));
            $itemBox = Cache::get($this->cacheKey($itemPath));
            if (is_array($itemBox) && array_key_exists('v', $itemBox)) {
                $rel = array_slice($segments, 3);
                $itemVal = is_array($itemBox['v']) ? $itemBox['v'] : [];
                $this->applyNestedWrite($itemVal, $rel, $value, $isMerge);
                Cache::put($this->cacheKey($itemPath), ['v' => $itemVal], $ttl);
            }
        }

        // Jika menulis seluruh container (depth <= 2), pastikan tidak ada child cache yang basi
        if (count($segments) === 1) {
            Cache::forget($this->cacheKey($segments[0]));
            if ($value !== null && !$isMerge) {
                Cache::put($this->cacheKey($segments[0]), ['v' => $value], $ttl);
            }
        }
    }

    /**
     * Terapkan perubahan nilai pada array bersarang secara rekursif.
     */
    protected function applyNestedWrite(array &$target, array $keys, mixed $value, bool $isMerge): void
    {
        if (empty($keys)) return;
        $key = array_shift($keys);

        if (empty($keys)) {
            if ($value === null) {
                unset($target[$key]);
            } elseif ($isMerge && isset($target[$key]) && is_array($target[$key]) && is_array($value)) {
                $target[$key] = array_merge($target[$key], $value);
                foreach ($value as $mk => $mv) {
                    if ($mv === null) unset($target[$key][$mk]);
                }
            } else {
                $target[$key] = $value;
            }
            return;
        }

        if (!isset($target[$key]) || !is_array($target[$key])) {
            if ($value === null) return;
            $target[$key] = [];
        }
        $this->applyNestedWrite($target[$key], $keys, $value, $isMerge);
    }

    /**
     * Bersihkan cache memori & cache lokal ketika ada penulisan pada path terkait.
     */
    protected function invalidateCache(string $path): void
    {
        $cleanPath = $this->normalizePath($path);
        $segments = explode('/', $cleanPath);

        // Hapus key itu sendiri, semua ancestor, dan semua child dari memoryCache
        foreach (array_keys($this->memoryCache) as $cachedKey) {
            if (
                $cachedKey === $cleanPath ||
                str_starts_with($cachedKey, $cleanPath . '/') ||
                str_starts_with($cleanPath, $cachedKey . '/')
            ) {
                unset($this->memoryCache[$cachedKey]);
            }
        }

        // Hapus dari persistent Cache Laravel pada level exact, root, lokasi, dan item
        if ($this->cacheTtlFor($cleanPath) > 0) {
            Cache::forget($this->cacheKey($cleanPath));
            if (count($segments) >= 1) {
                Cache::forget($this->cacheKey($segments[0]));
            }
            if (count($segments) >= 2) {
                Cache::forget($this->cacheKey($segments[0] . '/' . $segments[1]));
            }
            if (count($segments) >= 3) {
                Cache::forget($this->cacheKey($segments[0] . '/' . $segments[1] . '/' . $segments[2]));
            }
        }
    }

    /**
     * Susun URL REST Firebase RTDB lengkap dengan .json, auth, dan query params opsional.
     */
    protected function buildUrl(string $path, array $query = []): string
    {
        $cleanPath = $this->normalizePath($path);
        $url = $this->baseUrl . $cleanPath . '.json';

        if (!empty($this->secret)) {
            $query['auth'] = $this->secret;
        }

        if (!empty($query)) {
            $url .= '?' . http_build_query($query);
        }

        return $url;
    }

    /**
     * Ambil banyak path Firebase sekaligus secara PARALEL (Http::pool / curl_multi)
     * untuk memangkas latency 6-14 panggilan berurutan menjadi 1 kali perjalanan.
     *
     * @param array<int|string, string> $paths
     * @return array<string, mixed>
     */
    public function getMany(array $paths): array
    {
        $results = [];
        $toFetch = [];

        foreach ($paths as $path) {
            $clean = $this->normalizePath((string)$path);
            if ($clean === '') continue;

            $hit = false;
            $val = $this->readFromMemory($clean, $hit);
            if ($hit) {
                $results[$clean] = $val;
                continue;
            }

            $val = $this->readFromPersistentCache($clean, $hit);
            if ($hit) {
                $results[$clean] = $val;
                continue;
            }

            $toFetch[$clean] = $this->buildUrl($clean);
        }

        if (!empty($toFetch)) {
            try {
                $responses = Http::pool(function (Pool $pool) use ($toFetch) {
                    foreach ($toFetch as $clean => $url) {
                        $pool->as($clean)->connectTimeout(3)->timeout(5)->get($url);
                    }
                });

                foreach ($toFetch as $clean => $url) {
                    $resp = $responses[$clean] ?? null;
                    $data = null;
                    if ($resp && !($resp instanceof \Throwable) && $resp->successful()) {
                        $data = $resp->json();
                    } elseif ($resp instanceof \Throwable) {
                        Log::error("Firebase POOL GET exception on {$clean}: " . $resp->getMessage());
                    }

                    $this->memoryCache[$clean] = $data;
                    $this->storeInPersistentCache($clean, $data);
                    $results[$clean] = $data;
                }
            } catch (\Throwable $e) {
                Log::error('Firebase POOL GET fatal error: ' . $e->getMessage());
                foreach (array_keys($toFetch) as $clean) {
                    $results[$clean] = $this->get($clean);
                }
            }
        }

        return $results;
    }

    /**
     * Ambil data dari Firebase RTDB pada path tertentu (GET).
     */
    public function get(string $path, array $query = []): mixed
    {
        $clean = $this->normalizePath($path);

        if (empty($query)) {
            $hit = false;
            $val = $this->readFromMemory($clean, $hit);
            if ($hit) {
                return $val;
            }

            $val = $this->readFromPersistentCache($clean, $hit);
            if ($hit) {
                return $val;
            }
        }

        try {
            $response = Http::connectTimeout(3)->timeout(5)->get($this->buildUrl($clean, $query));

            if ($response->successful()) {
                $data = $response->json();
                if (empty($query)) {
                    $this->memoryCache[$clean] = $data;
                    $this->storeInPersistentCache($clean, $data);
                }
                return $data;
            }

            Log::warning("Firebase GET failed on {$clean}: " . $response->body());
            return null;
        } catch (\Throwable $e) {
            Log::error("Firebase GET exception on {$clean}: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Simpan / timpa data pada path tertentu (PUT) dengan Write-Through Cache.
     */
    public function set(string $path, mixed $data): bool
    {
        try {
            $response = Http::connectTimeout(3)->timeout(5)->put($this->buildUrl($path), $data);
            if ($response->successful()) {
                $this->syncWriteToCache($path, $data, false);
                return true;
            }
            $this->invalidateCache($path);
            Log::warning("Firebase SET failed on {$path}: " . $response->body());
            return false;
        } catch (\Throwable $e) {
            $this->invalidateCache($path);
            Log::error("Firebase SET exception on {$path}: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Perbarui sebagian field tanpa menimpa sibling lain (PATCH) dengan Write-Through Cache.
     */
    public function update(string $path, array $data): bool
    {
        try {
            $response = Http::connectTimeout(3)->timeout(5)->patch($this->buildUrl($path), $data);
            if ($response->successful()) {
                $this->syncWriteToCache($path, $data, true);
                return true;
            }
            $this->invalidateCache($path);
            Log::warning("Firebase UPDATE failed on {$path}: " . $response->body());
            return false;
        } catch (\Throwable $e) {
            $this->invalidateCache($path);
            Log::error("Firebase UPDATE exception on {$path}: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Multi-Path Atomic PATCH ke root Firebase RTDB (/.json).
     * Memangkas 4-5 penulisan berurutan (1.7-2.5s) menjadi 1 kali round-trip (~280-350ms).
     * Nilai null pada suatu path akan menghapus path tersebut secara atomik.
     *
     * @param array<string, mixed> $updates
     */
    public function patchRoot(array $updates): bool
    {
        if (empty($updates)) {
            return true;
        }

        $cleanUpdates = [];
        foreach ($updates as $path => $value) {
            $clean = $this->normalizePath((string)$path);
            if ($clean !== '') {
                $cleanUpdates[$clean] = $value;
            }
        }
        if (empty($cleanUpdates)) {
            return true;
        }

        try {
            $response = Http::connectTimeout(3)->timeout(5)->patch($this->buildUrl(''), $cleanUpdates);
            if ($response->successful()) {
                foreach ($cleanUpdates as $clean => $value) {
                    $this->syncWriteToCache($clean, $value, false);
                }
                return true;
            }
            foreach (array_keys($cleanUpdates) as $clean) {
                $this->invalidateCache($clean);
            }
            Log::warning('Firebase PATCH ROOT failed: ' . $response->body());
            return false;
        } catch (\Throwable $e) {
            foreach (array_keys($cleanUpdates) as $clean) {
                $this->invalidateCache($clean);
            }
            Log::error('Firebase PATCH ROOT exception: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Tambah item baru dengan auto-ID Firebase (POST).
     */
    public function push(string $path, array $data): ?string
    {
        $this->invalidateCache($path);
        try {
            $response = Http::connectTimeout(3)->timeout(5)->post($this->buildUrl($path), $data);

            if ($response->successful()) {
                $result = $response->json();
                return $result['name'] ?? null;
            }

            return null;
        } catch (\Throwable $e) {
            Log::error("Firebase PUSH exception on {$path}: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Hapus node pada path tertentu (DELETE) dengan Write-Through Cache.
     */
    public function delete(string $path): bool
    {
        try {
            $response = Http::connectTimeout(3)->timeout(5)->delete($this->buildUrl($path));
            if ($response->successful()) {
                $this->syncWriteToCache($path, null, false);
                return true;
            }
            $this->invalidateCache($path);
            return false;
        } catch (\Throwable $e) {
            $this->invalidateCache($path);
            Log::error("Firebase DELETE exception on {$path}: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Normalisasi pelat nomor (huruf kapital tanpa spasi/simbol) -> plat_nomor_clean.
     */
    public static function normalizePlate(string $plate): string
    {
        return strtoupper(preg_replace('/[^A-Za-z0-9]/', '', trim($plate)) ?? '');
    }

    /**
     * Format tampilan pelat nomor standar Indonesia (misal B1945KPS -> B 1945 KPS).
     */
    public static function formatPlate(string $cleanPlate): string
    {
        $clean = self::normalizePlate($cleanPlate);
        if (preg_match('/^([A-Z]{1,2})(\d{1,4})([A-Z]{0,3})$/', $clean, $m)) {
            return trim("{$m[1]} {$m[2]} {$m[3]}");
        }
        return $clean;
    }

    /**
     * Kunci indeks email (MD5 lowercase) untuk lookup cepat idx_email.
     */
    public static function emailIndexKey(string $email): string
    {
        return md5(strtolower(trim($email)));
    }

    /**
     * Composite Key untuk master_user_kendaraan: {id_user}__{plat_nomor_clean}.
     */
    public static function userVehicleKey(string $idUser, string $platClean): string
    {
        return "{$idUser}__" . self::normalizePlate($platClean);
    }

    /**
     * Susun entri log_aktivitas agar bisa digabungkan dalam patchRoot() tanpa 1 HTTP call ekstra.
     *
     * @return array{path: string, id_log: string, data: array<string, mixed>}
     */
    public function buildLogEntry(
        string $idLokasi,
        ?string $idUser,
        string $jenisAksi,
        array $detailPayload = [],
        ?string $ipAddress = null
    ): array {
        $now = Carbon::now('Asia/Jakarta');
        $lokasi = $idLokasi ?: 'GLOBAL';
        $idLog = 'LOG_' . $now->format('YmdHis') . '_' . strtoupper(Str::random(5));

        return [
            'path' => "log_aktivitas/{$lokasi}/{$idLog}",
            'id_log' => $idLog,
            'data' => [
                'id_log' => $idLog,
                'id_lokasi' => $lokasi,
                'id_user' => $idUser ?? 'SYSTEM',
                'jenis_aksi' => strtoupper($jenisAksi),
                'detail_payload' => json_encode($detailPayload, JSON_UNESCAPED_UNICODE),
                'ip_address' => $ipAddress ?? (request()?->ip() ?? '127.0.0.1'),
                'created_at' => $now->toIso8601String(),
            ],
        ];
    }

    /**
     * Catat jejak audit append-only ke log_aktivitas/{id_lokasi}/{id_log}.
     */
    public function logActivity(
        string $idLokasi,
        ?string $idUser,
        string $jenisAksi,
        array $detailPayload = [],
        ?string $ipAddress = null
    ): string {
        $entry = $this->buildLogEntry($idLokasi, $idUser, $jenisAksi, $detailPayload, $ipAddress);
        $this->set($entry['path'], $entry['data']);

        return $entry['id_log'];
    }
}
