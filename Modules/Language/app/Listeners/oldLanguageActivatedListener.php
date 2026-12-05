<?php

declare(strict_types=1);

namespace Language\Listeners;

use Language\Events\LanguageActivated;
use Language\Jobs\GenerateTranslationsJob;

final class oldLanguageActivatedListener
{
    public function handle(LanguageActivated $event): void
    {
        // Only generate when the language is being activated
        if (! $event->status) {
            return;
        }

        // Run in background
        GenerateTranslationsJob::dispatch($event->locale);
    }
}