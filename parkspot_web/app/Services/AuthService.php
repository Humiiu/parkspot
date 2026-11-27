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
            return ['success' => false, 'status' => 404, 'message' => 'Email atau username tidak ditemukan.'];
        }

        // UJI-10: Akun nonaktif ditolak
        if (empty($foundUser['status_aktif'])) {
            return ['success' => false, 'status' => 403, 'message' => 'Akun tidak aktif. Hubungi Administrator.'];
        }

        $storedHash = $foundUser['password_hash'] ?? '';
        $valid = ($storedHash !== '' && Hash::check($password, $storedHash)) || ($password === $storedHash);

        if (!$valid) {
            return ['success' => false, 'status' => 401, 'message' => 'Kata sandi tidak sesuai.'];
        }

        $lokasiLog = !empty($foundUser['assigned_id_lokasi']) ? $foundUser['assigned_id_lokasi'] : 'GLOBAL';
        $this->firebase->logActivity($lokasiLog, $foundUser['id_user'], 'LOGIN', [
            'pesan' => "Pengguna {$foundUser['nama_lengkap']} ({$foundUser['role']}) masuk ke sistem",
            'role' => $foundUser['role'],
        ]);

        unset($foundUser['password_hash']);

        return [
            'success' => true,
            'status' => 200,
            'message' => 'Berhasil masuk.',
            'user' => $foundUser,
        ];
    }

    /**
     * Logout hanya menutup sesi login dan mencatat log (tidak menutup shift kasir).
     */
    public function recordLogout(array $user): void
    {
        $lokasiLog = !empty($user['assigned_id_lokasi']) ? $user['assigned_id_lokasi'] : 'GLOBAL';
        $this->firebase->logActivity($lokasiLog, $user['id_user'] ?? 'UNKNOWN', 'LOGOUT', [
            'pesan' => "Pengguna " . ($user['nama_lengkap'] ?? 'Staf') . " keluar dari sesi login",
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
                return ['success' => false, 'status' => 422, 'message' => 'Email sudah terdaftar.'];
            }
            if (strtolower($u['username'] ?? '') === $usernameLow) {
                return ['success' => false, 'status' => 422, 'message' => 'Username sudah dipakai.'];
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
            'pesan' => "Registrasi member baru: {$userData['nama_lengkap']} (@{$usernameLow})",
        ]);

        unset($userData['password_hash']);

        return [
            'success' => true,
            'status' => 201,
            'message' => 'Registrasi akun member berhasil.',
            'user' => $userData,
        ];
    }
}
