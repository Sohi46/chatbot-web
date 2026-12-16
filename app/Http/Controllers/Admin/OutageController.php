<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\RiwayatGangguan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Menu: Riwayat Gangguan / Outage (`/admin/outages`)
 * Kegunaan: Kelola informasi gangguan jaringan per wilayah (ongoing/resolved) agar AI Chatbot otomatis menginfokan ke pelanggan.
 */
class OutageController extends Controller
{
    public function index()
    {
        $outages = RiwayatGangguan::query()
            ->orderByDesc('mulai_gangguan')
            ->limit(50)
            ->get();

        return view('admin.outages.index', compact('outages'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'wilayah' => ['required', 'string', 'max:60'],
            'judul' => ['required', 'string', 'max:120'],
            'deskripsi' => ['nullable', 'string'],
            'mulai_gangguan' => ['required', 'date'],
            'selesai_gangguan' => ['nullable', 'date'],
            'status' => ['nullable', 'in:ongoing,resolved'],
            'jumlah_terdampak' => ['nullable', 'integer', 'min:0'],
        ]);

        RiwayatGangguan::query()->create([
            ...$data,
            'status' => $data['status'] ?? 'ongoing',
            'jumlah_terdampak' => (int) ($data['jumlah_terdampak'] ?? 0),
            'administrator_id' => Auth::guard('admin')->id(),
        ]);

        return back()->with('success', 'Data gangguan ditambahkan.');
    }

    public function update(Request $request, int $id)
    {
        $outage = RiwayatGangguan::query()->findOrFail($id);
        $data = $request->validate([
            'wilayah' => ['required', 'string', 'max:60'],
            'judul' => ['required', 'string', 'max:120'],
            'deskripsi' => ['nullable', 'string'],
            'mulai_gangguan' => ['required', 'date'],
            'selesai_gangguan' => ['nullable', 'date'],
            'jumlah_terdampak' => ['nullable', 'integer', 'min:0'],
        ]);

        $outage->update([
            ...$data,
            'jumlah_terdampak' => (int) ($data['jumlah_terdampak'] ?? 0),
        ]);

        return back()->with('success', 'Data gangguan diperbarui.');
    }

    public function updateStatus(Request $request, int $id)
    {
        $outage = RiwayatGangguan::query()->findOrFail($id);
        $data = $request->validate([
            'status' => ['required', 'in:ongoing,resolved'],
            'selesai_gangguan' => ['nullable', 'date'],
        ]);

        $selesai = $data['selesai_gangguan'] ?? null;
        if ($data['status'] === 'resolved' && ! $selesai) {
            $selesai = now();
        }

        $outage->update([
            'status' => $data['status'],
            'selesai_gangguan' => $selesai,
        ]);

        return back()->with('success', 'Status gangguan diperbarui.');
    }

    public function destroy(int $id)
    {
        RiwayatGangguan::query()->whereKey($id)->delete();

        return back()->with('success', 'Data gangguan dihapus.');
    }
}
