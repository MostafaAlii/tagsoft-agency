<?php
declare(strict_types=1);
namespace Language\Jobs;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Language\Exceptions\TranslationProviderException;
use Language\Services\TranslationGeneratorService;
final class oldGenerateTranslationsJob implements ShouldQueue {
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 2;
    public int $timeout = 300; // 5 minutes

    public function __construct(public readonly string $locale,) {}

    public function handle(TranslationGeneratorService $generator): void {
        Log::info('GenerateTranslationsJob: started', [
            'locale' => $this->locale,
        ]);

        try {
            $generator->generate($this->locale);

            Log::info('GenerateTranslationsJob: completed', [
                'locale' => $this->locale,
            ]);
        } catch (TranslationProviderException $e) {
            Log::error('GenerateTranslationsJob: provider error', [
                'locale' => $this->locale,
                'message' => $e->getMessage(),
                'quota_exceeded' => $e->quotaExceeded,
            ]);
            // Don't retry if quota is finished
            if ($e->quotaExceeded) {
                $this->fail($e);
                return;
            }
            throw $e;
        }
    }

    public function failed(?\Throwable $exception): void {
        Log::error('GenerateTranslationsJob: failed permanently', [
            'locale' => $this->locale,
            'message' => $exception?->getMessage(),
        ]);
    }
}
