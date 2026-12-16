<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Model Database: Tabel `pesan_chat`
 * Kegunaan: Penyimpanan tiap riwayat pesan individu antara user dan AI Chatbot dalam suatu sesi.
 */
class PesanChat extends Model
{
    protected $table = 'pesan_chat';

    protected $primaryKey = 'pesan_chat_id';

    public $timestamps = false;

    protected $fillable = [
        'sesi_chat_id',
        'peran',
        'isi',
        'intent_nlp_id',
        'entitas',
        'token_dipakai',
        'waktu_respon_ms',
        'cocok_kb',
        'penyedia_ai',
        'dibuat_pada',
    ];

    protected function casts(): array
    {
        return [
            'entitas' => 'array',
            'cocok_kb' => 'boolean',
            'dibuat_pada' => 'datetime',
        ];
    }

    public function sesi(): BelongsTo
    {
        return $this->belongsTo(SesiChat::class, 'sesi_chat_id', 'sesi_chat_id');
    }

    public function intent(): BelongsTo
    {
        return $this->belongsTo(IntentNlp::class, 'intent_nlp_id', 'intent_nlp_id');
    }
}
