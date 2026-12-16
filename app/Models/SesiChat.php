<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Model Database: Tabel `sesi_chat`
 * Kegunaan: Data sesi obrolan pengunjung dengan Chatbot (kode sesi, IP, peranti, status, metadata).
 */
class SesiChat extends Model
{
    protected $table = 'sesi_chat';

    protected $primaryKey = 'sesi_chat_id';

    public $timestamps = true;

    const CREATED_AT = 'mulai_pada';

    const UPDATED_AT = 'diubah_pada';

    protected $fillable = [
        'kode_sesi',
        'nama_pengunjung',
        'hp_pengunjung',
        'alamat_ip',
        'perangkat',
        'status',
        'intent_nlp_id',
        'metadata',
        'selesai_pada',
    ];

    protected function casts(): array
    {
        return [
            'metadata' => 'array',
            'mulai_pada' => 'datetime',
            'selesai_pada' => 'datetime',
            'diubah_pada' => 'datetime',
        ];
    }

    public function pesan(): HasMany
    {
        return $this->hasMany(PesanChat::class, 'sesi_chat_id', 'sesi_chat_id');
    }

    public function intent(): BelongsTo
    {
        return $this->belongsTo(IntentNlp::class, 'intent_nlp_id', 'intent_nlp_id');
    }
}
