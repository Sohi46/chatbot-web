<?php

namespace TeleportLegacy\Services;

use TeleportLegacy\Helpers\Tabel;

use TeleportLegacy\Core\Database;
use TeleportLegacy\Helpers\Logger;

/**
 * LayananNlp - Pemrosesan Bahasa Alami (NLP)
 * Pengenalan maksud (intent), ekstraksi entitas, klasifikasi konteks percakapan
 */
class LayananNlp
{
    private \PDO $db;

    /** @var array<string, array> */
    private array $intents = [];

    /** Pola regex untuk mengekstrak entitas dari teks pelanggan */
    private const ENTITY_PATTERNS = [
        'no_hp'  => '/(?:\+62|62|0)8[1-9]\d{7,10}/',
        'email'  => '/[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}/',
        'jumlah'        => '/Rp\s?[\d.,]+|\d+\s?(?:ribu|juta|rupiah)/i',
        'area'          => '/(?:jakarta|bandung|surabaya|yogyakarta|jabodetabek)\s*(?:selatan|utara|barat|timur|pusat)?/i',
    ];

    public function __construct()
    {
        $this->db = Database::getInstance();
        $this->loadIntents();
    }

    /**
     * Analisis pesan pelanggan: intent + entities + classification
     */
    public function analyze(string $message): array
    {
        $normalized = $this->normalizeText($message);

        return [
            'intent'         => $this->detectIntent($normalized, $message),
            'confidence'     => $this->lastConfidence,
            'entities'       => $this->extractEntities($message),
            'classification' => $this->classifyQuestion($normalized),
            'sentiment'      => $this->detectSentiment($normalized),
        ];
    }

    private float $lastConfidence = 0.0;

    /**
     * Pengenalan intent: pencocokan kata kunci + perhitungan skor kecocokan
     */
    public function detectIntent(string $normalized, string $original): string
    {
        $bestIntent   = 'general_inquiry';
        $bestScore    = 0.0;
        $threshold    = config('ai.nlp.intent_confidence_threshold', 0.6);

        foreach ($this->intents as $intentName => $intent) {
            $score = $this->scoreIntent($normalized, $intent);
            if ($score > $bestScore) {
                $bestScore    = $score;
                $bestIntent   = $intentName;
            }
        }

        $this->lastConfidence = $bestScore;

        return $bestScore >= $threshold ? $bestIntent : 'general_inquiry';
    }

    /**
     * Ekstraksi entitas dari teks (nomor HP, email, area, dll)
     */
    public function extractEntities(string $message): array
    {
        if (!config('ai.nlp.enable_entity_extraction', true)) {
            return [];
        }

        $entities = [];

        foreach (self::ENTITY_PATTERNS as $type => $pattern) {
            if (preg_match($pattern, $message, $matches)) {
                $entities[] = [
                    'type'  => $type,
                    'value' => trim($matches[0]),
                ];
            }
        }

        return $entities;
    }

    /**
     * Klasifikasi jenis pertanyaan
     */
    public function classifyQuestion(string $normalized): string
    {
        $categories = [
            'technical'    => ['lambat', 'mati', 'putus', 'los', 'pon', 'modem', 'reset', 'gangguan', 'error'],
            'billing'      => ['tagihan', 'bayar', 'pembayaran', 'invoice', 'harga', 'biaya'],
            'sales'        => ['paket', 'promo', 'diskon', 'berlangganan', 'pasang', 'daftar'],
            'information'  => ['info', 'jam', 'kontak', 'alamat', 'coverage', 'area'],
            'complaint'    => ['komplain', 'kecewa', 'buruk', 'lambat respon', 'tidak puas'],
        ];

        foreach ($categories as $kategori => $kata_kunci) {
            foreach ($kata_kunci as $keyword) {
                if (str_contains($normalized, $keyword)) {
                    return $kategori;
                }
            }
        }

        return 'general';
    }

    /**
     * Deteksi sentiment sederhana
     */
    public function detectSentiment(string $normalized): string
    {
        $negative = ['kecewa', 'buruk', 'jelek', 'lambat', 'marah', 'komplain', 'tidak puas', 'payah'];
        $positive = ['terima kasih', 'bagus', 'puas', 'mantap', 'hebat', 'senang'];

        foreach ($negative as $word) {
            if (str_contains($normalized, $word)) {
                return 'negative';
            }
        }

        foreach ($positive as $word) {
            if (str_contains($normalized, $word)) {
                return 'positive';
            }
        }

        return 'neutral';
    }

    private function normalizeText(string $text): string
    {
        $text = mb_strtolower($text, 'UTF-8');
        $text = preg_replace('/[^\p{L}\p{N}\s]/u', ' ', $text);
        return preg_replace('/\s+/', ' ', trim($text));
    }

    private function scoreIntent(string $normalized, array $intent): float
    {
        $score = 0.0;
        $utterances = $intent['contoh_kalimat'] ?? [];

        if (is_string($utterances)) {
            $utterances = json_decode($utterances, true) ?? [];
        }

        foreach ($utterances as $utterance) {
            $utteranceNorm = $this->normalizeText($utterance);

            // Cocok persis (skor maksimal)
            if ($normalized === $utteranceNorm) {
                return 1.0;
            }

            // Cocok sebagian teks (substring)
            if (str_contains($normalized, $utteranceNorm) || str_contains($utteranceNorm, $normalized)) {
                $score = max($score, 0.85);
                continue;
            }

            // Skor dari kata yang sama antar kalimat (word overlap)
            $msgWords = explode(' ', $normalized);
            $uttWords = explode(' ', $utteranceNorm);
            $overlap  = count(array_intersect($msgWords, $uttWords));
            $total    = max(count($uttWords), 1);

            $wordScore = $overlap / $total;
            if ($wordScore > 0.5) {
                $score = max($score, $wordScore * 0.9);
            }
        }

        return $score;
    }

    private function loadIntents(): void
    {
        try {
            $stmt = $this->db->query('SELECT * FROM ' . Tabel::INTENT_NLP . ' WHERE aktif = 1');
            while ($row = $stmt->fetch()) {
                $this->intents[$row['nama_intent']] = $row;
            }
        } catch (\Exception $e) {
            Logger::warning('Gagal load NLP intents: ' . $e->getMessage());
        }
    }

    public function getIntentAction(string $intent): ?string
    {
        return $this->intents[$intent]['tipe_aksi'] ?? null;
    }

    public function resolveIntentId(?string $intentName): ?int
    {
        if ($intentName === null || $intentName === '') {
            return null;
        }

        if (isset($this->intents[$intentName]['intent_nlp_id'])) {
            return (int) $this->intents[$intentName]['intent_nlp_id'];
        }

        $stmt = $this->db->prepare(
            'SELECT intent_nlp_id FROM ' . Tabel::INTENT_NLP . ' WHERE nama_intent = ? LIMIT 1'
        );
        $stmt->execute([$intentName]);
        $id = $stmt->fetchColumn();

        return $id ? (int) $id : null;
    }
}
