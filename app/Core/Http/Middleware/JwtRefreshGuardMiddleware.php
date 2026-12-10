<?php

declare(strict_types=1);

namespace Core\Http\Middleware;

use Closure;
use Core\Enums\UserStatusEnum;
use Illuminate\Http\{JsonResponse, Request};
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;
use Tymon\JWTAuth\Exceptions\{JWTException, TokenBlacklistedException, TokenExpiredException, TokenInvalidException};
use Tymon\JWTAuth\Facades\JWTAuth;

class JwtRefreshGuardMiddleware
{
    public function handle(Request $request, Closure $next, string $guard): Response
    {
        $manager = JWTAuth::manager();
        try {
            $raw = $request->cookie('refresh_token');
            if (! $raw) {
                return $this->unauthorized('Unauthorized - Refresh token not provided');
            }
            $token = JWTAuth::setToken($raw)->getToken();
            $payload = $manager->setRefreshFlow()->decode($token);
            JWTAuth::factory()->emptyClaims();
            if ($payload->get('typ') !== 'refresh') {
                return $this->unauthorized('Unauthorized - Not a refresh token');
            }
            if ($payload->get('guard') !== $guard) {
                return $this->unauthorized('Unauthorized - Token issued for a different guard');
            }
            $user = Auth::guard($guard)->getProvider()->retrieveById($payload->get('sub'));
            if (!$user) {
                return $this->unauthorized('Unauthorized - User not found');
            }
            if (($user->status ?? null) instanceof UserStatusEnum && !$user->status->isActive()) {
                return response()->json([
                    'status'  => false,
                    'message' => 'Forbidden - Account is not active',
                ], 403);
            }
            if (
                $user->password_changed_at !== null
                && (int) $payload->get('iat') < Carbon::parse($user->password_changed_at)->getTimestamp()
            ) {
                return $this->unauthorized('Unauthorized - Token issued before the password was changed');
            }
            $manager->invalidate($token);
            auth()->shouldUse($guard);
        } catch (TokenBlacklistedException) {
            return $this->unauthorized('Unauthorized - Token has been revoked');
        } catch (TokenExpiredException) {
            return $this->unauthorized('Unauthorized - Token can no longer be refreshed');
        } catch (TokenInvalidException) {
            return $this->unauthorized('Unauthorized - Token invalid');
        } catch (JWTException) {
            return $this->unauthorized('Unauthorized - Token not provided');
        } finally {
            $manager->setRefreshFlow(false);
        }
        $request->attributes->set('refresh_user', $user);
        $request->attributes->set('refresh_sid', $payload->get('sid'));
        return $next($request);
    }

    private function unauthorized(string $message): JsonResponse
    {
        return response()->json([
            'status'  => false,
            'message' => $message,
        ], 401);
    }
}