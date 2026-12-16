<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PaketInternet;
use App\Models\PengaturanChatbot;
use App\Models\PertanyaanUmum;
use App\Models\PesanChat;
use App\Models\SesiChat;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use TeleportLegacy\Helpers\WebsiteHelper;
use TeleportLegacy\Services\LayananChat;
use Throwable;

/**
 * Fitur: API Endpoint Widget TeleBot (`/api/telebot`, `/api.php`)
 * Kegunaan: Menangani komunikasi widget chat melayang (inisialisasi sesi, kirim pesan ke AI, muat riwayat, muat FAQ cepat, & daftar paket).
 * Format respons: { success, message?, data }
 */
class ChatController extends Controller
{
    public function dispatch(Request $request): JsonResponse
    {
        $action = (string) $request->query('action', $request->input('action', ''));

        try {
            return match ($action) {
                'chat.init' => $this->init($request),
                'chat.send' => $this->send($request),
                'chat.history' => $this->history($request),
                'chat.request_operator' => $this->requestOperator($request),
                'chat.poll' => $this->poll($request),
                'chat.faqs' => $this->faqs(),
                'chat.settings' => $this->settings(),
                'packages.list' => $this->packages(),
                'health', 'ping' => $this->ok(['status' => 'ok', 'versi' => config('app.version')]),
                default => $this->fail('Action tidak dikenal: '.$action, 404),
            };
        } catch (Throwable $e) {
            report($e);

            return $this->fail(
                config('app.debug') ? $e->getMessage() : 'Terjadi kesalahan internal.',
                500
            );
        }
    }

    private function ensureWebsiteEnabled(): ?JsonResponse
    {
        if (! WebsiteHelper::isEnabled()) {
            return $this->fail('Layanan chat sedang tidak tersedia. Website dalam mode maintenance.', 503);
        }

        return null;
    }

    private function init(Request $request): JsonResponse
    {
        if ($blocked = $this->ensureWebsiteEnabled()) {
            return $blocked;
        }

        $chat = new LayananChat();
        $hasil = $chat->inisialisasiSesi([
            'name'          => (string) $request->input('name', ''),
            'phone'         => (string) $request->input('phone', ''),
            'customer_type' => (string) $request->input('customer_type', 'baru'),
            'customer_id'   => (string) $request->input('customer_id', ''),
            'address'       => (string) $request->input('address', ''),
            'ip'            => $request->ip(),
            'perangkat'     => (string) $request->userAgent(),
        ]);

        return $this->ok($hasil, 'Session chat dimulai');
    }

    private function send(Request $request): JsonResponse
    {
        if ($blocked = $this->ensureWebsiteEnabled()) {
            return $blocked;
        }

        $sessionId = trim((string) $request->input('session_id', ''));
        $message = trim((string) $request->input('message', ''));

        if ($sessionId === '' || $message === '') {
            return $this->fail('session_id dan message wajib diisi', 422);
        }

        if (mb_strlen($message) > 2000) {
            return $this->fail('Pesan terlalu panjang (maks. 2000 karakter)', 422);
        }

        // Cek apakah sesi ini sedang dalam mode Live Chat Operator (escalated / accepted)
        $sesi = SesiChat::query()->where('kode_sesi', $sessionId)->first();
        if ($sesi) {
            $meta = is_array($sesi->metadata) ? $sesi->metadata : (json_decode($sesi->metadata ?? '[]', true) ?: []);
            $isLiveChat = $sesi->status === 'escalated' || ($meta['live_status'] ?? '') === 'accepted' || ($meta['live_status'] ?? '') === 'waiting';

            if ($isLiveChat) {
                // Simpan pesan user langsung tanpa memanggil AI Gemini
                $pesan = PesanChat::create([
                    'sesi_chat_id' => $sesi->sesi_chat_id,
                    'peran'        => 'user',
                    'isi'          => $message,
                    'dibuat_pada'  => now(),
                ]);

                $sesi->diubah_pada = now();
                $sesi->save();

                return $this->ok([
                    'session_id'    => $sessionId,
                    'reply'         => null,
                    'is_live'       => true,
                    'live_status'   => $meta['live_status'] ?? 'waiting',
                    'operator_nama' => $meta['operator_nama'] ?? null,
                    'message_id'    => $pesan->pesan_chat_id,
                ]);
            }
        }

        $chat = new LayananChat();
        $hasil = $chat->prosesPesan($sessionId, $message, [
            'phone' => (string) $request->input('phone', ''),
            'ip' => $request->ip(),
        ]);

        if (isset($hasil['intent']) && $hasil['intent'] === 'request_operator') {
            $sesiObj = SesiChat::query()->where('kode_sesi', $sessionId)->first();
            if ($sesiObj) {
                $meta = is_array($sesiObj->metadata) ? $sesiObj->metadata : (json_decode($sesiObj->metadata ?? '[]', true) ?: []);
                $meta['live_status'] = 'waiting';
                $meta['requested_at'] = now()->toDateTimeString();

                $sesiObj->status = 'escalated';
                $sesiObj->metadata = $meta;
                $sesiObj->diubah_pada = now();
                $sesiObj->save();

                $hasil['is_live'] = true;
                $hasil['live_status'] = 'waiting';
            }
        }

        return $this->ok($hasil);
    }

