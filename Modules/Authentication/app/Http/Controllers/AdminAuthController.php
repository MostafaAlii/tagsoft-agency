<?php

declare(strict_types=1);

namespace Authentication\Http\Controllers;

use Core\Http\Controllers\BaseController;
use Authentication\Actions\{LoginAction, LogoutAction, MeAction, RefreshTokenAction, ChangePasswordAction};
use Authentication\DTOs\{LoginDTO, ChangePasswordDTO};
use Authentication\Http\Requests\{LoginRequest, ChangePasswordRequest};
use Authentication\Strategies\AdminGuardStrategy;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Tymon\JWTAuth\Facades\JWTAuth;
final class AdminAuthController extends BaseController {
    public function __construct(
        private readonly AdminGuardStrategy $strategy,
    ) {}

    public function login(LoginRequest $request, LoginAction $action) {
        $dto = LoginDTO::fromArray($request->validated());
        $result = $action->handle($dto, $this->strategy);
        $refresh = $result['refresh_token'];
        unset($result['refresh_token']);
        return $this->successResponse($result, trans('authentication::dashboard/auth.logged_in_successfully'))
            ->cookie(
                'refresh_token',
                $refresh,
                (int) config('jwt.refresh_ttl'),
                '/',
                null,
                app()->environment('production'),
                true,
                false,
                'lax',
            );
        }

    public function logout(LogoutAction $action, Request $request) {
        $action->handle($this->strategy);
        $refresh = $request->cookie('refresh_token');
        if ($refresh) {
            try {
                JWTAuth::setToken($refresh)->invalidate();
            } catch (\Throwable) {}
        }
        return $this->successResponse(null, trans('authentication::dashboard/auth.logged_out_successfully'))
            ->withCookie(Cookie::forget('refresh_token'));
    }

    
    public function refresh(RefreshTokenAction $action, Request $request) {
        $result = $action->handle($this->strategy, $request->attributes->get('refresh_user'));
        $refresh = $result['refresh_token'];
        unset($result['refresh_token']);
        return $this->successResponse($result, trans('authentication::dashboard/auth.token_refreshed_successfully'))
            ->cookie(
                'refresh_token',
                $refresh,
                (int) config('jwt.refresh_ttl'),
                '/',
                null,
                app()->environment('production'),
                true,
                false,
                'lax',
            );
    }

    public function me(MeAction $action) {
        $resource = $action->handle($this->strategy);
        return $this->successResponse($resource, trans('authentication::dashboard/auth.user_retrieved_successfully'));
    }

    public function changePassword(ChangePasswordRequest $request, ChangePasswordAction $action) {
        $dto = ChangePasswordDTO::fromArray($request->validated());
        $action->handle($dto, $this->strategy);
        return $this->successResponse(null, trans('authentication::general/account_status.password_changed_success'));
    }
}
