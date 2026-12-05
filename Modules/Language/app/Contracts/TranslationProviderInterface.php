<?php

declare(strict_types=1);

namespace Language\Contracts;

interface TranslationProviderInterface
{
    /**
     * Provider identifier (matches the key in config language.translation.providers).
     */
    public function name(): string;

    /**
     * Translate a list of texts, preserving the input keys.
     *
     * @param  array<array-key, string>  $texts  Values to translate, keyed by anything.
     * @param  string                    $from   Source locale (e.g. "en").
     * @param  string                    $to     Target locale (e.g. "fr").
     * @return array<array-key, string>          Same keys, translated values.
     *
     * @throws \Language\Exceptions\TranslationProviderException
     */
    public function translate(array $texts, string $from, string $to): array;
}