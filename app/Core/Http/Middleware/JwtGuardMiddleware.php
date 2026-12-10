<?php

declare(strict_types=1);

namespace Core\Http\Middleware;

use Closure;
use Core\Enums\UserStatusEnum;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\Response;
use Tymon\JWTAuth\Facades\JWTAuth;
use Tymon\JWTAuth\Exceptions\TokenInvalidException;
use Tymon\JWTAuth\Exceptions\TokenExpiredException;

class JwtGuardMiddleware
{
    public function handle(Request $request, Closure $next, string $guard): Response
    {
        try {
            $token = JWTAuth::parseToken()->getToken();

            if (!$token) {
                return response()->json([
                    'status'  => false,
                    'message' => __('dashboard\exception.unauthorized_no_token'),
                ], 401);
            }

            $payload    = JWTAuth::getPayload($token);
            $tokenGuard = $payload->get('guard');
            if ($payload->get('typ') === 'refresh') {
                return response()->json([
                    'status'  => false,
                    'message' => __('dashboard\exception.unauthorized_token_invalid'),
                ], 401);
            }
            if ($tokenGuard !== $guard) {
                return response()->json([
                    'status'  => false,
                    'message' => __('dashboard\exception.unauthorized_wrong_guard', [
                        'tokenGuard' => $tokenGuard,
                        'guard'      => $guard,
                    ]),
                ], 401);
            }

            auth()->shouldUse($guard);

            if (!auth()->guard($guard)->check()) {
                return response()->json([
                    'status'  => false,
                    'message' => __('dashboard\exception.unauthorized_user_not_found'),
                ], 401);
            }

            $user = auth()->guard($guard)->user();

            if (($user->status ?? null) instanceof UserStatusEnum && !$user->status->isActive()) {
                return response()->json([
                    'status'  => false,
                    'message' => __('dashboard\exception.unauthorized_account_inactive'),
                ], 403);
            }

            if (
                $user->password_changed_at !== null
                && (int) $payload->get('iat') < Carbon::parse($user->password_changed_at)->getTimestamp()
            ) {
                return response()->json([
                    'status'  => false,
                    'message' => __('dashboard\exception.unauthorized_token_invalid'),
                ], 401);
            }
        } catch (TokenExpiredException $e) {
            return response()->json([
                'status'  => false,
                'message' => __('dashboard\exception.unauthorized_token_expired'),
            ], 401);
        } catch (TokenInvalidException $e) {
            return response()->json([
                'status'  => false,
                'message' => __('dashboard\exception.unauthorized_token_invalid'),
            ], 401);
        } catch (\Exception $e) {
            return response()->json([
                'status'  => false,
                'message' => __('dashboard\exception.unauthorized_generic', [
                    'message' => $e->getMessage(),
                ]),
            ], 401);
        }

        return $next($request);
    }
}