<?php

declare(strict_types=1);

namespace Language\Console;

use Core\Exceptions\ExternalApiException;
use Illuminate\Console\Command;
use Language\Contracts\LanguageManagerInterface;
use Language\Jobs\GenerateTranslationsJob;
use Language\Services\TranslationGeneratorService;

class SyncTranslations extends Command
{
    protected $signature = 'translation:sync
        {locale?* : Locales to sync (default: every active language except the source locale)}
        {--now : Run immediately in this process instead of queueing a job}';

    protected $description = 'Add the translation keys that are missing from the generated language files';

    public function handle(
        LanguageManagerInterface $languages,
        TranslationGeneratorService $generator,
    ): int {
        $source = (string) config('app.locale');

        $locales = $this->argument('locale');

        if ($locales === []) {
            $locales = array_map(
                static fn ($language): string => $language->code,
                $languages->active(),
            );
        }

        $locales = array_values(array_diff($locales, [$source]));

        if ($locales === []) {
            $this->info('Nothing to sync.');

            return self::SUCCESS;
        }

        $failed = false;

        foreach ($locales as $locale) {
            if (! $this->option('now')) {
                GenerateTranslationsJob::dispatch($locale);
                $this->info("Queued: {$locale}");

                continue;
            }

            try {
                $generator->generate($locale);
                $this->info("Synced: {$locale}");
            } catch (ExternalApiException $exception) {
                $failed = true;
                $this->error("Failed: {$locale} - {$exception->getMessage()}");
            }
        }

        return $failed ? self::FAILURE : self::SUCCESS;
    }
}