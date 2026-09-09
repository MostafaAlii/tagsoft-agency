<?php
declare(strict_types=1);
namespace Language\Providers;
use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;
use Language\Events\LanguageActivated;
use Language\Listeners\LanguageActivatedListener;
class EventServiceProvider extends ServiceProvider
{
    protected $listen = [
        LanguageActivated::class => [
            LanguageActivatedListener::class,
        ],
    ];
}