    private function requestOperator(Request $request): JsonResponse
    {
        if ($blocked = $this->ensureWebsiteEnabled()) {
            return $blocked;
        }

        $sessionId = trim((string) $request->input('session_id', ''));
        if ($sessionId === '') {
            return $this->fail('session_id wajib diisi', 422);
        }

        $sesi = SesiChat::query()->where('kode_sesi', $sessionId)->first();
        if (!$sesi) {
            return $this->fail('Sesi tidak ditemukan', 404);
        }

        $meta = is_array($sesi->metadata) ? $sesi->metadata : (json_decode($sesi->metadata ?? '[]', true) ?: []);
        $meta['live_status'] = 'waiting';
        $meta['requested_at'] = now()->toDateTimeString();

        $sesi->status = 'escalated';
        $sesi->metadata = $meta;
        $sesi->diubah_pada = now();
        $sesi->save();

        $replyText = "⏳ Permintaan Anda telah diteruskan ke Customer Support Teleport.Net. Mohon tunggu beberapa saat, operator kami akan segera bergabung ke ruang obrolan.";

        PesanChat::create([
            'sesi_chat_id' => $sesi->sesi_chat_id,
            'peran'        => 'assistant',
            'isi'          => $replyText,
            'penyedia_ai'  => 'system',
            'dibuat_pada'  => now(),
        ]);

        return $this->ok([
            'session_id'    => $sessionId,
            'status'        => 'escalated',
            'live_status'   => 'waiting',
            'reply'         => $replyText,
            'operator_nama' => null,
        ], 'Permintaan terhubung ke operator berhasil dikirim.');
    }

    private function poll(Request $request): JsonResponse
    {
        $sessionId = trim((string) $request->query('session_id', $request->input('session_id', '')));
        $lastId = (int) $request->query('last_id', $request->input('last_id', 0));

        if ($sessionId === '') {
            return $this->fail('session_id wajib diisi', 422);
        }

        $sesi = SesiChat::query()->where('kode_sesi', $sessionId)->first();
        if (!$sesi) {
            return $this->fail('Sesi tidak ditemukan', 404);
        }

        $query = PesanChat::query()
            ->where('sesi_chat_id', $sesi->sesi_chat_id);

        if ($lastId > 0) {
            $query->where('pesan_chat_id', '>', $lastId);
        }

        $messages = $query->orderBy('pesan_chat_id', 'asc')->get()->map(function ($msg) {
            return [
                'id'          => $msg->pesan_chat_id,
                'peran'       => $msg->peran,
                'isi'         => $msg->isi,
                'penyedia_ai' => $msg->penyedia_ai,
                'waktu'       => $msg->dibuat_pada ? Carbon::parse($msg->dibuat_pada)->format('H:i') : '',
            ];
        });

        $meta = is_array($sesi->metadata) ? $sesi->metadata : (json_decode($sesi->metadata ?? '[]', true) ?: []);

        return $this->ok([
            'session_id'    => $sessionId,
            'status'        => $sesi->status,
            'live_status'   => $meta['live_status'] ?? ($sesi->status === 'escalated' ? 'waiting' : 'bot'),
            'operator_nama' => $meta['operator_nama'] ?? null,
            'messages'      => $messages,
        ]);
    }

    private function history(Request $request): JsonResponse
    {
        $sessionId = (string) $request->query('session_id', $request->input('session_id', ''));
        if ($sessionId === '') {
            return $this->fail('session_id wajib diisi', 422);
        }

        $chat = new LayananChat();

        return $this->ok($chat->ambilRiwayat($sessionId));
    }

    private function faqs(): JsonResponse
    {
        $faqs = PertanyaanUmum::query()
            ->where('aktif', 1)
            ->orderBy('urutan')
            ->orderBy('pertanyaan_umum_id')
            ->limit(10)
            ->get(['pertanyaan', 'jawaban', 'kategori']);

        return $this->ok($faqs);
    }

    private function settings(): JsonResponse
    {
        $settings = PengaturanChatbot::query()
            ->pluck('nilai_pengaturan', 'kunci_pengaturan')
            ->all();

        $enabled = WebsiteHelper::isEnabled();
        $settings['website_enabled'] = $enabled ? '1' : '0';
        $settings['widget_enabled'] = $enabled ? '1' : '0';

        return $this->ok($settings);
    }

    private function packages(): JsonResponse
    {
        $packages = PaketInternet::query()
            ->where('aktif', 1)
            ->orderBy('urutan')
            ->get([
                'paket_internet_id',
                'nama_paket',
                'slug',
                'kecepatan_unduh',
                'kecepatan_unggah',
                'harga',
                'deskripsi',
                'fitur',
            ]);

        return $this->ok($packages);
    }

    private function ok(mixed $data, string $message = 'OK'): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => $data,
        ]);
    }

    private function fail(string $message, int $status = 400): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => $message,
            'data' => null,
        ], $status);
    }
}
