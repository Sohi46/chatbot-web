<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Model Database: Tabel `area_layanan`
 * Kegunaan: Representasi data titik lokasi peta coverage area (latitude, longitude, status aktif/soon).
 */
class AreaLayanan extends Model
{
    protected $table = 'area_layanan';

    protected $primaryKey = 'area_layanan_id';

    public $timestamps = true;

    const CREATED_AT = 'dibuat_pada';

    const UPDATED_AT = 'diubah_pada';

    protected $fillable = [
        'kode',
        'nama',
        'latitude',
        'longitude',
        'status',
        'urutan',
        'aktif',
        'warna',
        'jarak_km',
        'administrator_id',
    ];

    protected function casts(): array
    {
        return [
            'aktif' => 'boolean',
            'latitude' => 'float',
            'longitude' => 'float',
        ];
    }
}
