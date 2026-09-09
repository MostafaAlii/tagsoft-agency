<?php
declare(strict_types=1);
namespace Language\Contracts;
use Language\DTOs\LanguageDTO;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
interface LanguageManagerInterface {
    /**
     * Get all supported languages.
     *
     * @return LanguageDTO[]
     */
    public function all(): array;
    public function paginate(
        int $perPage = 15,
        ?string $search = null,
    ): LengthAwarePaginator;
    /**
     * Get all active languages.
     *
     * @return LanguageDTO[]
     */
    public function active(): array;

    /**
     * Get a language by its locale code.
     */
    public function find(string $locale): ?LanguageDTO;

    /**
     * Get the default application locale.
     */
    public function default(): ?LanguageDTO;
    /**
     * Get the current application locale.
     */
    public function current(): ?LanguageDTO;

    /**
     * Determine whether a locale is supported.
     */
    public function isSupported(string $locale): bool;

    /**
     * Determine whether a locale is active.
     */
    public function isActive(string $locale): bool;

    /**
     * Change the current application locale.
     */
    public function change(string $locale): LanguageDTO;

    /**
     * Activate a language by its locale code.
     */
    public function activate(string $locale): LanguageDTO;
}