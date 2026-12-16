<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Model Database: Tabel `pengaturan_chatbot`
 * Kegunaan: Penyimpanan pasangan kunci-nilai (Key-Value) untuk semua pengaturan website dan chatbot.
 */
class PengaturanChatbot extends Model
{
    protected $table = 'pengaturan_chatbot';

    protected $primaryKey = 'pengaturan_chatbot_id';

    public $timestamps = false;

    protected $fillable = [
        'kunci_pengaturan',
        'nilai_pengaturan',
        'tipe_pengaturan',
        'administrator_id',
        'diubah_pada',
    ];

    const UPDATED_AT = 'diubah_pada';
}
