<?php

declare(strict_types=1);

namespace Language\Exceptions;

use RuntimeException;
use Throwable;

final class TranslationProviderException extends RuntimeException
{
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
        return new self("[{$provider}] A single sentence exceeds the {$maxBytes}-byte limit and cannot be split.");
    }

    public static function providerNotConfigured(string $provider): self
    {
        return new self("Translation provider [{$provider}] is not configured.");
    }
}
