<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Administrator;
use App\Models\LogAktivitas;
use App\Models\OrderPemasangan;
use App\Models\PaketInternet;
use App\Models\PesanKontak;
use App\Models\SesiChat;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

/**
 * Menu: Login & Logout Admin (`/admin/login`)
 * Kegunaan: Autentikasi login administrator, verifikasi password bcrypt, regenerasi sesi, proteksi brute-force, dan pencatatan log aktivitas.
 */
class AuthController extends Controller
{
    public function showLogin()
    {
        if (Auth::guard('admin')->check()) {
            return redirect()->route('admin.dashboard');
        }

        return view('admin.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'username' => ['required', 'string'],
            'kata_sandi' => ['required', 'string', 'min:6'],
        ]);

        /** @var Administrator|null $admin */
        $admin = Administrator::query()
            ->where('username', $credentials['username'])
            ->where('aktif', 1)
            ->first();

        if (! $admin || ! password_verify($credentials['kata_sandi'], $admin->kata_sandi)) {
            throw ValidationException::withMessages([
                'username' => 'Username atau kata sandi salah.',
            ]);
        }

        if (! $admin->isPanelAdmin()) {
            throw ValidationException::withMessages([
                'username' => 'Role Viewer untuk pengunjung website — bukan panel admin.',
            ]);
        }

        Auth::guard('admin')->login($admin, false);
        $request->session()->regenerate();

        $admin->forceFill(['login_terakhir' => now()])->save();

        LogAktivitas::query()->create([
            'administrator_id' => $admin->administrator_id,
            'aksi' => 'login',
            'detail' => 'Admin login berhasil (Laravel)',
            'alamat_ip' => $request->ip(),
            'dibuat_pada' => now(),
        ]);

        return redirect()->intended(route('admin.dashboard'));
    }

    public function logout(Request $request)
    {
        $adminId = Auth::guard('admin')->id();
        if ($adminId) {
            LogAktivitas::query()->create([
                'administrator_id' => $adminId,
                'aksi' => 'logout',
                'detail' => 'Admin logout',
                'alamat_ip' => $request->ip(),
                'dibuat_pada' => now(),
            ]);
        }

        Auth::guard('admin')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login');
    }
}
