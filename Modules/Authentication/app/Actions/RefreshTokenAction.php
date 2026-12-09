<?php
declare(strict_types=1);
namespace Authentication\Actions;
use Authentication\Strategies\Contracts\AuthGuardStrategyInterface;
use Core\Actions\BaseAction;
use Illuminate\Contracts\Auth\Authenticatable;
final class RefreshTokenAction extends BaseAction {
    public function execute(mixed ...$args): mixed {
        [$strategy, $user] = $args;
        return $this->handle($strategy, $user);
    }

    public function handle(AuthGuardStrategyInterface $strategy, Authenticatable $user): array {
        return [
            'access_token' => $strategy->accessTokenFor($user),
            'refresh_token' => $strategy->refreshTokenFor($user),
            'token_type'   => 'bearer',
            'expires_in'   => $strategy->expiresIn(),
        ];
    }
}