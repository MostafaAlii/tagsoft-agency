<?php
declare(strict_types=1);
use Illuminate\Support\Facades\Route;
use Language\Http\Controllers\{TranslationController, LanguageController};
Route::prefix('language')->group(function () {
    Route::get('/', [LanguageController::class, 'index']);
    Route::get('active', [LanguageController::class, 'active']);
    Route::post('activate',[LanguageController::class, 'activate']);
    Route::get('translations', [TranslationController::class, 'index']);
});