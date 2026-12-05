<?php

declare(strict_types=1);

namespace Core\Exceptions;

use Core\Contracts\HasHttpStatusException;
use RuntimeException;
use Throwable;

/**
 * Failure while talking to a third-party API.
 *
 * - $retryable      : a later retry may succeed (timeout, 5xx, circuit open).
 * - $quotaExceeded  : the provider refused because the quota / rate limit is used up.
 *
 * Implements HasHttpStatusException so it is rendered correctly if it ever
 * bubbles up inside an HTTP request.
 */
class ExternalApiException extends RuntimeException implements HasHttpStatusException {
    public function __construct(
        string $message,
        public readonly string $service,
        public readonly bool $retryable = true,
        public readonly bool $quotaExceeded = false,
        private readonly int $httpStatus = 503,
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, 0, $previous);
    }

    public function statusCode(): int {
        return $this->httpStatus;
    }

    /** Network error, timeout or 5xx: the API looks down. */
    public static function unavailable(string $service, string $reason, ?Throwable $previous = null): self {
        return new self("[{$service}] Service unavailable: {$reason}", $service, previous: $previous);
    }

    /** Too many recent failures: we stop calling the API for a while. */
    public static function circuitOpen(string $service): self {
        return new self("[{$service}] Skipped: too many recent failures, the service is paused.", $service);
    }

    public static function quotaExhausted(string $service): self {
        return new self(
            "[{$service}] Quota or rate limit exhausted.",
            $service,
            retryable: false,
            quotaExceeded: true,
            httpStatus: 429,
        );
    }

    public static function invalidResponse(string $service, string $reason): self {
        return new self("[{$service}] Invalid response: {$reason}", $service, retryable: false, httpStatus: 502);
    }
}