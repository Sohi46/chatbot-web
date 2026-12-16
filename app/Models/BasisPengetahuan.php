<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Model Database: Tabel `basis_pengetahuan`
 * Kegunaan: Representasi artikel-artikel pengetahuan (Knowledge Base) yang digunakan AI Chatbot.
 */
class BasisPengetahuan extends Model
{
    protected $table = 'basis_pengetahuan';

    protected $primaryKey = 'basis_pengetahuan_id';

    public $timestamps = true;

    const CREATED_AT = 'dibuat_pada';

    const UPDATED_AT = 'diubah_pada';

    protected $fillable = [
        'kategori',
        'judul',
        'slug',
        'isi',
        'kata_kunci',
        'prioritas',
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
