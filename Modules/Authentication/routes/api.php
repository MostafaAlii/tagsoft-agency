<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Authentication\Http\Controllers\{PasswordController, AdminAuthController, ClientAuthController, EmployeeAuthController, CompanyAuthController, LockScreenController};
use Core\Enums\AuthGuardEnum;

Route::prefix('admin')->group(function () {
    Route::post('login', [AdminAuthController::class, 'login'])->middleware('throttle:auth-login');
    Route::post('refresh', [AdminAuthController::class, 'refresh'])->middleware('jwt.guard.refresh:admin');
    Route::middleware('jwt.custom:admin')->group(function () {
        Route::post('logout', [AdminAuthController::class, 'logout']);
        Route::middleware('jwt.unlocked:admin')->group(function () {
            Route::get('me', [AdminAuthController::class, 'me']);
            Route::post('change-password', [AdminAuthController::class, 'changePassword']);
        });
    });
});

Route::prefix('client')->group(function () {
    Route::post('login', [ClientAuthController::class, 'login'])->middleware('throttle:auth-login');
    Route::post('refresh', [ClientAuthController::class, 'refresh'])->middleware('jwt.guard.refresh:client');
    Route::middleware('jwt.custom:client')->group(function () {
        Route::post('logout', [ClientAuthController::class, 'logout']);
        Route::middleware('jwt.unlocked:client')->group(function () {
            Route::get('me', [ClientAuthController::class, 'me']);
            Route::post('change-password', [ClientAuthController::class, 'changePassword']);
        });
    });
});

Route::prefix('employee')->group(function () {
    Route::post('login', [EmployeeAuthController::class, 'login'])->middleware('throttle:auth-login');
    Route::post('refresh', [EmployeeAuthController::class, 'refresh'])->middleware('jwt.guard.refresh:employee');
    Route::middleware('jwt.custom:employee')->group(function () {
        Route::post('logout', [EmployeeAuthController::class, 'logout']);
        Route::middleware('jwt.unlocked:employee')->group(function () {
            Route::get('me', [EmployeeAuthController::class, 'me']);
            Route::post('change-password', [EmployeeAuthController::class, 'changePassword']);
        });
    });
});

Route::prefix('company')->group(function () {
    Route::post('login', [CompanyAuthController::class, 'login'])->middleware('throttle:auth-login');
    Route::post('refresh', [CompanyAuthController::class, 'refresh'])->middleware('jwt.guard.refresh:company');
    Route::middleware('jwt.custom:company')->group(function () {
        Route::post('logout', [CompanyAuthController::class, 'logout']);
        Route::middleware('jwt.unlocked:company')->group(function () {
            Route::get('me', [CompanyAuthController::class, 'me']);
            Route::post('change-password', [CompanyAuthController::class, 'changePassword']);
        });
    });
});
foreach (AuthGuardEnum::values() as $guard) {
    Route::prefix($guard)->middleware("jwt.custom:{$guard}")->group(function () use ($guard) {
        Route::get('lock-status', [LockScreenController::class, 'status'])->defaults('guard', $guard);
        Route::post('lock', [LockScreenController::class, 'lock'])->defaults('guard', $guard);
        Route::post('unlock', [LockScreenController::class, 'unlock'])->defaults('guard', $guard);
    });
}
Route::prefix('{guard}')->whereIn('guard', AuthGuardEnum::values())->group(function () {
    Route::post('forgot-password', [PasswordController::class, 'forgot']);
    Route::post('reset-password', [PasswordController::class, 'reset']);
});