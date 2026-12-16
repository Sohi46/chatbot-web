<?php

namespace TeleportLegacy\Core;

use Illuminate\Support\Facades\DB;
use PDO;

/**
 * Database - PDO dari koneksi Laravel (DB teleport_chatbot tidak diubah)
 */
class Database
{
    public static function getInstance(): PDO
    {
        return DB::connection()->getPdo();
    }
}
