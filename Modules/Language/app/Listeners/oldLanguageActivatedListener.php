<?php
declare(strict_types=1);
namespace Language\Listeners;
use Language\Events\LanguageActivated;
use Language\Services\TranslationGeneratorService;
final class oldLanguageActivatedListener {
    public function __construct(
        private readonly TranslationGeneratorService $translationGenerator,
    ) {}

    public function handle(LanguageActivated $event): void
    {
        if (! $event->status) {
            return;
        }

        $this->translationGenerator->generate(
            $event->locale
        );
    }
}
