<?php

return [
    /*
     | "auto" uses Claude when ANTHROPIC_API_KEY is set and otherwise falls back to the built-in
     | template writer, so content generation always works. Force one with "anthropic" or "template".
     */
    'driver' => env('CONTENT_DRIVER', 'auto'),

    'anthropic' => [
        'api_key' => env('ANTHROPIC_API_KEY'),
        'model' => env('ANTHROPIC_MODEL', 'claude-opus-5-5'),
        'effort' => env('ANTHROPIC_EFFORT', 'medium'),
        'max_tokens' => 16000,
        'timeout' => 180,
    ],

    // Maximum records one bulk-generation request may queue.
    'bulk_limit' => 50,
];
