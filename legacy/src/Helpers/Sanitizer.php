<?php

namespace TeleportLegacy\Helpers;

/**
 * Sanitizer - Pembersihan input untuk mencegah XSS dan injection
 */
class Sanitizer
{
    public static function string(?string $value): string
    {
        if ($value === null) {
            return '';
        }
        return trim(htmlspecialchars(strip_tags($value), ENT_QUOTES, 'UTF-8'));
    }

    public static function email(?string $value): string
    {
        return filter_var(trim($value ?? ''), FILTER_SANITIZE_EMAIL) ?: '';
    }

    public static function int(mixed $value): int
    {
        return (int) filter_var($value, FILTER_SANITIZE_NUMBER_INT);
    }

    public static function float(mixed $value): float
    {
        return (float) filter_var($value, FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION);
    }

    public static function array(array $data, callable $callback): array
    {
        return array_map($callback, $data);
    }

    /** Sanitasi untuk disimpan ke DB (tanpa htmlspecialchars) */
    public static function dbString(?string $value): string
    {
        return trim(strip_tags($value ?? ''));
    }
}
