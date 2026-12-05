<?php

declare(strict_types=1);
namespace Language\Services;
use Illuminate\Support\Facades\{File,Log};
use Language\Exceptions\TranslationProviderException;
use RuntimeException;
final class oldTranslationGeneratorService
{
    public function __construct(
        private readonly TranslationScanner $scanner,
        private readonly TranslationProviderManager $providerManager,
    ) {}

    public function generate(string $locale): void
    {
        $sourceLocale = (string) config('app.locale'); // ar

        if ($sourceLocale === $locale) {
            throw new RuntimeException(
                "Cannot generate translation for the application locale [{$locale}]."
            );
        }

        Log::info('TranslationGenerator: started', [
            'source' => $sourceLocale,
            'target' => $locale,
        ]);

        $modules = $this->scanner->scanModules();
        foreach ($modules as $module) {
            $this->generateModule(
                modulePath: $module['path'],
                sourceLocale: $sourceLocale,
                targetLocale: $locale,
            );
        }

        $this->generateRoot(
            sourceLocale: $sourceLocale,
            targetLocale: $locale,
        );

        $domains = $this->scanner->scanDomains();
        foreach ($domains as $domain) {
            $this->generateDomain(
                domainPath: $domain['path'],
                sourceLocale: $sourceLocale,
                targetLocale: $locale,
            );
        }

        Log::info('TranslationGenerator: finished', [
            'target' => $locale,
        ]);
    }

    private function generateModule(string $modulePath, string $sourceLocale, string $targetLocale): void
    {
        $sourcePath = $modulePath . DIRECTORY_SEPARATOR . 'lang' . DIRECTORY_SEPARATOR . $sourceLocale;
        $targetPath = $modulePath . DIRECTORY_SEPARATOR . 'lang' . DIRECTORY_SEPARATOR . $targetLocale;

        if (! File::isDirectory($sourcePath)) {
            return;
        }

        $this->processDirectory($sourcePath, $targetPath, $sourceLocale, $targetLocale);
    }

    private function generateRoot(string $sourceLocale, string $targetLocale): void
    {
        $sourcePath = base_path('lang' . DIRECTORY_SEPARATOR . $sourceLocale);
        $targetPath = base_path('lang' . DIRECTORY_SEPARATOR . $targetLocale);

        if (! File::isDirectory($sourcePath)) {
            return;
        }

        $this->processDirectory($sourcePath, $targetPath, $sourceLocale, $targetLocale);
    }

    private function generateDomain(string $domainPath, string $sourceLocale, string $targetLocale): void
    {
        $sourcePath = $domainPath . DIRECTORY_SEPARATOR . 'lang' . DIRECTORY_SEPARATOR . $sourceLocale;
        $targetPath = $domainPath . DIRECTORY_SEPARATOR . 'lang' . DIRECTORY_SEPARATOR . $targetLocale;

        if (! File::isDirectory($sourcePath)) {
            return;
        }

        $this->processDirectory($sourcePath, $targetPath, $sourceLocale, $targetLocale);
    }

    private function processDirectory(
        string $sourcePath,
        string $targetPath,
        string $sourceLocale,
        string $targetLocale,
    ): void {
        if (! File::isDirectory($targetPath)) {
            File::makeDirectory($targetPath, 0755, true);
        }

        // Recreate subdirectories
        foreach (File::directories($sourcePath) as $directory) {
            $directoryName = basename($directory);
            $newDirectory = $targetPath . DIRECTORY_SEPARATOR . $directoryName;

            $this->processDirectory(
                sourcePath: $directory,
                targetPath: $newDirectory,
                sourceLocale: $sourceLocale,
                targetLocale: $targetLocale,
            );
        }

        // Process files
        foreach (File::files($sourcePath) as $file) {
            if ($file->getExtension() !== 'php') {
                continue;
            }

            $targetFile = $targetPath . DIRECTORY_SEPARATOR . $file->getFilename();

            // Skip if already exists (optional – remove this if you want to overwrite)
            if (File::exists($targetFile)) {
                continue;
            }

            $this->translateFile(
                sourceFile: $file->getPathname(),
                targetFile: $targetFile,
                sourceLocale: $sourceLocale,
                targetLocale: $targetLocale,
            );
        }
    }

