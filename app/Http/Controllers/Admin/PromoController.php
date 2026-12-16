<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PaketInternet;
use App\Models\Promo;
use Illuminate\Http\Request;

/**
 * Menu: Promo Diskon (`/admin/promos`)
 * Kegunaan: Mengelola promo diskon, kode promo, dan masa berlaku promo internet.
 */
class PromoController extends Controller
{
    public function index()
    {
        $promos = Promo::query()
            ->leftJoin('paket_internet', 'promo.paket_internet_id', '=', 'paket_internet.paket_internet_id')
            ->select('promo.*', 'paket_internet.nama_paket as package_name')
            ->orderByDesc('promo.mulai')
            ->get();
        $packages = PaketInternet::query()->where('aktif', 1)->orderBy('urutan')->get();

        return view('admin.promos.index', compact('promos', 'packages'));
    }

    public function store(Request $request)
    {
        $request->merge([
            'paket_internet_id' => $request->input('paket_internet_id') ?: null,
        ]);

        $data = $request->validate([
            'judul' => ['required', 'string', 'max:100'],
            'deskripsi' => ['nullable', 'string'],
            'kode_promo' => ['nullable', 'string', 'max:30'],
            'paket_internet_id' => ['nullable', 'integer', 'exists:paket_internet,paket_internet_id'],
            'diskon_persen' => ['nullable', 'numeric'],
            'diskon_nominal' => ['nullable', 'numeric'],
            'mulai' => ['required', 'date'],
            'berakhir' => ['required', 'date'],
            'aktif' => ['nullable', 'boolean'],
        ]);

        Promo::query()->create([
            ...$data,
            'paket_internet_id' => $data['paket_internet_id'] ?? null,
            'aktif' => $request->boolean('aktif', true),
            'diskon_persen' => $data['diskon_persen'] ?? 0,
            'diskon_nominal' => $data['diskon_nominal'] ?? 0,
        ]);

        return back()->with('success', 'Promo ditambahkan.');
    }

    public function update(Request $request, int $id)
    {
        $promo = Promo::query()->findOrFail($id);

        $request->merge([
            'paket_internet_id' => $request->input('paket_internet_id') ?: null,
        ]);

        $data = $request->validate([
            'judul' => ['required', 'string', 'max:100'],
            'deskripsi' => ['nullable', 'string'],
            'kode_promo' => ['nullable', 'string', 'max:30'],
            'paket_internet_id' => ['nullable', 'integer', 'exists:paket_internet,paket_internet_id'],
            'diskon_persen' => ['nullable', 'numeric'],
            'mulai' => ['required', 'date'],
            'berakhir' => ['required', 'date'],
            'aktif' => ['nullable', 'boolean'],
        ]);

        $promo->update([
            ...$data,
            'paket_internet_id' => $data['paket_internet_id'] ?? null,
            'aktif' => $request->boolean('aktif', true),
        ]);

        return back()->with('success', 'Promo diperbarui.');
    }

    public function destroy(int $id)
    {
        Promo::query()->whereKey($id)->delete();

        return back()->with('success', 'Promo dihapus.');
    }
}
