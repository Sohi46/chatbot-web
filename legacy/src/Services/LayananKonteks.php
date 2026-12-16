<?php

namespace TeleportLegacy\Services;

use TeleportLegacy\Helpers\Tabel;

use TeleportLegacy\Core\Database;

/**
 * LayananKonteks - Kelola konteks percakapan untuk efisiensi token AI
 */
class LayananKonteks
{
    private \PDO $db;
    private int $maxMessages;

    public function __construct()
    {
        $this->db = Database::getInstance();
        $this->maxMessages = (int) config('app.chat.max_context_messages', 10);
    }

    /**
     * Ambil riwayat pesan session untuk context AI
     *
     * @return array<int, array{role: string, content: string}>
     */
    public function getContextMessages(string $sessionId): array
    {
        $stmt = $this->db->prepare(
            'SELECT peran, isi FROM ' . Tabel::PESAN_CHAT . ' pc
             INNER JOIN ' . Tabel::SESI_CHAT . ' sc ON pc.sesi_chat_id = sc.sesi_chat_id
             WHERE sc.kode_sesi = ?
             ORDER BY pc.dibuat_pada DESC
             LIMIT ?'
        );
        $stmt->execute([$sessionId, $this->maxMessages]);
        $messages = array_reverse($stmt->fetchAll());

        return array_map(fn($m) => [
            'role'    => $m['peran'],
            'content' => $m['isi'],
        ], $messages);
    }

    /**
     * Ringkas context jika terlalu panjang (sliding window)
     */
    public function trimContext(array $messages): array
    {
        if (count($messages) <= $this->maxMessages) {
            return $messages;
        }

        // Pertahankan pesan system + N pesan terakhir
        $system = array_filter($messages, fn($m) => $m['role'] === 'system');
        $nonSystem = array_filter($messages, fn($m) => $m['role'] !== 'system');
        $recent = array_slice(array_values($nonSystem), -$this->maxMessages);

        return array_merge(array_values($system), $recent);
    }

    /**
     * Bangun metadata context untuk AI (intent sebelumnya)
     */
    public function buildSessionContext(string $sessionId): string
    {
        $stmt = $this->db->prepare(
            'SELECT cs.*, i.nama_intent as intent_terakhir
             FROM ' . Tabel::SESI_CHAT . ' cs
             LEFT JOIN ' . Tabel::INTENT_NLP . ' i ON cs.intent_nlp_id = i.intent_nlp_id
             WHERE cs.kode_sesi = ?'
        );
        $stmt->execute([$sessionId]);
        $session = $stmt->fetch();

        if (!$session) {
            return '';
        }

        $context = "=== KONTEKS PELANGGAN & SESI ===\n";

        if (!empty($session['nama_pengunjung'])) {
            $context .= "Nama Pengguna: {$session['nama_pengunjung']}\n";
        }

        $meta = [];
        if (!empty($session['metadata'])) {
            $meta = is_array($session['metadata']) ? $session['metadata'] : json_decode($session['metadata'], true);
        }

        $tipePelanggan = $meta['tipe_pelanggan'] ?? 'baru';
        if ($tipePelanggan === 'lama') {
            $context .= "Status Pelanggan: PELANGGAN LAMA (Sudah Terdaftar/Aktif Berlangganan)\n";
            if (!empty($meta['id_pel'])) {
                $context .= "ID Pelanggan: {$meta['id_pel']}\n";
            }
        } else {
            $context .= "Status Pelanggan: CALON PELANGGAN BARU (Belum Berlangganan)\n";
        }

        if (!empty($meta['alamat'])) {
            $context .= "Alamat/Wilayah: {$meta['alamat']}\n";
        }

        if (!empty($session['hp_pengunjung'])) {
            $context .= "No. WhatsApp/HP: {$session['hp_pengunjung']}\n";
        }

        if (!empty($session['intent_terakhir'])) {
            $context .= "Intent Terakhir: {$session['intent_terakhir']}\n";
        }

        return $context;
    }

    public function updateLastIntent(string $sessionId, string $intent): void
    {
        $intentId = (new LayananNlp())->resolveIntentId($intent);
        $this->db->prepare(
            'UPDATE ' . Tabel::SESI_CHAT . ' SET intent_nlp_id = ?, diubah_pada = NOW() WHERE kode_sesi = ?'
        )->execute([$intentId, $sessionId]);
    }
}
