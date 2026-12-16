<?php

namespace TeleportLegacy\Helpers;

use TeleportLegacy\Helpers\Tabel;

/**
 * Logger - Pencatatan aktivitas sistem
 */
class Logger
{
    private static function getLogPath(): string
    {
        $path = config('app.log_path', storage_path('logs') . DIRECTORY_SEPARATOR);
        if (! is_dir($path)) {
            mkdir($path, 0755, true);
        }

        return rtrim($path, '/\\') . DIRECTORY_SEPARATOR;
    }

    public static function log(string $level, string $message, array $context = []): void
    {
        $date     = date('Y-m-d H:i:s');
        $filename = self::getLogPath() . date('Y-m-d') . '.log';

        $contextStr = !empty($context) ? ' ' . json_encode($context, JSON_UNESCAPED_UNICODE) : '';
        $line = "[{$date}] [{$level}] {$message}{$contextStr}" . PHP_EOL;

        file_put_contents($filename, $line, FILE_APPEND | LOCK_EX);
    }

    public static function info(string $message, array $context = []): void
    {
        self::log('INFO', $message, $context);
    }

    public static function warning(string $message, array $context = []): void
    {
        self::log('WARNING', $message, $context);
    }

    public static function error(string $message, array $context = []): void
    {
        self::log('ERROR', $message, $context);
    }

    public static function activity(int $adminId, string $action, ?string $detail = null): void
    {
        try {
            $db = \TeleportLegacy\Core\Database::getInstance();
            $stmt = $db->prepare(
                'INSERT INTO ' . Tabel::LOG_AKTIVITAS . ' (administrator_id, aksi, detail, alamat_ip, dibuat_pada) VALUES (?, ?, ?, ?, NOW())'
            );
            $stmt->execute([
                $adminId,
                $action,
                $detail,
                $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0',
            ]);
        } catch (\Exception $e) {
            self::error('Gagal mencatat activity log: ' . $e->getMessage());
        }
    }
}
