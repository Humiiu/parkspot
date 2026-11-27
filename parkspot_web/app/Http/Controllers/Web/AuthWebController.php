<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Services\AuthService;
use App\Services\ShiftService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuthWebController extends Controller
{
    public function __construct(
        protected AuthService $auth,
        protected ShiftService $shift
    ) {}

    public function showLogin(): View|RedirectResponse
    {
        $user = session('parkspot_user');
        if (is_array($user) && !empty($user['role'])) {
            return $this->redirectByRole($user);
        }

        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'identifier' => 'required|string',
            'password' => 'required|string',
        ], [
            'identifier.required' => 'Email atau username wajib diisi.',
            'password.required' => 'Kata sandi wajib diisi.',
        ]);

        $res = $this->auth->attemptLogin($validated['identifier'], $validated['password']);
        if (!$res['success']) {
            return back()->withInput(['identifier' => $validated['identifier']])->with('error', $res['message']);
        }

        $user = $res['user'];
        if (($user['role'] ?? '') === 'member') {
            return back()->with('error', 'Akun Member digunakan melalui aplikasi Mobile ParkSpot (Flutter).');
        }

        session(['parkspot_user' => $user]);
        $request->session()->regenerate();

        return $this->redirectByRole($user);
    }

    public function logout(Request $request): RedirectResponse
    {
        $user = session('parkspot_user');
        if (is_array($user)) {
            $this->auth->recordLogout($user);
        }

        // Logout hanya menutup sesi login; shift kasir tetap terbuka sampai Tutup Shift / Tutup Paksa
        $request->session()->forget(['parkspot_user', 'pos_active_shift_id']);
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', 'Anda telah keluar dari sesi login.');
    }

    protected function redirectByRole(array $user): RedirectResponse
    {
        $role = $user['role'] ?? '';
        if ($role === 'admin') {
            return redirect()->route('admin.denah');
        }
        if ($role === 'owner') {
            return redirect()->route('owner.rekap');
        }
        if ($role === 'petugas') {
            $lokasi = $user['assigned_id_lokasi'] ?? '';
            $activeShift = $lokasi ? $this->shift->getActiveShiftForPetugas($lokasi, $user['id_user']) : null;
            if ($activeShift) {
                session(['pos_active_shift_id' => $activeShift['id_shift']]);
                return redirect()->route('pos.gate_in');
            }
            return redirect()->route('pos.shift');
        }

        return redirect()->route('login');
    }
}
