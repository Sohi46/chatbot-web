<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Model Database: Tabel `pertanyaan_umum`
 * Kegunaan: Data FAQ (Pertanyaan Umum & Jawaban) yang ditampilkan di publik dan dipakai oleh Chatbot.
 */
class PertanyaanUmum extends Model
{
    protected $table = 'pertanyaan_umum';

    protected $primaryKey = 'pertanyaan_umum_id';

    public $timestamps = true;

    const CREATED_AT = 'dibuat_pada';

    const UPDATED_AT = 'diubah_pada';

    protected $fillable = [
        'pertanyaan',
        'jawaban',
        'kategori',
        'intent_nlp_id',
        'kata_kunci',
        'urutan',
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
