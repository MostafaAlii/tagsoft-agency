<?php

declare(strict_types=1);

namespace Language\Services\Translation;

use Illuminate\Support\Facades\{File, Log};
use RuntimeException;

/**
 * File-level work only: walk the source locale directory, and for each PHP file
 * add the missing keys to the target file (creating it when needed).
 * The translating itself is delegated to TranslationArrayTranslator.
 */
final class LangFileProcessor
{
    public function __construct(
        private readonly LangArraySynchronizer $synchronizer,
        private readonly TranslationArrayTranslator $translator,
        private readonly LangFileWriter $writer,
    ) {}

    /**
     * @param  string  $langPath  A "lang" directory (contains one folder per locale).
     *
     * @throws \Core\Exceptions\ExternalApiException
     */
    public function process(string $langPath, string $from, string $to, bool $pruneOrphans = false): void
    {
        $sourcePath = $langPath . DIRECTORY_SEPARATOR . $from;

        if (! File::isDirectory($sourcePath)) {
            return;
        }

        $this->processDirectory($sourcePath, $langPath . DIRECTORY_SEPARATOR . $to, $from, $to, $pruneOrphans);
    }

    private function processDirectory(
        string $sourcePath,
        string $targetPath,
        string $from,
        string $to,
        bool $pruneOrphans,
    ): void {
        foreach (File::directories($sourcePath) as $directory) {
            $this->processDirectory(
                $directory,
                $targetPath . DIRECTORY_SEPARATOR . basename($directory),
                $from,
                $to,
                $pruneOrphans,
            );
        }

        foreach (File::files($sourcePath) as $file) {
            if ($file->getExtension() === 'php') {
                $this->processFile(
                    $file->getPathname(),
                    $targetPath . DIRECTORY_SEPARATOR . $file->getFilename(),
                    $from,
                    $to,
                    $pruneOrphans,
                );
            }
        }
    }

    private function processFile(
        string $sourceFile,
        string $targetFile,
        string $from,
        string $to,
        bool $pruneOrphans,
    ): void {
        $source = $this->load($sourceFile);
        $targetExists = File::exists($targetFile);
        $target = $targetExists ? $this->load($targetFile) : [];

        $missing = $this->synchronizer->missing($source, $target);
        $orphans = $this->synchronizer->orphans($source, $target);

        if ($orphans !== []) {
            Log::warning('Translation file has keys that no longer exist in the source locale.', [
                'file' => $targetFile,
                'keys' => $orphans,
                'policy' => $pruneOrphans ? 'prune' : 'keep',
            ]);
        }

        $translated = $missing === [] ? [] : $this->translator->translate($missing, $from, $to);
        $shouldPrune = $pruneOrphans && $orphans !== [];

        if ($translated === [] && ! $shouldPrune) {
            return;
        }

        $this->writer->write(
            $targetFile,
            $this->synchronizer->merge($source, $target, $translated, $pruneOrphans),
        );
    }

    /**
     * @return array<array-key, mixed>
     */
    private function load(string $file): array
    {
        $lines = File::getRequire($file);

        if (! is_array($lines)) {
            throw new RuntimeException("Translation file must return an array: {$file}");
        }

        return $lines;
    }
}