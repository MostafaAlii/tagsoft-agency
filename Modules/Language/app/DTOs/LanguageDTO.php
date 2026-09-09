<?php
declare(strict_types=1);
namespace Language\DTOs;
use Core\DTOs\BaseDTO;
final readonly class LanguageDTO extends BaseDTO {
    public function __construct(
        public string $code,
        public string $name,
        public bool $status,
        public string $script,
        public string $native,
        public ?string $regional,
        public ?int $index = null,
    ) {}

    public static function fromArray(array $data): static {
        return new static(
            code: $data['code'],
            name: $data['name'],
            status: (bool) $data['status'],
            script: $data['script'],
            native: $data['native'],
            regional: $data['regional'] ?: null,
            index: $data['index'] ?? null,
        );
    }
}