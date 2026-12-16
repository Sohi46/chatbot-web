<?php

namespace TeleportLegacy\Services;

use TeleportLegacy\Helpers\Tabel;

use TeleportLegacy\Core\Database;
use TeleportLegacy\Helpers\Logger;
use TeleportLegacy\Helpers\Sanitizer;
use TeleportLegacy\Helpers\WhatsAppHelper;

/**
 * LayananChat - Orkestrasi utama alur chatbot
 *
 * Menggabungkan NLP, KB, AI, dan Context
 */
class LayananChat
{
    private const DEFAULT_QUICK_REPLIES = [
        'Info Paket Internet',
        'Info Promo',
        'Pasang Baru',
        'Internet Lambat',
        'Cek Coverage',
        'Reset Modem',
        'Cara Bayar',
        'Live Chat CS',
        'WhatsApp CS',
    ];

    /** Label tombol quick reply → intent (routing pasti tanpa NLP) */
    private const QUICK_REPLY_INTENTS = [
        'Info Paket Internet' => 'package_inquiry',
        'Info Paket'          => 'package_inquiry',
        'Cara Bayar'          => 'billing_inquiry',
        'Internet Lambat'     => 'troubleshooting_slow',
        'Troubleshooting'     => 'troubleshooting_slow',
        'Reset Modem'         => 'reset_modem',
        'Live Chat CS'        => 'request_operator',
        'Bicara dengan CS'    => 'request_operator',
        'Alihkan ke CS'       => 'request_operator',
        'Hubungi Operator'    => 'request_operator',
        'Live Chat'           => 'request_operator',
        'WhatsApp CS'         => 'contact_inquiry',
        'Hubungi CS'          => 'contact_inquiry',
        'Info Promo'          => 'promo_inquiry',
        'Pasang Baru'         => 'new_installation',
        'Cek Coverage'        => 'coverage_check',
        'Cek Status Area'     => 'coverage_check',
    ];

    private \PDO $db;
    private LayananNlp $nlp;
    private LayananAI $ai;
    private LayananBasisPengetahuan $kb;
    private LayananKonteks $konteks;

    public function __construct()
    {
        $this->db        = Database::getInstance();
        $this->nlp       = new LayananNlp();
        $this->ai        = new LayananAI();
        $this->kb        = new LayananBasisPengetahuan();
        $this->konteks   = new LayananKonteks();
    }

    /**
     * Proses pesan pelanggan - alur utama chatbot
     */
    public function prosesPesan(string $sessionId, string $message, array $meta = []): array
    {
        $message = Sanitizer::dbString($message);
        $startTime = microtime(true);

        // 1. Pastikan session ada
        $this->ensureSession($sessionId, $meta);

        // 2. Simpan pesan user
        $this->saveMessage($sessionId, 'user', $message);

        // 3. Analisis NLP — tombol menu cepat dipetakan langsung ke intent
        $trimmed = trim($message);
        if (isset(self::QUICK_REPLY_INTENTS[$trimmed])) {
            $intent = self::QUICK_REPLY_INTENTS[$trimmed];
            $nlpResult = [
                'intent'         => $intent,
                'confidence'     => 1.0,
                'entities'       => $this->nlp->extractEntities($message),
                'classification' => 'general',
                'sentiment'      => 'neutral',
            ];
        } else {
            $keywordIntent = $this->detectKeywordIntent($trimmed);
            if ($keywordIntent) {
                $intent = $keywordIntent;
                $nlpResult = [
                    'intent'         => $intent,
                    'confidence'     => 0.9,
                    'entities'       => $this->nlp->extractEntities($message),
                    'classification' => 'general',
                    'sentiment'      => 'neutral',
                ];
            } else {
                $nlpResult = $this->nlp->analyze($message);
                $intent    = $nlpResult['intent'];
            }
        }

        $this->konteks->updateLastIntent($sessionId, $intent);

        // 4. Prioritaskan info outage aktif (berdasarkan wilayah di pesan)
        $outageResponse = $this->buildOutageStatusResponse($sessionId, $message, $meta);
        if ($outageResponse !== null) {
            $this->saveMessage($sessionId, 'assistant', $outageResponse['reply'], 'troubleshooting_down', null, 0, 0, true);
            return array_merge([
                'intent'     => 'troubleshooting_down',
                'session_id' => $sessionId,
                'entities'   => $nlpResult['entities'],
            ], $outageResponse);
        }

        // 5. Tangani intent cepat — template hanya untuk klik menu, sisanya ke Gemini AI
        $quickResponse = null;
        if ($this->shouldUseQuickTemplate($intent, $trimmed)) {
            $quickResponse = $this->handleQuickIntent($intent, $sessionId, $message);
        }
        if ($quickResponse) {
            $this->saveMessage($sessionId, 'assistant', $quickResponse['reply'], $intent, null, 0, 0, true);
            return array_merge([
                'intent'     => $intent,
                'session_id' => $sessionId,
                'entities'   => $nlpResult['entities'],
            ], $quickResponse);
        }

        // 6. Bangun context untuk AI
        $systemPrompt = $this->buildSystemPrompt($intent);
        $kbContext    = $this->kb->buildContextForAI($message, $intent);
        $sessionCtx   = $this->konteks->buildSessionContext($sessionId);

        if ($kbContext || $sessionCtx) {
            $systemPrompt .= "\n\n" . trim($sessionCtx . "\n" . $kbContext);
        }

        $packageCtx = $this->buildPackageContextForAI();
        if ($packageCtx && $this->messageNeedsPackageData($message, $intent)) {
            $systemPrompt .= "\n\n" . $packageCtx;
        }

        $kmlCtx = $this->buildKmlCoverageContextForAI();
        if ($kmlCtx) {
            $systemPrompt .= "\n\n" . $kmlCtx;
        }

        // 7. Ambil riwayat pesan (jendela geser / sliding window untuk hemat token)
        $history = $this->konteks->getContextMessages($sessionId);
        $history = $this->konteks->trimContext($history);

        // 8. Panggil AI Gemini untuk menghasilkan jawaban
        try {
            $aiResponse = $this->ai->chat($history, $systemPrompt);
        } catch (\RuntimeException $e) {
            // Fallback ke KB jika AI gagal
            $fallback = $this->getFallbackResponse($message, $intent);
            $this->saveMessage($sessionId, 'assistant', $fallback, $intent);
            return [
                'reply'    => $fallback,
                'intent'   => $intent,
                'entities' => $nlpResult['entities'],
                'session_id' => $sessionId,
            ];
        }

        $reply = trim($aiResponse['isi']);
        $structured = $aiResponse['structured'];

        if ($reply === '') {
            $reply = $this->getFallbackResponse($message, $intent);
        }

        // 9. Proses aksi terstruktur dari respons AI (mis. tampilkan paket)
        $actionResult = null;
        if ($structured && isset($structured['action'])) {
            $actionResult = $this->executeAction(
                $structured['action'],
                $structured['action_data'] ?? [],
                $sessionId,
                $message
            );
            if (isset($structured['reply'])) {
                $reply = $structured['reply'];
            }
        }

        // 10. Simpan respons assistant
        $responseTime = (int) ((microtime(true) - $startTime) * 1000);
        $this->saveMessage(
            $sessionId,
            'assistant',
            $reply,
            $intent,
            $nlpResult['entities'],
            $aiResponse['token_dipakai'],
            $responseTime,
            !empty($kbContext),
            $aiResponse['penyedia']
        );

        return [
            'reply'      => $reply,
            'intent'     => $intent,
            'confidence' => $nlpResult['confidence'],
            'entities'   => $nlpResult['entities'],
            'sentiment'  => $nlpResult['sentiment'],
            'session_id' => $sessionId,
            'action'     => $actionResult,
            'quick_replies' => $this->getQuickReplies($intent),
        ];
    }

