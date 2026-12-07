<?php

declare(strict_types=1);

namespace Domains\User\Database\Factories;

use Core\Helpers\UuidHelper;
use Core\Enums\UserStatusEnum;
use Domains\User\Models\Company;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

class CompanyFactory extends Factory
{
    protected $model = Company::class;

    public function definition(): array
    {
        return [
            'uuid' => UuidHelper::generate(),
            'name'     => $this->faker->name(),
            'email'    => $this->faker->unique()->safeEmail(),
            'password' => Hash::make('123123'),
            'status'   => UserStatusEnum::ACTIVE->value,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn() => [
            'status' => UserStatusEnum::INACTIVE->value,
        ]);
    }

    public function suspended(): static
    {
        return $this->state(fn() => [
            'status' => UserStatusEnum::SUSPENDED->value,
        ]);
    }
}
