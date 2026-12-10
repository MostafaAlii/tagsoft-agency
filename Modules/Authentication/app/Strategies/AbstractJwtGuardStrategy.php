<?php

declare(strict_types=1);

namespace Authentication\Strategies;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Authentication\Strategies\Contracts\AuthGuardStrategyInterface;
use Tymon\JWTAuth\Facades\JWTAuth;

abstract class AbstractJwtGuardStrategy implements AuthGuardStrategyInterface
{
    public function attempt(array $credentials, ?string $sid = null): string|false
    {
        return Auth::guard($this->guardName())
            ->claims(['guard' => $this->guardName(), 'sid' => $sid ?? (string) Str::uuid()])
            ->attempt($credentials);
    }

    public function user(): ?Authenticatable
    {
        return Auth::guard($this->guardName())->user();
    }

    public function logout(): void
    {
        Auth::guard($this->guardName())->logout();
    }


    public function expiresIn(): int
    {
        return (int) config('jwt.ttl') * 60;
    }

    public function refreshTokenFor(Authenticatable $user, ?string $sid = null): string
    {
        JWTAuth::factory()->emptyClaims();
        JWTAuth::factory()->setTTL((int) config('jwt.refresh_ttl'));
        return JWTAuth::customClaims([
            'guard' => $this->guardName(),
            'sid'   => $sid ?? (string) Str::uuid(),
            'typ'   => 'refresh',
        ])->fromUser($user);
    }

    public function accessTokenFor(Authenticatable $user, ?string $sid = null): string
    {
        JWTAuth::factory()->emptyClaims();
        JWTAuth::factory()->setTTL((int) config('jwt.ttl'));
        return JWTAuth::customClaims([
            'guard' => $this->guardName(),
            'sid'   => $sid ?? (string) Str::uuid(),
        ])->fromUser($user);
    }
}