<?php

declare(strict_types=1);

namespace Authentication\Strategies;

use Authentication\Strategies\Contracts\AuthGuardStrategyInterface;
use Core\Enums\AuthGuardEnum;
use InvalidArgumentException;

/**
 * Resolves the strategy of a guard by name, for endpoints shared by all guards.
 */
final class GuardStrategyResolver
{
    public function resolve(string $guard): AuthGuardStrategyInterface
    {
        return match (AuthGuardEnum::tryFrom($guard)) {
            AuthGuardEnum::ADMIN    => app(AdminGuardStrategy::class),
            AuthGuardEnum::CLIENT   => app(ClientGuardStrategy::class),
            AuthGuardEnum::EMPLOYEE => app(EmployeeGuardStrategy::class),
            AuthGuardEnum::COMPANY  => app(CompanyGuardStrategy::class),
            default                 => throw new InvalidArgumentException("Unsupported guard [{$guard}]."),
        };
    }
}
