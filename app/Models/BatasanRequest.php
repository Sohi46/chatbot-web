<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Model Database: Tabel `batasan_request`
 * Kegunaan: Pelacakan rate limiting request IP untuk proteksi spam pada engine chat.
 */
class BatasanRequest extends Model
{
    protected $table = 'batasan_request';

    protected $primaryKey = 'batasan_request_id';

    public $timestamps = false;

    protected $fillable = [
        'alamat_ip',
        'endpoint',
        'jumlah_request',
        'dibuat_pada',
    ];

    protected function casts(): array
    {
        return [
            'dibuat_pada' => 'datetime',
        ];
    }
}
