<?php
declare(strict_types=1);
namespace Language\Services;
use Illuminate\Support\Facades\File;
final class TranslationScanner {
    public function scanModules(): array {
        $statusesPath = base_path('modules_statuses.json');
        if (! File::exists($statusesPath)) {
            return [];
        }
        $statuses = json_decode(
            File::get($statusesPath),
            true,
            512,
            JSON_THROW_ON_ERROR
        );
        $modulesPath = base_path('Modules');
        if (! File::isDirectory($modulesPath)) {
            return [];
        }
        $modules = [];
        foreach (File::directories($modulesPath) as $modulePath) {
            $name = basename($modulePath);
            $langPath = $modulePath . DIRECTORY_SEPARATOR . 'lang';
            $arPath = $langPath . DIRECTORY_SEPARATOR . 'ar';
            $modules[$name] = [
                'active' => (bool) ($statuses[$name] ?? false),
                'path' => $modulePath,
                'lang_exists' => File::isDirectory($langPath),
                'ar_exists' => File::isDirectory($arPath),
            ];
        }
        return $modules;
    }

    public function scanDomains(): array {
        $domainsPath = app_path('Domains');
        if (! File::isDirectory($domainsPath)) {
            return [];
        }
        $domains = [];
        foreach (File::directories($domainsPath) as $domainPath) {
            $name = basename($domainPath);
            $langPath = $domainPath . DIRECTORY_SEPARATOR . 'lang';
            $arPath = $langPath . DIRECTORY_SEPARATOR . 'ar';
            $domains[$name] = [
                'path' => $domainPath,
                'lang_exists' => File::isDirectory($langPath),
                'ar_exists' => File::isDirectory($arPath),
            ];
        }
        return $domains;
    }

    public function scanRootTranslations(): array {
        $langPath = base_path('lang');
        if (! File::isDirectory($langPath)) {
            return [];
        }
        $locales = [];
        foreach (File::directories($langPath) as $localePath) {
            $locales[] = basename($localePath);
        }
        return $locales;
    }
}