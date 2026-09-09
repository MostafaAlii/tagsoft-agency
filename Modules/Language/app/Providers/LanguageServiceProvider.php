<?php
declare(strict_types=1);
namespace Language\Providers;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Language\Contracts\{LanguageManagerInterface,TranslationManagerInterface};
use Language\Services\{LanguageManager,TranslationManager};
class LanguageServiceProvider extends ServiceProvider {
    protected string $moduleName = 'Language';
    public function register(): void {
        $this->app->singleton(
            LanguageManagerInterface::class,
            LanguageManager::class
        );
        $this->app->singleton(
            TranslationManagerInterface::class,
            TranslationManager::class
        );
        $this->app->register(EventServiceProvider::class);
    }

    public function boot(): void {
        if ($this->app->runningInConsole()) {
            $this->commands([
                \Language\Console\ScanTranslations::class,
            ]);
        }
        $this->loadTranslationsFrom(module_path($this->moduleName, 'lang'), 'language');
        Route::prefix('api')->middleware('api')->group(module_path($this->moduleName, 'routes/api.php'));
    }
}