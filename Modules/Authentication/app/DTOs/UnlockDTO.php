<?php

declare(strict_types=1);

namespace Authentication\DTOs;

use Core\DTOs\BaseDTO;

final readonly class UnlockDTO extends BaseDTO
{
    public function __construct(
        public string $password,
    ) {}

    public static function fromArray(array $data): static
    {
        return new static(
            password: $data['password'],
        );
    }
}
