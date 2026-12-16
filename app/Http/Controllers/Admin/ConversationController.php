<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SesiChat;

/**
 * Menu: Riwayat Chatbot (`/admin/conversations`)
 * Kegunaan: Memantau dan melihat detail percakapan obrolan antara pengunjung website dengan AI TeleBot.
 */
class ConversationController extends Controller
{
    public function index()
    {
        $sessions = SesiChat::query()
            ->with('intent')
            ->withCount('pesan')
            ->orderByDesc('sesi_chat_id')
            ->paginate(30);

        return view('admin.conversations.index', compact('sessions'));
    }

    public function show(string $kodeSesi)
    {
        $session = SesiChat::query()
            ->with(['intent', 'pesan.intent'])
            ->where('kode_sesi', $kodeSesi)
            ->firstOrFail();

        // pastikan pesan terurut
        $session->setRelation(
            'pesan',
            $session->pesan->sortBy('pesan_chat_id')->values()
        );

        return view('admin.conversations.show', compact('session'));
    }

    public function destroy(int $id)
    {
        $session = SesiChat::query()->findOrFail($id);
        $session->delete();

        return redirect()->route('admin.conversations.index')->with('success', 'Riwayat percakapan berhasil dihapus.');
    }
}
