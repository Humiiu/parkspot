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
            return redirect()->route('login')->with('error', 'Please sign in first.');
        }

        if (!empty($roles) && !in_array($user['role'] ?? '', $roles, true)) {
            $role = $user['role'] ?? '';
            return match ($role) {
                'admin' => redirect()->route('admin.denah')->with('error', 'Access denied for your role.'),
                'owner' => redirect()->route('owner.rekap')->with('error', 'Access denied for your role.'),
                'petugas' => redirect()->route('pos.gate_in')->with('error', 'Access denied for your role.'),
                default => redirect()->route('login')->with('error', 'This account is only for the Mobile Member app.'),
            };
        }

        return $next($request);
    }
}
