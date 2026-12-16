<?php

namespace TeleportLegacy\Services;

use TeleportLegacy\Helpers\Tabel;

use TeleportLegacy\Core\Database;
use TeleportLegacy\Helpers\Logger;

/**
 * LayananAI - Integrasi API Google Gemini
 * Mengirim riwayat chat + prompt sistem, menerima jawaban AI
 */
class LayananAI
{
    private const PROVIDER = 'gemini';

    private \PDO $db;
    private array $config;
    private ?int $kunciApiId = null;

    public function __construct()
    {
        $this->db     = Database::getInstance();
        $this->config = config('ai.gemini', []);
        $this->loadApiKeyFromDb();
    }

    /**
     * Kirim percakapan ke Gemini dan dapatkan jawaban
     * @param array<int, array{role: string, content: string}> $messages Riwayat pesan
     */
    public function chat(array $messages, ?string $systemPrompt = null): array
    {
        $startTime = microtime(true);

        if ($systemPrompt) {
            array_unshift($messages, ['role' => 'system', 'content' => $systemPrompt]);
        }

        try {
            $response     = $this->callGemini($messages);
            $responseTime = (int) ((microtime(true) - $startTime) * 1000);

            return [
                'isi'          => $response['isi'],
                'token_dipakai'      => $response['token_dipakai'] ?? 0,
                'penyedia'         => self::PROVIDER,
                'waktu_respon_ms' => $responseTime,
                'structured'       => $this->parseStructuredResponse($response['isi']),
            ];
        } catch (\Exception $e) {
            Logger::error('AI API Error: ' . $e->getMessage(), [
                'penyedia' => self::PROVIDER,
            ]);

            throw new \RuntimeException(
                config('app.debug')
                    ? 'AI Error: ' . $e->getMessage()
                    : 'Maaf, layanan AI sedang tidak tersedia. Silakan coba lagi.'
            );
        }
    }

    /** Panggil endpoint Gemini generateContent dengan multi-model failover */
    private function callGemini(array $messages): array
    {
        $apiKey = $this->config['api_key'] ?? '';
        $baseUrl = rtrim($this->config['base_url'] ?? '', '/');

        if (empty($apiKey)) {
            throw new \RuntimeException('API Key Gemini belum dikonfigurasi. Tambahkan di Admin → Pengaturan Website.');
        }

        $isis = [];
        $systemInstruction = '';

        foreach ($messages as $msg) {
            if ($msg['role'] === 'system') {
                $systemInstruction = $this->messageText($msg);
                continue;
            }
            $isis[] = [
                'role'  => $msg['role'] === 'assistant' ? 'model' : 'user',
                'parts' => [['text' => $this->messageText($msg)]],
            ];
        }

        $payload = [
            'contents'         => $isis,
            'generationConfig' => [
                'temperature'     => config('ai.parameters.temperature', 0.7),
                'maxOutputTokens' => config('ai.parameters.max_tokens', 1024),
            ],
        ];

        if ($systemInstruction) {
            $payload['systemInstruction'] = ['parts' => [['text' => $systemInstruction]]];
        }

        $modelCandidates = [
            'gemini-2.5-flash',
            'gemini-3.5-flash',
            'gemini-3.5-flash-lite',
        ];

        $lastError = null;

        foreach ($modelCandidates as $model) {
            try {
                $url      = "{$baseUrl}/models/{$model}:generateContent?key={$apiKey}";
                $response = $this->httpPost($url, $payload, ['Content-Type: application/json']);
                $data     = json_decode($response, true);

                if (isset($data['error'])) {
                    throw new \RuntimeException($data['error']['message'] ?? 'Gemini API error');
                }

                $isi = $data['candidates'][0]['content']['parts'][0]['text'] ?? '';
                $finishReason = $data['candidates'][0]['finishReason'] ?? 'STOP';

                if ($isi !== '' && ($finishReason === 'MAX_TOKENS' || preg_match('/\b(apakah|bagaimana|mengapa|kapan|berapa)\s*$/iu', trim($isi)))) {
                    $isi = rtrim($isi, " \t\n\r") . "\n\nSilakan hubungi **WhatsApp CS** untuk informasi lebih lanjut.";
                }

                $this->markApiKeyUsed();

                return [
                    'isi'           => $isi,
                    'token_dipakai' => $data['usageMetadata']['totalTokenCount'] ?? 0,
                ];
            } catch (\Exception $e) {
                $lastError = $e;
                Logger::warning("Gemini model {$model} gagal ({$e->getMessage()}), mencoba model alternatif...");
                usleep(250000); // jeda 250ms sebelum model alternatif
            }
        }

        throw $lastError ?: new \RuntimeException('Semua model Gemini sedang tidak tersedia.');
    }

