<?php

namespace TeleportLegacy\Services;

use TeleportLegacy\Core\Database;
use TeleportLegacy\Helpers\Tabel;
use TeleportLegacy\Helpers\WhatsAppHelper;

/**
 * LayananOrderPemasangan — order pemasangan dari form website
 */
class LayananOrderPemasangan
{
    private \PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    public function findPackageBySlug(string $slug): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT * FROM ' . Tabel::PAKET_INTERNET . ' WHERE slug = ? AND aktif = 1 LIMIT 1'
        );
        $stmt->execute([$slug]);
        return $stmt->fetch() ?: null;
    }

    public function findPackageById(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT * FROM ' . Tabel::PAKET_INTERNET . ' WHERE paket_internet_id = ? AND aktif = 1 LIMIT 1'
        );
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function kapasitasLabel(array $pkg): string
    {
        $mbps = (int) $pkg['kecepatan_unduh'];
        $jenis = $this->jenisLabel($pkg);
        return "{$mbps} Mbps {$jenis}";
    }

    public function jenisFromPackage(array $pkg): string
    {
        $nama = strtolower((string) ($pkg['nama_paket'] ?? ''));
        return str_contains($nama, 'wireless') ? 'wireless' : 'fiber_optic';
    }

    public function jenisLabel(array $pkg): string
    {
        return $this->jenisFromPackage($pkg) === 'wireless' ? 'Wireless' : 'Fiber Optic';
    }

    public function hitungPpn(float $harga, float $persen = 11.0): array
    {
        $ppn = round($harga * ($persen / 100), 0);
        return [
            'ppn_nominal'   => $ppn,
            'total_tagihan' => $harga + $ppn,
        ];
    }

    public function generateIdOrder(): string
    {
        $prefix = 'ORD-' . date('Ym') . '-';
        $stmt = $this->db->prepare(
            'SELECT id_order FROM ' . Tabel::ORDER_PEMASANGAN . ' WHERE id_order LIKE ? ORDER BY order_pemasangan_id DESC LIMIT 1'
        );
        $stmt->execute([$prefix . '%']);
        $last = $stmt->fetchColumn();

        $seq = 1;
        if ($last && preg_match('/(\d+)$/', (string) $last, $m)) {
            $seq = (int) $m[1] + 1;
        }

        return $prefix . str_pad((string) $seq, 6, '0', STR_PAD_LEFT);
    }

    public function previewNextIdOrder(): string
    {
        return $this->generateIdOrder();
    }

    /** @return list<array<string, mixed>> */
    public function listActivePackages(): array
    {
        $rows = $this->db->query(
            'SELECT * FROM ' . Tabel::PAKET_INTERNET . ' WHERE aktif = 1 ORDER BY urutan ASC, kecepatan_unduh ASC'
        )->fetchAll();

        foreach ($rows as &$row) {
            $row['jenis_layanan'] = $this->jenisFromPackage($row);
        }
        unset($row);

        return $rows;
    }

    /** Daftar sales/marketing form order — urutan sama order.fiberteleport.net */
    private function defaultSalesNames(): array
    {
        return [
            'Pencarian Website',
            'Iklan (Google Ads, FB Ads, dll)',
            'CV Mafaza',
            'Yusuf',
            'Ade',
            'Mus',
            'Nendi',
            'Yudi',
            'Hasan',
            'Kodir M',
            'Basir',
            'Abdullah Wahid',
            'Abdul H',
            'Moh Syehabuddin',
            'Thandi',
            'Nova',
            'Slamet Triono',
            'Pupu Anggraini',
            'Rama',
            'Andri Wijaya',
            'Adi Sahrul',
        ];
    }

    /** @return list<string> */
    public function listSalesNames(): array
    {
        $canonical = $this->defaultSalesNames();
        $known = array_flip($canonical);

        try {
            $rows = $this->db->query(
                'SELECT DISTINCT sales_marketing FROM ' . Tabel::ORDER_PEMASANGAN .
                " WHERE sales_marketing IS NOT NULL AND sales_marketing != '' ORDER BY sales_marketing ASC"
            )->fetchAll(\PDO::FETCH_COLUMN);

            $extra = [];
            foreach ($rows as $name) {
                $name = trim((string) $name);
                if ($name !== '' && !isset($known[$name])) {
                    $extra[] = $name;
                }
            }

            if ($extra !== []) {
                sort($extra, SORT_NATURAL | SORT_FLAG_CASE);
                return array_merge($canonical, $extra);
            }
        } catch (\Throwable $e) {
        }

        return $canonical;
    }

    public function findPromoByCode(string $code): ?array
    {
        $code = strtoupper(trim($code));
        if ($code === '') {
            return null;
        }

        $stmt = $this->db->prepare(
            'SELECT * FROM ' . Tabel::PROMO .
            ' WHERE kode_promo = ? AND aktif = 1 AND mulai <= CURDATE() AND berakhir >= CURDATE() LIMIT 1'
        );
        $stmt->execute([$code]);
        $row = $stmt->fetch();

        return $row ?: null;
    }

    public function applyPromoToPrice(array $pkg, ?array $promo): float
    {
        $harga = (float) $pkg['harga'];
        if (!$promo) {
            return $harga;
        }

        $promoPaketId = (int) ($promo['paket_internet_id'] ?? 0);
        if ($promoPaketId > 0 && $promoPaketId !== (int) $pkg['paket_internet_id']) {
            return $harga;
        }

        $diskonNominal = (float) ($promo['diskon_nominal'] ?? 0);
        if ($diskonNominal > 0) {
            return max(0.0, $harga - $diskonNominal);
        }

        $diskonPersen = (float) ($promo['diskon_persen'] ?? 0);
        if ($diskonPersen > 0) {
            return round($harga * (1 - $diskonPersen / 100), 0);
        }

        return $harga;
    }

    private function csWhatsAppUrl(): string
    {
        $stmt = $this->db->prepare(
            'SELECT nilai_pengaturan FROM ' . Tabel::PENGATURAN_CHATBOT . " WHERE kunci_pengaturan = 'company_whatsapp' LIMIT 1"
        );
        $stmt->execute();
        $row = $stmt->fetch();

        return WhatsAppHelper::toWaMeUrl(
            is_array($row) ? (string) ($row['nilai_pengaturan'] ?? '') : null,
            '085155183049'
        );
    }

    public function buildReport(array $order): string
    {
        $fmt = static fn (float $n): string => 'Rp ' . number_format($n, 0, ',', '.');
        $dash = static fn (?string $v): string => ($v !== null && trim($v) !== '') ? trim($v) : '-';
        $blank = static fn (?string $v): string => ($v !== null && trim($v) !== '') ? trim($v) : '';
        $line = static fn (string $label, string $value): string => str_pad($label, 17) . ': ' . $value;

        $foto = !empty($order['foto_ktp']) ? 'Sudah dilampirkan ✓' : 'Belum dilampirkan';
        $jenis = ($order['jenis_layanan'] ?? '') === 'wireless' ? 'Wireless' : 'Fiber Optic';
        $tanggal = date('d-M-Y', strtotime((string) $order['tanggal_masuk']));

        return implode("\n", [
            'TERDAPAT ORDER PEMASANGAN INTERNET BARU',
            '==================================',
            $line('ID ORDER', (string) ($order['id_order'] ?? '')),
            $line('Tanggal', $tanggal),
            $line('Jenis', $jenis),
            '==================================',
            'DATA PELANGGAN',
            $line('Nama Customer', (string) ($order['nama_customer'] ?? '')),
            $line('No. Telephone', (string) ($order['no_telepon'] ?? '')),
            $line('Email', $dash($order['email'] ?? null)),
            $line('Alamat Pasang', (string) ($order['alamat_pemasangan'] ?? '')),
            $line('Link Maps', $dash($order['link_maps'] ?? null)),
            '==================================',
            'DATA NETWORK',
            $line('BTS / POP', $blank($order['bts_pop'] ?? null)),
            $line('MARKETING', $blank($order['sales_marketing'] ?? null)),
            $line('ID PEL', $blank($order['id_pel'] ?? null)),
            $line('SERVICE', $blank($order['tipe_service'] ?? null)),
            $line('USER', $blank($order['user_pppoe'] ?? null)),
            $line('PASSWORD', $blank($order['password_pppoe'] ?? null)),
            $line('AP', $blank($order['nama_ap'] ?? null)),
            $line('MODE', $blank($order['mode_ap'] ?? null)),
            $line('SSID', $blank($order['ssid'] ?? null)),
            $line('FREQ BTS', $blank($order['freq_bts'] ?? null)),
            $line('SCAN LIST', $blank($order['scan_list'] ?? null)),
            $line('IP Pelanggan', $blank($order['ip_pelanggan'] ?? null)),
            $line('IP gateway', $blank($order['ip_gateway'] ?? null)),
            $line('Netmask', $blank($order['netmask'] ?? null)),
            $line('FREQ CPE', $blank($order['freq_cpe'] ?? null)),
            '==================================',
            'PAKET BERLANGGANAN',
            $line('Kapasitas', (string) ($order['kapasitas'] ?? '')),
            $line('Harga Paket', $fmt((float) ($order['harga_paket'] ?? 0))),
            $line('PPN 11%', $fmt((float) ($order['ppn_nominal'] ?? 0))),
            $line('TOTAL TAGIHAN', $fmt((float) ($order['total_tagihan'] ?? 0))),
            '==================================',
            'INFORMASI LAINNYA',
            $line('Sales/Marketing', $dash($order['sales_marketing'] ?? null)),
            $line('Status Order', (string) ($order['status_order'] ?? 'PROSES')),
            $line('Foto KTP', $foto),
            '==================================',
            $line('Catatan', $dash($order['catatan'] ?? null)),
            '==================================',
            'Terima kasih telah mempercayakan kebutuhan internet Anda kepada Teleport Data Persada!',
            '📞 Hubungi kami di ' . $this->csWhatsAppUrl(),
        ]);
    }

    /** Generate ulang report dari data order terbaru. */
    public function reportFor(array $order): string
    {
        return $this->buildReport($order);
    }

    /** @return int jumlah order yang diperbarui */
    public function regenerateAllReports(): int
    {
        $orders = $this->listAll();
        $stmt = $this->db->prepare(
            'UPDATE ' . Tabel::ORDER_PEMASANGAN . ' SET report_order = ? WHERE order_pemasangan_id = ?'
        );
        $count = 0;

        foreach ($orders as $order) {
            $report = $this->buildReport($order);
            $stmt->execute([$report, (int) $order['order_pemasangan_id']]);
            $count++;
        }

        return $count;
    }

    public function create(array $data): array
    {
        $idOrder = $this->generateIdOrder();
        $report = $this->buildReport(array_merge($data, ['id_order' => $idOrder]));

        $stmt = $this->db->prepare(
            'INSERT INTO ' . Tabel::ORDER_PEMASANGAN . ' (
                id_order, tanggal_masuk, nama_customer, alamat_pemasangan, no_telepon, email,
                link_maps, latitude, longitude, paket_internet_id, kapasitas, jenis_layanan,
                harga_paket, ppn_persen, ppn_nominal, total_tagihan, foto_ktp, sales_marketing,
                status_order, catatan, report_order
            ) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)'
        );

        $stmt->execute([
            $idOrder,
            $data['tanggal_masuk'],
            $data['nama_customer'],
            $data['alamat_pemasangan'],
            $data['no_telepon'],
            $data['email'] ?: null,
            $data['link_maps'] ?: null,
            $data['latitude'] ?? null,
            $data['longitude'] ?? null,
            $data['paket_internet_id'] ?? null,
            $data['kapasitas'],
            $data['jenis_layanan'],
            $data['harga_paket'],
            $data['ppn_persen'],
            $data['ppn_nominal'],
            $data['total_tagihan'],
            $data['foto_ktp'] ?? null,
            $data['sales_marketing'] ?? '',
            $data['status_order'] ?? 'PROSES',
            $data['catatan'] ?? null,
            $report,
        ]);

        return [
            'order_pemasangan_id' => (int) $this->db->lastInsertId(),
            'id_order'            => $idOrder,
            'report_order'        => $report,
        ];
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT * FROM ' . Tabel::ORDER_PEMASANGAN . ' WHERE order_pemasangan_id = ? LIMIT 1'
        );
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    /** @return list<array<string, mixed>> */
    public function listAll(): array
    {
        return $this->db->query(
            'SELECT * FROM ' . Tabel::ORDER_PEMASANGAN . ' ORDER BY order_pemasangan_id ASC'
        )->fetchAll();
    }

    public function formatRupiah(float $jumlah): string
    {
        return 'Rp ' . number_format($jumlah, 0, ',', '.');
    }

    /** @return list<list<string>> */
    public function rowsForExcel(): array
    {
        $orders = $this->listAll();
        $rows = [];

        foreach ($orders as $i => $order) {
            $rows[] = [
                (string) ($i + 1),
                date('d-M-Y', strtotime((string) $order['tanggal_masuk'])),
                (string) $order['nama_customer'],
                (string) $order['alamat_pemasangan'],
                (string) $order['no_telepon'],
                $order['email'] ? (string) $order['email'] : '-',
                $order['link_maps'] ? (string) $order['link_maps'] : '-',
                (string) $order['kapasitas'],
                $this->formatRupiah((float) $order['harga_paket']),
                $this->formatRupiah((float) $order['ppn_nominal']),
                !empty($order['foto_ktp']) ? 'Sudah dilampirkan' : '-',
                (string) ($order['sales_marketing'] !== '' ? $order['sales_marketing'] : '-'),
                (string) $order['status_order'],
                (string) $order['id_order'],
                $this->buildReport($order),
            ];
        }

        return $rows;
    }

    public function update(int $id, array $data): bool
    {
        $existing = $this->findById($id);
        if (!$existing) {
            return false;
        }

        $merged = array_merge($existing, $data);
        $report = $this->buildReport($merged);

        $stmt = $this->db->prepare(
            'UPDATE ' . Tabel::ORDER_PEMASANGAN . ' SET
                tanggal_masuk = ?, nama_customer = ?, alamat_pemasangan = ?, no_telepon = ?, email = ?,
                link_maps = ?, latitude = ?, longitude = ?, foto_ktp = ?,
                status_order = ?, sales_marketing = ?, catatan = ?,
                bts_pop = ?, id_pel = ?, tipe_service = ?, user_pppoe = ?, password_pppoe = ?,
                nama_ap = ?, mode_ap = ?, ssid = ?, freq_bts = ?, scan_list = ?,
                ip_pelanggan = ?, ip_gateway = ?, netmask = ?, freq_cpe = ?,
                report_order = ?, administrator_id = ?
             WHERE order_pemasangan_id = ?'
        );

        $nullIfEmpty = static fn (?string $v): ?string => ($v !== null && trim($v) !== '') ? trim($v) : null;

        $linkMaps = $nullIfEmpty($data['link_maps'] ?? $existing['link_maps'] ?? null);
        $lat = $data['latitude'] ?? $existing['latitude'] ?? null;
        $lng = $data['longitude'] ?? $existing['longitude'] ?? null;
        if ($linkMaps && ($lat === null || $lng === null)) {
            [$parsedLat, $parsedLng] = self::parseMapsCoords($linkMaps);
            $lat = $lat ?? $parsedLat;
            $lng = $lng ?? $parsedLng;
        }

        $adminId = $data['administrator_id'] ?? ($existing['administrator_id'] ?? null);
        if ($adminId === null && !empty($_SESSION['administrator_id'])) {
            $adminId = (int) $_SESSION['administrator_id'];
        }

        return $stmt->execute([
            $data['tanggal_masuk'] ?? $existing['tanggal_masuk'],
            $data['nama_customer'] ?? $existing['nama_customer'],
            $data['alamat_pemasangan'] ?? $existing['alamat_pemasangan'],
            $data['no_telepon'] ?? $existing['no_telepon'],
            $nullIfEmpty($data['email'] ?? $existing['email'] ?? null),
            $linkMaps,
            $lat,
            $lng,
            $data['foto_ktp'] ?? $existing['foto_ktp'] ?? null,
            $data['status_order'] ?? $existing['status_order'],
            $nullIfEmpty($data['sales_marketing'] ?? $existing['sales_marketing'] ?? null) ?? '',
            $nullIfEmpty($data['catatan'] ?? $existing['catatan'] ?? null),
            $nullIfEmpty($data['bts_pop'] ?? $existing['bts_pop'] ?? null),
            $nullIfEmpty($data['id_pel'] ?? $existing['id_pel'] ?? null),
            $nullIfEmpty($data['tipe_service'] ?? $existing['tipe_service'] ?? null),
            $nullIfEmpty($data['user_pppoe'] ?? $existing['user_pppoe'] ?? null),
            $nullIfEmpty($data['password_pppoe'] ?? $existing['password_pppoe'] ?? null),
            $nullIfEmpty($data['nama_ap'] ?? $existing['nama_ap'] ?? null),
            $nullIfEmpty($data['mode_ap'] ?? $existing['mode_ap'] ?? null),
            $nullIfEmpty($data['ssid'] ?? $existing['ssid'] ?? null),
            $nullIfEmpty($data['freq_bts'] ?? $existing['freq_bts'] ?? null),
            $nullIfEmpty($data['scan_list'] ?? $existing['scan_list'] ?? null),
            $nullIfEmpty($data['ip_pelanggan'] ?? $existing['ip_pelanggan'] ?? null),
            $nullIfEmpty($data['ip_gateway'] ?? $existing['ip_gateway'] ?? null),
            $nullIfEmpty($data['netmask'] ?? $existing['netmask'] ?? null),
            $nullIfEmpty($data['freq_cpe'] ?? $existing['freq_cpe'] ?? null),
            $report,
            $adminId,
            $id,
        ]);
    }

    /** @return array{0:?float,1:?float} */
    public static function parseMapsCoords(?string $maps): array
    {
        if ($maps === null || $maps === '') {
            return [null, null];
        }
        if (preg_match('/[?&]q=(-?\d+\.?\d*)\s*,\s*(-?\d+\.?\d*)/i', $maps, $m)) {
            return [(float) $m[1], (float) $m[2]];
        }

        return [null, null];
    }

    /**
     * @param array{name?:string,tmp_name?:string,error?:int,size?:int} $file
     */
    public function saveKtpUpload(array $file, ?string $oldRelative = null): ?string
    {
        if (empty($file['name']) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            return null;
        }

        $allowed = ['image/jpeg', 'image/png', 'image/webp'];
        $mime = mime_content_type((string) ($file['tmp_name'] ?? '')) ?: '';
        $size = (int) ($file['size'] ?? 0);

        if (!in_array($mime, $allowed, true)) {
            throw new \InvalidArgumentException('Foto KTP harus JPG, PNG, atau WebP.');
        }
        if ($size > 3 * 1024 * 1024) {
            throw new \InvalidArgumentException('Ukuran foto KTP maksimal 3 MB.');
        }

        $uploadDir = dirname(__DIR__, 2) . '/storage/uploads/order_ktp/';
        if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true) && !is_dir($uploadDir)) {
            throw new \RuntimeException('Folder upload tidak tersedia.');
        }

        $ext = match ($mime) {
            'image/png'  => 'png',
            'image/webp' => 'webp',
            default      => 'jpg',
        };
        $filename = 'ktp_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
        if (!move_uploaded_file((string) $file['tmp_name'], $uploadDir . $filename)) {
            throw new \RuntimeException('Gagal menyimpan foto KTP.');
        }

        if ($oldRelative) {
            $oldPath = realpath(dirname(__DIR__, 2) . '/storage/uploads/' . $oldRelative);
            $base = realpath(dirname(__DIR__, 2) . '/storage/uploads');
            if ($oldPath && $base && str_starts_with($oldPath, $base) && is_file($oldPath)) {
                @unlink($oldPath);
            }
        }

        return 'order_ktp/' . $filename;
    }
}
