<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Model Database: Tabel `paket_internet`
 * Kegunaan: Data produk paket internet Fiber Optic (kecepatan unduh, kecepatan unggah, harga, fitur).
 */
class PaketInternet extends Model
{
    protected $table = 'paket_internet';

    protected $primaryKey = 'paket_internet_id';

    public $timestamps = true;

    const CREATED_AT = 'dibuat_pada';

    const UPDATED_AT = 'diubah_pada';

    protected $fillable = [
        'nama_paket',
        'slug',
        'kecepatan_unduh',
        'kecepatan_unggah',
        'harga',
        'deskripsi',
        'fitur',
        'aktif',
        'urutan',
    ];

    protected function casts(): array
    {
        return [
            'aktif' => 'boolean',
            'harga' => 'decimal:2',
        ];
    }
}