    /**
     * Inisiasi session chat baru
     */
    public function inisialisasiSesi(array $meta = []): array
    {
        $sessionId = \TeleportLegacy\Helpers\SesiChatHelper::generateKode();

        $customerType = trim((string)($meta['customer_type'] ?? 'baru'));
        $customerId   = trim((string)($meta['customer_id'] ?? ''));
        $address      = trim((string)($meta['address'] ?? ''));
        $name         = trim((string)($meta['name'] ?? ''));
        $phone        = trim((string)($meta['phone'] ?? ''));

        $metadata = [
            'tipe_pelanggan' => $customerType === 'lama' ? 'lama' : 'baru',
            'id_pel'         => $customerId ?: null,
            'alamat'         => $address ?: null,
        ];

        $stmt = $this->db->prepare(
            'INSERT INTO ' . Tabel::SESI_CHAT . ' (kode_sesi, nama_pengunjung, hp_pengunjung, alamat_ip, perangkat, metadata)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $sessionId,
            Sanitizer::dbString($name ?: null),
            Sanitizer::dbString($phone ?: null),
            $meta['ip'] ?? null,
            $meta['perangkat'] ?? null,
            json_encode($metadata, JSON_UNESCAPED_UNICODE),
        ]);

        if ($customerType === 'lama') {
            $displayName = $name ?: 'Bapak/Ibu';
            $idText = $customerId ? " (ID: {$customerId})" : '';
            $greeting = "Halo {$displayName}{$idText}! Terima kasih telah menghubungi TeleBot, asisten virtual PT. Teleport Data Persada. Ada kendala jaringan, info tagihan, atau bantuan teknis yang bisa kami bantu hari ini?";
            $quickReplies = [
                'Lapor Gangguan',
                'Internet Lambat',
                'Reset Modem',
                'Cara Bayar',
                'Live Chat CS',
                'WhatsApp CS',
            ];
        } else {
            $displayName = $name ?: 'Kak';
            $addrText = $address ? " untuk area {$address}" : '';
            $greeting = "Halo {$displayName}! Selamat datang di PT. Teleport Data Persada. Ada yang bisa kami bantu seputar paket internet cepat, promo terbaru, atau cek coverage{$addrText}?";
            $quickReplies = [
                'Info Paket Internet',
                'Cek Coverage',
                'Info Promo',
                'Pasang Baru',
                'Live Chat CS',
                'WhatsApp CS',
            ];
        }

        $this->saveMessage($sessionId, 'assistant', $greeting);

