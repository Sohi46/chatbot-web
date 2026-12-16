<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PesanChat;
use App\Models\SesiChat;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/**
 * Menu: Live Chat Operator (`/admin/live-chat`)
 * Kegunaan: Workspace real-time untuk Operator / CS melayani percakapan langsung dengan pengunjung website.
 */
class LiveChatController extends Controller
{
    public function index()
    {
        return view('admin.livechat.index');
    }

    /**
     * Mengambil daftar sesi live chat (antrean dan aktif)
     */
    public function activeSessions(): JsonResponse
    {
        $sessions = SesiChat::query()
            ->where(function ($query) {
                $query->where('status', 'escalated')
                    ->orWhere('status', 'active');
            })
            ->with(['pesan' => function ($q) {
                $q->orderByDesc('pesan_chat_id')->limit(1);
            }])
            ->orderByDesc('diubah_pada')
            ->limit(40)
            ->get();

        $data = $sessions->map(function ($sesi) {
            $meta = is_array($sesi->metadata) ? $sesi->metadata : (json_decode($sesi->metadata ?? '[]', true) ?: []);
            $lastMsg = $sesi->pesan->first();

            return [
                'sesi_chat_id'    => $sesi->sesi_chat_id,
                'kode_sesi'       => $sesi->kode_sesi,
                'nama_pengunjung' => $sesi->nama_pengunjung ?: 'Pengunjung Web',
                'hp_pengunjung'   => $sesi->hp_pengunjung ?: '-',
                'alamat_ip'       => $sesi->alamat_ip,
                'perangkat'       => $sesi->perangkat,
                'status'          => $sesi->status,
                'live_status'     => $meta['live_status'] ?? ($sesi->status === 'escalated' ? 'waiting' : 'bot'),
                'operator_id'     => $meta['operator_id'] ?? null,
                'operator_nama'   => $meta['operator_nama'] ?? null,
                'last_message'    => $lastMsg ? [
                    'isi'   => $lastMsg->isi,
                    'peran' => $lastMsg->peran,
                    'waktu' => $lastMsg->dibuat_pada ? Carbon::parse($lastMsg->dibuat_pada)->format('H:i') : '',
                ] : null,
                'waktu_update'    => $sesi->diubah_pada ? Carbon::parse($sesi->diubah_pada)->diffForHumans() : '',
            ];
        });

        $pendingCount = SesiChat::query()
            ->where('status', 'escalated')
            ->where(function ($q) {
                $q->whereNull('metadata')
                    ->orWhereRaw("JSON_UNQUOTE(JSON_EXTRACT(metadata, '$.live_status')) != 'accepted'")
                    ->orWhereRaw("JSON_UNQUOTE(JSON_EXTRACT(metadata, '$.live_status')) IS NULL");
            })
            ->count();

        return response()->json([
            'success'      => true,
            'sessions'     => $data,
            'pendingCount' => $pendingCount,
        ]);
    }

    /**
     * Mengambil riwayat pesan percakapan untuk sesi tertentu
     */
    public function getMessages(string $kodeSesi): JsonResponse
    {
        $sesi = SesiChat::query()
            ->where('kode_sesi', $kodeSesi)
            ->firstOrFail();

        $messages = PesanChat::query()
            ->where('sesi_chat_id', $sesi->sesi_chat_id)
            ->orderBy('pesan_chat_id', 'asc')
            ->get()
            ->map(function ($msg) {
                return [
                    'id'          => $msg->pesan_chat_id,
                    'peran'       => $msg->peran,
                    'isi'         => $msg->isi,
                    'penyedia_ai' => $msg->penyedia_ai,
                    'dibuat_pada' => $msg->dibuat_pada ? Carbon::parse($msg->dibuat_pada)->format('H:i:s') : '',
                ];
            });

        $meta = is_array($sesi->metadata) ? $sesi->metadata : (json_decode($sesi->metadata ?? '[]', true) ?: []);

        return response()->json([
            'success' => true,
            'session' => [
                'sesi_chat_id'    => $sesi->sesi_chat_id,
                'kode_sesi'       => $sesi->kode_sesi,
                'nama_pengunjung' => $sesi->nama_pengunjung ?: 'Pengunjung Web',
                'hp_pengunjung'   => $sesi->hp_pengunjung ?: '-',
                'alamat_ip'       => $sesi->alamat_ip,
                'perangkat'       => $sesi->perangkat,
                'status'          => $sesi->status,
                'live_status'     => $meta['live_status'] ?? ($sesi->status === 'escalated' ? 'waiting' : 'bot'),
                'operator_id'     => $meta['operator_id'] ?? null,
                'operator_nama'   => $meta['operator_nama'] ?? null,
            ],
            'messages' => $messages,
        ]);
    }

