<?php

namespace TeleportLegacy\Services;

use TeleportLegacy\Helpers\Tabel;

use TeleportLegacy\Core\Database;
use TeleportLegacy\Helpers\Logger;

/**
 * LayananBasisPengetahuan - Pencarian basis pengetahuan (KB)
 * Prioritas sumber informasi sebelum AI generate jawaban
 */
class LayananBasisPengetahuan
{
    private \PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /**
     * Cari artikel KB yang relevan dengan query pelanggan
     */
    public function search(string $query, ?string $kategori = null, int $limit = 3): array
    {
        $query = trim($query);
        if (empty($query)) {
            return [];
        }

        // Pencarian FULLTEXT (indeks teks penuh MySQL)
        $sql = 'SELECT basis_pengetahuan_id, kategori, judul, isi, kata_kunci, prioritas,
                       MATCH(judul, isi, kata_kunci) AGAINST(? IN NATURAL LANGUAGE MODE) AS relevance
                FROM ' . Tabel::BASIS_PENGETAHUAN . '
                WHERE aktif = 1
                  AND MATCH(judul, isi, kata_kunci) AGAINST(? IN NATURAL LANGUAGE MODE)';

        $params = [$query, $query];

        if ($kategori) {
            $sql .= ' AND kategori = ?';
            $params[] = $kategori;
        }

        $sql .= ' ORDER BY relevance DESC, prioritas DESC LIMIT ?';
        $params[] = $limit;

        try {
            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll();
        } catch (\Exception $e) {
            // Fallback ke LIKE search jika FULLTEXT gagal
            return $this->fallbackSearch($query, $kategori, $limit);
        }
    }

    /**
     * Cari FAQ yang relevan
     */
    public function searchFaq(string $query, int $limit = 3): array
    {
        try {
            $stmt = $this->db->prepare(
                'SELECT pertanyaan, jawaban,
                        MATCH(pertanyaan, jawaban, kata_kunci) AGAINST(? IN NATURAL LANGUAGE MODE) AS relevance
                 FROM ' . Tabel::PERTANYAAN_UMUM . '
                 WHERE aktif = 1
                   AND MATCH(pertanyaan, jawaban, kata_kunci) AGAINST(? IN NATURAL LANGUAGE MODE)
                 ORDER BY relevance DESC, urutan ASC
                 LIMIT ?'
            );
            $stmt->execute([$query, $query, $limit]);
            return $stmt->fetchAll();
        } catch (\Exception $e) {
            return $this->fallbackFaqSearch($query, $limit);
        }
    }

    /**
     * Bangun context string dari KB untuk AI prompt
     */
    public function buildContextForAI(string $query, ?string $intent = null): string
    {
        if (!config('ai.nlp.enable_kb_priority', true)) {
            return '';
        }

        $kategoriMap = [
            'troubleshooting_slow' => 'troubleshooting',
            'troubleshooting_down' => 'troubleshooting',
            'reset_modem'          => 'troubleshooting',
            'billing_inquiry'      => 'billing',
            'package_inquiry'      => 'package',
            'promo_inquiry'        => 'package',
            'new_installation'     => 'package',
            'coverage_check'       => 'coverage',
        ];

        $kategori = $kategoriMap[$intent ?? ''] ?? null;
        $articles = $this->search($query, $kategori, 3);
        if (empty($articles) && $kategori !== null) {
            // Coba cari tanpa batasan kategori
            $articles = $this->search($query, null, 3);
        }
        $faqs     = $this->searchFaq($query, 2);

        if (empty($articles) && empty($faqs)) {
            return '';
        }

        $context = "=== KNOWLEDGE BASE (Prioritas - gunakan informasi ini) ===\n\n";

        foreach ($articles as $article) {
            $context .= "[{$article['kategori']}] {$article['judul']}:\n";
            $context .= $article['isi'] . "\n\n";
        }

        foreach ($faqs as $faq) {
            $context .= "FAQ: {$faq['pertanyaan']}\n";
            $context .= "Jawaban: {$faq['jawaban']}\n\n";
        }

        return $context;
    }

    public function getByCategory(string $kategori): array
    {
        $stmt = $this->db->prepare(
            'SELECT * FROM ' . Tabel::BASIS_PENGETAHUAN . ' WHERE kategori = ? AND aktif = 1 ORDER BY prioritas DESC'
        );
        $stmt->execute([$kategori]);
        return $stmt->fetchAll();
    }

    public function getBySlug(string $slug): ?array
    {
        $slug = trim($slug);
        if ($slug === '') {
            return null;
        }

        $stmt = $this->db->prepare(
            'SELECT basis_pengetahuan_id, kategori, judul, slug, isi, kata_kunci, prioritas
             FROM ' . Tabel::BASIS_PENGETAHUAN . '
             WHERE slug = ? AND aktif = 1
             LIMIT 1'
        );
        $stmt->execute([$slug]);

        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function getAllActive(): array
    {
        return $this->db->query(
            'SELECT * FROM ' . Tabel::BASIS_PENGETAHUAN . ' WHERE aktif = 1 ORDER BY kategori, prioritas DESC'
        )->fetchAll();
    }

    private function fallbackSearch(string $query, ?string $kategori, int $limit): array
    {
        $like = '%' . $query . '%';
        $sql  = 'SELECT basis_pengetahuan_id, kategori, judul, isi, kata_kunci, prioritas FROM ' . Tabel::BASIS_PENGETAHUAN . '
                 WHERE aktif = 1 AND (judul LIKE ? OR isi LIKE ? OR kata_kunci LIKE ?)';
        $params = [$like, $like, $like];

        if ($kategori) {
            $sql .= ' AND kategori = ?';
            $params[] = $kategori;
        }

        $sql .= ' ORDER BY prioritas DESC LIMIT ?';
        $params[] = $limit;

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    private function fallbackFaqSearch(string $query, int $limit): array
    {
        $like = '%' . $query . '%';
        $stmt = $this->db->prepare(
            'SELECT pertanyaan, jawaban FROM ' . Tabel::PERTANYAAN_UMUM . '
             WHERE aktif = 1 AND (pertanyaan LIKE ? OR jawaban LIKE ? OR kata_kunci LIKE ?)
             ORDER BY urutan ASC LIMIT ?'
        );
        $stmt->execute([$like, $like, $like, $limit]);
        return $stmt->fetchAll();
    }
}
