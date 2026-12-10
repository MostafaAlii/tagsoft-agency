<?php

declare(strict_types=1);

use Authentication\Tests\AuthenticationTestCase;
use Core\Enums\UserStatusEnum;
use Illuminate\Support\Facades\Hash;

uses(AuthenticationTestCase::class);

it('logs in successfully with valid credentials', function (string $guard, string $modelClass) {
    $user = $modelClass::factory()->create([
        'password' => Hash::make('password123'),
    ]);

    $response = $this->postJson("/api/{$guard}/login", [
        'email'    => $user->email,
        'password' => 'password123',
    ]);

    $response
        ->assertOk()
        ->assertJson([
            'status'  => true,
            'message' => 'Logged in successfully',
        ])
        ->assertJsonStructure([
            'data' => [
                'user' => ['id', 'uuid', 'name', 'email', 'status', 'profile'],
                'access_token',
                'token_type',
                'expires_in',
            ],
        ])
        ->assertJsonMissingPath('data.refresh_token');

    expect($response->json('data.user.email'))->toBe($user->email);
})->with([AuthenticationTestCase::class, 'guardsDataset']);

it('sets the refresh token cookie on login', function (string $guard, string $modelClass) {
    $user = $modelClass::factory()->create([
        'password' => Hash::make('password123'),
    ]);

    $response = $this->postJson("/api/{$guard}/login", [
        'email'    => $user->email,
        'password' => 'password123',
    ])->assertOk();

    $cookie = $response->getCookie('refresh_token', false);

    expect($cookie)->not->toBeNull()
        ->and($cookie->getValue())->not->toBeEmpty()
        ->and($cookie->isHttpOnly())->toBeTrue()
        ->and($cookie->getPath())->toBe('/')
        ->and($cookie->getSameSite())->toBe('lax')
        ->and($cookie->getMaxAge())->toBe((int) config('jwt.refresh_ttl') * 60);
})->with([AuthenticationTestCase::class, 'guardsDataset']);

it('rejects login with an incorrect password', function (string $guard, string $modelClass) {
    $user = $modelClass::factory()->create([
        'password' => Hash::make('password123'),
    ]);

    $response = $this->postJson("/api/{$guard}/login", [
        'email'    => $user->email,
        'password' => 'wrong-password',
    ]);

    $response->assertStatus(422);
})->with([AuthenticationTestCase::class, 'guardsDataset']);

it('rejects login for a non-existent email', function (string $guard, string $modelClass) {
    $response = $this->postJson("/api/{$guard}/login", [
        'email'    => 'does-not-exist@example.com',
        'password' => 'password123',
    ]);

    $response->assertStatus(422);
})->with([AuthenticationTestCase::class, 'guardsDataset']);

it('rejects login for an inactive account', function (string $guard, string $modelClass) {
    $user = $modelClass::factory()->create([
        'password' => Hash::make('password123'),
        'status'   => UserStatusEnum::INACTIVE,
    ]);

    $response = $this->postJson("/api/{$guard}/login", [
        'email'    => $user->email,
        'password' => 'password123',
    ]);

    $response
        ->assertStatus(403)
        ->assertJson([
            'status'  => false,
            'message' => trans('authentication::general\account_status.account_inactive'),
        ]);
})->with([AuthenticationTestCase::class, 'guardsDataset']);

it('rejects login for a suspended account', function (string $guard, string $modelClass) {
    $user = $modelClass::factory()->create([
        'password' => Hash::make('password123'),
        'status'   => UserStatusEnum::SUSPENDED,
    ]);

    $response = $this->postJson("/api/{$guard}/login", [
        'email'    => $user->email,
        'password' => 'password123',
    ]);

    $response
        ->assertStatus(403)
        ->assertJson([
            'status'  => false,
            'message' => trans('authentication::general\account_status.account_suspended'),
        ]);
})->with([AuthenticationTestCase::class, 'guardsDataset']);

it('requires email and password', function (string $guard) {
    $response = $this->postJson("/api/{$guard}/login", []);

    $response
        ->assertStatus(422)
        ->assertJsonValidationErrors(['email', 'password']);
})->with([AuthenticationTestCase::class, 'guardsDataset']);

it('throttles repeated login attempts and answers 429 (not 500)', function (string $guard, string $modelClass) {
    $user = $modelClass::factory()->create(['password' => Hash::make('password123')]);
    $wrong = ['email' => $user->email, 'password' => 'wrong-password'];

    for ($i = 0; $i < (int) config('login_throttle.max_attempts'); $i++) {
        $this->postJson("/api/{$guard}/login", $wrong)->assertStatus(422);
    }

    $this->postJson("/api/{$guard}/login", $wrong)
        ->assertStatus(429)
        ->assertJson(['status' => false])
        ->assertHeader('Retry-After');

    // Even the correct password is refused while throttled.
    $this->postJson("/api/{$guard}/login", ['email' => $user->email, 'password' => 'password123'])
        ->assertStatus(429);
})->with([AuthenticationTestCase::class, 'guardsDataset']);

it('keeps the real HTTP status for a wrong method instead of a 500', function (string $guard) {
    $this->getJson("/api/{$guard}/login")
        ->assertStatus(405)
        ->assertJson(['status' => false]);
})->with([AuthenticationTestCase::class, 'guardsDataset']);