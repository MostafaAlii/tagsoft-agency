<?php

declare(strict_types=1);

namespace Authentication\Http\Concerns;

use Symfony\Component\HttpFoundation\Cookie;

trait IssuesRefreshCookie
{
    /** The one place that decides how the refresh token cookie is built. */
    protected function refreshCookie(string $token): Cookie
    {
        return cookie(
            'refresh_token',
            $token,
            (int) config('jwt.refresh_ttl'),
            '/',
            null,
            app()->environment('production'),
            true,
            false,
            'lax',
        );
    }
}