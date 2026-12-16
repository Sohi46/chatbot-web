<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BasisPengetahuan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

/**
 * Menu: Basis Pengetahuan / Knowledge Base (`/admin/knowledge`)
 * Kegunaan: Mengelola artikel basis pengetahuan yang digunakan AI Chatbot untuk menjawab pertanyaan pelanggan.
 */
class KnowledgeController extends Controller
{
    public function index()
    {
        $items = BasisPengetahuan::query()->orderByDesc('basis_pengetahuan_id')->paginate(20);

        return view('admin.knowledge.index', compact('items'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'kategori' => ['required', 'string', 'max:30'],
            'judul' => ['required', 'string', 'max:120'],
            'isi' => ['required', 'string'],
            'kata_kunci' => ['nullable', 'string', 'max:255'],
            'prioritas' => ['nullable', 'integer'],
            'aktif' => ['nullable', 'boolean'],
        ]);

        BasisPengetahuan::query()->create([
            ...$data,
            'slug' => Str::slug($data['judul']).'-'.Str::random(4),
            'prioritas' => (int) ($data['prioritas'] ?? 0),
            'aktif' => $request->boolean('aktif', true),
            'administrator_id' => Auth::guard('admin')->id(),
        ]);

        return redirect()->route('admin.knowledge.index')->with('success', 'Artikel ditambahkan.');
    }

    public function update(Request $request, int $id)
    {
        $item = BasisPengetahuan::query()->findOrFail($id);

        $data = $request->validate([
            'kategori' => ['required', 'string', 'max:30'],
            'judul' => ['required', 'string', 'max:120'],
            'isi' => ['required', 'string'],
            'kata_kunci' => ['nullable', 'string', 'max:255'],
            'prioritas' => ['nullable', 'integer'],
            'aktif' => ['nullable', 'boolean'],
        ]);

        $item->update([
            ...$data,
            'prioritas' => (int) ($data['prioritas'] ?? 0),
            'aktif' => $request->boolean('aktif', true),
        ]);

        return redirect()->route('admin.knowledge.index')->with('success', 'Artikel diperbarui.');
    }

    public function destroy(int $id)
    {
        BasisPengetahuan::query()->whereKey($id)->delete();

        return redirect()->route('admin.knowledge.index')->with('success', 'Artikel dihapus.');
    }
}
