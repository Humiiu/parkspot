<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ParkSpotRoleMiddleware
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = session('parkspot_user');

        if (!is_array($user) || empty($user['id_user'])) {
            return redirect()->route('login')->with('error', 'Silakan masuk terlebih dahulu.');
        }

        if (!empty($roles) && !in_array($user['role'] ?? '', $roles, true)) {
            $role = $user['role'] ?? '';
            return match ($role) {
                'admin' => redirect()->route('admin.denah')->with('error', 'Akses ditolak untuk hak akses Anda.'),
                'owner' => redirect()->route('owner.rekap')->with('error', 'Akses ditolak untuk hak akses Anda.'),
                'petugas' => redirect()->route('pos.gate_in')->with('error', 'Akses ditolak untuk hak akses Anda.'),
                default => redirect()->route('login')->with('error', 'Akun ini khusus aplikasi Mobile Member.'),
            };
        }

        return $next($request);
    }
}