    private function translateFile(
        string $sourceFile,
        string $targetFile,
        string $sourceLocale,
        string $targetLocale,
    ): void {
        $translations = require $sourceFile;

        if (! is_array($translations)) {
            Log::warning('TranslationGenerator: file does not return array', [
                'file' => $sourceFile,
            ]);
            return;
        }

        try {
            $translated = $this->translateRecursive($translations, $sourceLocale, $targetLocale);
            $this->writeTranslationFile($targetFile, $translated);
        } catch (TranslationProviderException $e) {
            Log::error('TranslationGenerator: provider failed', [
                'file' => $sourceFile,
                'message' => $e->getMessage(),
                'quota_exceeded' => $e->quotaExceeded,
            ]);

            // If quota is exceeded we stop the whole process
            if ($e->quotaExceeded) {
                throw $e;
            }

            // For other errors we fall back to copying the original values
            $this->writeTranslationFile($targetFile, $translations);
        }
    }

    /**
     * Recursively translate all string values while preserving keys and structure.
     */
    private function translateRecursive(array $data, string $from, string $to): array
    {
        // Collect only leaf string values
        $flat = [];
        $this->flattenStrings($data, $flat);

        if ($flat === []) {
            return $data;
        }

        $translatedFlat = $this->providerManager->translate($flat, $from, $to);

        return $this->rebuildWithTranslations($data, $translatedFlat);
    }

    /**
     * @param  array<string, string>  $flat  key path => original value
     */
    private function flattenStrings(array $data, array &$flat, string $prefix = ''): void
    {
        foreach ($data as $key => $value) {
            $path = $prefix === '' ? (string) $key : $prefix . '.' . $key;

            if (is_array($value)) {
                $this->flattenStrings($value, $flat, $path);
                continue;
            }

            if (is_string($value) && trim($value) !== '') {
                $flat[$path] = $value;
            }
        }
    }

    /**
     * @param  array<string, string>  $translatedFlat
     */
    private function rebuildWithTranslations(array $data, array $translatedFlat, string $prefix = ''): array
    {
        $result = [];

        foreach ($data as $key => $value) {
            $path = $prefix === '' ? (string) $key : $prefix . '.' . $key;

            if (is_array($value)) {
                $result[$key] = $this->rebuildWithTranslations($value, $translatedFlat, $path);
                continue;
            }

            if (is_string($value) && array_key_exists($path, $translatedFlat)) {
                $result[$key] = $translatedFlat[$path];
            } else {
                $result[$key] = $value;
            }
        }

        return $result;
    }

    private function writeTranslationFile(string $path, array $translations): void
    {
        $content = "<?php\n\ndeclare(strict_types=1);\n\nreturn "
            . $this->exportArray($translations)
            . ";\n";

        File::put($path, $content);
    }

    /**
     * Clean PHP array export (readable, short array syntax).
     */
    private function exportArray(array $data, int $level = 0): string
    {
        $indent = str_repeat('    ', $level);
        $innerIndent = str_repeat('    ', $level + 1);

        if ($data === []) {
            return '[]';
        }

        $lines = ["["];

        foreach ($data as $key => $value) {
            $exportedKey = is_int($key) ? $key : "'" . addslashes((string) $key) . "'";

            if (is_array($value)) {
                $exportedValue = $this->exportArray($value, $level + 1);
            } elseif (is_string($value)) {
                $exportedValue = "'" . str_replace(["\\", "'"], ["\\\\", "\\'"], $value) . "'";
            } elseif (is_bool($value)) {
                $exportedValue = $value ? 'true' : 'false';
            } elseif (is_null($value)) {
                $exportedValue = 'null';
            } else {
                $exportedValue = (string) $value;
            }

            $lines[] = "{$innerIndent}{$exportedKey} => {$exportedValue},";
        }

        $lines[] = "{$indent}]";

        return implode("\n", $lines);
    }
}