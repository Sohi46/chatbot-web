<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Model Database: Tabel `kunci_api`
 * Kegunaan: Penyimpanan API Key penyedia AI (Google Gemini) yang digunakan oleh LayananAI.
 */
class KunciApi extends Model
{
    protected $table = 'kunci_api';

    protected $primaryKey = 'kunci_api_id';

    public $timestamps = true;

    const CREATED_AT = 'dibuat_pada';

    const UPDATED_AT = 'diubah_pada';

    protected $fillable = [
        'penyedia',
        'kunci_api_val',
        'aktif',
        'terakhir_dipakai',
        'administrator_id',
    ];

    protected $hidden = ['kunci_api_val'];

    protected function casts(): array
    {
        return [
            'aktif' => 'boolean',
            'terakhir_dipakai' => 'datetime',
        ];
    }
}
