<?php

declare(strict_types=1);

use Authentication\Tests\AuthenticationTestCase;
use Core\Contracts\CompanySettingsProviderInterface;
use Domains\User\Models\Admin;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\{Hash, Route};

uses(AuthenticationTestCase::class);

it('reports an unlocked session with the default timer', function (string $guard, string $modelClass) {
    ['token' => $token] = $this->loginAndGetToken($guard, $modelClass);

    $this->withHeader('Authorization', "Bearer {$token}")
        ->getJson("/api/{$guard}/lock-status")
        ->assertOk()
        ->assertJsonPath('data.locked', false)
        ->assertJsonPath('data.timer', (int) config('lock_screen.timer', 3));
})->with([AuthenticationTestCase::class, 'guardsDataset']);

it('blocks protected endpoints with 423 once the screen is locked', function (string $guard, string $modelClass) {
    ['token' => $token] = $this->loginAndGetToken($guard, $modelClass);

    $this->withHeader('Authorization', "Bearer {$token}")
        ->postJson("/api/{$guard}/lock")
        ->assertOk()
        ->assertJsonPath('data.locked', true);

    $this->withHeader('Authorization', "Bearer {$token}")
        ->getJson("/api/{$guard}/me")
        ->assertStatus(423);

    $this->withHeader('Authorization', "Bearer {$token}")
        ->postJson("/api/{$guard}/change-password", [])
        ->assertStatus(423);

    $this->withHeader('Authorization', "Bearer {$token}")
        ->getJson("/api/{$guard}/lock-status")
        ->assertOk()
        ->assertJsonPath('data.locked', true);
})->with([AuthenticationTestCase::class, 'guardsDataset']);

it('unlocks with the correct password', function (string $guard, string $modelClass) {
    ['token' => $token] = $this->loginAndGetToken($guard, $modelClass);

    $this->withHeader('Authorization', "Bearer {$token}")->postJson("/api/{$guard}/lock")->assertOk();

    $this->withHeader('Authorization', "Bearer {$token}")
        ->postJson("/api/{$guard}/unlock", ['password' => 'password123'])
        ->assertOk()
        ->assertJsonPath('data.locked', false);

    $this->withHeader('Authorization', "Bearer {$token}")
        ->getJson("/api/{$guard}/me")
        ->assertOk();
})->with([AuthenticationTestCase::class, 'guardsDataset']);

it('keeps the screen locked after a wrong unlock password', function (string $guard, string $modelClass) {
    ['token' => $token] = $this->loginAndGetToken($guard, $modelClass);

    $this->withHeader('Authorization', "Bearer {$token}")->postJson("/api/{$guard}/lock")->assertOk();

    $this->withHeader('Authorization', "Bearer {$token}")
        ->postJson("/api/{$guard}/unlock", ['password' => 'wrong-password'])
        ->assertStatus(422);

    $this->withHeader('Authorization', "Bearer {$token}")
        ->getJson("/api/{$guard}/me")
        ->assertStatus(423);
})->with([AuthenticationTestCase::class, 'guardsDataset']);

it('requires a password to unlock', function (string $guard, string $modelClass) {
    ['token' => $token] = $this->loginAndGetToken($guard, $modelClass);

    $this->withHeader('Authorization', "Bearer {$token}")
        ->postJson("/api/{$guard}/unlock", [])
        ->assertStatus(422);
})->with([AuthenticationTestCase::class, 'guardsDataset']);

it('throttles wrong unlock attempts', function (string $guard, string $modelClass) {
    ['token' => $token] = $this->loginAndGetToken($guard, $modelClass);

    $this->withHeader('Authorization', "Bearer {$token}")->postJson("/api/{$guard}/lock")->assertOk();

    for ($i = 0; $i < (int) config('lock_screen.max_attempts', 5); $i++) {
        $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson("/api/{$guard}/unlock", ['password' => 'wrong-password'])
            ->assertStatus(422);
    }

    // Even the correct password is refused while throttled.
    $this->withHeader('Authorization', "Bearer {$token}")
        ->postJson("/api/{$guard}/unlock", ['password' => 'password123'])
        ->assertStatus(429);
})->with([AuthenticationTestCase::class, 'guardsDataset']);

it('still allows logout and refresh while locked, and refresh stays locked', function (string $guard, string $modelClass) {
    ['token' => $token] = $this->loginAndGetToken($guard, $modelClass);

    $this->withHeader('Authorization', "Bearer {$token}")->postJson("/api/{$guard}/lock")->assertOk();

    $newToken = $this->withHeader('Authorization', "Bearer {$token}")
        ->postJson("/api/{$guard}/refresh")
        ->assertOk()
        ->json('data.access_token');

    $this->withHeader('Authorization', "Bearer {$newToken}")
        ->getJson("/api/{$guard}/me")
        ->assertStatus(423);

    $this->withHeader('Authorization', "Bearer {$newToken}")
        ->postJson("/api/{$guard}/logout")
        ->assertOk();
})->with([AuthenticationTestCase::class, 'guardsDataset']);

