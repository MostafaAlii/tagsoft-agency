<?php
declare(strict_types=1);
namespace Language\Providers;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Language\Contracts\{LanguageManagerInterface,TranslationManagerInterface, TranslationProviderInterface};
use Language\Services\{LanguageManager,TranslationManager};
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
        $this->app->singleton(
            TranslationProviderInterface::class,
            function ($app): TranslationProviderInterface {
                $driver = (string) config('language.translation.driver');
                $config = config("language.translation.providers.{$driver}");

                if (! is_array($config) || ! isset($config['class'])) {
                    throw new InvalidArgumentException("Translation provider [{$driver}] is not configured.");
                }
                return $app->make($config['class'], ['config' => $config]);
            }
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
