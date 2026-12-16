<?php

namespace TeleportLegacy\Helpers;

use TeleportLegacy\Helpers\Tabel;

use TeleportLegacy\Core\Database;

/**
 * WebsiteHelper - Status website publik ON/OFF
 */
class WebsiteHelper
{
    private const SETTING_KEY = 'website_enabled';

    public static function isEnabled(): bool
    {
        try {
            $db = Database::getInstance();
            $stmt = $db->prepare(
                'SELECT nilai_pengaturan FROM ' . Tabel::PENGATURAN_CHATBOT . ' WHERE kunci_pengaturan = ? LIMIT 1'
            );
            $stmt->execute([self::SETTING_KEY]);
            $value = $stmt->fetchColumn();

            // Fallback ke widget_enabled untuk kompatibilitas data lama
            if ($value === false) {
                $stmt->execute(['widget_enabled']);
                $value = $stmt->fetchColumn();
            }

            if ($value === false || $value === null) {
                return true;
            }

            return in_array(strtolower(trim((string) $value)), ['1', 'true', 'on', 'yes'], true);
        } catch (\Exception $e) {
            return true;
        }
    }

    public static function setEnabled(bool $enabled): void
    {
        $val = $enabled ? '1' : '0';
        $db = Database::getInstance();

        $stmt = $db->prepare(
            'INSERT INTO ' . Tabel::PENGATURAN_CHATBOT . ' (kunci_pengaturan, nilai_pengaturan, tipe_pengaturan)
             VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE nilai_pengaturan = VALUES(nilai_pengaturan), diubah_pada = NOW()'
        );

        // Sinkronkan kedua key agar widget & website konsisten
        $stmt->execute([self::SETTING_KEY, $val, 'boolean']);
        $stmt->execute(['widget_enabled', $val, 'boolean']);
    }
}
