<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\IntentNlp;
use App\Models\PertanyaanUmum;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Menu: Pertanyaan Umum / FAQ (`/admin/faqs`)
 * Kegunaan: Mengelola daftar Pertanyaan Umum dan memetakan dengan Intent NLP Chatbot.
 */
class FaqController extends Controller
{
    public function index()
    {
        $faqs = PertanyaanUmum::query()
            ->leftJoin('intent_nlp', 'pertanyaan_umum.intent_nlp_id', '=', 'intent_nlp.intent_nlp_id')
            ->select('pertanyaan_umum.*', 'intent_nlp.nama_tampil as intent_label')
            ->orderBy('pertanyaan_umum.urutan')
            ->orderBy('pertanyaan_umum.pertanyaan_umum_id')
            ->get();

        $intents = IntentNlp::query()
            ->where('aktif', 1)
            ->orderBy('nama_tampil')
            ->get(['intent_nlp_id', 'nama_intent', 'nama_tampil']);

        return view('admin.faqs.index', compact('faqs', 'intents'));
    }

    public function store(Request $request)
    {
        $request->merge([
            'intent_nlp_id' => $request->input('intent_nlp_id') ?: null,
        ]);

        $data = $request->validate([
            'pertanyaan' => ['required', 'string', 'max:255'],
            'jawaban' => ['required', 'string'],
            'kategori' => ['nullable', 'string', 'max:30'],
            'intent_nlp_id' => ['nullable', 'integer', 'exists:intent_nlp,intent_nlp_id'],
            'kata_kunci' => ['nullable', 'string', 'max:255'],
            'urutan' => ['nullable', 'integer'],
            'aktif' => ['nullable', 'boolean'],
        ]);

        PertanyaanUmum::query()->create([
            ...$data,
            'kategori' => $data['kategori'] ?? 'general',
            'intent_nlp_id' => $data['intent_nlp_id'] ?? null,
            'urutan' => (int) ($data['urutan'] ?? 0),
            'aktif' => $request->boolean('aktif', true),
            'administrator_id' => Auth::guard('admin')->id(),
        ]);

        return back()->with('success', 'FAQ ditambahkan.');
    }

    public function update(Request $request, int $id)
    {
        $faq = PertanyaanUmum::query()->findOrFail($id);

        $request->merge([
            'intent_nlp_id' => $request->input('intent_nlp_id') ?: null,
        ]);

        $data = $request->validate([
            'pertanyaan' => ['required', 'string', 'max:255'],
            'jawaban' => ['required', 'string'],
            'kategori' => ['nullable', 'string', 'max:30'],
            'intent_nlp_id' => ['nullable', 'integer', 'exists:intent_nlp,intent_nlp_id'],
            'kata_kunci' => ['nullable', 'string', 'max:255'],
            'urutan' => ['nullable', 'integer'],
            'aktif' => ['nullable', 'boolean'],
        ]);

        $faq->update([
            ...$data,
            'intent_nlp_id' => $data['intent_nlp_id'] ?? null,
            'urutan' => (int) ($data['urutan'] ?? 0),
            'aktif' => $request->boolean('aktif', true),
        ]);

        return back()->with('success', 'FAQ diperbarui.');
    }

    public function destroy(int $id)
    {
        PertanyaanUmum::query()->whereKey($id)->delete();

        return back()->with('success', 'FAQ dihapus.');
    }
}
