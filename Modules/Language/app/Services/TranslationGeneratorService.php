<?php

declare(strict_types=1);

namespace Language\Services;

use Illuminate\Support\Facades\Log;
use Language\Services\Translation\LangFileProcessor;
use RuntimeException;

/**
 * Decides WHAT to translate (source locale, target locale, every lang directory
 * of modules / root / domains). The file work is done by LangFileProcessor and
 * the translating by TranslationArrayTranslator.
 *
 * Running it again for an existing locale only adds the keys that are missing.
 */
final class TranslationGeneratorService
{
    public function __construct(
        private readonly TranslationScanner $scanner,
        private readonly LangFileProcessor $processor,
    ) {}

    /**
     * @throws \Core\Exceptions\ExternalApiException
     */
    public function generate(string $locale): void
    {
        $sourceLocale = (string) config('app.locale');

        if ($sourceLocale === $locale) {
            throw new RuntimeException(
                "Cannot generate translation for the application locale [{$locale}]."
            );
        }

        $pruneOrphans = config('language.translation.removed_keys', 'keep') === 'prune';

        Log::info('TranslationGenerator: started', ['source' => $sourceLocale, 'target' => $locale]);

        foreach ($this->langPaths() as $langPath) {
            $this->processor->process($langPath, $sourceLocale, $locale, $pruneOrphans);
        }

        Log::info('TranslationGenerator: finished', ['target' => $locale]);
    }

    /**
     * @return list<string>
     */
    private function langPaths(): array
    {
        $paths = [];

        foreach ($this->scanner->scanModules() as $module) {
            $paths[] = $module['path'] . DIRECTORY_SEPARATOR . 'lang';
        }

        $paths[] = base_path('lang');

        foreach ($this->scanner->scanDomains() as $domain) {
            $paths[] = $domain['path'] . DIRECTORY_SEPARATOR . 'lang';
        }

        return $paths;
    }
}