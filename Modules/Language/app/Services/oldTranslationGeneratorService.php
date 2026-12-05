<?php
declare(strict_types=1);
namespace Language\Services;
use Illuminate\Support\Facades\File;
use RuntimeException;
final class oldTranslationGeneratorService {
    public function __construct(
        private readonly TranslationScanner $scanner,
    ) {}

    public function generate(string $locale): void {
        $sourceLocale = config('app.locale');
        if ($sourceLocale === $locale) {
            throw new RuntimeException(
                "Cannot generate translation for the application locale [{$locale}]."
            );
        }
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
    }

    private function generateModule(
        string $modulePath,
        string $sourceLocale,
        string $targetLocale,
    ): void {
        $sourcePath = $modulePath
            . DIRECTORY_SEPARATOR . 'lang'
            . DIRECTORY_SEPARATOR . $sourceLocale;

        $targetPath = $modulePath
            . DIRECTORY_SEPARATOR . 'lang'
            . DIRECTORY_SEPARATOR . $targetLocale;

        if (! File::isDirectory($sourcePath)) {
            return;
        }

        $this->copyDirectory(
            sourcePath: $sourcePath,
            targetPath: $targetPath,
        );
    }

    private function copyDirectory(
        string $sourcePath,
        string $targetPath,
    ): void {
        if (! File::isDirectory($targetPath)) {
            File::makeDirectory(
                $targetPath,
                0755,
                true
            );
        }

        foreach (File::directories($sourcePath) as $directory) {
            $directoryName = basename($directory);

            $newDirectory = $targetPath
                . DIRECTORY_SEPARATOR . $directoryName;

            $this->copyDirectory(
                sourcePath: $directory,
                targetPath: $newDirectory,
            );
        }
        foreach (File::files($sourcePath) as $file) {
            $targetFile = $targetPath
                . DIRECTORY_SEPARATOR . $file->getFilename();

            if (File::exists($targetFile)) {
                continue;
            }
            File::copy(
                $file->getPathname(),
                $targetFile
            );
        }
    }

    private function generateRoot(
        string $sourceLocale,
        string $targetLocale,
    ): void {
        $sourcePath = base_path(
            'lang' . DIRECTORY_SEPARATOR . $sourceLocale
        );
        $targetPath = base_path(
            'lang' . DIRECTORY_SEPARATOR . $targetLocale
        );
        if (! File::isDirectory($sourcePath)) {
            return;
        }
        if (File::isDirectory($targetPath)) {
            return;
        }
        $this->copyDirectory(
            sourcePath: $sourcePath,
            targetPath: $targetPath,
        );
    }

    private function generateDomain(
        string $domainPath,
        string $sourceLocale,
        string $targetLocale,
    ): void {
        $sourcePath = $domainPath
            . DIRECTORY_SEPARATOR . 'lang'
            . DIRECTORY_SEPARATOR . $sourceLocale;

        $targetPath = $domainPath
            . DIRECTORY_SEPARATOR . 'lang'
            . DIRECTORY_SEPARATOR . $targetLocale;

        if (! File::isDirectory($sourcePath)) {
            return;
        }

        $this->copyDirectory(
            sourcePath: $sourcePath,
            targetPath: $targetPath,
        );
    }
}
