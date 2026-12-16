<?php

namespace App\Support;

use App\Models\PaketInternet;
use App\Models\PaketPremium;
use TeleportLegacy\Helpers\WhatsAppHelper;

/**
 * Katalog harga homepage / halaman paket (ported dari pricing_catalog.php).
 */
final class PricingCatalog
{
    /**
     * @return array{retail: list<array<string,mixed>>, business: list<array<string,mixed>>, premium: list<array<string,mixed>>}
     */
    public static function all(?string $whatsappUrl = null): array
    {
        $retailFeatures = [
            'Unlimited High Speed',
            '24 Jam Nonstop',
            'Harga Flat Selamanya',
            'Free Pemasangan',
            'Dipinjamkan 1 Router',
        ];

        $catalog = [
            'retail' => [
                ['mbps' => 20, 'harga' => 150000, 'badge' => null, 'popular' => false, 'slug_hint' => 'fo-20', 'fitur' => $retailFeatures],
                ['mbps' => 30, 'harga' => 175000, 'badge' => 'BEST VALUE', 'popular' => true, 'slug_hint' => 'fo-30', 'fitur' => $retailFeatures],
                ['mbps' => 50, 'harga' => 200000, 'badge' => null, 'popular' => false, 'slug_hint' => 'fo-50', 'fitur' => $retailFeatures],
            ],
            'business' => [
                [
                    'label' => 'RETAIL BUSINESS', 'mbps' => 200, 'unit' => 'Mbps', 'harga' => 750000,
                    'badge' => 'BUSINESS', 'slug_hint' => 'business-200',
                    'fitur' => ['Bandwidth Simetris', 'Cocok UMKM & Kantor', 'Koneksi Stabil Multi-User', 'Mendukung Operasional Bisnis', 'Prioritas Support Teknis'],
                ],
                [
                    'label' => 'RETAIL BUSINESS', 'mbps' => 500, 'unit' => 'Mbps', 'harga' => 2750000,
                    'badge' => 'BUSINESS', 'slug_hint' => 'business-500',
                    'fitur' => ['Bandwidth Simetris', 'Cocok Bisnis Berkembang', 'Koneksi Stabil Multi-User', 'Mendukung Operasional Bisnis', 'Prioritas Support Teknis'],
                ],
                [
                    'label' => 'RETAIL BUSINESS', 'mbps' => 1, 'unit' => 'Gbps', 'harga' => 5000000,
                    'badge' => 'ENTERPRISE', 'slug_hint' => 'enterprise-1g',
                    'fitur' => ['Bandwidth Simetris', 'Kapasitas Maksimal Perusahaan', 'Koneksi Stabil Multi-User', 'Mendukung Operasional Bisnis', 'Prioritas Support Teknis VIP'],
                ],
            ],
            'premium' => self::premiumFallback(),
        ];

        $dbPackages = PaketInternet::query()
            ->where('aktif', 1)
            ->get(['slug', 'kecepatan_unduh'])
            ->map(fn ($p) => ['slug' => $p->slug, 'kecepatan_unduh' => (int) $p->kecepatan_unduh])
            ->all();

        foreach ($catalog['retail'] as &$pkg) {
            $pkg['slug'] = self::resolveSlug($dbPackages, (int) $pkg['mbps'], (string) $pkg['slug_hint']);
        }
        unset($pkg);

        foreach ($catalog['business'] as &$pkg) {
            $mbpsLookup = ($pkg['unit'] ?? 'Mbps') === 'Gbps' ? 1000 : (int) $pkg['mbps'];
            $pkg['slug'] = self::resolveSlug($dbPackages, $mbpsLookup, (string) $pkg['slug_hint']);
        }
        unset($pkg);

        $catalog['premium'] = self::premiumFromDb($catalog['premium'], $whatsappUrl);

        return $catalog;
    }

