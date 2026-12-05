<?php

declare(strict_types=1);

namespace Language\Listeners;

use Language\Events\LanguageActivated;
use Language\Jobs\GenerateTranslationsJob;

final class LanguageActivatedListener
{
    public function handle(LanguageActivated $event): void
    {
        // Only generate when a language is being activated, and never for the source locale
        if (! $event->status || $event->locale === config('app.locale')) {
            return;
        }

        // Run in background
        GenerateTranslationsJob::dispatch($event->locale);
    }
}