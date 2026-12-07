<?php

declare(strict_types=1);

namespace Authentication\Actions;

use Authentication\DTOs\UnlockDTO;
use Authentication\Exceptions\{InvalidUnlockPasswordException, TooManyUnlockAttemptsException};
use Authentication\Services\{LockScreenSettings, ScreenLockStore};
use Authentication\Strategies\GuardStrategyResolver;
use Core\Actions\BaseAction;
use Illuminate\Support\Facades\{Hash, RateLimiter};

final class UnlockScreenAction extends BaseAction
{
    public function __construct(
        private readonly GuardStrategyResolver $strategies,
        private readonly ScreenLockStore $store,
        private readonly LockScreenSettings $settings,
    ) {}

    public function execute(mixed ...$args): mixed
    {
        [$dto, $guard] = $args;

        return $this->handle($dto, $guard);
    }

    public function handle(UnlockDTO $dto, string $guard): array
    {
        $user = $this->strategies->resolve($guard)->user();

        // Limited per user (not per token) so a stolen token cannot brute-force the password.
        $limiterKey = sprintf('screen_unlock:%s:%s', $guard, $user->getAuthIdentifier());

        if (RateLimiter::tooManyAttempts($limiterKey, (int) config('lock_screen.max_attempts', 5))) {
            throw new TooManyUnlockAttemptsException(RateLimiter::availableIn($limiterKey));
        }

        if (!Hash::check($dto->password, $user->getAuthPassword())) {
            RateLimiter::hit($limiterKey, (int) config('lock_screen.decay_seconds', 60));

            throw new InvalidUnlockPasswordException();
        }

        RateLimiter::clear($limiterKey);
        $this->store->unlock($this->store->forCurrentToken($guard));

        return [
            'locked' => false,
            'timer'  => $this->settings->timerFor($user),
        ];
    }
}
