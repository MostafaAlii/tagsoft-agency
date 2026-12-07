<?php

declare(strict_types=1);

namespace Authentication\Http\Middleware;

use Authentication\Exceptions\ScreenLockedException;
use Authentication\Services\ScreenLockStore;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Rejects the request with 423 while the session's screen is locked.
 * Must run AFTER jwt.custom:{guard} (which validates the token).
 */
class JwtUnlockedMiddleware
{
    public function __construct(
        private readonly ScreenLockStore $store,
    ) {}

    public function handle(Request $request, Closure $next, string $guard): Response
    {
        if ($this->store->isLocked($this->store->forCurrentToken($guard))) {
            throw new ScreenLockedException();
        }

        return $next($request);
    }
}
