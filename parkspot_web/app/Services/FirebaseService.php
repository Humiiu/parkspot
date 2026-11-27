<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class FirebaseService
{
    protected string $baseUrl;
    protected ?string $secret;

    public function __construct()
    {
        $url = config(
            'firebase.database_url',
            'https://parkspot-f925f-default-rtdb.asia-southeast1.firebasedatabase.app/'
        );
        $this->baseUrl = rtrim($url, '/') . '/';
        $this->secret = config('firebase.database_secret');
    }

    /**
     * Susun URL REST Firebase RTDB lengkap dengan .json, auth, dan query params opsional.
     */
    protected function buildUrl(string $path, array $query = []): string
    {
        $cleanPath = ltrim($path, '/');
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
     * Ambil data dari Firebase RTDB pada path tertentu (GET).
     */
    public function get(string $path, array $query = []): mixed
    {
        try {
            $response = Http::timeout(12)->get($this->buildUrl($path, $query));

            if ($response->successful()) {
                return $response->json();
            }

            Log::warning("Firebase GET failed on {$path}: " . $response->body());
            return null;
        } catch (\Throwable $e) {
            Log::error("Firebase GET exception on {$path}: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Simpan / timpa data pada path tertentu (PUT).
     */
    public function set(string $path, mixed $data): bool
    {
        try {
            $response = Http::timeout(12)->put($this->buildUrl($path), $data);
            if (!$response->successful()) {
                Log::warning("Firebase SET failed on {$path}: " . $response->body());
            }
            return $response->successful();
        } catch (\Throwable $e) {
            Log::error("Firebase SET exception on {$path}: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Perbarui sebagian field tanpa menimpa sibling lain (PATCH).
     */
    public function update(string $path, array $data): bool
    {
        try {
            $response = Http::timeout(12)->patch($this->buildUrl($path), $data);
            if (!$response->successful()) {
                Log::warning("Firebase UPDATE failed on {$path}: " . $response->body());
            }
            return $response->successful();
        } catch (\Throwable $e) {
            Log::error("Firebase UPDATE exception on {$path}: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Tambah item baru dengan auto-ID Firebase (POST).
     */
    public function push(string $path, array $data): ?string
    {
        try {
            $response = Http::timeout(12)->post($this->buildUrl($path), $data);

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
     * Hapus node pada path tertentu (DELETE).
     */
    public function delete(string $path): bool
    {
        try {
            $response = Http::timeout(12)->delete($this->buildUrl($path));
            return $response->successful();
        } catch (\Throwable $e) {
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
     * Catat jejak audit append-only ke log_aktivitas/{id_lokasi}/{id_log}.
     */
    public function logActivity(
        string $idLokasi,
        ?string $idUser,
        string $jenisAksi,
        array $detailPayload = [],
        ?string $ipAddress = null
    ): string {
        $now = Carbon::now('Asia/Jakarta');
        $lokasi = $idLokasi ?: 'GLOBAL';
        $idLog = 'LOG_' . $now->format('YmdHis') . '_' . strtoupper(Str::random(5));

        $this->set("log_aktivitas/{$lokasi}/{$idLog}", [
            'id_log' => $idLog,
            'id_lokasi' => $lokasi,
            'id_user' => $idUser ?? 'SYSTEM',
            'jenis_aksi' => strtoupper($jenisAksi),
            'detail_payload' => json_encode($detailPayload, JSON_UNESCAPED_UNICODE),
            'ip_address' => $ipAddress ?? (request()?->ip() ?? '127.0.0.1'),
            'created_at' => $now->toIso8601String(),
        ]);

        return $idLog;
    }
}
