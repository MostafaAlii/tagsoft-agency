<?php

declare(strict_types=1);

namespace Authentication\Services;

use Illuminate\Support\Facades\Cache;
use Tymon\JWTAuth\Facades\JWTAuth;

/**
 * Keeps the "screen locked" flag on the server, per login session.
 *
 * A session is identified by guard + user id + the token's "iat" claim.
 * "iat" never changes on refresh (see persistent flow in JwtRefreshGuardMiddleware),
 * so a refreshed token stays locked, while a fresh login starts unlocked.
 * Requires a cache store shared between requests (not "array").
 */
final class ScreenLockStore
{
    public function forCurrentToken(string $guard): string
    {
        $payload = JWTAuth::parseToken()->getPayload();

        // `sid` survives refreshes, so a refresh can't unlock the screen. Tokens issued before `sid`
        // existed fall back to `iat`.
        $session = $payload->get('sid') ?? $payload->get('iat');
        return sprintf('screen_lock:%s:%s:%s', $guard, $payload->get('sub'), $session);
    }

    public function isLocked(string $key): bool
    {
        return Cache::has($key);
    }

    public function lock(string $key): void
    {
        $refreshMinutes = config('jwt.refresh_ttl');

        // A session can never outlive the refresh window, so the flag can expire with it.
        $refreshMinutes
            ? Cache::put($key, true, now()->addMinutes((int) $refreshMinutes))
            : Cache::forever($key, true);
    }

    public function unlock(string $key): void
    {
        Cache::forget($key);
    }
}