<?php

declare(strict_types=1);

// Only the two providers this project uses. The Laravel AI SDK supports more.
return [
    'default' => 'ollama',
    'default_for_embeddings' => 'ollama',

    'providers' => [
        'ollama' => [
            'driver' => 'ollama',
            'key' => '',
            'url' => env('OLLAMA_URL', 'http://localhost:11434'),
        ],
        'anthropic' => [
            'driver' => 'anthropic',
            'key' => env('ANTHROPIC_API_KEY'),
            'url' => env('ANTHROPIC_URL', 'https://api.anthropic.com/v1'),
        ],
    ],
];
