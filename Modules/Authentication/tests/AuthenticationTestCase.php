<?php

declare(strict_types=1);

namespace Authentication\Tests;

use Domains\User\Models\{Admin, Client, Employee, Company};
use Illuminate\Support\Facades\Hash;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

abstract class AuthenticationTestCase extends TestCase
{
    use RefreshDatabase;
    protected function loginAndGetToken(string $guard, string $modelClass): array
    {
        $user = $modelClass::factory()->create([
            'password' => Hash::make('password123'),
        ]);

        $response = $this->postJson("/api/{$guard}/login", [
            'email'    => $user->email,
            'password' => 'password123',
        ]);

        return [
            'user'  => $user,
            'token' => $response->json('data.access_token'),
        ];
    }

    public static function guardsDataset(): array
    {
        return [
            'admin'    => ['admin', Admin::class],
            'client'   => ['client', Client::class],
            'employee' => ['employee', Employee::class],
            'company'  => ['company', Company::class],
        ];
    }
}
