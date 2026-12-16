<?php

/**
 * Konfigurasi AI Gemini (kompatibel legacy: config('ai.*'))
 */

return [
    'gemini' => [
        'api_key'  => env('GEMINI_API_KEY', ''),
        'base_url' => 'https://generativelanguage.googleapis.com/v1beta',
        'model'    => env('GEMINI_MODEL', 'gemini-2.5-flash'),
    ],

    'parameters' => [
        'temperature' => 0.7,
        'max_tokens'  => 1024,
        'top_p'       => 0.9,
    ],

    'nlp' => [
        'intent_confidence_threshold' => 0.6,
        'enable_entity_extraction'    => true,
        'enable_kb_priority'          => true,
    ],
];
