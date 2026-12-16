<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Model Database: Tabel `intent_nlp`
 * Kegunaan: Data kategori maksud/tujuan pertanyaan pengguna (intent) yang dideteksi oleh mesin NLP.
 */
class IntentNlp extends Model
{
    protected $table = 'intent_nlp';

    protected $primaryKey = 'intent_nlp_id';

    public $timestamps = true;

    const CREATED_AT = 'dibuat_pada';

    const UPDATED_AT = 'diubah_pada';

    protected $fillable = [
        'nama_intent',
        'nama_tampil',
        'keterangan',
        'contoh_kalimat',
        'tipe_aksi',
        'aktif',
    ];

    protected function casts(): array
    {
        return [
            'contoh_kalimat' => 'array',
            'aktif' => 'boolean',
        ];
    }
}
