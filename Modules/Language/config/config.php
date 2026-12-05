<?php

declare(strict_types=1);

use Language\Services\Translation\MyMemoryProvider;

return [
    'translation' => [
        // Active provider key (must exist in "providers" below).
        'driver' => env('TRANSLATION_DRIVER', 'mymemory'),

        'providers' => [
            'mymemory' => [
                'class' => MyMemoryProvider::class,
                // A valid email raises the free quota from 5,000 to 50,000 chars/day.
                'email' => env('MYMEMORY_EMAIL'),
                'timeout' => 15,
            ],
        ],
    ],
];