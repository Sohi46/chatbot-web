<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\FiturLayanan;
use App\Models\PaketInternet;
use App\Models\PengaturanChatbot;
use App\Support\LanggananSection;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Menu: Fitur Layanan & Section (`/admin/features`)
 * Kegunaan: Mengatur fitur keunggulan layanan dan teks petunjuk langkah "Cara Berlangganan".
 */
class ServiceFeatureController extends Controller
{
    public function index()
    {
        $features = FiturLayanan::query()->orderBy('urutan')->get();
        $packages = PaketInternet::query()->where('aktif', 1)->orderBy('urutan')->get();
        $settings = PengaturanChatbot::query()->pluck('nilai_pengaturan', 'kunci_pengaturan');
        $sectionTitle = $settings['layanan_section_title'] ?? 'FITUR LAYANAN';
        $langganan = LanggananSection::fromJson($settings['langganan_section_content'] ?? null);

        return view('admin.features.index', compact('features', 'packages', 'sectionTitle', 'langganan'));
    }

    public function saveSection(Request $request)
    {
        $data = $request->validate([
            'section_title' => ['required', 'string', 'max:150'],
        ]);

        PengaturanChatbot::query()->updateOrCreate(
            ['kunci_pengaturan' => 'layanan_section_title'],
            [
                'nilai_pengaturan' => $data['section_title'],
                'tipe_pengaturan' => 'string',
                'administrator_id' => Auth::guard('admin')->id(),
                'diubah_pada' => now(),
            ]
        );

        return back()->with('success', 'Judul section disimpan.');
    }

    public function saveLangganan(Request $request)
    {
        $data = $request->validate([
            'tag' => ['nullable', 'string', 'max:100'],
            'title' => ['nullable', 'string', 'max:150'],
            'lead' => ['nullable', 'string', 'max:255'],
            'cta_label' => ['nullable', 'string', 'max:150'],
            'cta_message' => ['nullable', 'string', 'max:255'],
            'step_title_1' => ['nullable', 'string', 'max:150'],
            'step_desc_1' => ['nullable', 'string', 'max:255'],
            'step_title_2' => ['nullable', 'string', 'max:150'],
            'step_desc_2' => ['nullable', 'string', 'max:255'],
            'step_title_3' => ['nullable', 'string', 'max:150'],
            'step_desc_3' => ['nullable', 'string', 'max:255'],
            'step_title_4' => ['nullable', 'string', 'max:150'],
            'step_desc_4' => ['nullable', 'string', 'max:255'],
        ]);

        $defaults = LanggananSection::default();
        $config = [
            'tag' => $data['tag'] ?: $defaults['tag'],
            'title' => $data['title'] ?: $defaults['title'],
            'lead' => $data['lead'] ?: $defaults['lead'],
            'cta_label' => $data['cta_label'] ?: $defaults['cta_label'],
            'cta_message' => $data['cta_message'] ?: $defaults['cta_message'],
            'steps' => [],
        ];

        for ($i = 1; $i <= 4; $i++) {
            $config['steps'][] = [
                'title' => $data["step_title_{$i}"] ?: $defaults['steps'][$i - 1]['title'],
                'description' => $data["step_desc_{$i}"] ?: $defaults['steps'][$i - 1]['description'],
            ];
        }

        PengaturanChatbot::query()->updateOrCreate(
            ['kunci_pengaturan' => 'langganan_section_content'],
            [
                'nilai_pengaturan' => json_encode($config, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'tipe_pengaturan' => 'json',
                'administrator_id' => Auth::guard('admin')->id(),
                'diubah_pada' => now(),
            ]
        );

        return back()->with('success', 'Section Cara Berlangganan disimpan.')->withFragment('cara-berlangganan');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'judul' => ['required', 'string', 'max:80'],
            'deskripsi' => ['nullable', 'string', 'max:255'],
            'ikon' => ['nullable', 'string', 'max:30'],
            'paket_internet_id' => ['nullable', 'integer'],
            'urutan' => ['nullable', 'integer'],
            'aktif' => ['nullable', 'boolean'],
        ]);

        FiturLayanan::query()->create([
            ...$data,
            'urutan' => (int) ($data['urutan'] ?? 0),
            'aktif' => $request->boolean('aktif', true),
            'administrator_id' => Auth::guard('admin')->id(),
        ]);

        return back()->with('success', 'Fitur layanan ditambahkan.');
    }

    public function update(Request $request, int $id)
    {
        $feature = FiturLayanan::query()->findOrFail($id);
        $data = $request->validate([
            'judul' => ['required', 'string', 'max:80'],
            'deskripsi' => ['nullable', 'string', 'max:255'],
            'ikon' => ['nullable', 'string', 'max:30'],
            'paket_internet_id' => ['nullable', 'integer'],
            'urutan' => ['nullable', 'integer'],
            'aktif' => ['nullable', 'boolean'],
        ]);

        $feature->update([
            ...$data,
            'urutan' => (int) ($data['urutan'] ?? 0),
            'aktif' => $request->boolean('aktif', true),
        ]);

        return back()->with('success', 'Fitur layanan diperbarui.');
    }

    public function destroy(int $id)
    {
        FiturLayanan::query()->whereKey($id)->delete();

        return back()->with('success', 'Fitur layanan dihapus.');
    }
}
