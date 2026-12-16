<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\KunciApi;
use App\Models\PengaturanChatbot;
use App\Models\PromptAi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Menu: System Prompt AI (`/admin/prompts`)
 * Kegunaan: Mengatur instruksi karakter/peran (System Prompt) untuk AI Google Gemini dalam merespon pesan pelanggan.
 */
class AiPromptController extends Controller
{
    public function index()
    {
        $prompts = PromptAi::query()->orderByDesc('dibuat_pada')->get();
        
        $settings = PengaturanChatbot::query()
            ->pluck('nilai_pengaturan', 'kunci_pengaturan')
            ->all();

        $apiKeys = KunciApi::query()
            ->where('penyedia', 'gemini')
            ->orderByDesc('kunci_api_id')
            ->get(['kunci_api_id', 'penyedia', 'aktif', 'terakhir_dipakai', 'dibuat_pada']);

        return view('admin.prompts.index', [
            'prompts' => $prompts,
            'settings' => $settings,
            'apiKeys' => $apiKeys,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:60'],
            'tipe_peran' => ['required', 'string', 'max:30'],
            'prompt_sistem' => ['required', 'string'],
            'aktif' => ['nullable', 'boolean'],
        ]);

        $aktif = $request->boolean('aktif', true);
        if ($aktif) {
            PromptAi::query()->where('tipe_peran', $data['tipe_peran'])->update(['aktif' => 0]);
        }

        PromptAi::query()->create([
            ...$data,
            'aktif' => $aktif,
            'administrator_id' => Auth::guard('admin')->id(),
        ]);

        return back()->with('success', 'System prompt ditambahkan.');
    }

    public function update(Request $request, int $id)
    {
        $prompt = PromptAi::query()->findOrFail($id);
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:60'],
            'tipe_peran' => ['required', 'string', 'max:30'],
            'prompt_sistem' => ['required', 'string'],
            'aktif' => ['nullable', 'boolean'],
        ]);

        $aktif = $request->boolean('aktif', true);
        if ($aktif) {
            PromptAi::query()
                ->where('tipe_peran', $data['tipe_peran'])
                ->where('prompt_ai_id', '!=', $id)
                ->update(['aktif' => 0]);
        }

        $prompt->update([
            ...$data,
            'aktif' => $aktif,
            'versi' => ((int) $prompt->versi) + 1,
        ]);

        return back()->with('success', 'System prompt diperbarui.');
    }

    public function destroy(int $id)
    {
        PromptAi::query()->whereKey($id)->delete();

        return back()->with('success', 'System prompt dihapus.');
    }
}
