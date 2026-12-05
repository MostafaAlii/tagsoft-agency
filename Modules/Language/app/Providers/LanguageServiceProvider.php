<?php
declare(strict_types=1);
namespace Language\Providers;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Language\Contracts\{LanguageManagerInterface,TranslationManagerInterface, TranslationProviderInterface};
use Language\Services\{LanguageManager,TranslationManager, TranslationProviderManager};
use InvalidArgumentException;
class LanguageServiceProvider extends ServiceProvider {
    protected string $moduleName = 'Language';
    public function register(): void {
        $this->mergeConfigFrom(module_path($this->moduleName, 'config/config.php'), 'language');
        $this->app->singleton(
            LanguageManagerInterface::class,
            LanguageManager::class
        );
        $this->app->singleton(
            TranslationManagerInterface::class,
            TranslationManager::class
        );
        $this->app->singleton(TranslationProviderManager::class, function ($app) {
            return new TranslationProviderManager(
                config('language.translation', [])
            );
        });
        $this->app->singleton(
            TranslationProviderInterface::class,
            function ($app): TranslationProviderInterface {
                return $app->make(TranslationProviderManager::class)->driver();
            }
        );
        $this->app->register(EventServiceProvider::class);
    }

    public function boot(): void {
        if ($this->app->runningInConsole()) {
            $this->commands([
                \Language\Console\ScanTranslations::class,
                \Language\Console\SyncTranslations::class,
            ]);
        }
        $this->loadTranslationsFrom(module_path($this->moduleName, 'lang'), 'language');
        Route::prefix('api')->middleware('api')->group(module_path($this->moduleName, 'routes/api.php'));
    }
}