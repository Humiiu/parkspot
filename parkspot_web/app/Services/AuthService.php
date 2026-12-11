<?php

namespace App\Services;

use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AuthService
{
    public function __construct(protected FirebaseService $firebase) {}

    /**
     * Login menggunakan email atau username dari master_user (+ idx_email).
     */
    public function attemptLogin(string $identifier, string $password): array
    {
        $clean = strtolower(trim($identifier));
        $foundUser = null;

        // 1. Cek cepat lewat idx_email jika input berbentuk email
        if (str_contains($clean, '@')) {
            $uid = $this->firebase->get('idx_email/' . FirebaseService::emailIndexKey($clean));
            if (is_string($uid) && $uid !== '') {
                $foundUser = $this->firebase->get("master_user/{$uid}");
            }
        }

        // 2. Fallback scan master_user (username atau email)
        if (!$foundUser) {
            $users = $this->firebase->get('master_user') ?? [];
            foreach ($users as $key => $u) {
                if (!is_array($u)) continue;
                $uEmail = strtolower($u['email'] ?? '');
                $uUsername = strtolower($u['username'] ?? '');
                if ($uEmail === $clean || $uUsername === $clean) {
                    $foundUser = array_merge($u, ['id_user' => $u['id_user'] ?? $key]);
                    break;
                }
            }
        }

        if (!$foundUser) {
            return ['success' => false, 'status' => 401, 'message' => 'Invalid username or password.'];
        }

        // UJI-10: Akun nonaktif ditolak
        if (empty($foundUser['status_aktif'])) {
            return ['success' => false, 'status' => 403, 'message' => 'Account is inactive. Please contact an administrator.'];
        }

        $storedHash = (string)($foundUser['password_hash'] ?? '');
        $valid = $storedHash !== '' && Hash::check($password, $storedHash);

        if (!$valid) {
            return ['success' => false, 'status' => 401, 'message' => 'Invalid username or password.'];
        }

        $lokasiLog = !empty($foundUser['assigned_id_lokasi']) ? $foundUser['assigned_id_lokasi'] : 'GLOBAL';
        $this->firebase->logActivity($lokasiLog, $foundUser['id_user'], 'LOGIN', [
            'pesan' => "{$foundUser['nama_lengkap']} ({$foundUser['role']}) signed in",
            'role' => $foundUser['role'],
        ]);

        unset($foundUser['password_hash']);

        return [
            'success' => true,
            'status' => 200,
            'message' => 'Signed in successfully.',
            'user' => $foundUser,
            'token' => $this->issueApiToken($foundUser),
        ];
    }

    /**
     * Logout hanya menutup sesi login dan mencatat log (tidak menutup shift kasir).
     */
    public function recordLogout(array $user): void
    {
        $lokasiLog = !empty($user['assigned_id_lokasi']) ? $user['assigned_id_lokasi'] : 'GLOBAL';
        $this->firebase->logActivity($lokasiLog, $user['id_user'] ?? 'UNKNOWN', 'LOGOUT', [
            'pesan' => ($user['nama_lengkap'] ?? 'Staff') . " signed out",
        ]);
    }

    /**
     * Registrasi Member baru (validasi duplikasi email & username).
     */
    public function registerMember(string $namaLengkap, string $email, string $username, string $password): array
    {
        $emailLow = strtolower(trim($email));
        $usernameLow = strtolower(trim($username));
        $users = $this->firebase->get('master_user') ?? [];

        foreach ($users as $u) {
            if (!is_array($u)) continue;
            if (strtolower($u['email'] ?? '') === $emailLow) {
                return ['success' => false, 'status' => 422, 'message' => 'Email is already registered.'];
            }
            if (strtolower($u['username'] ?? '') === $usernameLow) {
                return ['success' => false, 'status' => 422, 'message' => 'Username is already taken.'];
            }
        }

        $idUser = 'USR_MEM_' . strtoupper(Str::random(6));
        $userData = [
            'id_user' => $idUser,
            'nama_lengkap' => trim($namaLengkap),
            'email' => $emailLow,
            'username' => $usernameLow,
            'password_hash' => Hash::make($password),
            'kartu_uid_nfc' => '',
            'role' => 'member',
            'assigned_id_lokasi' => '',
            'status_aktif' => true,
        ];

        $this->firebase->set("master_user/{$idUser}", $userData);
        $this->firebase->set('idx_email/' . FirebaseService::emailIndexKey($emailLow), $idUser);

        $this->firebase->logActivity('GLOBAL', $idUser, 'MASTER_CRUD', [
            'pesan' => "Registered new member: {$userData['nama_lengkap']} (@{$usernameLow})",
        ]);

        unset($userData['password_hash']);

        return [
            'success' => true,
            'status' => 201,
            'message' => 'Member registration successful.',
            'user' => $userData,
            'token' => $this->issueApiToken($userData),
        ];
    }

    /**
     * Terbitkan Bearer token bertanda tangan HMAC-SHA256 untuk API Mobile (0 round-trip DB).
     */
    public function issueApiToken(array $user, int $ttlSeconds = 604800): string
    {
        $now = time();
        $payload = [
            'uid' => (string)($user['id_user'] ?? ''),
            'role' => (string)($user['role'] ?? 'member'),
            'iat' => $now,
            'exp' => $now + max(300, $ttlSeconds),
        ];
        $encoded = rtrim(strtr(base64_encode(json_encode($payload)), '+/', '-_'), '=');
        $sig = hash_hmac('sha256', $encoded, (string)config('app.key'));

        return "{$encoded}.{$sig}";
    }

    /**
     * Verifikasi tanda tangan dan masa berlaku Bearer token API Mobile.
     */
    public function verifyApiToken(string $token): ?array
    {
        $parts = explode('.', trim($token), 2);
        if (count($parts) !== 2 || $parts[0] === '' || $parts[1] === '') {
            return null;
        }

        [$encoded, $providedSig] = $parts;
        $expectedSig = hash_hmac('sha256', $encoded, (string)config('app.key'));
        if (!hash_equals($expectedSig, $providedSig)) {
            return null;
        }

        $padded = strtr($encoded, '-_', '+/') . str_repeat('=', (4 - strlen($encoded) % 4) % 4);
        $decoded = json_decode((string)base64_decode($padded, true), true);
        if (!is_array($decoded) || empty($decoded['uid'])) {
            return null;
        }

        if ((int)($decoded['exp'] ?? 0) < time()) {
            return null;
        }

        return $decoded;
    }
}
