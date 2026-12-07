<?php

declare(strict_types=1);

namespace Authentication\Services;

use Core\Contracts\CompanySettingsProviderInterface;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Resolves the idle timer (minutes) for a user:
 * company setting -> config('lock_screen.timer') (.env LOCK_SCREEN_TIMER).
 * Any failure while reading the company setting (no provider bound yet,
 * missing table, bad value) silently falls back to the config default.
 */
final class LockScreenSettings
{
    public function timerFor(?Authenticatable $user): int
    {
        $value = null;

        if (app()->bound(CompanySettingsProviderInterface::class)) {
            try {
                $value = app(CompanySettingsProviderInterface::class)
                    ->get((string) config('lock_screen.setting_key', 'lock_screen_timer'), null, $user);
            } catch (Throwable $e) {
                Log::warning('Lock screen timer: company settings unavailable, using default.', [
                    'error' => $e->getMessage(),
                ]);
            }
        }

        $timer = is_numeric($value) ? (int) $value : (int) config('lock_screen.timer', 3);

        return max(
            (int) config('lock_screen.min_timer', 1),
            min((int) config('lock_screen.max_timer', 120), $timer)
        );
    }
}
