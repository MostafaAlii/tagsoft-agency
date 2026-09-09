<?php

declare(strict_types=1);

namespace Language\Events;

use Illuminate\Foundation\Events\Dispatchable;

final readonly class LanguageActivated
{
    use Dispatchable;

    public function __construct(
        public string $locale,
        public bool $status,
    ) {}
}