    /**
     * Operator menerima / mengambil alih percakapan (Takeover)
     */
    public function takeover(Request $request, string $kodeSesi): JsonResponse
    {
        $admin = auth('admin')->user();
        if (!$admin) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);
        }

        $sesi = SesiChat::query()
            ->where('kode_sesi', $kodeSesi)
            ->firstOrFail();

        $meta = is_array($sesi->metadata) ? $sesi->metadata : (json_decode($sesi->metadata ?? '[]', true) ?: []);
        $meta['live_status'] = 'accepted';
        $meta['operator_id'] = $admin->administrator_id;
        $meta['operator_nama'] = $admin->nama_lengkap ?: $admin->username;
        $meta['operator_joined_at'] = now()->toDateTimeString();

        $sesi->status = 'escalated';
        $sesi->metadata = $meta;
        $sesi->diubah_pada = now();
        $sesi->save();

        // Kirim pesan sistem pemberitahuan ke ruang chat
        PesanChat::create([
            'sesi_chat_id' => $sesi->sesi_chat_id,
            'peran'        => 'assistant',
            'isi'          => "👋 Halo! Saya **{$meta['operator_nama']}** (Customer Support) telah bergabung ke ruang obrolan. Ada yang bisa kami bantu secara langsung?",
            'penyedia_ai'  => 'operator',
            'dibuat_pada'  => now(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Anda telah terhubung ke obrolan.',
            'session' => $sesi,
        ]);
    }

    /**
     * Operator mengirim pesan balasan ke pengunjung
     */
    public function sendMessage(Request $request, string $kodeSesi): JsonResponse
    {
        $request->validate([
            'message' => 'required|string|max:2000',
        ]);

        $admin = auth('admin')->user();
        $sesi = SesiChat::query()
            ->where('kode_sesi', $kodeSesi)
            ->firstOrFail();

        $meta = is_array($sesi->metadata) ? $sesi->metadata : (json_decode($sesi->metadata ?? '[]', true) ?: []);
        if (!isset($meta['operator_id'])) {
            $meta['live_status'] = 'accepted';
            $meta['operator_id'] = $admin?->administrator_id;
            $meta['operator_nama'] = $admin?->nama_lengkap ?: $admin?->username;
            $sesi->metadata = $meta;
        }

        $sesi->status = 'escalated';
        $sesi->diubah_pada = now();
        $sesi->save();

        $pesan = PesanChat::create([
            'sesi_chat_id' => $sesi->sesi_chat_id,
            'peran'        => 'assistant',
            'isi'          => trim($request->input('message')),
            'penyedia_ai'  => 'operator',
            'dibuat_pada'  => now(),
        ]);

        return response()->json([
            'success' => true,
            'message' => [
                'id'          => $pesan->pesan_chat_id,
                'peran'       => $pesan->peran,
                'isi'         => $pesan->isi,
                'penyedia_ai' => $pesan->penyedia_ai,
                'dibuat_pada' => Carbon::parse($pesan->dibuat_pada)->format('H:i:s'),
            ],
        ]);
    }

    /**
     * Selesaikan sesi live chat / kembalikan kontrol ke AI Bot
     */
    public function closeSession(Request $request, string $kodeSesi): JsonResponse
    {
        $sesi = SesiChat::query()
            ->where('kode_sesi', $kodeSesi)
            ->firstOrFail();

        $meta = is_array($sesi->metadata) ? $sesi->metadata : (json_decode($sesi->metadata ?? '[]', true) ?: []);
        $meta['live_status'] = 'ended';
        $meta['live_ended_at'] = now()->toDateTimeString();

        $action = $request->input('action', 'bot'); // 'bot' (kembalikan ke bot) atau 'close' (tutup total)

        if ($action === 'close') {
            $sesi->status = 'closed';
            $sesi->selesai_pada = now();
        } else {
            $sesi->status = 'active'; // kembali ke AI Bot
        }

        $sesi->metadata = $meta;
        $sesi->diubah_pada = now();
        $sesi->save();

        // Simpan pesan penutup
        PesanChat::create([
            'sesi_chat_id' => $sesi->sesi_chat_id,
            'peran'        => 'assistant',
            'isi'          => "✨ Sesi obrolan dengan Customer Support telah selesai. Terima kasih telah menghubungi kami. Anda kini dapat kembali berinteraksi dengan asisten AI TeleBot.",
            'penyedia_ai'  => 'operator',
            'dibuat_pada'  => now(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Sesi live chat berhasil diakhiri.',
        ]);
    }
}
