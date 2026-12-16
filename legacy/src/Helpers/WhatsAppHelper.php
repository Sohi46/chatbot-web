<?php

namespace TeleportLegacy\Helpers;

/**
 * WhatsAppHelper - Format nomor & URL wa.me (kode negara 62)
 */
class WhatsAppHelper
{
    public static function toDigits(string $phone): string
    {
        $digits = preg_replace('/[^0-9]/', '', $phone);
        if ($digits === '') {
            return '';
        }
        if (str_starts_with($digits, '0')) {
            return '62' . substr($digits, 1);
        }
        if (!str_starts_with($digits, '62')) {
            return '62' . $digits;
        }
        return $digits;
    }

    public static function toWaMeUrl(?string $phone, string $fallback = '6285155183049'): string
    {
        $digits = self::toDigits($phone ?? '');
        if ($digits === '') {
            $digits = self::toDigits($fallback);
        }
        return 'https://wa.me/' . $digits;
    }
}
