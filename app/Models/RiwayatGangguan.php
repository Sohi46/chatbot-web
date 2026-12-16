<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Model Database: Tabel `riwayat_gangguan`
 * Kegunaan: Informasi riwayat gangguan jaringan per wilayah (status ongoing/resolved dan perkiraan estimasi).
 */
class RiwayatGangguan extends Model
{
    protected $table = 'riwayat_gangguan';

    protected $primaryKey = 'riwayat_gangguan_id';

    public $timestamps = true;

    const CREATED_AT = 'dibuat_pada';

    const UPDATED_AT = 'diubah_pada';

    protected $fillable = [
        'wilayah',
        'judul',
        'deskripsi',
        'mulai_gangguan',
        'selesai_gangguan',
        'status',
        'jumlah_terdampak',
        'administrator_id',
    ];

    protected function casts(): array
    {
        return [
            'mulai_gangguan' => 'datetime',
            'selesai_gangguan' => 'datetime',
        ];
    }
}
