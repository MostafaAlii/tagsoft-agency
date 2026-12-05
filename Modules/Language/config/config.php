<?php

declare(strict_types=1);

use Language\Services\Translation\MyMemoryProvider;

return [
    'translation' => [
        // Active provider key (must exist in "providers" below).
        'driver' => env('TRANSLATION_DRIVER', 'mymemory'),

        // What to do with keys that exist in a translated file but were removed
        // from the source locale: "keep" (default, only logged) or "prune".
        'removed_keys' => env('TRANSLATION_REMOVED_KEYS', 'keep'),

        'providers' => [
            'mymemory' => [
                'class' => MyMemoryProvider::class,
                // A valid email raises the free quota from 5,000 to 50,000 chars/day.
                'email' => env('MYMEMORY_EMAIL'),
                'timeout' => 15,
                'attempts' => 3,            // tries per request on network errors / 5xx
                'retry_delay_ms' => 300,
                'circuit_threshold' => 5,   // consecutive failures before pausing the API
                'circuit_cooldown' => 300,  // seconds the API is paused after that
                'quota_cooldown' => 3600,   // seconds the API is paused after quota is used up
            ],
        ],
    ],
];