<?php

namespace App\Support;

/**
 * Konten section "Cara Berlangganan" dari pengaturan CMS.
 */
final class LanggananSection
{
    /** @return array{tag:string,title:string,lead:string,cta_label:string,cta_message:string,steps:list<array{title:string,description:string}>} */
    public static function default(): array
    {
        return [
            'tag' => 'Mudah & Cepat',
            'title' => 'Cara Berlangganan',
            'lead' => 'Pasang internet baru hanya 4 langkah sederhana',
            'cta_label' => 'Mulai Pendaftaran Sekarang',
            'cta_message' => 'Saya mau pasang internet baru',
            'steps' => [
                ['title' => 'Pilih Paket', 'description' => 'Pilih paket sesuai kebutuhan via website atau chat TeleBot.'],
                ['title' => 'Survey Lokasi', 'description' => 'Tim kami survey ketersediaan jaringan di alamat Anda (1-2 hari).'],
                ['title' => 'Instalasi', 'description' => 'Teknisi pasang fiber optik & router WiFi (3-7 hari kerja).'],
                ['title' => 'Aktivasi', 'description' => 'Internet aktif! Nikmati koneksi super cepat Teleport.'],
            ],
        ];
    }

    /** @return array{tag:string,title:string,lead:string,cta_label:string,cta_message:string,steps:list<array{title:string,description:string}>} */
    public static function fromJson(?string $json): array
    {
        $config = self::default();
        if (! $json) {
            return $config;
        }

        $decoded = json_decode($json, true);
        if (! is_array($decoded)) {
            return $config;
        }

        foreach (['tag', 'title', 'lead', 'cta_label', 'cta_message'] as $key) {
            $val = trim((string) ($decoded[$key] ?? ''));
            if ($val !== '') {
                $config[$key] = $val;
            }
        }

        if (isset($decoded['steps']) && is_array($decoded['steps'])) {
            foreach ($config['steps'] as $idx => $stepDefault) {
                $item = $decoded['steps'][$idx] ?? [];
                $config['steps'][$idx] = [
                    'title' => trim((string) ($item['title'] ?? $stepDefault['title'])) ?: $stepDefault['title'],
                    'description' => trim((string) ($item['description'] ?? $stepDefault['description'])) ?: $stepDefault['description'],
                ];
            }
        }

        return $config;
    }
}
