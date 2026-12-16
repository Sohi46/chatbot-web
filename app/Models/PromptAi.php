<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Model Database: Tabel `prompt_ai`
 * Kegunaan: Penyimpanan instruksi karakter / System Prompt AI (Google Gemini) yang aktif.
 */
class PromptAi extends Model
{
    protected $table = 'prompt_ai';

    protected $primaryKey = 'prompt_ai_id';

    public $timestamps = true;

    const CREATED_AT = 'dibuat_pada';

    const UPDATED_AT = 'diubah_pada';

    protected $fillable = [
        'nama',
        'tipe_peran',
        'prompt_sistem',
        'versi',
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
