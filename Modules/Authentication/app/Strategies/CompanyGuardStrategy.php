<?php

declare(strict_types=1);

namespace Authentication\Strategies;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Http\Resources\Json\JsonResource;
use Authentication\Http\Resources\CompanyAuthResource;
use Core\Enums\AuthGuardEnum;

final class CompanyGuardStrategy extends AbstractJwtGuardStrategy
{
    public function guardName(): string
    {
        return AuthGuardEnum::COMPANY->value;
    }

    public function userResource(Authenticatable $user): JsonResource
    {
        return new CompanyAuthResource($user);
    }
}
