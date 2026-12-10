<?php

declare(strict_types=1);

use Authentication\Tests\AuthenticationTestCase;
use Core\Enums\UserStatusEnum;
use Core\Http\Middleware\JwtRefreshGuardMiddleware;
use Domains\User\Models\Admin;
use Illuminate\Support\Facades\{Hash, Route};

uses(AuthenticationTestCase::class);
/** Logs in and returns the user, the access token and the refresh cookie value. */
function loginWithRefresh($case, string $guard, string $modelClass): array
{
    $user = $modelClass::factory()->create([
        'password' => Hash::make('password123'),
    ]);

    $response = $case->postJson("/api/{$guard}/login", [
        'email'    => $user->email,
        'password' => 'password123',
    ])->assertOk();

    return [
        'user'    => $user,
        'token'   => $response->json('data.access_token'),
        'refresh' => $response->getCookie('refresh_token', false)->getValue(),
    ];
}

/** Reads a claim from a JWT without validating it (the middleware already did). */
function jwtClaim(string $token, string $claim): mixed
{
    $segment = explode('.', $token)[1];
    $payload = json_decode(base64_decode(strtr($segment, '-_', '+/')), true);

    return $payload[$claim] ?? null;
}

it('refreshes the token successfully', function (string $guard, string $modelClass) {
    ['token' => $oldToken, 'refresh' => $refresh] = loginWithRefresh($this, $guard, $modelClass);

    $response = $this->withCookie('refresh_token', $refresh)
        ->postJson("/api/{$guard}/refresh");

    $response
        ->assertOk()
        ->assertJson(['status' => true])
        ->assertJsonStructure([
            'data' => ['access_token', 'token_type', 'expires_in'],
        ]);

    expect($response->json('data.access_token'))->not->toBe($oldToken);
})->with([AuthenticationTestCase::class, 'guardsDataset']);

it('rejects refresh without the cookie', function (string $guard) {
    $this->postJson("/api/{$guard}/refresh")->assertStatus(401);
})->with([AuthenticationTestCase::class, 'guardsDataset']);

it('rejects refresh when the cookie holds an access token', function (string $guard, string $modelClass) {
    ['token' => $token] = loginWithRefresh($this, $guard, $modelClass);

    $this->withCookie('refresh_token', $token)
        ->postJson("/api/{$guard}/refresh")
        ->assertStatus(401);
})->with([AuthenticationTestCase::class, 'guardsDataset']);

it('rejects refresh with a cookie issued for another guard', function () {
    ['refresh' => $refresh] = loginWithRefresh($this, 'admin', Admin::class);

    $this->withCookie('refresh_token', $refresh)
        ->postJson('/api/client/refresh')
        ->assertStatus(401);
});

it('refreshes after the access token expired but inside the refresh window', function (string $guard, string $modelClass) {
    ['token' => $oldToken, 'refresh' => $refresh] = loginWithRefresh($this, $guard, $modelClass);

    $this->travel((int) config('jwt.ttl') + 5)->minutes();

    $this->withHeader('Authorization', "Bearer {$oldToken}")
        ->getJson("/api/{$guard}/me")
        ->assertStatus(401);

    $newToken = $this->withCookie('refresh_token', $refresh)
        ->postJson("/api/{$guard}/refresh")
        ->assertOk()
        ->json('data.access_token');

    $this->withHeader('Authorization', "Bearer {$newToken}")
        ->getJson("/api/{$guard}/me")
        ->assertOk();
})->with([AuthenticationTestCase::class, 'guardsDataset']);

it('rejects refresh after the refresh window has passed', function (string $guard, string $modelClass) {
    ['refresh' => $refresh] = loginWithRefresh($this, $guard, $modelClass);

    $this->travel((int) config('jwt.refresh_ttl') + 5)->minutes();

    $this->withCookie('refresh_token', $refresh)
        ->postJson("/api/{$guard}/refresh")
        ->assertStatus(401);
})->with([AuthenticationTestCase::class, 'guardsDataset']);

