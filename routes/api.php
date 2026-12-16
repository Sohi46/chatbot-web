<?php

use Illuminate\Support\Facades\Route;

/*
| API chatbot akan di-port dari legacy LayananChat.
| Endpoint sementara: health check saja.
*/
Route::get('/ping', fn () => response()->json([
    'ok' => true,
    'app' => 'Teleport Chatbot Laravel',
]));
