<?php

declare(strict_types=1);

namespace Language\Services\Translation;

use Core\Exceptions\ExternalApiException;
use Core\Http\Clients\BaseExternalApiClient;
use Illuminate\Http\Client\Response;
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
 *   email is sent in the "de" parameter (config key "email").
 *
 * Timeouts, retries, circuit breaker and quota pause come from BaseExternalApiClient.
 */
final class MyMemoryProvider extends BaseExternalApiClient implements TranslationProviderInterface
{
    private const MAX_BYTES = 500;

    public function name(): string
    {
        return $this->serviceName();
    }

    protected function serviceName(): string
    {
        return 'mymemory';
    }

    protected function baseUrl(): string
    {
        return 'https://api.mymemory.translated.net';
    }

    /**
     * MyMemory answers HTTP 200 even for quota / invalid-pair errors.
     */
    protected function assertValid(Response $response): void
    {
        $data = $response->json();

        if (! is_array($data)) {
            throw ExternalApiException::invalidResponse($this->serviceName(), 'body is not valid JSON');
        }

        $status = (int) ($data['responseStatus'] ?? 0);
        $translated = $data['responseData']['translatedText'] ?? null;

        // The quota warning can also come back as the "translation" itself.
        if (
            (bool) ($data['quotaFinished'] ?? false)
            || $status === 429
            || (is_string($translated) && str_starts_with(strtoupper($translated), 'MYMEMORY WARNING'))
        ) {
            $this->quotaExceeded();
        }

        if ($status !== 200 || ! is_string($translated) || $translated === '') {
            throw ExternalApiException::invalidResponse(
                $this->serviceName(),
                (string) ($data['responseDetails'] ?? "status {$status}"),
            );
        }
    }

    public function translate(array $texts, string $from, string $to): array
    {
        if ($from === $to) {
            return $texts;
        }

        // Translate each distinct text once: saves the daily character quota.
        $unique = array_unique(
            array_filter($texts, static fn ($text): bool => is_string($text) && trim($text) !== '')
        );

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

        $translated = $this->get('/get', $query)->json('responseData.translatedText');

        return html_entity_decode((string) $translated, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }
}