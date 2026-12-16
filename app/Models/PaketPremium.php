<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Model Database: Tabel `paket_premium`
 * Kegunaan: Data produk paket internet premium dedicated untuk kebutuhan bisnis / enterprise.
 */
class PaketPremium extends Model
{
    protected $table = 'paket_premium';

    protected $primaryKey = 'paket_premium_id';

    public $timestamps = true;

    const CREATED_AT = 'dibuat_pada';

    const UPDATED_AT = 'diubah_pada';

    protected $fillable = [
        'judul',
        'badge',
        'kapasitas_teks',
        'harga_label',
        'ikon',
        'tombol_teks',
        'tombol_href',
        'fitur',
        'urutan',
        'unggulan',
        'aktif',
        'administrator_id',
    ];

    protected function casts(): array
    {
        return [
            'fitur' => 'array',
            'aktif' => 'boolean',
            'unggulan' => 'boolean',
        ];
    }
}
