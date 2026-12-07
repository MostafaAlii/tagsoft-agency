<?php

declare(strict_types=1);

namespace Authentication\Actions;

use Authentication\Services\{LockScreenSettings, ScreenLockStore};
use Authentication\Strategies\GuardStrategyResolver;
use Core\Actions\BaseAction;

final class LockScreenAction extends BaseAction
{
    public function __construct(
        private readonly GuardStrategyResolver $strategies,
        private readonly ScreenLockStore $store,
        private readonly LockScreenSettings $settings,
    ) {}

    public function execute(mixed ...$args): mixed
    {
        [$guard] = $args;

        return $this->handle($guard);
    }

    public function handle(string $guard): array
    {
        $user = $this->strategies->resolve($guard)->user();

        $this->store->lock($this->store->forCurrentToken($guard));

        return [
            'locked' => true,
            'timer'  => $this->settings->timerFor($user),
        ];
    }
}
