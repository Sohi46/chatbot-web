<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Model Database: Tabel `order_pemasangan`
 * Kegunaan: Penyimpanan pesanan pasang baru internet dari pelanggan (data diri, paket, lokasi maps, PPN, KTP).
 */
class OrderPemasangan extends Model
{
    protected $table = 'order_pemasangan';

    protected $primaryKey = 'order_pemasangan_id';

    public $timestamps = true;

    const CREATED_AT = 'dibuat_pada';

    const UPDATED_AT = 'diubah_pada';

    protected $fillable = [
        'id_order',
        'tanggal_masuk',
        'nama_customer',
        'alamat_pemasangan',
        'no_telepon',
        'email',
        'link_maps',
        'latitude',
        'longitude',
        'paket_internet_id',
        'kapasitas',
        'jenis_layanan',
        'harga_paket',
        'ppn_persen',
        'ppn_nominal',
        'total_tagihan',
        'foto_ktp',
        'sales_marketing',
        'status_order',
        'catatan',
        'administrator_id',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_masuk' => 'date',
            'harga_paket' => 'decimal:2',
            'ppn_nominal' => 'decimal:2',
            'total_tagihan' => 'decimal:2',
        ];
    }
}
