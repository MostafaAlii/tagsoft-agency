<?php
declare(strict_types=1);
namespace Domains\User\Database\Seeders;
use Core\Enums\AdminTypeEnum;
use Core\Enums\UserStatusEnum;
use Core\Helpers\UuidHelper;
use Domains\User\Models\{Admin, Client, Employee, Company};
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
class UserDomainSeeder extends Seeder
{
    public function run(): void
    {
        // 4 active
        Company::factory()
            ->count(4)
            ->create()
            ->each(fn(Company $company) => $company->profile()->update([
                'phone' => fake()->phoneNumber(),
                'bio'   => fake()->text(),
            ]));

        // 2 inactive
        Company::factory()
            ->count(2)
            ->inactive()
            ->create()
            ->each(fn(Company $company) => $company->profile()->update([
                'phone' => fake()->phoneNumber(),
                'bio'   => fake()->text(),
            ]));

        // 1 suspended
        Company::factory()
            ->count(1)
            ->suspended()
            ->create()
            ->each(fn(Company $company) => $company->profile()->update([
                'phone' => fake()->phoneNumber(),
                'bio'   => fake()->text(),
            ]));
        $activeCompanyIds = Company::active()->pluck('id')->toArray();
        $owner = Admin::query()->create([
            'uuid'     => UuidHelper::generate(),
            'name'     => 'Owner',
            'email'    => 'admin@admin.test',
            'password' => Hash::make('123123'),
            'status'   => UserStatusEnum::ACTIVE,
            'type'     => AdminTypeEnum::OWNER->value,
        ]);

        $owner->profile()->update([
            'phone'     => fake()->phoneNumber(),
            'job_title' => fake()->jobTitle(),
        ]);
        Admin::factory()
            ->count(6)
            ->state(fn() => [
                'company_id' => fake()->randomElement($activeCompanyIds),
            ])
            ->create()
            ->each(fn(Admin $admin) => $admin->profile()->update([
                'phone'     => fake()->phoneNumber(),
                'job_title' => fake()->jobTitle(),
            ]));

        Client::factory()
            ->count(10)
            ->state(fn() => [
                'company_id' => fake()->randomElement($activeCompanyIds),
            ])
            ->create()
            ->each(fn(Client $client) => $client->profile()->update([
                'address'    => fake()->address(),
                'city'       => fake()->city(),
                'birth_date' => fake()->date(),
            ]));

        Employee::factory()
            ->count(5)
            ->state(fn() => [
                'company_id' => fake()->randomElement($activeCompanyIds),
            ])
            ->create()
            ->each(fn(Employee $employee) => $employee->profile()->update([
                'department' => fake()->randomElement(['Sales', 'IT', 'HR']),
                'position'   => fake()->jobTitle(),
                'hired_at'   => fake()->date(),
            ]));


    }
}
