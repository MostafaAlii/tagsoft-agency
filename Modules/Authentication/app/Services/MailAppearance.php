<?php
declare(strict_types=1);
namespace Authentication\Services;
use Core\Contracts\CompanySettingsProviderInterface;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\Log;
use Throwable;
/**
 * Resolves how outgoing mail should look for a user:
 * company name, locale and theme.
 *
 * Order: company setting -> built-in default (ar, light).
 * Any failure reading company settings falls back silently.
 */
final class MailAppearance
{
    public const SETTING_COMPANY_NAME = 'company_name';
    public const SETTING_LOCALE       = 'default_locale';
    public const SETTING_THEME        = 'theme';

    /**
     * @return array{company:string,locale:string,theme:string}
     */
    public function for(?Authenticatable $user): array
    {
        return [
            'company' => $this->read(self::SETTING_COMPANY_NAME, $user)
                ?? (string) config('app.name'),
            'locale'  => $this->locale($user),
            'theme'   => $this->theme($user),
        ];
    }

    private function locale(?Authenticatable $user): string
    {
        $value = $this->read(self::SETTING_LOCALE, $user);

        return in_array($value, ['ar', 'en'], true) ? $value : 'ar';
    }

    private function theme(?Authenticatable $user): string
    {
        $value = $this->read(self::SETTING_THEME, $user);

        return in_array($value, ['light', 'dark'], true) ? $value : 'light';
    }

    private function read(string $key, ?Authenticatable $user): ?string
    {
        if (! app()->bound(CompanySettingsProviderInterface::class)) {
            return null;
        }

        try {
            $value = app(CompanySettingsProviderInterface::class)->get($key, null, $user);
        } catch (Throwable $e) {
            Log::warning('Mail appearance: company settings unavailable, using default.', [
                'key'   => $key,
                'error' => $e->getMessage(),
            ]);

            return null;
        }

        return is_string($value) && $value !== '' ? $value : null;
    }
}