<?php
declare(strict_types=1);
namespace Language\Exceptions;
use Core\Contracts\HasHttpStatusException;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;
final class LanguageException extends RuntimeException implements HasHttpStatusException {
    public function __construct(
        private readonly string $key,
        private readonly array $params = [],
        private readonly int $status = Response::HTTP_UNPROCESSABLE_ENTITY,
    ) {
        parent::__construct(
            __($this->key, $this->params)
        );
    }

    public function key(): string {
        return $this->key;
    }

    public function params(): array {
        return $this->params;
    }

    public function statusCode(): int {
        return $this->status;
    }
}