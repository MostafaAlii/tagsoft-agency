<?php

declare(strict_types=1);

namespace Language\Exceptions;
use Core\Exceptions\ExternalApiException;
/**
 * Translation-specific failures. Network / quota / bad-response failures come
 * from Core\Exceptions\ExternalApiException (this class extends it).
 */
final class TranslationProviderException extends ExternalApiException {
    public function __construct(
        string $message,
        public readonly bool $quotaExceeded = false,
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, 0, $previous);
    }

    public static function requestFailed(string $provider, string $reason, ?Throwable $previous = null): self
    {
        return new self("[{$provider}] Request failed: {$reason}", false, $previous);
    }

    public static function invalidResponse(string $provider, string $reason): self
    {
        return new self("[{$provider}] Invalid response: {$reason}");
    }

    public static function quotaExceeded(string $provider): self
    {
        return new self("[{$provider}] Daily free quota is exhausted.", true);
    }

    public static function segmentTooLong(string $provider, int $maxBytes): self
    {
        return new self(
            "[{$provider}] A single sentence exceeds the {$maxBytes}-byte limit and cannot be split.",
            $provider,
            retryable: false,
            httpStatus: 422,
        );
    }

    public static function providerNotConfigured(string $provider): self
    {
        return new self(
            "Translation provider [{$provider}] is not configured.",
            $provider,
            retryable: false,
            httpStatus: 500,
        );
    }
}