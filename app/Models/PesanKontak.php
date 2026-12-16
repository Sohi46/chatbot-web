<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Model Database: Tabel `pesan_kontak`
 * Kegunaan: Penyimpanan pesan masuk dari formulir "Hubungi Kami" di halaman publik.
 */
class PesanKontak extends Model
{
    protected $table = 'pesan_kontak';

    protected $primaryKey = 'pesan_kontak_id';

    public $timestamps = true;

    const CREATED_AT = 'dibuat_pada';

    const UPDATED_AT = 'diubah_pada';

    protected $fillable = [
        'nama',
        'email',
        'pesan',
        'alamat_ip',
        'status',
        'administrator_id',
    ];
}
