<?php
declare(strict_types=1);
namespace Language\Jobs;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Core\Exceptions\ExternalApiException;
use Language\Services\TranslationGeneratorService;
final class GenerateTranslationsJob implements ShouldQueue {
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public int $timeout = 300; // 5 minutes

    public function __construct(public readonly string $locale,) {}

    /**
     * Seconds to wait before each retry (network / API problems).
     *
     * @return list<int>
     */
    public function backoff(): array {
        return [60, 300];
    }

    public function handle(TranslationGeneratorService $generator): void {
        Log::info('GenerateTranslationsJob: started', [
            'locale' => $this->locale,
        ]);

        try {
            $generator->generate($this->locale);

            Log::info('GenerateTranslationsJob: completed', [
                'locale' => $this->locale,
            ]);
        } catch (ExternalApiException $e) {
            Log::error('GenerateTranslationsJob: provider error', [
                'locale' => $this->locale,
                'service' => $e->service,
                'message' => $e->getMessage(),
                'quota_exceeded' => $e->quotaExceeded,
                'retryable' => $e->retryable,
            ]);
            // Retrying cannot fix an exhausted quota or an invalid request.
            if ($e->quotaExceeded || ! $e->retryable) {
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