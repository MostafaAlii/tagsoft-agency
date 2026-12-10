<?php

declare(strict_types=1);

namespace Authentication\Actions;

use Authentication\Strategies\Contracts\AuthGuardStrategyInterface;
use Core\Actions\BaseAction;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Str;

final class RefreshTokenAction extends BaseAction
{
    public function execute(mixed ...$args): mixed
    {
        [$strategy, $user, $sid] = array_pad($args, 3, null);
        return $this->handle($strategy, $user, $sid);
    }

    public function handle(AuthGuardStrategyInterface $strategy, Authenticatable $user, ?string $sid = null): array
    {
        // Same session id on both tokens; a legacy refresh token without one starts a new session.
        $sid ??= (string) Str::uuid();
        return [
            'access_token' => $strategy->accessTokenFor($user, $sid),
            'refresh_token' => $strategy->refreshTokenFor($user, $sid),
            'token_type'   => 'bearer',
            'expires_in'   => $strategy->expiresIn(),
        ];
    }
}