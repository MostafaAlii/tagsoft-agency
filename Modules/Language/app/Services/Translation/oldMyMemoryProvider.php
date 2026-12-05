<?php

declare(strict_types=1);

namespace Language\Services\Translation;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Language\Contracts\TranslationProviderInterface;
use Language\Exceptions\TranslationProviderException;

/**
 * MyMemory free translation API.
 *
 * @see https://mymemory.translated.net/doc/spec.php
 * @see https://mymemory.translated.net/doc/usagelimits.php
 *
 * - "q" is limited to 500 bytes per request (Arabic ≈ 2 bytes/char).
 * - Free quota: 5,000 chars/day anonymous, 50,000 chars/day when a valid
 *   email is sent in the "de" parameter.
 */
final class oldMyMemoryProvider implements TranslationProviderInterface {
    private const ENDPOINT = 'https://api.mymemory.translated.net/get';
    private const MAX_BYTES = 500;
    /**
     * @param  array{email?: string|null, timeout?: int}  $config
     */
    public function __construct(private readonly array $config = []) {}
    public function name(): string {
        return 'mymemory';
    }

    public function translate(array $texts, string $from, string $to): array {
        if ($from === $to) {
            return $texts;
        }

        // Translate each distinct text once: saves the daily character quota.
        $unique = array_unique(array_filter($texts, static fn($text): bool => is_string($text) && trim($text) !== ''));

        $translated = [];
        foreach ($unique as $text) {
            $translated[$text] = $this->translateText($text, $from, $to);
        }

        $result = [];
        foreach ($texts as $key => $text) {
            $result[$key] = $translated[$text] ?? $text;
        }

        return $result;
    }

    private function translateText(string $text, string $from, string $to): string
    {
        if (strlen($text) <= self::MAX_BYTES) {
            return $this->request($text, $from, $to);
        }

        $parts = [];
        foreach ($this->chunk($text) as $chunk) {
            $parts[] = $this->request($chunk, $from, $to);
        }

        return implode(' ', $parts);
    }

    /**
     * Split a long text on sentence boundaries so each piece fits the 500-byte limit.
     *
     * @return string[]
     */
    private function chunk(string $text): array
    {
        $sentences = preg_split('/(?<=[.!?؟])\s+/u', $text, -1, PREG_SPLIT_NO_EMPTY) ?: [$text];

        $chunks = [];
        $current = '';

        foreach ($sentences as $sentence) {
            $candidate = $current === '' ? $sentence : $current . ' ' . $sentence;

            if (strlen($candidate) <= self::MAX_BYTES) {
                $current = $candidate;
                continue;
            }

            if ($current !== '') {
                $chunks[] = $current;
            }

            if (strlen($sentence) > self::MAX_BYTES) {
                throw TranslationProviderException::segmentTooLong($this->name(), self::MAX_BYTES);
            }

            $current = $sentence;
        }

        if ($current !== '') {
            $chunks[] = $current;
        }

        return $chunks;
    }

    private function request(string $text, string $from, string $to): string
    {
        $query = [
            'q' => $text,
            'langpair' => "{$from}|{$to}",
        ];

        if (! empty($this->config['email'])) {
            $query['de'] = $this->config['email'];
        }

        try {
            $response = Http::timeout((int) ($this->config['timeout'] ?? 15))
                ->retry(2, 300, throw: false)
                ->acceptJson()
                ->get(self::ENDPOINT, $query);
        } catch (ConnectionException $exception) {
            throw TranslationProviderException::requestFailed(
                $this->name(),
                $exception->getMessage(),
                $exception,
            );
        }

        if (! $response->successful()) {
            throw TranslationProviderException::requestFailed(
                $this->name(),
                'HTTP ' . $response->status(),
            );
        }

        $data = $response->json();

        $status = (int) ($data['responseStatus'] ?? 0);
        $translated = $data['responseData']['translatedText'] ?? null;

        if ((bool) ($data['quotaFinished'] ?? false) || $status === 429) {
            throw TranslationProviderException::quotaExceeded($this->name());
        }

        if ($status !== 200 || ! is_string($translated) || $translated === '') {
            throw TranslationProviderException::invalidResponse(
                $this->name(),
                (string) ($data['responseDetails'] ?? "status {$status}"),
            );
        }

        // MyMemory can return its quota warning as a "translation".
        if (str_starts_with(strtoupper($translated), 'MYMEMORY WARNING')) {
            throw TranslationProviderException::quotaExceeded($this->name());
        }
        return html_entity_decode($translated, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }
}