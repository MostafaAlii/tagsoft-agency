<?php

declare(strict_types=1);

namespace Language\Console;

use Illuminate\Console\Command;
use Language\Services\TranslationScanner;

class ScanTranslations extends Command
{
    protected $signature = 'translation:scan';

    protected $description = 'Scan translation sources and display translation structure statistics';

    public function __construct(
        private readonly TranslationScanner $translationScanner
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $this->info('Scanning translation structure...');
        $this->newLine();

        $modules = $this->translationScanner->scanModules();
        $domains = $this->translationScanner->scanDomains();
        $rootTranslations = $this->translationScanner->scanRootTranslations();

        $this->displayModules($modules);
        $this->displayDomains($domains);
        $this->displayRootTranslations($rootTranslations);

        $this->newLine();

        $this->table(
            ['Category', 'Count'],
            [
                ['Modules', count($modules)],
                ['Domains', count($domains)],
                ['Root translation locales', count($rootTranslations)],
            ]
        );

        return self::SUCCESS;
    }

    private function displayModules(array $modules): void
    {
        $this->info('Modules');

        if ($modules === []) {
            $this->line(' No modules found.');
            return;
        }

        $rows = [];

        foreach ($modules as $name => $module) {
            $rows[] = [
                $name,
                $module['active'] ? 'Active' : 'Inactive',
                $module['lang_exists'] ? 'Yes' : 'No',
                $module['ar_exists'] ? 'Yes' : 'No',
            ];
        }

        $this->table(
            ['Module', 'Status', 'lang', 'ar'],
            $rows
        );
    }

    private function displayDomains(array $domains): void
    {
        $this->info('Domains');

        if ($domains === []) {
            $this->line(' No domains found.');
            return;
        }

        $rows = [];

        foreach ($domains as $name => $domain) {
            $rows[] = [
                $name,
                $domain['lang_exists'] ? 'Yes' : 'No',
                $domain['ar_exists'] ? 'Yes' : 'No',
            ];
        }

        $this->table(
            ['Domain', 'lang', 'ar'],
            $rows
        );
    }

    private function displayRootTranslations(array $locales): void
    {
        $this->info('Root translations');

        if ($locales === []) {
            $this->line(' No root translations found.');
            return;
        }

        foreach ($locales as $locale) {
            $this->line(" ✓ {$locale}");
        }
    }
}