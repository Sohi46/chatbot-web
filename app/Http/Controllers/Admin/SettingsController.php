<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\KunciApi;
use App\Models\PengaturanChatbot;
use App\Models\PromptAi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use TeleportLegacy\Helpers\WebsiteHelper;

/**
 * Menu: Pengaturan Website & API (`/admin/settings`)
 * Kegunaan: Mengubah konfigurasi identitas website (logo, WA, alamat), API Key Google Gemini, toggle mode maintenance, dan whitelist setting keys.
 */
class SettingsController extends Controller
{
    /** Whitelist kunci pengaturan yang boleh disimpan via form admin. */
    private const ALLOWED_KEYS = [
        'widget_title',
        'widget_greeting',
        'widget_placeholder',
        'widget_primary_color',
        'widget_enabled',
        'company_whatsapp',
        'company_email',
        'company_address',
        'enable_dark_mode',
        'ai_model',
        'max_context_messages',
        'layanan_section_title',
        'langganan_section_content',
        'website_enabled',
    ];

    public function index()
    {
        $settings = PengaturanChatbot::query()
            ->pluck('nilai_pengaturan', 'kunci_pengaturan')
            ->all();

        $apiKeys = KunciApi::query()
            ->where('penyedia', 'gemini')
            ->orderByDesc('kunci_api_id')
            ->get(['kunci_api_id', 'penyedia', 'aktif', 'terakhir_dipakai', 'dibuat_pada']);

        $prompts = PromptAi::query()->orderByDesc('dibuat_pada')->limit(5)->get();

        return view('admin.settings.index', [
            'settings' => $settings,
            'apiKeys' => $apiKeys,
            'prompts' => $prompts,
            'websiteOn' => WebsiteHelper::isEnabled(),
        ]);
    }

    public function save(Request $request)
    {
        $items = $request->input('settings', []);
        if (! is_array($items)) {
            return back()->with('success', 'Tidak ada perubahan.');
        }

        // Hanya terima kunci yang ada di whitelist
        $items = array_intersect_key($items, array_flip(self::ALLOWED_KEYS));

        if (empty($items)) {
            return back()->with('success', 'Tidak ada perubahan.');
        }

        $adminId = Auth::guard('admin')->id();
        foreach ($items as $key => $value) {
            PengaturanChatbot::query()->updateOrCreate(
                ['kunci_pengaturan' => (string) $key],
                [
                    'nilai_pengaturan' => (string) $value,
                    'administrator_id' => $adminId,
                    'diubah_pada' => now(),
                ]
            );
        }

        if (isset($items['widget_enabled'])) {
            $enabled = in_array(strtolower(trim((string) $items['widget_enabled'])), ['1', 'true', 'on', 'yes'], true);
            WebsiteHelper::setEnabled($enabled);
        }

        return back()->with('success', 'Pengaturan disimpan.');
    }

    public function saveApiKey(Request $request)
    {
        $data = $request->validate([
            'api_key' => ['required', 'string', 'min:10'],
        ]);

        KunciApi::query()->create([
            'penyedia' => 'gemini',
            'kunci_api_val' => $data['api_key'],
            'aktif' => 1,
            'administrator_id' => Auth::guard('admin')->id(),
        ]);

        return back()->with('success', 'API Key Gemini disimpan.');
    }

    public function toggleApiKey(Request $request)
    {
        $id = (int) $request->input('id');
        $key = KunciApi::query()->findOrFail($id);
        $key->update(['aktif' => ! $key->aktif]);

        return back()->with('success', 'Status API Key diperbarui.');
    }

    public function deleteApiKey(Request $request)
    {
        KunciApi::query()->whereKey((int) $request->input('id'))->delete();

        return back()->with('success', 'API Key dihapus.');
    }

    public function toggleWebsite()
    {
        $new = ! WebsiteHelper::isEnabled();
        WebsiteHelper::setEnabled($new);

        return back()->with('success', 'Website '.($new ? 'diaktifkan' : 'dinonaktifkan').'.');
    }

    public function uploadImages(Request $request)
    {
        $request->validate([
            'logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg', 'max:2048'],
            'favicon' => ['nullable', 'file', 'mimes:png,ico', 'max:1024'],
        ]);

        if ($request->hasFile('logo')) {
            $logo = $request->file('logo');
            $logo->move(public_path('assets/images'), 'logo-teleport.png');
        }

        if ($request->hasFile('favicon')) {
            $favicon = $request->file('favicon');
            // Check if extension is ico and save as png if we want to force it, but let's just keep the original name favicon.png
            // Note: HTML uses favicon.png, so we force save it as favicon.png
            $favicon->move(public_path(), 'favicon.png');
        }

        return back()->with('success', 'Identitas visual website berhasil diperbarui.');
    }
}