it('keeps the guard claim and does not copy typ onto the new access token', function (string $guard, string $modelClass) {
    ['refresh' => $refresh] = loginWithRefresh($this, $guard, $modelClass);

    $newToken = $this->withCookie('refresh_token', $refresh)
        ->postJson("/api/{$guard}/refresh")
        ->assertOk()
        ->json('data.access_token');

    expect(jwtClaim($newToken, 'guard'))->toBe($guard)
        ->and(jwtClaim($newToken, 'typ'))->toBeNull();
})->with([AuthenticationTestCase::class, 'guardsDataset']);

it('rejects refresh with a malformed cookie', function (string $guard) {
    $this->withCookie('refresh_token', 'not.a.token')
        ->postJson("/api/{$guard}/refresh")
        ->assertStatus(401);
})->with([AuthenticationTestCase::class, 'guardsDataset']);

it('rejects refresh for an account that is no longer active', function (string $guard, string $modelClass) {
    ['user' => $user, 'refresh' => $refresh] = loginWithRefresh($this, $guard, $modelClass);

    $user->forceFill(['status' => UserStatusEnum::SUSPENDED])->save();

    $this->withCookie('refresh_token', $refresh)
        ->postJson("/api/{$guard}/refresh")
        ->assertStatus(403);
})->with([AuthenticationTestCase::class, 'guardsDataset']);

it('rejects refresh after the password was changed', function (string $guard, string $modelClass) {
    ['user' => $user, 'refresh' => $refresh] = loginWithRefresh($this, $guard, $modelClass);

    $user->forceFill(['password_changed_at' => now()->addMinute()])->save();

    $this->withCookie('refresh_token', $refresh)
        ->postJson("/api/{$guard}/refresh")
        ->assertStatus(401);
})->with([AuthenticationTestCase::class, 'guardsDataset']);

it('rejects the access token after the password was changed', function (string $guard, string $modelClass) {
    ['user' => $user, 'token' => $token] = loginWithRefresh($this, $guard, $modelClass);

    $user->forceFill(['password_changed_at' => now()->addMinute()])->save();

    $this->withHeader('Authorization', "Bearer {$token}")
        ->getJson("/api/{$guard}/me")
        ->assertStatus(401);
})->with([AuthenticationTestCase::class, 'guardsDataset']);

it('does not leak the refresh flow into later requests', function (string $guard, string $modelClass) {
    ['refresh' => $refresh] = loginWithRefresh($this, $guard, $modelClass);

    $newToken = $this->withCookie('refresh_token', $refresh)
        ->postJson("/api/{$guard}/refresh")
        ->assertOk()
        ->json('data.access_token');

    $this->travel((int) config('jwt.ttl') + 5)->minutes();

    $this->withHeader('Authorization', "Bearer {$newToken}")
        ->getJson("/api/{$guard}/me")
        ->assertStatus(401);
})->with([AuthenticationTestCase::class, 'guardsDataset']);

it('uses the custom refresh middleware on the refresh routes', function (string $guard) {
    expect(app('router')->getMiddleware()['jwt.guard.refresh'])->toBe(JwtRefreshGuardMiddleware::class);

    $route = collect(Route::getRoutes()->getRoutes())->first(
        fn($r) => $r->uri() === "api/{$guard}/refresh" && in_array('POST', $r->methods(), true)
    );

    expect($route->gatherMiddleware())->toContain("jwt.guard.refresh:{$guard}");
})->with(['admin', 'client', 'employee']);

it('keeps the same session id on both tokens across a refresh', function (string $guard, string $modelClass) {
    ['token' => $oldToken, 'refresh' => $refresh] = loginWithRefresh($this, $guard, $modelClass);

    $response = $this->withCookie('refresh_token', $refresh)
        ->postJson("/api/{$guard}/refresh")
        ->assertOk();

    $newToken   = $response->json('data.access_token');
    $newRefresh = $response->getCookie('refresh_token', false)->getValue();

    expect(jwtClaim($oldToken, 'sid'))->not->toBeNull()
        ->and(jwtClaim($newToken, 'sid'))->toBe(jwtClaim($oldToken, 'sid'))
        ->and(jwtClaim($newRefresh, 'sid'))->toBe(jwtClaim($oldToken, 'sid'));
})->with([AuthenticationTestCase::class, 'guardsDataset']);