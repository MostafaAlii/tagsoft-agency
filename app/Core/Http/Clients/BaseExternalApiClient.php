<?php
declare(strict_types=1);
namespace Core\Http\Clients;
use Core\Exceptions\ExternalApiException;
use Illuminate\Http\Client\{ConnectionException, PendingRequest, RequestException, Response};
use Illuminate\Support\Facades\{Cache, Http, Log};
use Throwable;

/**
 * Base class for any third-party HTTP API (translation, payment, SMS, ...).
 *
 * Gives every client the same behaviour when the API misbehaves:
 *  - timeout + automatic retry on network errors / 5xx (never on 4xx)
 *  - circuit breaker: after N consecutive failures the API is not called for a
 *    cooldown period (fails fast instead of hanging on a dead service)
 *  - quota / HTTP 429: the API is paused for a longer cooldown
 *  - every failure surfaces as an ExternalApiException (retryable or not)
 *
 * A concrete client only implements serviceName(), baseUrl() and its own
 * methods built on get() / post(). Optional hooks: configure(), assertValid().
 *
 * Supported $config keys (all optional):
 *   timeout (s)=15, attempts=3, retry_delay_ms=300,
 *   circuit_threshold=5, circuit_window (s)=60, circuit_cooldown (s)=300,
 *   quota_cooldown (s)=3600
 */
abstract class BaseExternalApiClient
{
    /**
     * @param  array<string, mixed>  $config
     */
    public function __construct(protected readonly array $config = []) {}

    /** Unique, stable name (used in logs, exceptions and cache keys). */
    abstract protected function serviceName(): string;

    abstract protected function baseUrl(): string;

    /** Hook: add headers / authentication. */
    protected function configure(PendingRequest $request): PendingRequest
    {
        return $request;
    }

    /**
     * Hook: detect API-level errors hidden inside a 2xx response.
     * Throw an ExternalApiException (e.g. via quotaExceeded() or ::invalidResponse()).
     */
    protected function assertValid(Response $response): void {}

    /**
     * @param  array<string, mixed>  $query
     *
     * @throws ExternalApiException
     */
    protected function get(string $path, array $query = []): Response
    {
        return $this->send('GET', $path, $query);
    }

    /**
     * @param  array<string, mixed>  $payload
     *
     * @throws ExternalApiException
     */
    protected function post(string $path, array $payload = []): Response
    {
        return $this->send('POST', $path, $payload);
    }

    /**
     * The provider told us the quota is used up: pause the service and fail.
     *
     * @throws ExternalApiException
     */
    protected function quotaExceeded(): never {
        Cache::put(
            $this->cacheKey('open'),
            'quota',
            (int) ($this->config['quota_cooldown'] ?? 3600),
        );
        throw ExternalApiException::quotaExhausted($this->serviceName());
    }

    /**
     * @param  array<string, mixed>  $data
     *
     * @throws ExternalApiException
     */
    private function send(string $method, string $path, array $data): Response {
        $this->guardCircuit();
        try {
            $request = $this->configure($this->pendingRequest());
            $response = $method === 'GET'
                ? $request->get($path, $data)
                : $request->post($path, $data);
        } catch (ConnectionException $exception) {
            $this->recordFailure();
            throw ExternalApiException::unavailable($this->serviceName(), $exception->getMessage(), $exception);
        }

        $status = $response->status();
        if ($status === 429) {
            $this->quotaExceeded();
        }

        if ($response->serverError()) {
            $this->recordFailure();
            throw ExternalApiException::unavailable($this->serviceName(), "HTTP {$status}");
        }

        // 4xx = our request is wrong: retrying or tripping the breaker will not help.
        if ($response->clientError()) {
            throw ExternalApiException::invalidResponse($this->serviceName(), "HTTP {$status}");
        }
        $this->assertValid($response);
        $this->recordSuccess();
        return $response;
    }

    private function pendingRequest(): PendingRequest {
        return Http::baseUrl($this->baseUrl())
            ->timeout((int) ($this->config['timeout'] ?? 15))
            ->acceptJson()
            ->retry(
                (int) ($this->config['attempts'] ?? 3),
                (int) ($this->config['retry_delay_ms'] ?? 300),
                static fn (Throwable $exception): bool => $exception instanceof ConnectionException
                    || ($exception instanceof RequestException && $exception->response->serverError()),
                throw: false,
            );
    }

    private function guardCircuit(): void {
        $state = Cache::get($this->cacheKey('open'));
        if ($state === 'quota') {
            throw ExternalApiException::quotaExhausted($this->serviceName());
        }
        if ($state !== null) {
            throw ExternalApiException::circuitOpen($this->serviceName());
        }
    }

    private function recordFailure(): void {
        $key = $this->cacheKey('failures');
        Cache::add($key, 0, (int) ($this->config['circuit_window'] ?? 60));
        $failures = (int) Cache::increment($key);
        if ($failures >= (int) ($this->config['circuit_threshold'] ?? 5)) {
            Cache::put($this->cacheKey('open'), 'down', (int) ($this->config['circuit_cooldown'] ?? 300));
            Cache::forget($key);
            Log::warning("External API [{$this->serviceName()}] paused after {$failures} consecutive failures.");
        }
    }

    private function recordSuccess(): void {
        Cache::forget($this->cacheKey('failures'));
    }

    private function cacheKey(string $suffix): string {
        return "external_api:{$this->serviceName()}:{$suffix}";
    }
}