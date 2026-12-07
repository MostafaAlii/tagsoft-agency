<?php

declare(strict_types=1);

use Authentication\Tests\AuthenticationTestCase;
use Core\Enums\UserStatusEnum;
use Core\Http\Middleware\JwtRefreshGuardMiddleware;
use Domains\User\Models\Admin;
use Illuminate\Support\Facades\Route;

uses(AuthenticationTestCase::class);

it('refreshes the token successfully', function (string $guard, string $modelClass) {
    ['token' => $oldToken] = $this->loginAndGetToken($guard, $modelClass);

    $response = $this->withHeader('Authorization', "Bearer {$oldToken}")
        ->postJson("/api/{$guard}/refresh");

    $response
        ->assertOk()
        ->assertJson(['status' => true])
        ->assertJsonStructure([
            'data' => ['access_token', 'token_type', 'expires_in'],
        ]);

    expect($response->json('data.access_token'))->not->toBe($oldToken);
})->with([AuthenticationTestCase::class, 'guardsDataset']);

it('invalidates the old token after refresh', function (string $guard, string $modelClass) {
    ['token' => $oldToken] = $this->loginAndGetToken($guard, $modelClass);

    $this->withHeader('Authorization', "Bearer {$oldToken}")
        ->postJson("/api/{$guard}/refresh")
        ->assertOk();

    $response = $this->withHeader('Authorization', "Bearer {$oldToken}")
        ->getJson("/api/{$guard}/me");

    $response->assertStatus(401);
})->with([AuthenticationTestCase::class, 'guardsDataset']);

it('allows using the new token after refresh', function (string $guard, string $modelClass) {
    ['token' => $oldToken] = $this->loginAndGetToken($guard, $modelClass);

    $refreshResponse = $this->withHeader('Authorization', "Bearer {$oldToken}")
        ->postJson("/api/{$guard}/refresh");

    $newToken = $refreshResponse->json('data.access_token');

    $response = $this->withHeader('Authorization', "Bearer {$newToken}")
        ->getJson("/api/{$guard}/me");

    $response->assertOk();
})->with([AuthenticationTestCase::class, 'guardsDataset']);

it('rejects refresh without a token', function (string $guard) {
    $response = $this->postJson("/api/{$guard}/refresh");

    $response->assertStatus(401);
})->with([AuthenticationTestCase::class, 'guardsDataset']);

/** Reads a claim from a JWT without validating it (the middleware already did). */
function jwtClaim(string $token, string $claim): mixed
{
    $segment = explode('.', $token)[1];
    $payload = json_decode(base64_decode(strtr($segment, '-_', '+/')), true);

    return $payload[$claim] ?? null;
}

it('refreshes an expired token that is still inside the refresh window', function (string $guard, string $modelClass) {
    ['token' => $oldToken] = $this->loginAndGetToken($guard, $modelClass);

    $this->travel((int) config('jwt.ttl') + 5)->minutes();

    // Normal endpoints still reject the expired token.
    $this->withHeader('Authorization', "Bearer {$oldToken}")
        ->getJson("/api/{$guard}/me")
        ->assertStatus(401);

    // The refresh endpoint accepts it and issues a new one.
    $response = $this->withHeader('Authorization', "Bearer {$oldToken}")
        ->postJson("/api/{$guard}/refresh");

    $response->assertOk();
    $newToken = $response->json('data.access_token');

    expect($newToken)->not->toBe($oldToken);

    $this->withHeader('Authorization', "Bearer {$newToken}")
        ->getJson("/api/{$guard}/me")
        ->assertOk();
})->with([AuthenticationTestCase::class, 'guardsDataset']);

it('keeps the guard claim on the refreshed token', function (string $guard, string $modelClass) {
    ['token' => $oldToken] = $this->loginAndGetToken($guard, $modelClass);

    $newToken = $this->withHeader('Authorization', "Bearer {$oldToken}")
        ->postJson("/api/{$guard}/refresh")
        ->assertOk()
        ->json('data.access_token');

    expect(jwtClaim($newToken, 'guard'))->toBe($guard);
})->with([AuthenticationTestCase::class, 'guardsDataset']);

it('rejects refresh after the refresh window has passed', function (string $guard, string $modelClass) {
    ['token' => $oldToken] = $this->loginAndGetToken($guard, $modelClass);

    $this->travel((int) config('jwt.refresh_ttl') + 5)->minutes();

    $this->withHeader('Authorization', "Bearer {$oldToken}")
        ->postJson("/api/{$guard}/refresh")
        ->assertStatus(401);
})->with([AuthenticationTestCase::class, 'guardsDataset']);

it('rejects refresh with a token issued for another guard', function () {
    ['token' => $adminToken] = $this->loginAndGetToken('admin', Admin::class);

    $this->withHeader('Authorization', "Bearer {$adminToken}")
        ->postJson('/api/client/refresh')
        ->assertStatus(401);
});

it('rejects refresh with an already used token', function (string $guard, string $modelClass) {
    ['token' => $oldToken] = $this->loginAndGetToken($guard, $modelClass);

    $this->withHeader('Authorization', "Bearer {$oldToken}")
        ->postJson("/api/{$guard}/refresh")
        ->assertOk();

    $this->withHeader('Authorization', "Bearer {$oldToken}")
        ->postJson("/api/{$guard}/refresh")
        ->assertStatus(401);
})->with([AuthenticationTestCase::class, 'guardsDataset']);

it('rejects refresh with a malformed token', function (string $guard) {
    $this->withHeader('Authorization', 'Bearer not.a.token')
        ->postJson("/api/{$guard}/refresh")
        ->assertStatus(401);
})->with([AuthenticationTestCase::class, 'guardsDataset']);

it('rejects refresh for an account that is no longer active', function (string $guard, string $modelClass) {
    ['user' => $user, 'token' => $token] = $this->loginAndGetToken($guard, $modelClass);

    $user->forceFill(['status' => UserStatusEnum::SUSPENDED])->save();

    $this->withHeader('Authorization', "Bearer {$token}")
        ->postJson("/api/{$guard}/refresh")
        ->assertStatus(403);
})->with([AuthenticationTestCase::class, 'guardsDataset']);

it('does not leak the refresh flow into later requests', function (string $guard, string $modelClass) {
    ['token' => $oldToken] = $this->loginAndGetToken($guard, $modelClass);

    $newToken = $this->withHeader('Authorization', "Bearer {$oldToken}")
        ->postJson("/api/{$guard}/refresh")
        ->assertOk()
        ->json('data.access_token');

    $this->travel((int) config('jwt.ttl') + 5)->minutes();

    // A normal endpoint must still reject an expired token after a refresh happened in the same process.
    $this->withHeader('Authorization', "Bearer {$newToken}")
        ->getJson("/api/{$guard}/me")
        ->assertStatus(401);
})->with([AuthenticationTestCase::class, 'guardsDataset']);

it('uses the custom refresh middleware on the refresh routes', function (string $guard) {
    // Guards against alias collisions with the library's own "jwt.refresh" alias.
    expect(app('router')->getMiddleware()['jwt.guard.refresh'])->toBe(JwtRefreshGuardMiddleware::class);

    $route = collect(Route::getRoutes()->getRoutes())->first(
        fn($r) => $r->uri() === "api/{$guard}/refresh" && in_array('POST', $r->methods(), true)
    );

    expect($route->gatherMiddleware())->toContain("jwt.guard.refresh:{$guard}");
})->with(['admin', 'client', 'employee']);
