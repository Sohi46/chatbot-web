<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Model Database: Tabel `promo`
 * Kegunaan: Data promo diskon, kode promo, persentase/nominal potongan, dan tanggal periode promo.
 */
class Promo extends Model
{
    protected $table = 'promo';

    protected $primaryKey = 'promo_id';

    public $timestamps = true;

    const CREATED_AT = 'dibuat_pada';

    const UPDATED_AT = 'diubah_pada';

    protected $fillable = [
        'judul',
        'deskripsi',
        'kode_promo',
        'paket_internet_id',
        'diskon_persen',
        'diskon_nominal',
        'mulai',
        'berakhir',
        'aktif',
    ];

    protected function casts(): array
    {
        return [
            'aktif' => 'boolean',
            'mulai' => 'date',
            'berakhir' => 'date',
            'diskon_persen' => 'float',
            'diskon_nominal' => 'decimal:2',
        ];
    }
}
