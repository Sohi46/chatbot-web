<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PesanKontak;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use TeleportLegacy\Services\LayananKontak;

/**
 * Menu: Pesan Masuk / Kontak (`/admin/contacts`)
 * Kegunaan: Membaca, melihat detail, dan merubah status pesan kontak dari pengunjung website.
 */
class ContactAdminController extends Controller
{
    public function index()
    {
        $messages = PesanKontak::query()->orderByDesc('pesan_kontak_id')->paginate(20);
        $baruCount = PesanKontak::query()->where('status', 'baru')->count();

        return view('admin.contacts.index', compact('messages', 'baruCount'));
    }

    public function show(int $id)
    {
        $msg = PesanKontak::query()->findOrFail($id);
        (new LayananKontak())->markRead($id, Auth::guard('admin')->id());
        $msg->refresh();

        return view('admin.contacts.show', compact('msg'));
    }

    public function updateStatus(Request $request, int $id)
    {
        $data = $request->validate([
            'status' => ['required', 'in:baru,dibaca,selesai'],
        ]);
        PesanKontak::query()->whereKey($id)->update([
            'status' => $data['status'],
            'administrator_id' => Auth::guard('admin')->id(),
        ]);

        return back()->with('success', 'Status diperbarui.');
    }

    public function destroy(int $id)
    {
        PesanKontak::query()->whereKey($id)->delete();

        return redirect()->route('admin.contacts.index')->with('success', 'Pesan dihapus.');
    }
}
