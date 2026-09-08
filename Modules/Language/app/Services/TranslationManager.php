<?php
declare(strict_types=1);
namespace Language\Services;
use Language\Contracts\TranslationManagerInterface;
use RuntimeException;
final class TranslationManager implements TranslationManagerInterface {
    public function all(?string $locale = null): array {
        $locale ??= app()->getLocale();
        return [
            'locale' => $locale,
            'translations' => [
                'root' => $this->loadRootTranslations($locale),
                ...$this->loadModuleTranslations($locale),
                ...$this->loadDomainTranslations($locale),
            ],
        ];
    }

    public function current(): array {
        return $this->all();
    }

    private function loadRootTranslations(string $locale): array {
        $path = lang_path($locale);
        if (! is_dir($path)) {
            return [];
        }
        return $this->loadDirectory($path);
    }

    private function loadModuleTranslations(string $locale): array {
        $modulesPath = base_path('Modules');
        if (! is_dir($modulesPath)) {
            return [];
        }
        $translations = [];
        foreach (glob($modulesPath . '/*/lang/' . $locale) ?: [] as $localePath) {
            if (! is_dir($localePath)) {
                continue;
            }
            $moduleName = basename(dirname(dirname($localePath)));
            $translations[$this->normalizeName($moduleName)] =
                $this->loadDirectory($localePath);
        }
        return $translations;
    }

    private function loadDomainTranslations(string $locale): array {
        $domainPath = app_path('Domain');
        if (! is_dir($domainPath)) {
            return [];
        }
        $translations = [];
        foreach ($this->findLanguageDirectories($domainPath) as $langPath) {
            $localePath = $langPath . DIRECTORY_SEPARATOR . $locale;
            if (! is_dir($localePath)) {
                continue;
            }
            $relativePath = trim(
                str_replace(
                    [$domainPath, DIRECTORY_SEPARATOR . 'lang'],
                    '',
                    $langPath
                ),
                DIRECTORY_SEPARATOR
            );
            $domainName = $this->normalizeName(
                str_replace(DIRECTORY_SEPARATOR, '.', $relativePath)
            );
            $translations[$domainName] = $this->loadDirectory($localePath);
        }
        return $translations;
    }

    private function loadDirectory(string $directory): array {
        $translations = [];
        foreach (glob($directory . '/*.php') ?: [] as $file) {
            $fileName = pathinfo($file, PATHINFO_FILENAME);
            $translations[$fileName] = $this->loadFile($file);
        }

        foreach (glob($directory . '/*', GLOB_ONLYDIR) ?: [] as $subDirectory) {
            $directoryName = basename($subDirectory);
            $children = $this->loadDirectory($subDirectory);
            if ($children !== []) {
                $translations[$directoryName] = $children;
            }
        }
        return $translations;
    }

    private function loadFile(string $file): array {
        $translations = require $file;
        if (! is_array($translations)) {
            throw new RuntimeException(
                "Translation file must return an array: {$file}"
            );
        }
        return $translations;
    }

    /**
     * @return array<int, string>
     */
    private function findLanguageDirectories(string $directory): array {
        $directories = [];
        foreach (glob($directory . '/*', GLOB_ONLYDIR) ?: [] as $child) {
            if (basename($child) === 'lang') {
                $directories[] = $child;
                continue;
            }
            $directories = [
                ...$directories,
                ...$this->findLanguageDirectories($child),
            ];
        }
        return $directories;
    }

    private function normalizeName(string $name): string {
        return strtolower(
            str_replace(
                ['\\', '/', ' '],
                ['.', '.', '_'],
                $name
            )
        );
    }
}