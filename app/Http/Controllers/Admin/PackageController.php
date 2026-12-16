<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PaketInternet;
use App\Models\PaketPremium;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Menu: Kelola Paket Internet (`/admin/packages`)
 * Kegunaan: Mengelola (Tambah, Edit, Hapus) data Paket Internet Fiber Optic dan Paket Premium Dedicated.
 */
class PackageController extends Controller
{
    public function index()
    {
        $packages = PaketInternet::query()->orderBy('urutan')->get();
        $premiums = PaketPremium::query()->orderBy('urutan')->orderBy('paket_premium_id')->get();

        return view('admin.packages.index', compact('packages', 'premiums'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'nama_paket' => ['required', 'string', 'max:60'],
            'slug' => ['nullable', 'string', 'max:60'],
            'kecepatan_unduh' => ['required', 'integer', 'min:1'],
            'kecepatan_unggah' => ['required', 'integer', 'min:1'],
            'harga' => ['required', 'numeric', 'min:0'],
            'deskripsi' => ['nullable', 'string', 'max:255'],
            'fitur' => ['nullable', 'string'],
            'urutan' => ['nullable', 'integer'],
            'aktif' => ['nullable', 'boolean'],
        ]);

        $data['slug'] = $data['slug'] ?: Str::slug($data['nama_paket']);
        $data['aktif'] = $request->boolean('aktif', true);
        $data['urutan'] = (int) ($data['urutan'] ?? 0);
        $data['fitur'] = $this->encodeFiturJson($request->input('fitur'));

        PaketInternet::query()->create($data);

        return redirect()->route('admin.packages.index')->with('success', 'Paket ditambahkan.');
    }

    public function update(Request $request, int $id)
    {
        $pkg = PaketInternet::query()->findOrFail($id);

        $data = $request->validate([
            'nama_paket' => ['required', 'string', 'max:60'],
            'slug' => ['required', 'string', 'max:60'],
            'kecepatan_unduh' => ['required', 'integer', 'min:1'],
            'kecepatan_unggah' => ['required', 'integer', 'min:1'],
            'harga' => ['required', 'numeric', 'min:0'],
            'deskripsi' => ['nullable', 'string', 'max:255'],
            'fitur' => ['nullable', 'string'],
            'urutan' => ['nullable', 'integer'],
            'aktif' => ['nullable', 'boolean'],
        ]);

        $data['aktif'] = $request->boolean('aktif', true);
        $data['urutan'] = (int) ($data['urutan'] ?? 0);
        $data['fitur'] = $this->encodeFiturJson($request->input('fitur'));
        $pkg->update($data);

        return redirect()->route('admin.packages.index')->with('success', 'Paket diperbarui.');
    }

    public function destroy(int $id)
    {
        PaketInternet::query()->whereKey($id)->delete();

        return redirect()->route('admin.packages.index')->with('success', 'Paket dihapus.');
    }

    public function storePremium(Request $request)
    {
        $data = $this->validatePremium($request);

        PaketPremium::query()->create([
            ...$data,
            'fitur' => $this->encodeFitur($request->input('fitur')),
            'administrator_id' => Auth::guard('admin')->id(),
        ]);

        return redirect()->route('admin.packages.index')->with('success', 'Paket premium ditambahkan.')->withFragment('paket-premium');
    }

    public function updatePremium(Request $request, int $id)
    {
        $premium = PaketPremium::query()->findOrFail($id);
        $data = $this->validatePremium($request);

        $premium->update([
            ...$data,
            'fitur' => $this->encodeFitur($request->input('fitur')),
            'administrator_id' => Auth::guard('admin')->id(),
        ]);

        return redirect()->route('admin.packages.index')->with('success', 'Paket premium diperbarui.')->withFragment('paket-premium');
    }

    public function destroyPremium(int $id)
    {
        PaketPremium::query()->whereKey($id)->delete();

        return redirect()->route('admin.packages.index')->with('success', 'Paket premium dihapus.')->withFragment('paket-premium');
    }

    /** @return array<string, mixed> */
    private function validatePremium(Request $request): array
    {
        $data = $request->validate([
            'judul' => ['required', 'string', 'max:60'],
            'badge' => ['nullable', 'string', 'max:30'],
            'kapasitas_teks' => ['nullable', 'string', 'max:60'],
            'harga_label' => ['nullable', 'string', 'max:30'],
            'ikon' => ['nullable', Rule::in(['pin', 'crown'])],
            'tombol_teks' => ['nullable', 'string', 'max:30'],
            'tombol_href' => ['nullable', 'string', 'max:100'],
            'urutan' => ['nullable', 'integer'],
            'unggulan' => ['nullable', 'boolean'],
            'aktif' => ['nullable', 'boolean'],
        ]);

        return [
            'judul' => $data['judul'],
            'badge' => $data['badge'] ?? null,
            'kapasitas_teks' => $data['kapasitas_teks'] ?? '',
            'harga_label' => $data['harga_label'] ?: 'Harga Call',
            'ikon' => $data['ikon'] ?? 'pin',
            'tombol_teks' => $data['tombol_teks'] ?: 'Hubungi Kami',
            'tombol_href' => $data['tombol_href'] ?: 'wa:cs',
            'urutan' => (int) ($data['urutan'] ?? 0),
            'unggulan' => $request->boolean('unggulan'),
            'aktif' => $request->boolean('aktif', true),
        ];
    }

    /** @return list<string> */
    private function encodeFitur(mixed $input): array
    {
        if (is_array($input)) {
            return array_values(array_filter(array_map('trim', $input)));
        }

        $text = trim((string) $input);
        if ($text === '') {
            return [];
        }

        return array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $text) ?: [])));
    }

    private function encodeFiturJson(mixed $input): string
    {
        return json_encode($this->encodeFitur($input), JSON_UNESCAPED_UNICODE) ?: '[]';
    }
}
