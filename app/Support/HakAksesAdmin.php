<?php

namespace App\Support;

use Illuminate\Support\Facades\Auth;

/**
 * Hak akses panel admin per role (ported dari legacy HakAksesAdmin).
 *
 * operator   — customer service & chatbot: knowledge, FAQ, promo, order, kontak, gangguan, riwayat percakapan
 * admin      — operasional penuh + users + chat (kecuali AI Prompt)
 * pimpinan   — read-only: dashboard, paket, fitur, area, promo, order, kontak, gangguan, riwayat percakapan
 * superadmin — akses penuh termasuk AI Prompt & pengaturan
 */
final class HakAksesAdmin
{
    /** @var array<string, list<string>> */
    private const HALAMAN = [
        'operator' => [
            'dashboard',
            'livechat',
            'knowledge',
            'faqs',
            'promos',
            'orders',
            'contacts',
            'outages',
            'conversations',
        ],
        'admin' => [
            'dashboard',
            'livechat',
            'packages',
            'features',
            'knowledge',
            'faqs',
            'promos',
            'areas',
            'orders',
            'contacts',
            'outages',
            'conversations',
            'users',
            'settings',
        ],
        'pimpinan' => [
            'dashboard',
            'livechat',
            'packages',
            'features',
            'promos',
            'areas',
            'orders',
            'contacts',
            'outages',
            'conversations',
        ],
    ];

    /** Map prefix route name → kunci halaman ACL */
    private const ROUTE_PAGE = [
        'admin.dashboard' => 'dashboard',
        'admin.livechat' => 'livechat',
        'admin.packages' => 'packages',
        'admin.features' => 'features',
        'admin.knowledge' => 'knowledge',
        'admin.faqs' => 'faqs',
        'admin.promos' => 'promos',
        'admin.areas' => 'areas',
        'admin.orders' => 'orders',
        'admin.contacts' => 'contacts',
        'admin.outages' => 'outages',
        'admin.conversations' => 'conversations',
        'admin.users' => 'users',
        'admin.settings' => 'settings',
        'admin.prompts' => 'prompts',
    ];

    public static function role(): string
    {
        return (string) (Auth::guard('admin')->user()?->peran ?? '');
    }

    public static function isSuperadmin(): bool
    {
        return self::role() === 'superadmin';
    }

    public static function bolehMasukAdmin(): bool
    {
        return in_array(self::role(), ['operator', 'admin', 'pimpinan', 'superadmin'], true);
    }

    public static function isPimpinan(): bool
    {
        return self::role() === 'pimpinan';
    }

    public static function bolehLihat(string $page): bool
    {
        if (self::isSuperadmin()) {
            return true;
        }

        if (self::hanyaSuperadmin($page)) {
            return false;
        }

        $allowed = self::HALAMAN[self::role()] ?? [];

        return in_array($page, $allowed, true);
    }

    public static function bolehTulis(string $page): bool
    {
        if (self::isSuperadmin()) {
            return true;
        }

        // Pimpinan: lihat saja, tidak boleh ubah data
        if (self::isPimpinan()) {
            return false;
        }

        return self::bolehLihat($page);
    }

    public static function hanyaSuperadmin(string $page): bool
    {
        return $page === 'prompts';
    }

    public static function pageFromRoute(?string $routeName): ?string
    {
        if (! $routeName) {
            return null;
        }

        foreach (self::ROUTE_PAGE as $prefix => $page) {
            if ($routeName === $prefix || str_starts_with($routeName, $prefix.'.')) {
                return $page;
            }
        }

        return null;
    }

    public static function bolehAksesRoute(?string $routeName, string $method = 'GET'): bool
    {
        if (in_array($routeName, ['admin.login', 'admin.login.submit', 'admin.logout'], true)) {
            return true;
        }

        if (! self::bolehMasukAdmin()) {
            return false;
        }

        if (self::isSuperadmin()) {
            return true;
        }

        $page = self::pageFromRoute($routeName);
        if ($page === null) {
            return true; // rute admin tak dikenal: izinkan agar tidak lockout
        }

        if (! self::bolehLihat($page)) {
            return false;
        }

        if (strtoupper($method) !== 'GET' && ! self::bolehTulis($page)) {
            return false;
        }

        return true;
    }
}
