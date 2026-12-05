<?php

declare(strict_types=1);

namespace Language\Services;

use Language\Contracts\TranslationProviderInterface;
use Language\Exceptions\TranslationProviderException;

final class TranslationProviderManager {
    public function __construct(
        private readonly array $config = [],
    ) {}

    public function driver(?string $name = null): TranslationProviderInterface
    {
        $name ??= $this->config['driver'] ?? 'mymemory';

        $providers = $this->config['providers'] ?? [];

        if (! isset($providers[$name])) {
            throw TranslationProviderException::providerNotConfigured($name);
        }

        $providerConfig = $providers[$name];
        $class = $providerConfig['class'] ?? null;

        if (! is_string($class) || ! class_exists($class)) {
            throw TranslationProviderException::providerNotConfigured($name);
        }

        /** @var TranslationProviderInterface $provider */
        $provider = app($class, ['config' => $providerConfig]);

        return $provider;
    }

    public function translate(array $texts, string $from, string $to, ?string $driver = null): array {
        return $this->driver($driver)->translate($texts, $from, $to);
    }
}
