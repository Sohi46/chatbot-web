<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Administrator;
use App\Models\LogAktivitas;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

/**
 * Menu: Manajemen Admin (`/admin/users`)
 * Kegunaan: Mengelola akun pengelola website (Superadmin, Admin, Operator, Pimpinan) dan hak aksesnya.
 */
class UserAdminController extends Controller
{
    private const PANEL_ROLES = ['operator', 'admin', 'pimpinan', 'superadmin'];

    public function index()
    {
        $admins = Administrator::query()
            ->orderBy('administrator_id')
            ->get(['administrator_id', 'username', 'email', 'nama_lengkap', 'peran', 'aktif', 'login_terakhir', 'dibuat_pada']);

        foreach ($admins as $admin) {
            $admin->last_ip = LogAktivitas::query()
                ->where('administrator_id', $admin->administrator_id)
                ->where('aksi', 'login')
                ->orderByDesc('dibuat_pada')
                ->value('alamat_ip');
        }

        return view('admin.users.index', [
            'admins' => $admins,
            'current' => Auth::guard('admin')->user(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'username' => ['required', 'string', 'max:30', 'unique:administrator,username'],
            'email' => ['required', 'email', 'max:80', 'unique:administrator,email'],
            'nama_lengkap' => ['required', 'string', 'max:60'],
            'kata_sandi' => ['required', 'string', 'min:6'],
            'peran' => ['required', Rule::in(self::PANEL_ROLES)],
            'aktif' => ['nullable', 'boolean'],
        ]);

        if ($data['peran'] === 'superadmin' && ! Auth::guard('admin')->user()?->isSuperadmin()) {
            return back()->with('error', 'Hanya Super Admin yang dapat membuat akun Super Admin.');
        }

        Administrator::query()->create([
            'username' => $data['username'],
            'email' => $data['email'],
            'nama_lengkap' => $data['nama_lengkap'],
            'kata_sandi' => Hash::make($data['kata_sandi']),
            'peran' => $data['peran'],
            'aktif' => $request->boolean('aktif', true),
        ]);

        return redirect()->route('admin.users.index')->with('success', 'Pengguna berhasil ditambahkan.');
    }

    public function update(Request $request, int $id)
    {
        $admin = Administrator::query()->findOrFail($id);
        $currentUser = Auth::guard('admin')->user();

        if ($admin->peran === 'superadmin' && ! $currentUser?->isSuperadmin()) {
            return back()->with('error', 'Hanya Super Admin yang dapat mengubah akun Super Admin.');
        }

        $data = $request->validate([
            'email' => ['required', 'email', 'max:80', Rule::unique('administrator', 'email')->ignore($id, 'administrator_id')],
            'nama_lengkap' => ['required', 'string', 'max:60'],
            'kata_sandi' => ['nullable', 'string', 'min:6'],
            'peran' => ['required', Rule::in(self::PANEL_ROLES)],
            'aktif' => ['nullable', 'boolean'],
        ]);

        if ($data['peran'] === 'superadmin' && ! $currentUser?->isSuperadmin()) {
            return back()->with('error', 'Hanya Super Admin yang dapat menetapkan role Super Admin.');
        }

        $payload = [
            'email' => $data['email'],
            'nama_lengkap' => $data['nama_lengkap'],
            'peran' => $data['peran'],
            'aktif' => $request->boolean('aktif', true),
        ];
        if (! empty($data['kata_sandi'])) {
            $payload['kata_sandi'] = Hash::make($data['kata_sandi']);
        }

        $admin->update($payload);

        return back()->with('success', 'Data admin diperbarui.');
    }

    public function destroy(int $id)
    {
        if ($id === (int) Auth::guard('admin')->id()) {
            return back()->with('error', 'Tidak dapat menghapus akun sendiri.');
        }

        Administrator::query()
            ->where('administrator_id', $id)
            ->where('peran', '!=', 'superadmin')
            ->delete();

        return back()->with('success', 'Admin dihapus.');
    }
}