it('does not lock a brand new login of the same user', function (string $guard, string $modelClass) {
    ['user' => $user, 'token' => $token] = $this->loginAndGetToken($guard, $modelClass);

    $this->withHeader('Authorization', "Bearer {$token}")->postJson("/api/{$guard}/lock")->assertOk();

    // A session is identified by guard + user + token "iat", so make the new login land on a different second.
    $this->travel(2)->seconds();

    $newToken = $this->postJson("/api/{$guard}/login", [
        'email'    => $user->email,
        'password' => 'password123',
    ])->assertOk()->json('data.access_token');

    $this->withHeader('Authorization', "Bearer {$newToken}")
        ->getJson("/api/{$guard}/me")
        ->assertOk();
})->with([AuthenticationTestCase::class, 'guardsDataset']);

it('uses the company setting for the timer and clamps it into the allowed range', function (mixed $setting, int $expected) {
    ['token' => $token] = $this->loginAndGetToken('admin', Admin::class);

    $this->app->bind(CompanySettingsProviderInterface::class, fn() => new class($setting) implements CompanySettingsProviderInterface {
        public function __construct(private mixed $value) {}

        public function get(string $key, mixed $default = null, ?Authenticatable $user = null): mixed
        {
            return $this->value;
        }
    });

    $this->withHeader('Authorization', "Bearer {$token}")
        ->getJson('/api/admin/lock-status')
        ->assertOk()
        ->assertJsonPath('data.timer', $expected);
})->with([
    'valid setting'      => [10, 10],
    'above the maximum'  => [999, 120],
    'below the minimum'  => [0, 1],
    'numeric string'     => ['15', 15],
]);

it('falls back to the default timer when the settings provider fails or has no value', function (string $mode) {
    ['token' => $token] = $this->loginAndGetToken('admin', Admin::class);

    $this->app->bind(CompanySettingsProviderInterface::class, fn() => new class($mode) implements CompanySettingsProviderInterface {
        public function __construct(private string $mode) {}

        public function get(string $key, mixed $default = null, ?Authenticatable $user = null): mixed
        {
            if ($this->mode === 'throws') {
                throw new RuntimeException('company_settings table does not exist');
            }

            return null;
        }
    });

    $this->withHeader('Authorization', "Bearer {$token}")
        ->getJson('/api/admin/lock-status')
        ->assertOk()
        ->assertJsonPath('data.timer', (int) config('lock_screen.timer', 3));
})->with(['throws', 'returns null']);

it('protects every authenticated route with jwt.unlocked except the allowed ones', function () {
    $exempt  = ['logout', 'lock', 'unlock', 'lock-status'];
    $checked = 0;

    foreach (Route::getRoutes()->getRoutes() as $route) {
        $middleware = $route->gatherMiddleware();

        $custom = collect($middleware)->first(
            fn($m) => is_string($m) && str_starts_with($m, 'jwt.custom:')
        );

        if (!$custom || in_array(basename($route->uri()), $exempt, true)) {
            continue;
        }

        $guard = substr($custom, strlen('jwt.custom:'));

        $verbs = implode('|', $route->methods());

        $this->assertContains(
            "jwt.unlocked:{$guard}",
            $middleware,
            "Route [{$verbs} {$route->uri()}] is missing jwt.unlocked:{$guard}"
        );

        $checked++;
    }

    expect($checked)->toBeGreaterThan(0);
});

it('keeps the screen locked after the token is refreshed', function (string $guard, string $modelClass) {
    $user = $modelClass::factory()->create(['password' => Hash::make('password123')]);

    $login = $this->postJson("/api/{$guard}/login", [
        'email'    => $user->email,
        'password' => 'password123',
    ])->assertOk();

    $token   = $login->json('data.access_token');
    $refresh = $login->getCookie('refresh_token', false)->getValue();

    $this->withHeader('Authorization', "Bearer {$token}")
        ->postJson("/api/{$guard}/lock")
        ->assertOk();

    $newToken = $this->withCookie('refresh_token', $refresh)
        ->postJson("/api/{$guard}/refresh")
        ->assertOk()
        ->json('data.access_token');

    $this->withHeader('Authorization', "Bearer {$newToken}")
        ->getJson("/api/{$guard}/me")
        ->assertStatus(423);
})->with([AuthenticationTestCase::class, 'guardsDataset']);