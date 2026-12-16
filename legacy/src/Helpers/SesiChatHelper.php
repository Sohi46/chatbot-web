<?php

namespace TeleportLegacy\Helpers;

use TeleportLegacy\Core\Database;
use TeleportLegacy\Helpers\Tabel;

/**
 * SesiChatHelper - Helper untuk pencarian dan pemrosesan data sesi chat
 */
class SesiChatHelper
{
    /**
     * Mendapatkan ID integer sesi_chat berdasarkan kode_sesi.
     *
     * @param string $kodeSesi
     * @return int|null
     */
    public static function idFromKode(string $kodeSesi): ?int
    {
        if (trim($kodeSesi) === '') {
            return null;
        }

        try {
            $db = Database::getInstance();
            $stmt = $db->prepare(
                'SELECT sesi_chat_id FROM ' . Tabel::SESI_CHAT . ' WHERE kode_sesi = ? LIMIT 1'
            );
            $stmt->execute([$kodeSesi]);
            $val = $stmt->fetchColumn();

            return $val !== false ? (int) $val : null;
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * Mendapatkan kode_sesi berdasarkan ID integer sesi_chat.
     *
     * @param int $sesiChatId
     * @return string|null
     */
    public static function kodeFromId(int $sesiChatId): ?string
    {
        if ($sesiChatId <= 0) {
            return null;
        }

        try {
            $db = Database::getInstance();
            $stmt = $db->prepare(
                'SELECT kode_sesi FROM ' . Tabel::SESI_CHAT . ' WHERE sesi_chat_id = ? LIMIT 1'
            );
            $stmt->execute([$sesiChatId]);
            $val = $stmt->fetchColumn();

            return $val !== false ? (string) $val : null;
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * Memeriksa apakah kode_sesi ada di database.
     *
     * @param string $kodeSesi
     * @return bool
     */
    public static function exists(string $kodeSesi): bool
    {
        return self::idFromKode($kodeSesi) !== null;
    }

    /**
     * Menghasilkan kode_sesi acak unik.
     */
    public static function generateKode(): string
    {
        return 'tb_' . bin2hex(random_bytes(12));
    }
}