    /** @param list<array<string,mixed>> $fallback */
    private static function premiumFromDb(array $fallback, ?string $whatsappUrl): array
    {
        try {
            $rows = PaketPremium::query()
                ->where('aktif', 1)
                ->orderBy('urutan')
                ->orderBy('paket_premium_id')
                ->get();

            if ($rows->isEmpty()) {
                return array_map(
                    fn (array $pkg) => self::hydratePremiumHref($pkg, $whatsappUrl),
                    $fallback
                );
            }

            return $rows->map(function (PaketPremium $row) use ($whatsappUrl) {
                $title = (string) $row->judul;
                $fitur = is_array($row->fitur) ? $row->fitur : [];

                return self::hydratePremiumHref([
                    'title' => $title,
                    'badge' => $row->badge ?: null,
                    'caps' => (string) $row->kapasitas_teks,
                    'harga' => 'call',
                    'harga_label' => (string) ($row->harga_label ?: 'Harga Call'),
                    'btn' => (string) ($row->tombol_teks ?: 'Hubungi Kami'),
                    'href' => (string) ($row->tombol_href ?: 'wa:cs'),
                    'fitur' => $fitur,
                    'icon' => in_array($row->ikon, ['pin', 'crown'], true) ? $row->ikon : 'pin',
                    'featured' => (bool) $row->unggulan,
                ], $whatsappUrl);
            })->all();
        } catch (\Throwable) {
            return array_map(
                fn (array $pkg) => self::hydratePremiumHref($pkg, $whatsappUrl),
                $fallback
            );
        }
    }

    /** @param array<string,mixed> $pkg @return array<string,mixed> */
    private static function hydratePremiumHref(array $pkg, ?string $whatsappUrl): array
    {
        $pkg['href'] = self::resolvePremiumHref((string) ($pkg['href'] ?? 'wa:cs'), (string) ($pkg['title'] ?? ''), $whatsappUrl);
        $pkg['harga_label'] = $pkg['harga_label'] ?? 'Harga Call';
        $pkg['external'] = str_starts_with((string) $pkg['href'], 'http');

        return $pkg;
    }

    /** @return list<array<string,mixed>> */
    private static function premiumFallback(): array
    {
        return [
            [
                'title' => 'Paket Business',
                'badge' => null,
                'caps' => 'Kapasitas 150 Mbps, 200 Mbps, 300 Mbps',
                'harga' => 'call',
                'harga_label' => 'Harga Call',
                'btn' => 'Hubungi Kami',
                'href' => 'wa:cs',
                'fitur' => [
                    'Media Akses: Microwave atau Fiber Optic',
                    'Dapat IP Publik /30',
                    'SLA Prioritas 99.5%',
                    'Dedicated Account Manager',
                ],
                'icon' => 'pin',
                'featured' => false,
            ],
            [
                'title' => 'Business Platinum',
                'badge' => 'HIGHEST TIER',
                'caps' => 'Kapasitas 500 Mbps & 1000 Mbps',
                'harga' => 'call',
                'harga_label' => 'Harga Call',
                'btn' => 'Hubungi VIP Sales',
                'href' => 'wa:cs',
                'featured' => true,
                'fitur' => [
                    'Media Akses: Microwave atau Fiber Optic',
                    'Dapat IP Publik /29',
                    'BGP Routing Support',
                    'VIP Tech Support 24/7',
                ],
                'icon' => 'crown',
            ],
        ];
    }

    /** @param list<array{slug:string,kecepatan_unduh:int}> $dbPackages */
    private static function resolveSlug(array $dbPackages, int $mbps, string $fallback): string
    {
        foreach ($dbPackages as $pkg) {
            if ((int) $pkg['kecepatan_unduh'] === $mbps) {
                return (string) $pkg['slug'];
            }
        }

        return $fallback;
    }

    private static function resolvePremiumHref(string $href, string $packageTitle, ?string $whatsappUrl): string
    {
        $href = trim($href);
        if ($href === '' || $href === 'kontak.php' || $href === 'wa:cs' || str_starts_with($href, 'wa:')) {
            $base = $whatsappUrl ?: WhatsAppHelper::toWaMeUrl('085155183049');
            $message = $packageTitle !== ''
                ? "Halo Teleport, saya tertarik dengan paket {$packageTitle}. Mohon info lebih lanjut."
                : 'Halo Teleport, saya ingin konsultasi paket internet.';

            return $base.'?text='.rawurlencode($message);
        }

        return $href;
    }
}
