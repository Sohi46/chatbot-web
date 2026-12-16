<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Model Database: Tabel `fitur_layanan`
 * Kegunaan: Poin-poin fitur keunggulan jaringan internet yang ditampilkan di halaman beranda & fitur.
 */
class FiturLayanan extends Model
{
    protected $table = 'fitur_layanan';

    protected $primaryKey = 'fitur_layanan_id';

    public $timestamps = true;

    const CREATED_AT = 'dibuat_pada';

    const UPDATED_AT = 'diubah_pada';

    protected $fillable = [
        'judul',
        'deskripsi',
        'ikon',
        'paket_internet_id',
        'urutan',
        'aktif',
        'administrator_id',
    ];

    protected function casts(): array
    {
        return [
            'aktif' => 'boolean',
        ];
    }
}
