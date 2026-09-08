<?php
declare(strict_types=1);
namespace Language\Contracts;
interface TranslationManagerInterface {
    public function all(?string $locale = null): array;
    public function current(): array;
}