        return [
            'session_id'    => $sessionId,
            'greeting'      => $greeting,
            'quick_replies' => $quickReplies,
            'customer_type' => $customerType,
        ];
    }

    public function ambilRiwayat(string $sessionId, int $limit = 50): array
    {
        $sesiChatId = $this->resolveSesiChatId($sessionId);
        if (!$sesiChatId) {
            return [];
        }

        $stmt = $this->db->prepare(
            'SELECT pc.peran, pc.isi, i.nama_intent AS intent, pc.dibuat_pada
             FROM ' . Tabel::PESAN_CHAT . ' pc
             LEFT JOIN ' . Tabel::INTENT_NLP . ' i ON pc.intent_nlp_id = i.intent_nlp_id
             WHERE pc.sesi_chat_id = ? ORDER BY pc.dibuat_pada ASC LIMIT ?'
        );
        $stmt->execute([$sesiChatId, $limit]);
        return $stmt->fetchAll();
    }

    // --- Private helpers ---

    private function ensureSession(string $sessionId, array $meta): void
    {
        if ($this->resolveSesiChatId($sessionId)) {
            return;
        }

        $this->db->prepare(
            'INSERT INTO ' . Tabel::SESI_CHAT . ' (kode_sesi, alamat_ip) VALUES (?, ?)'
        )->execute([$sessionId, $meta['ip'] ?? null]);
    }

    private function resolveSesiChatId(string $sessionId): ?int
    {
        return \TeleportLegacy\Helpers\SesiChatHelper::idFromKode($sessionId);
    }

    private function saveMessage(
        string $sessionId,
        string $role,
        string $isi,
        ?string $intent = null,
        ?array $entities = null,
        int $tokens = 0,
        int $responseTime = 0,
        bool $kbMatched = false,
        ?string $penyedia = null
    ): void {
        $sesiChatId = $this->resolveSesiChatId($sessionId);
        if (!$sesiChatId) {
            throw new \RuntimeException('Sesi chat tidak ditemukan: ' . $sessionId);
        }

        $intentId = $intent ? $this->nlp->resolveIntentId($intent) : null;
        $this->db->prepare(
            'INSERT INTO ' . Tabel::PESAN_CHAT . ' (sesi_chat_id, peran, isi, intent_nlp_id, entitas, token_dipakai, waktu_respon_ms, cocok_kb, penyedia_ai)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
        )->execute([
            $sesiChatId,
            $role,
            $isi,
            $intentId,
            $entities ? json_encode($entities) : null,
            $tokens,
            $responseTime,
            $kbMatched ? 1 : 0,
            $penyedia,
        ]);
    }

    private function handleQuickIntent(string $intent, string $sessionId, string $message): ?array
    {
        return match ($intent) {
            'greeting' => [
                'reply' => 'Halo! Selamat datang di layanan PT. Teleport Data Persada. Saya TeleBot, siap membantu Anda. Ada yang bisa saya bantu hari ini?',
                'quick_replies' => self::DEFAULT_QUICK_REPLIES,
            ],
            'goodbye' => [
                'reply' => 'Terima kasih telah menghubungi Teleport Data Persada. Semoga hari Anda menyenangkan! Jika ada pertanyaan lain, jangan ragu untuk chat kembali. 😊',
                'quick_replies' => self::DEFAULT_QUICK_REPLIES,
            ],
            'package_inquiry'      => $this->buildPackageResponse($sessionId),
            'promo_inquiry'        => $this->buildPromoResponse($sessionId),
            'billing_inquiry'      => $this->buildBillingResponse($sessionId),
            'troubleshooting_slow' => $this->buildTroubleshootingResponse($sessionId, 'slow'),
            'troubleshooting_down' => $this->buildTroubleshootingResponse($sessionId, 'down'),
            'reset_modem'          => $this->buildResetModemResponse($sessionId),
            'new_installation'     => $this->buildInstallationResponse($sessionId),
            'coverage_check'       => $this->buildCoverageResponse($sessionId, $message),
            'request_operator'     => [
                'reply' => "⏳ Permintaan Anda telah diteruskan ke Customer Support Teleport.Net. Mohon tunggu beberapa saat, operator kami akan segera bergabung ke ruang obrolan.",
                'action' => ['type' => 'live_chat', 'status' => 'waiting'],
                'quick_replies' => ['WhatsApp CS', 'Info Paket Internet'],
            ],
            'contact_inquiry'      => $this->buildContactResponse($sessionId),
            'complaint'            => $this->buildContactResponse($sessionId),
            'faq'                  => $this->buildFaqResponse($sessionId, $message),
            default => null,
        };
    }

    private function buildPackageResponse(string $sessionId): array
    {
        $packages = $this->db->query(
            'SELECT nama_paket, kecepatan_unduh, kecepatan_unggah, harga, deskripsi FROM ' . Tabel::PAKET_INTERNET . ' WHERE aktif = 1 ORDER BY urutan'
        )->fetchAll();

        $reply = "📦 **Paket Internet Teleport Data Persada:**\n\n";
        foreach ($packages as $pkg) {
            $harga = number_format((float)$pkg['harga'], 0, ',', '.');
            $reply .= "• **{$pkg['nama_paket']}** - {$pkg['kecepatan_unduh']}/{$pkg['kecepatan_unggah']} Mbps\n";
            $reply .= "  Harga: Rp {$harga}/bulan\n";
            $reply .= "  {$pkg['deskripsi']}\n\n";
        }
        $reply .= 'Ingin berlangganan? Klik **Pasang Baru** atau **WhatsApp CS**.';

        return [
            'reply' => $reply,
            'quick_replies' => ['Pasang Baru', 'Info Promo', 'Cek Coverage'],
        ];
    }

    private function buildBillingResponse(string $sessionId): array
    {
        $articles = $this->kb->getByCategory('billing');
        $reply = !empty($articles)
            ? "📋 **Info Pembayaran:**\n\n{$articles[0]['isi']}\n\n"
            : "Tagihan terbit setiap tanggal 1, jatuh tempo tanggal 10.\n\n";
        $reply .= 'Untuk cek tagihan akun Anda, silakan hubungi **WhatsApp CS**.';

        return [
            'reply' => $reply,
            'quick_replies' => ['Cara Bayar', 'Info Paket Internet', 'WhatsApp CS'],
        ];
    }

    private function buildTroubleshootingResponse(string $sessionId, string $type): array
    {
        $searchQuery = $type === 'down' ? 'internet mati LOS putus' : 'internet lambat lemot speed';
        $articles    = $this->kb->search($searchQuery, 'troubleshooting', 2);

        if ($type === 'down') {
            $reply        = "🔧 **Internet Mati / Tidak Terhubung**\n\n";
            $quickReplies = ['Cek Status Area', 'WhatsApp CS', 'Info Paket Internet'];
        } else {
            $reply        = "🔧 **Internet Lambat — Panduan Troubleshooting:**\n\n";
            $quickReplies = ['Reset Modem', 'WhatsApp CS', 'Info Paket Internet'];
        }

        if (!empty($articles)) {
            foreach ($articles as $article) {
                if (stripos($article['judul'], 'reset') !== false) {
                    continue;
                }
                $reply .= "**{$article['judul']}**\n{$article['isi']}\n\n";
            }
        }

        if ($type === 'slow' && !str_contains($reply, '1.')) {
            $reply .= "Coba langkah berikut:\n";
            $reply .= "1. Kurangi perangkat yang terhubung WiFi secara bersamaan\n";
            $reply .= "2. Dekatkan perangkat ke modem atau gunakan kabel LAN\n";
            $reply .= "3. Cek kecepatan di speedtest.net — bandingkan dengan paket Anda\n";
            $reply .= "4. Pastikan tidak ada unduhan besar / streaming HD di banyak device\n";
            $reply .= "5. Jika belum membaik, coba **Reset Modem** lewat menu di bawah\n\n";
            $reply .= 'Masih lambat? Klik **WhatsApp CS** agar kami bantu cek lebih lanjut.';
        } elseif ($type === 'down' && !str_contains($reply, '1.')) {
            $reply .= "1. Cek lampu PON (hijau = normal, merah = gangguan sinyal)\n";
            $reply .= "2. Pastikan kabel fiber tidak tertekuk atau longgar\n";
            $reply .= "3. Coba **Reset Modem** (matikan 30 detik, nyalakan kembali)\n\n";
            $reply .= 'Jika masih bermasalah, silakan klik **WhatsApp CS** untuk bantuan lebih lanjut.';
        }

        return ['reply' => $reply, 'quick_replies' => $quickReplies];
    }

    private function buildResetModemResponse(string $sessionId): array
    {
        $article = $this->kb->getBySlug('panduan-reset-modem');
        $reply   = "🔄 **Cara Reset Modem Teleport**\n\n";

        if ($article !== null) {
            $reply .= $article['isi'] . "\n\n";
            $reply .= 'Setelah reset, pastikan lampu **PON** dan **Internet** hijau. LOS masih merah? Klik **Cek Status Area** atau **WhatsApp CS**.';
        } else {
            $reply .= "Ikuti langkah ini dengan urutan:\n";
            $reply .= "1. Matikan modem — tekan tombol power atau cabut adaptor listrik\n";
            $reply .= "2. Tunggu **30 detik** (biarkan modem benar-benar mati)\n";
            $reply .= "3. Colokkan adaptor dan nyalakan kembali\n";
            $reply .= "4. Tunggu **2-3 menit** hingga semua lampu stabil\n";
            $reply .= "5. Lampu **PON** harus hijau, lampu **Internet** harus hijau\n";
            $reply .= "6. Coba browsing atau speedtest lagi\n\n";
            $reply .= 'Jika lampu **LOS** masih merah setelah reset, kemungkinan gangguan jaringan — klik **Cek Status Area** atau **WhatsApp CS**.';
        }

        return [
            'reply' => $reply,
            'quick_replies' => ['Internet Lambat', 'Cek Status Area', 'WhatsApp CS'],
        ];
    }

    private function buildInstallationResponse(string $sessionId): array
    {
        $orderUrl = $this->getOrderFormUrl();

        return [
            'reply' => $this->buildInstallationReplyText(),
            'action' => [
                'type'  => 'link',
                'url'   => $orderUrl,
                'label' => 'Daftar Pemasangan Sekarang',
            ],
            'quick_replies' => ['Info Paket Internet', 'Info Promo', 'WhatsApp CS'],
        ];
    }

    private function buildInstallationReplyText(): string
    {
        $reply  = "🏠 **Pasang Internet Baru — Teleport.Net**\n\n";
        $reply .= "Siapkan data berikut lalu isi **form pendaftaran pemasangan** (sama seperti form daftar di website):\n\n";

        $reply .= "**DATA PELANGGAN**\n";
        $reply .= "• Jenis koneksi: Fiber Optic *\n";
        $reply .= "• Nama customer (sesuai KTP) *\n";
        $reply .= "• Alamat pemasangan lengkap *\n";
        $reply .= "• No. telepon / WhatsApp *\n";
        $reply .= "• Email (opsional)\n";
        $reply .= "• Lokasi pemasangan — klik peta atau paste link Google Maps\n";
        $reply .= "• Foto KTP bagian belakang (JPG/PNG, maks. 3 MB)\n\n";

        $reply .= "**PILIH PAKET INTERNET**\n";
        $reply .= "• Pilih paket sesuai kebutuhan *\n";
        $reply .= "• Kode referral / promo (jika ada)\n";
        $reply .= "• Tagihan otomatis dihitung + PPN 11%\n\n";

        $reply .= "**INFORMASI ORDER**\n";
        $reply .= "• Sales / Marketing *\n";
        $reply .= "• Catatan tambahan (opsional)\n\n";

        $reply .= 'Setelah simpan, status order langsung **PROSES** dan ID order dibuat otomatis oleh sistem.';

        return $reply;
    }

    private function getOrderFormUrl(): string
    {
        if (function_exists('route')) {
            try {
                return route('order.create');
            } catch (\Throwable) {
                // fall through
            }
        }

        $base = rtrim((string) config('app.base_url', config('app.url', '')), '/');

        return ($base !== '' ? $base : '') . '/order';
    }

    private function getLokasiPageUrl(): string
    {
        if (function_exists('route')) {
            try {
                return route('lokasi');
            } catch (\Throwable) {
                // fall through
            }
        }

        $base = rtrim((string) config('app.base_url', config('app.url', '')), '/');

        return ($base !== '' ? $base : '') . '/lokasi';
    }

    /** @return list<array{kode:string,nama:string,status:string,jarak_km:float|string}> */
    private function getCoverageAreas(): array
    {
        return $this->db->query(
            'SELECT kode, nama, status, jarak_km
             FROM ' . Tabel::AREA_LAYANAN . '
             WHERE aktif = 1
             ORDER BY urutan ASC, area_layanan_id ASC'
        )->fetchAll();
    }

    private function buildCoverageResponse(string $sessionId, string $message = ''): array
    {
        $isStatusCheck = trim($message) === 'Cek Status Area';
        $activeOutages = $this->getActiveOutages();

        if ($isStatusCheck && !empty($activeOutages)) {
            $rows = [];
            foreach ($activeOutages as $outage) {
                $rows[] = '• ' . $outage['wilayah'] . ' — ' . $outage['judul'];
            }
            $reply = "📍 **Status Gangguan Area**\n\n";
            $reply .= "Saat ini ada gangguan aktif di area berikut:\n" . implode("\n", $rows) . "\n\n";
            $reply .= 'Untuk info cakupan layanan, klik **Cek Coverage**.';

            return [
                'reply' => $reply,
                'quick_replies' => ['Cek Coverage', 'WhatsApp CS', 'Internet Lambat'],
            ];
        }

        $areas  = $this->getCoverageAreas();
        $active = [];
        $soon   = [];

        foreach ($areas as $area) {
            $nama = trim((string) ($area['nama'] ?? ''));
            if ($nama === '') {
                continue;
            }
            if (($area['status'] ?? 'active') === 'soon') {
                $soon[] = $nama;
            } else {
                $active[] = $nama;
            }
        }

        $reply  = "📍 **Cek Area Coverage**\n\n";
        $reply .= "Teleport memperluas jaringan **fiber optik** di Jabodetabek. Area layanan aktif saat ini:\n\n";

        if (!empty($active)) {
            $reply .= "**Area aktif:**\n";
            foreach ($active as $nama) {
                $reply .= "• {$nama}\n";
            }
            $reply .= "\n";
        }

        if (!empty($soon)) {
            $reply .= "**Segera hadir:**\n";
            foreach ($soon as $nama) {
                $reply .= "• {$nama}\n";
            }
            $reply .= "\n";
        }

        if (empty($active) && empty($soon)) {
            $reply .= "Data area sedang diperbarui. Hubungi **WhatsApp CS** untuk cek ketersediaan di alamat Anda.\n\n";
        } else {
            $reply .= "Ketik **nama kecamatan/kota** Anda untuk dicek lebih lanjut, atau buka peta interaktif di halaman lokasi.\n\n";
            $reply .= 'Di luar area di atas? Tim kami tetap bisa survey — klik **Pasang Baru** atau **WhatsApp CS**.';
        }

        if (!empty($activeOutages)) {
            $rows = [];
            foreach ($activeOutages as $outage) {
                $rows[] = '• ' . $outage['wilayah'] . ' — ' . $outage['judul'];
            }
            $reply .= "\n\n⚠️ **Catatan gangguan aktif:**\n" . implode("\n", $rows);
        }

        return [
            'reply' => $reply,
            'action' => [
                'type'  => 'link',
                'url'   => $this->getLokasiPageUrl(),
                'label' => 'Lihat Peta Coverage',
            ],
            'quick_replies' => ['Pasang Baru', 'Info Paket Internet', 'WhatsApp CS'],
        ];
    }

    private function buildContactResponse(string $sessionId): array
    {
        $articles = $this->kb->getByCategory('contact');
        $waNum    = $this->getWhatsAppDisplay();
        $reply    = "💬 **WhatsApp Customer Service**\n\n";
        if (!empty($articles)) {
            $isi = trim($articles[0]['isi']);
            $isi = preg_replace('#https?://wa\.me/\d+#i', '', $isi);
            $isi = preg_replace('#WhatsApp:\s*[\d\s\-]+#i', '', $isi);
            $isi = preg_replace('#\b(call center|telepon|1500-123)\b[^\n]*#i', '', $isi);
            $reply  .= trim($isi) . "\n\n";
        }
        $reply .= "**WhatsApp CS:** {$waNum}";

        return [
            'reply' => $reply,
            'action' => [
                'type'  => 'whatsapp',
                'url'   => $this->getWhatsAppUrl(),
                'label' => 'Chat WhatsApp CS',
            ],
            'quick_replies' => ['Info Paket Internet', 'Info Promo', 'Pasang Baru'],
        ];
    }

    // Fitur pelanggan/tagihan DB dihapus — cek tagihan lewat WhatsApp CS.

    private function buildFaqResponse(string $sessionId, string $message): array
    {
        $faqs = $this->kb->searchFaq($message, 3);
        if (!empty($faqs)) {
            $reply = "❓ **Pertanyaan Umum:**\n\n";
            foreach ($faqs as $faq) {
                $reply .= "**{$faq['pertanyaan']}**\n{$faq['jawaban']}\n\n";
            }
        } else {
            $reply = 'Silakan pilih topik di bawah atau ketik pertanyaan Anda secara langsung.';
        }

        return [
            'reply' => $reply,
            'quick_replies' => self::DEFAULT_QUICK_REPLIES,
        ];
    }

    private function buildPromoResponse(string $sessionId): array
    {
        $promos = $this->db->query(
            'SELECT judul, deskripsi, kode_promo, diskon_persen, berakhir FROM ' . Tabel::PROMO . '
             WHERE aktif = 1 AND berakhir >= CURDATE() ORDER BY mulai DESC'
        )->fetchAll();

        if (empty($promos)) {
            return [
                'reply' => 'Saat ini belum ada promo aktif. Silakan cek kembali nanti atau klik **WhatsApp CS**.',
                'quick_replies' => ['Info Paket Internet', 'Pasang Baru', 'WhatsApp CS'],
            ];
        }

        $reply = "🎉 **Promo Aktif Teleport:**\n\n";
        foreach ($promos as $promo) {
            $reply .= "• **{$promo['judul']}**\n";
            $reply .= "  {$promo['deskripsi']}\n";
            if ($promo['kode_promo']) {
                $reply .= "  Kode: `{$promo['kode_promo']}`\n";
            }
            $reply .= "  Berlaku hingga: {$promo['berakhir']}\n\n";
        }

        $reply .= "**Cara klaim / pakai promo:**\n";
        $reply .= "1. Saat isi **form daftar pemasangan**, masukkan kode promo di kolom referral\n";
        $reply .= "2. Kode divalidasi otomatis saat order disimpan\n";
        $reply .= "3. Atau sebutkan kode ke Sales/Marketing yang membantu Anda\n\n";
        $reply .= 'Butuh bantuan? Klik **Pasang Baru** atau **WhatsApp CS**.';

        return [
            'reply' => $reply,
            'quick_replies' => ['Pasang Baru', 'Info Paket Internet', 'WhatsApp CS'],
        ];
    }

    private function buildSystemPrompt(string $intent): string
    {
        $roleMap = [
            'troubleshooting_slow' => 'technical',
            'troubleshooting_down' => 'technical',
            'reset_modem'          => 'technical',
            'billing_inquiry'      => 'billing',
            'package_inquiry'      => 'sales',
            'new_installation'     => 'sales',
            'complaint'            => 'customer_service',
        ];

        $role = $roleMap[$intent] ?? 'customer_service';
        return $this->ai->getSystemPrompt($role);
    }

    private function executeAction(string $action, array $data, string $sessionId, string $message): ?array
    {
        return match ($action) {
            'show_packages' => [
                'type' => 'packages',
                'data' => $this->db->query('SELECT * FROM ' . Tabel::PAKET_INTERNET . ' WHERE aktif = 1 ORDER BY urutan')->fetchAll(),
            ],
            default => null,
        };
    }

    private function getFallbackResponse(string $message, string $intent): string
    {
        $lower = strtolower($message);

        // Jawaban spesifik per klaster (singkat, ramah, natural)
        if (str_contains($lower, 'parung') || str_contains($lower, 'bsi')) {
            return "Ya, untuk area **Jl. Raya Parung dan sekitarnya**, jaringan fiber optik kami sudah aktif (Klaster Parung / BTS BSI Parung).\n\nUntuk memastikan tarikan kabel ke tiang ODP terdekat di rumah Anda (maks. 150–200m), silakan klik **Pasang Baru** atau chat **WhatsApp CS** agar tim kami jadwalkan survey gratis 1x24 jam.";
        }

        if (str_contains($lower, 'puspitek') || str_contains($lower, 'serpong') || str_contains($lower, 'muncul')) {
            return "Ya, untuk area **Jl. Puspitek / Puri Serpong**, jaringan kami sudah aktif.\n\nUntuk memastikan ketersediaan tiang ODP di alamat persis Anda, silakan klik menu **Pasang Baru** atau hubungi **WhatsApp CS** untuk survey lokasi gratis 1x24 jam.";
        }

        if (str_contains($lower, 'pandeglang') || str_contains($lower, 'ciberem') || str_contains($lower, 'pasir haur')) {
            return "Ya, untuk area **Pandeglang & Ciberem**, jaringan fiber optik kami sudah tersedia (FAT 01 s/d 23).\n\nSilakan klik **Pasang Baru** atau chat **WhatsApp CS** untuk pengecekan tiang terdekat dan survey gratis ke rumah Anda.";
        }

        if (str_contains($lower, 'cimacan') || str_contains($lower, 'puncak')) {
            return "Ya, untuk area **Desa Cimacan & Kawasan Puncak**, jaringan fiber optik kami sudah aktif bekerja sama dengan BUMDes Cimacan.\n\nSilakan klik **Pasang Baru** atau chat **WhatsApp CS** agar tim teknisi kami jadwalkan survey gratis 1x24 jam.";
        }

        if (str_contains($lower, 'leuwiliang')) {
            return "Ya, untuk area **Leuwiliang dan sekitarnya**, jaringan fiber optik kami sudah terpasang.\n\nSilakan klik **Pasang Baru** atau chat **WhatsApp CS** untuk survey jalur tiang ke rumah Anda.";
        }

        if (str_contains($lower, 'salak') || str_contains($lower, 'pamijahan') || str_contains($lower, 'citiris')) {
            return "Ya, area **Pamijahan & Kaki Gn. Salak** sudah terjangkau jaringan fiber optik dan wireless kami.\n\nSilakan klik **Pasang Baru** atau hubungi **WhatsApp CS** untuk survey gratis ke lokasi Anda.";
        }

        if (preg_match('/\b(rt|rw|jalan|jl|gang|desa|kelurahan|kecamatan|tercover|cakupan|tersedia|bisa pasang|dapat di jangkau)\b/i', $message)) {
            return "Jaringan kami aktif di wilayah Parung, Pandeglang, Cimacan Puncak, Leuwiliang, Bogor Selatan, dan Serpong/Depok.\n\nUntuk memastikan tiang ODP di rumah Anda (maks. 150-200m), silakan sebutkan alamat lengkap Anda atau klik **Pasang Baru** / **WhatsApp CS** untuk survey teknisi gratis 1x24 jam.";
        }

        if ($intent === 'new_installation') {
            return $this->buildInstallationReplyText();
        }

        if ($intent === 'coverage_check') {
            return $this->buildCoverageResponse('', $message)['reply'];
        }

        if ($this->messageNeedsPackageData($message, $intent)) {
            $packages = $this->db->query(
                'SELECT nama_paket, kecepatan_unduh, kecepatan_unggah, harga, deskripsi FROM ' . Tabel::PAKET_INTERNET . ' WHERE aktif = 1 ORDER BY urutan'
            )->fetchAll();
            if (!empty($packages)) {
                $reply = "Berikut paket internet Teleport yang tersedia:\n\n";
                foreach ($packages as $pkg) {
                    $harga = number_format((float) $pkg['harga'], 0, ',', '.');
                    $reply .= "• {$pkg['nama_paket']} — {$pkg['kecepatan_unduh']}/{$pkg['kecepatan_unggah']} Mbps, Rp {$harga}/bulan\n  {$pkg['deskripsi']}\n\n";
                }
                $reply .= 'Untuk daftar, buka form pemasangan: ' . $this->getOrderFormUrl();
                return $reply;
            }
        }

        $kategoriMap = [
            'billing_inquiry'      => 'billing',
            'package_inquiry'      => 'package',
            'troubleshooting_slow' => 'troubleshooting',
            'troubleshooting_down' => 'troubleshooting',
            'reset_modem'          => 'troubleshooting',
            'coverage_check'       => 'contact',
            'contact_inquiry'      => 'contact',
            'promo_inquiry'        => 'package',
        ];

        if (isset($kategoriMap[$intent])) {
            $articles = $this->kb->getByCategory($kategoriMap[$intent]);
            if (!empty($articles)) {
                return $articles[0]['isi'];
            }
        }

        $articles = $this->kb->search($message, null, 1);
        if (!empty($articles)) {
            return $articles[0]['isi'];
        }

        $faqs = $this->kb->searchFaq($message, 1);
        if (!empty($faqs)) {
            return $faqs[0]['jawaban'];
        }

        return 'Maaf, saya sedang mengalami kendala teknis. Silakan hubungi kami via WhatsApp di **'
             . $this->getWhatsAppDisplay() . '**: ' . $this->getWhatsAppUrl();
    }

    private function getQuickReplies(string $intent): array
    {
        $map = [
            'troubleshooting_slow' => ['Reset Modem', 'WhatsApp CS', 'Info Paket Internet'],
            'troubleshooting_down' => ['Reset Modem', 'Cek Status Area', 'WhatsApp CS'],
            'reset_modem'          => ['Internet Lambat', 'Cek Status Area', 'WhatsApp CS'],
            'billing_inquiry'      => ['Cara Bayar', 'Info Paket Internet', 'WhatsApp CS'],
            'package_inquiry'      => ['Pasang Baru', 'Info Promo', 'Cek Coverage'],
            'promo_inquiry'        => ['Info Paket Internet', 'Pasang Baru'],
            'new_installation'     => ['Info Paket Internet', 'Cek Coverage', 'WhatsApp CS'],
            'coverage_check'       => ['Pasang Baru', 'Info Paket Internet', 'WhatsApp CS'],
            'contact_inquiry'      => ['Info Paket Internet', 'Info Promo', 'Pasang Baru'],
            'complaint'            => ['WhatsApp CS', 'Internet Lambat', 'Info Paket Internet'],
        ];

        return $map[$intent] ?? self::DEFAULT_QUICK_REPLIES;
    }

    /**
     * Template statis hanya untuk label menu cepat yang diklik persis.
     * Pertanyaan bebas (mis. tanya alamat, RT/RW, komparasi paket, komplain detail) → Gemini AI.
     */
    private function shouldUseQuickTemplate(string $intent, string $message): bool
    {
        return isset(self::QUICK_REPLY_INTENTS[trim($message)]);
    }

    private function buildKmlCoverageContextForAI(): string
    {
        $areas = $this->db->query(
            'SELECT nama, latitude, longitude, jarak_km FROM ' . Tabel::AREA_LAYANAN . ' WHERE aktif = 1 ORDER BY urutan'
        )->fetchAll();

        $ctx = "=== DATA CAKUPAN JARINGAN GIS KML PT TELEPORT DATA PERSADA (Wajib Jadi Acuan Lokasi) ===\n";
        $ctx .= "Infrastruktur jaringan aktif Teleport mencakup wilayah & klaster berikut:\n";
        foreach ($areas as $a) {
            $ctx .= "- Klaster {$a['nama']} (Radius ~{$a['jarak_km']} km, Titik Pusat: {$a['latitude']}, {$a['longitude']})\n";
        }
        $ctx .= "\nDETAIL NODE TEKNIS PEMETAAN KML:\n";
        $ctx .= "1. Parung & Bogor: Node BTS BSI Parung, ODC 01 s/d ODC 14, ODP 1/01 s/d ODP 6/14 (Feeder 48 Core).\n";
        $ctx .= "2. Pandeglang & Banten: Jaringan FTTX Pandeglang, Jalur Ciberem, Granada, BTS Gn Karang, BTS Pasir Haur, FAT 01 s/d FAT 23, FDT 01-03.\n";
        $ctx .= "3. Cimacan (Puncak/Cianjur): BUMDes Cimacan, Kantor Desa Cimacan, BTS Cimacan, FAT 01 s/d FAT 23, FDT 01-03.\n";
        $ctx .= "4. Leuwiliang & Granada (Bogor Barat): FTTX 12c/24c tiang PLN, BTS Leuwiliang, BTS Granada.\n";
        $ctx .= "5. Bogor Selatan: BTS Salak, BTS Gn Malang, BTS Citiris, BTS Cita-Cita, BTS Giri Pangrango, BTS Pasir Sumbul.\n";
        $ctx .= "6. Depok & Tangerang: BTS Depok F25, BTS Puri Serpong, BTS Salembaran, BTS SGP.\n";
        $ctx .= "\nPANDUAN MENJAWAB PERTANYAAN ALAMAT / JALAN / RT / RW:\n";
        $ctx .= "- Jika user menyebut jalan/daerah/RT/RW yang termasuk dalam wilayah di atas, konfirmasikan bahwa area tersebut berada dalam jangkauan jaringannya.\n";
        $ctx .= "- Jelaskan bahwa ketersediaan pasang baru fiber optik ditentukan oleh jarak tarikan kabel dropcore ke tiang ODP (Optical Distribution Point) / FAT terdekat (maksimal 150-200 meter).\n";
        $ctx .= "- Arahkan pengguna untuk klik menu 'Pasang Baru' (mengisi form & lampirkan maps) atau share location ke WhatsApp CS untuk survey teknisi gratis 1x24 jam.\n";
        $ctx .= "- Jika di luar wilayah, sampaikan dengan ramah wilayah operasional saat ini dan tawarkan solusi jika memungkinkan.\n";

        return $ctx;
    }

    private function messageNeedsPackageData(string $message, string $intent): bool
    {
        if ($intent === 'package_inquiry' || $intent === 'new_installation') {
            return true;
        }

        return (bool) preg_match('/\b(paket|mbps|kecepatan|berlangganan|internet)\b/i', $message);
    }

    private function buildPackageContextForAI(): string
    {
        $packages = $this->db->query(
            'SELECT nama_paket, kecepatan_unduh, kecepatan_unggah, harga, deskripsi FROM ' . Tabel::PAKET_INTERNET . ' WHERE aktif = 1 ORDER BY urutan'
        )->fetchAll();

        if (empty($packages)) {
            return '';
        }

        $ctx = "=== DATA PAKET INTERNET TELEPORT (wajib jadi acuan jawaban) ===\n";
        foreach ($packages as $pkg) {
            $harga = number_format((float) $pkg['harga'], 0, ',', '.');
            $ctx  .= "- {$pkg['nama_paket']}: {$pkg['kecepatan_unduh']}/{$pkg['kecepatan_unggah']} Mbps, Rp {$harga}/bulan. {$pkg['deskripsi']}\n";
        }

        return $ctx;
    }

    private function detectKeywordIntent(string $message): ?string
    {
        $lower = mb_strtolower($message, 'UTF-8');

        if (preg_match('/\b(reset|restart|matikan|nyalakan)\b/i', $lower)
            && preg_match('/\b(modem|router|ont)\b/i', $lower)) {
            return 'reset_modem';
        }
        if (preg_match('/\b(lambat|lemot|loading)\b/i', $lower)) {
            return 'troubleshooting_slow';
        }
        if (preg_match('/\b(mati|putus|los|offline|tidak bisa connect)\b/i', $lower)) {
            return 'troubleshooting_down';
        }
        if (preg_match('/\b(promo|diskon|kode promo|klaim promo|voucher|kode referral|referral)\b/i', $lower)) {
            return 'promo_inquiry';
        }
        if (preg_match('/\b(mau pasang|pasang internet|daftar internet|pemasangan baru|pasang baru|berlangganan)\b/i', $lower)) {
            return 'new_installation';
        }
        if (preg_match('/\b(daftar)\b/i', $lower) && !preg_match('/\b(promo|diskon)\b/i', $lower)) {
            return 'new_installation';
        }
        if (preg_match('/\b(coverage|tercover|wilayah|area)\b/i', $lower)) {
            return 'coverage_check';
        }
        if (preg_match('/(live chat|bicara dengan cs|bicara cs|bicara dengan operator|hubungi operator|operator manusia|ngomong sama admin|chat cs|chat operator|minta operator|alihkan ke cs|alih kan ke cs)/i', $lower)) {
            return 'request_operator';
        }
        if (preg_match('/\b(hubungi|kontak|telepon|whatsapp|cs)\b/i', $lower)) {
            return 'contact_inquiry';
        }

        return null;
    }

    private function buildOutageStatusResponse(string $sessionId, string $message, array $meta = []): ?array
    {
        if (!$this->isOutageInquiry($message)) {
            return null;
        }

        $matchedOutage = $this->findMatchingActiveOutage($message);
        if ($matchedOutage === null) {
            return null;
        }

        $start = !empty($matchedOutage['mulai_gangguan'])
            ? date('d/m/Y H:i', strtotime((string) $matchedOutage['mulai_gangguan']))
            : '-';

        $reply  = "🚨 **Info Gangguan Area {$matchedOutage['wilayah']}**\n\n";
        $reply .= "Status: **Sedang gangguan (ongoing)**\n";
        $reply .= "Mulai: {$start}\n";
        $reply .= "Keterangan: {$matchedOutage['judul']}\n";
        if (!empty($matchedOutage['deskripsi'])) {
            $reply .= trim((string) $matchedOutage['deskripsi']) . "\n";
        }
        $reply .= "\nTim teknis sedang melakukan penanganan. Kami mohon maaf atas ketidaknyamanannya.";

        return [
            'reply' => $reply,
            'quick_replies' => ['WhatsApp CS', 'Internet Lambat', 'Info Paket Internet'],
        ];
    }

    private function isOutageInquiry(string $message): bool
    {
        return (bool) preg_match('/\b(down|gangguan|mati|putus|offline|los|lambat)\b/i', $message);
    }

    private function findMatchingActiveOutage(string $message): ?array
    {
        $messageNorm = $this->normalizeText($message);
        if ($messageNorm === '') {
            return null;
        }

        foreach ($this->getActiveOutages() as $outage) {
            $wilayahNorm = $this->normalizeText((string) ($outage['wilayah'] ?? ''));
            if ($wilayahNorm === '') {
                continue;
            }
            if (str_contains($messageNorm, $wilayahNorm) || str_contains($wilayahNorm, $messageNorm)) {
                return $outage;
            }
        }

        return null;
    }

    private function getActiveOutages(): array
    {
        return $this->db->query(
            'SELECT wilayah, judul, deskripsi, mulai_gangguan
             FROM ' . Tabel::RIWAYAT_GANGGUAN . "
             WHERE status = 'ongoing'
             ORDER BY mulai_gangguan DESC
             LIMIT 20"
        )->fetchAll();
    }

    private function normalizeText(string $text): string
    {
        $text = mb_strtolower($text, 'UTF-8');
        $text = preg_replace('/[^a-z0-9\s]/u', ' ', $text) ?? $text;
        $text = trim(preg_replace('/\s+/', ' ', $text) ?? $text);
        return $text;
    }

    private function getWidgetSetting(string $key, string $default = ''): string
    {
        try {
            $stmt = $this->db->prepare('SELECT nilai_pengaturan FROM ' . Tabel::PENGATURAN_CHATBOT . ' WHERE kunci_pengaturan = ?');
            $stmt->execute([$key]);
            $row = $stmt->fetch();
            return $row ? $row['nilai_pengaturan'] : $default;
        } catch (\Exception $e) {
            return $default;
        }
    }

    private function getWhatsAppDisplay(): string
    {
        return $this->getWidgetSetting('company_whatsapp', '0851-5518-3049');
    }

    private function getWhatsAppUrl(): string
    {
        return WhatsAppHelper::toWaMeUrl($this->getWhatsAppDisplay());
    }
}
