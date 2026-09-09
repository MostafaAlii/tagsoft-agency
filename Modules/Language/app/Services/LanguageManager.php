<?php
declare(strict_types=1);
namespace Language\Services;
use Language\Contracts\LanguageManagerInterface;
use Language\DTOs\LanguageDTO;
use Language\Exceptions\LanguageException;
use Illuminate\Pagination\LengthAwarePaginator;
use Language\Events\LanguageActivated;
use RuntimeException;
final class LanguageManager implements LanguageManagerInterface {
    public function paginate(int $perPage = 15, ?string $search = null,): LengthAwarePaginator {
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
        $items = array_slice($languages,($page - 1) * $perPage,$perPage);
        $offset = ($page - 1) * $perPage;
        $items = array_map(
            static function (LanguageDTO $language, int $key) use ($offset): LanguageDTO {
                return LanguageDTO::fromArray([
                    'code' => $language->code,
                    'name' => $language->name,
                    'status' => $language->status,
                    'script' => $language->script,
                    'native' => $language->native,
                    'regional' => $language->regional,
                    'index' => $offset + $key + 1,
                ]);
            },
            array_slice($languages, $offset, $perPage),
            array_keys(array_slice($languages, $offset, $perPage)),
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

    public function activate(string $locale): LanguageDTO
    {
        try {
            \Log::info('TOGGLE: start', ['locale' => $locale]);
            $language = $this->find($locale);
            \Log::info('TOGGLE: after find', [
                'locale' => $locale,
                'status' => $language?->status,
            ]);
            if ($language === null) {
                throw new LanguageException(
                    key: 'language::dashboard/language.unsupported_locale',
                    params: ['locale' => $locale],
                );
            }
            $newStatus = ! $language->status;
            \Log::info('TOGGLE: before update', [
                'locale' => $locale,
                'old_status' => $language->status,
                'new_status' => $newStatus,
            ]);
            $this->updateLocaleStatus($locale, $newStatus);
            \Log::info('TOGGLE: after update');
            LanguageActivated::dispatch(
                locale: $locale,
                status: $newStatus,
            );
            return $this->find($locale);
        } catch (LanguageException $exception) {
            throw $exception;
        } catch (\Throwable $exception) {
            \Log::error('TOGGLE: failed', [
                'locale' => $locale,
                'message' => $exception->getMessage(),
                'exception' => $exception::class,
            ]);

            throw new RuntimeException(
                "Unable to toggle language [{$locale}].",
                previous: $exception,
            );
        }
    }

    private function updateLocaleStatus(string $locale, bool $status): void
    {
        try {
            \Log::info('CONFIG: start');

            $path = config_path('laravellocalization.php');

            \Log::info('CONFIG: path', ['path' => $path]);

            $content = file_get_contents($path);

            \Log::info('CONFIG: after read');

            if ($content === false) {
                throw new RuntimeException(
                    'Unable to read laravellocalization configuration file.'
                );
            }

            $pattern = sprintf(
                "/(['\"]%s['\"]\s*=>\s*\[.*?['\"]status['\"]\s*=>\s*)([01])/s",
                preg_quote($locale, '/')
            );

            $replacement = '${1}' . ($status ? '1' : '0');

            $updated = preg_replace(
                $pattern,
                $replacement,
                $content,
                1,
                $count
            );

            if ($updated === null || $count !== 1) {
                throw new RuntimeException(
                    "Unable to update status for locale [{$locale}]."
                );
            }

            if (file_put_contents($path, $updated, LOCK_EX) === false) {
                throw new RuntimeException(
                    'Unable to write laravellocalization configuration file.'
                );
            }

            config()->set(
                "laravellocalization.supportedLocales.{$locale}.status",
                $status ? 1 : 0
            );

            $this->locales[$locale]['status'] = $status ? 1 : 0;
        } catch (\Throwable $exception) {
            \Log::error('CONFIG: update failed', [
                'locale' => $locale,
                'status' => $status,
                'message' => $exception->getMessage(),
                'exception' => $exception::class,
            ]);

            throw new RuntimeException(
                "Unable to update language status [{$locale}].",
                previous: $exception,
            );
        }
    }
}