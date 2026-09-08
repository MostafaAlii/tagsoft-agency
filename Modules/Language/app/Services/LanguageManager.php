<?php
declare(strict_types=1);
namespace Language\Services;
use Language\Contracts\LanguageManagerInterface;
use Language\DTOs\LanguageDTO;
use Language\Exceptions\LanguageException;
use Illuminate\Pagination\LengthAwarePaginator;
final class LanguageManager implements LanguageManagerInterface {
    public function paginate(
        int $perPage = 15,
        ?string $search = null,
    ): LengthAwarePaginator {
        $languages = $this->all();
        if ($search !== null && $search !== '') {
            $search = mb_strtolower($search);
            $languages = array_values(
                array_filter(
                    $languages,
                    fn(LanguageDTO $language): bool =>
                    str_contains(mb_strtolower($language->code), $search)
                        || str_contains(mb_strtolower($language->name), $search)
                        || str_contains(mb_strtolower($language->native), $search)
                )
            );
        }
        $page = LengthAwarePaginator::resolveCurrentPage();
        $total = count($languages);
        $items = array_slice(
            $languages,
            ($page - 1) * $perPage,
            $perPage
        );
        return new LengthAwarePaginator(
            items: $items,
            total: $total,
            perPage: $perPage,
            currentPage: $page,
            options: [
                'path' => LengthAwarePaginator::resolveCurrentPath(),
                'query' => request()->query(),
            ],
        );
    }
    /**
     * @var array<string, array<string, mixed>>
     */
    private array $locales;
    public function __construct() {
        $this->locales = config('laravellocalization.supportedLocales', []);
    }

    /** @return LanguageDTO[] */
    public function all(): array {
        return array_map(
            fn(string $locale): LanguageDTO => $this->toDTO($locale),
            array_keys($this->locales)
        );
    }

    /** @return LanguageDTO[] */
    public function active(): array {
        return array_values(
            array_filter(
                $this->all(),
                fn(LanguageDTO $language): bool => $language->status
            )
        );
    }

    public function find(string $locale): ?LanguageDTO {
        if (! array_key_exists($locale, $this->locales)) {
            return null;
        }
        return $this->toDTO($locale);
    }

    public function default(): ?LanguageDTO {
        $locale = config('app.locale');
        return $this->find($locale);
    }

    public function current(): ?LanguageDTO {
        return $this->find(
            app()->getLocale()
        );
    }

    public function isSupported(string $locale): bool {
        return array_key_exists($locale, $this->locales);
    }

    public function isActive(string $locale): bool {
        return $this->find($locale)?->status ?? false;
    }

    public function change(string $locale): LanguageDTO {
        $language = $this->find($locale);
        if ($language === null) {
            throw new LanguageException(
                key: 'dashboard/language.unsupported_locale',
                params: [
                    'locale' => $locale,
                ],
            );
        }
        if (! $language->status) {
            throw new LanguageException(
                key: 'dashboard/language.locale_inactive',
                params: [
                    'locale' => $locale,
                ],
            );
        }
        app()->setLocale($locale);
        return $language;
    }

    private function toDTO(string $locale): LanguageDTO {
        return LanguageDTO::fromArray([
            'code' => $locale,
            ...$this->locales[$locale],
        ]);
    }
}