    /** Parse respons JSON terstruktur dari AI (jika ada blok ```json```) */
    public function parseStructuredResponse(string $isi): ?array
    {
        if (preg_match('/```json\s*(.*?)\s*```/s', $isi, $matches)) {
            $decoded = json_decode($matches[1], true);
            return is_array($decoded) ? $decoded : null;
        }

        if (str_starts_with(trim($isi), '{')) {
            $decoded = json_decode($isi, true);
            if (is_array($decoded) && isset($decoded['reply'])) {
                return $decoded;
            }
        }

        return null;
    }

    public function getSystemPrompt(?string $roleType = 'customer_service'): string
    {
        try {
            $stmt = $this->db->prepare(
                'SELECT prompt_sistem FROM ' . Tabel::PROMPT_AI . ' WHERE tipe_peran = ? AND aktif = 1 ORDER BY versi DESC LIMIT 1'
            );
            $stmt->execute([$roleType]);
            $row = $stmt->fetch();

            if ($row) {
                return $row['prompt_sistem'];
            }
        } catch (\Exception $e) {
            Logger::warning('Gagal load system prompt dari DB');
        }

        return $this->getDefaultSystemPrompt();
    }

    private function getDefaultSystemPrompt(): string
    {
        return 'Anda adalah TeleBot, asisten virtual PT. Teleport Data Persada. '
             . 'Bantu pelanggan dengan sopan dan profesional dalam Bahasa Indonesia.';
    }

    private function getActiveModel(): string
    {
        try {
            $stmt = $this->db->prepare('SELECT nilai_pengaturan FROM ' . Tabel::PENGATURAN_CHATBOT . ' WHERE kunci_pengaturan = ?');
            $stmt->execute(['ai_model']);
            $row = $stmt->fetch();
            if ($row && !empty($row['nilai_pengaturan'])) {
                return $row['nilai_pengaturan'];
            }
        } catch (\Exception $e) {
            // gunakan nilai default dari config
        }

        return $this->config['model'] ?? 'gemini-2.5-flash';
    }

    private function loadApiKeyFromDb(): void
    {
        try {
            $stmt = $this->db->prepare(
                'SELECT kunci_api_id, kunci_api_val FROM ' . Tabel::KUNCI_API . ' WHERE penyedia = ? AND aktif = 1 ORDER BY kunci_api_id DESC LIMIT 1'
            );
            $stmt->execute([self::PROVIDER]);
            $row = $stmt->fetch();

            if ($row && !empty($row['kunci_api_val'])) {
                $this->kunciApiId = (int) $row['kunci_api_id'];
                $this->config['api_key'] = $row['kunci_api_val'];
            }
        } catch (\Exception $e) {
            // kunci API dari file config jika DB kosong
        }
    }

    private function httpPost(string $url, array $payload, array $headers): string
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => json_encode($payload),
            CURLOPT_HTTPHEADER     => $headers,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 60,
            CURLOPT_SSL_VERIFYPEER => true,
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error    = curl_error($ch);
        curl_close($ch);

        if ($error) {
            throw new \RuntimeException("cURL error: {$error}");
        }

        if ($httpCode >= 400) {
            $data = json_decode($response, true);
            $msg  = $data['error']['message'] ?? $data['message'] ?? "HTTP {$httpCode}";
            throw new \RuntimeException($msg);
        }

        return $response ?: '';
    }

    /** Teks pesan dari key content (OpenAI) atau isi (kolom DB) */
    private function messageText(array $msg): string
    {
        return (string) ($msg['content'] ?? $msg['isi'] ?? '');
    }

    private function markApiKeyUsed(): void
    {
        if (!$this->kunciApiId) {
            return;
        }

        try {
            $this->db->prepare(
                'UPDATE ' . Tabel::KUNCI_API . ' SET terakhir_dipakai = NOW() WHERE kunci_api_id = ?'
            )->execute([$this->kunciApiId]);
        } catch (\Exception $e) {
            Logger::warning('Gagal update terakhir_dipakai API key: ' . $e->getMessage());
        }
    }
}
