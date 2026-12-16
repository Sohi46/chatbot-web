<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AreaLayanan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Menu: Area Layanan (`/admin/areas`)
 * Kegunaan: Mengelola titik lokasi jaringan di peta (Latitude, Longitude, Status Jaringan Aktif/Soon).
 */
class AreaController extends Controller
{
    public function index()
    {
        $areas = AreaLayanan::query()->orderBy('urutan')->get();

        return view('admin.areas.index', compact('areas'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'kode' => ['required', 'string', 'max:30'],
            'nama' => ['required', 'string', 'max:80'],
            'latitude' => ['required', 'numeric'],
            'longitude' => ['required', 'numeric'],
            'status' => ['required', 'in:active,soon'],
            'urutan' => ['nullable', 'integer'],
            'aktif' => ['nullable', 'boolean'],
            'warna' => ['nullable', 'string', 'max:20'],
            'jarak_km' => ['nullable', 'numeric'],
        ]);

        AreaLayanan::query()->create([
            ...$data,
            'urutan' => (int) ($data['urutan'] ?? 0),
            'aktif' => $request->boolean('aktif', true),
            'administrator_id' => Auth::guard('admin')->id(),
        ]);

        return back()->with('success', 'Area ditambahkan.');
    }

    public function update(Request $request, int $id)
    {
        $area = AreaLayanan::query()->findOrFail($id);
        $data = $request->validate([
            'kode' => ['required', 'string', 'max:30'],
            'nama' => ['required', 'string', 'max:80'],
            'latitude' => ['required', 'numeric'],
            'longitude' => ['required', 'numeric'],
            'status' => ['required', 'in:active,soon'],
            'urutan' => ['nullable', 'integer'],
            'aktif' => ['nullable', 'boolean'],
            'warna' => ['nullable', 'string', 'max:20'],
            'jarak_km' => ['nullable', 'numeric'],
        ]);

        $area->update([
            ...$data,
            'urutan' => (int) ($data['urutan'] ?? 0),
            'aktif' => $request->boolean('aktif', true),
        ]);

        return back()->with('success', 'Area diperbarui.');
    }

    public function destroy(int $id)
    {
        AreaLayanan::query()->whereKey($id)->delete();

        return back()->with('success', 'Area dihapus.');
    }
}
