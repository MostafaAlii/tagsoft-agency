<?php

declare(strict_types=1);

namespace Domains\User\Database\Factories;

use Domains\User\Models\Company;
use Domains\User\Models\CompanyProfile;
use Illuminate\Database\Eloquent\Factories\Factory;

class CompanyProfileFactory extends Factory
{
    protected $model = CompanyProfile::class;

    public function definition(): array
    {
        return [
            'company_id'  => Company::factory(),
            'phone'     => $this->faker->phoneNumber(),
            'bio' => $this->faker->text(),
        ];
    }
}
