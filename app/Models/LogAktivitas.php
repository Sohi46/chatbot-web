<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Model Database: Tabel `log_aktivitas`
 * Kegunaan: Catatan riwayat aktivitas login, logout, dan tindakan penting administrator.
 */
class LogAktivitas extends Model
{
    protected $table = 'log_aktivitas';

    protected $primaryKey = 'log_aktivitas_id';

    public $timestamps = false;

    protected $fillable = [
        'administrator_id',
        'aksi',
        'detail',
        'alamat_ip',
        'dibuat_pada',
    ];

    protected function casts(): array
    {
        return [
            'dibuat_pada' => 'datetime',
        ];
    }
}
