<?php
/**
 * Simpan pesan kontak publik ke database (tampil di admin).
 */
declare(strict_types=1);

namespace TeleportLegacy\Services;

use TeleportLegacy\Core\Database;
use TeleportLegacy\Helpers\Sanitizer;
use TeleportLegacy\Helpers\Tabel;

class LayananKontak
{
    /**
     * @param array{nama:string, email:string, pesan:string} $input
     * @return array{ok:bool, message:string}
     */
    public function submit(array $input): array
    {
        $nama  = Sanitizer::dbString($input['nama'] ?? '');
        $email = Sanitizer::email($input['email'] ?? '');
        $pesan = Sanitizer::dbString($input['pesan'] ?? '');

        if ($nama === '' || $email === '' || $pesan === '') {
            return ['ok' => false, 'message' => 'Nama, email, dan pesan wajib diisi.'];
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['ok' => false, 'message' => 'Format email tidak valid.'];
        }


        try {
            $db = Database::getInstance();
            $db->prepare(
                'INSERT INTO ' . Tabel::PESAN_KONTAK . ' (nama, email, pesan, alamat_ip) VALUES (?,?,?,?)'
            )->execute([
                $nama,
                $email,
                $pesan,
                $_SERVER['REMOTE_ADDR'] ?? null,
            ]);
        } catch (\Throwable) {
            return ['ok' => false, 'message' => 'Gagal menyimpan pesan. Silakan coba lagi.'];
        }

        return [
            'ok'      => true,
            'message' => 'Pesan Anda sudah kami terima. Tim akan segera menindaklanjuti.',
        ];
    }

    public function findById(int $id): ?array
    {
        $stmt = Database::getInstance()->prepare(
            'SELECT * FROM ' . Tabel::PESAN_KONTAK . ' WHERE pesan_kontak_id = ? LIMIT 1'
        );
        $stmt->execute([$id]);

        return $stmt->fetch() ?: null;
    }

    public function markRead(int $id, ?int $administratorId = null): void
    {
        $sql = 'UPDATE ' . Tabel::PESAN_KONTAK . " SET status = 'dibaca'";
        $params = [];
        if ($administratorId !== null) {
            $sql .= ', administrator_id = ?';
            $params[] = $administratorId;
        }
        $sql .= " WHERE pesan_kontak_id = ? AND status = 'baru'";
        $params[] = $id;
        Database::getInstance()->prepare($sql)->execute($params);
    }

    public function updateStatus(int $id, string $status, ?int $administratorId = null): bool
    {
        if (!in_array($status, ['baru', 'dibaca', 'selesai'], true)) {
            return false;
        }

        $sql = 'UPDATE ' . Tabel::PESAN_KONTAK . ' SET status = ?';
        $params = [$status];
        if ($administratorId !== null) {
            $sql .= ', administrator_id = ?';
            $params[] = $administratorId;
        }
        $sql .= ' WHERE pesan_kontak_id = ?';
        $params[] = $id;

        $stmt = Database::getInstance()->prepare($sql);

        return $stmt->execute($params);
    }

    public function delete(int $id): bool
    {
        $stmt = Database::getInstance()->prepare(
            'DELETE FROM ' . Tabel::PESAN_KONTAK . ' WHERE pesan_kontak_id = ?'
        );

        return $stmt->execute([$id]);
    }

    public function countBaru(): int
    {
        try {
            return (int) Database::getInstance()->query(
                'SELECT COUNT(*) FROM ' . Tabel::PESAN_KONTAK . " WHERE status = 'baru'"
            )->fetchColumn();
        } catch (\Throwable) {
            return 0;
        }
    }
}
