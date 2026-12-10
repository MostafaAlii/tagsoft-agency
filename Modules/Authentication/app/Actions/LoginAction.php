<?php

declare(strict_types=1);

namespace Authentication\Actions;

use Authentication\Exceptions\{AccountInactiveException, AccountSuspendedException};
use Authentication\DTOs\LoginDTO;
use Authentication\Strategies\Contracts\AuthGuardStrategyInterface;
use Core\Actions\BaseAction;
use Core\Enums\UserStatusEnum;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class LoginAction extends BaseAction
{
    public function execute(mixed ...$args): mixed
    {
        [$dto, $strategy] = $args;
        return $this->handle($dto, $strategy);
    }

    public function handle(LoginDTO $dto, AuthGuardStrategyInterface $strategy): array
    {
        $sid = (string) Str::uuid();
        $token = $strategy->attempt($dto->toArray(), $sid);
        if (!$token) {
            throw ValidationException::withMessages([
                'email' => [trans('authentication::dashboard/auth.invalid_credentials')],
            ]);
        }

        //$user = $strategy->user()?->load('profile');
        $user = $strategy->user();
        if (!$user->status->isActive()) {
            $strategy->logout();
            throw match ($user->status) {
                UserStatusEnum::SUSPENDED => new AccountSuspendedException(),
                default => new AccountInactiveException(),
            };
        }
        $relations = ['profile'];
        if (method_exists($user, 'company')) {
            $relations[] = 'company';
        }
        $user->load($relations);
        return [
            'user'         => $strategy->userResource($user),
            'access_token' => $token,
            'token_type'   => 'bearer',
            'expires_in'   => $strategy->expiresIn(),
            'refresh_token' => $strategy->refreshTokenFor($user, $sid),
        ];
    }
}