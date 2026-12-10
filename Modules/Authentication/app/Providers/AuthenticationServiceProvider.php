<?php

declare(strict_types=1);

namespace Authentication\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{RateLimiter, Route};
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AuthenticationServiceProvider extends ServiceProvider
{
    protected string $moduleName = 'Authentication';
    public function register(): void
    {
        $this->mergeConfigFrom(module_path($this->moduleName, 'config/lock_screen.php'), 'lock_screen');
        $this->mergeConfigFrom(module_path($this->moduleName, 'config/login_throttle.php'), 'login_throttle');
        $this->app->bind(
            \Authentication\Contracts\PasswordBrokerInterface::class,
            fn() => new \Authentication\Services\PasswordBroker(
                expireMinutes: (int) config('auth.passwords.admins.expire', 60),
                throttleSeconds: (int) config('auth.passwords.admins.throttle', 60),
            )
        );
        $this->app->bind(
            \Authentication\Contracts\PasswordManagerInterface::class,
            \Authentication\Services\PasswordManager::class
        );
        $this->app->bind(
            \Authentication\Contracts\PasswordPolicyInterface::class,
            \Authentication\Services\PasswordPolicy::class
        );
    }

    public function boot(): void
    {
        $this->registerRateLimiters();
        $this->loadTranslationsFrom(module_path($this->moduleName, 'lang'), 'authentication');
        $this->loadMigrationsFrom(module_path($this->moduleName, 'database/migrations'));
        $this->loadViewsFrom(module_path($this->moduleName, 'resources/views'), 'authentication');
        Route::prefix('api')->middleware('api')->group(module_path($this->moduleName, 'routes/api.php'));
    }

    private function registerRateLimiters(): void
    {
        RateLimiter::for('auth-login', function (Request $request): array {
            $decay = max(1, (int) config('login_throttle.decay_minutes'));
            $email = Str::lower((string) $request->input('email'));
            $guard = (string) $request->segment(2);

            return [
                Limit::perMinutes($decay, (int) config('login_throttle.max_attempts'))
                    ->by("login:{$guard}:{$email}|{$request->ip()}"),
                Limit::perMinutes($decay, (int) config('login_throttle.ip_max_attempts'))
                    ->by("login-ip:{$request->ip()}"),
            ];
        });
    }
}