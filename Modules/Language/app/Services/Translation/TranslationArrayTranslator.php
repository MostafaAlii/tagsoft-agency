<?php

declare(strict_types=1);

namespace Language\Services\Translation;

use Illuminate\Support\Facades\Log;
use Language\Contracts\TranslationProviderInterface;

/**
 * Translates the VALUES of a (nested) language array and keeps the KEYS untouched.
 *
 * Protected from translation:
 *  - placeholders  (:attribute, {name}) and HTML tags
 *  - pluralization selectors ({0}, [2,*]) and the "|" separators
 *  - trailing "." / ":" (some providers drop them)
 *
 * If a provider mangles a placeholder the line is NOT written (the key stays
 * "missing", so it is logged and retried by the next sync) instead of
 * storing a broken or untranslated sentence.
 */
final class TranslationArrayTranslator
{
    private const PLACEHOLDER_PATTERN = '/<[^>]+>|:[A-Za-z_][A-Za-z0-9_]*|\{[^{}]+\}/u';

    private const SELECTOR_PATTERN = '/^\s*(?:\{[^}]*\}|\[[^\]]*\])\s*/u';

    private const TOKEN_PATTERN = '/__\s*P\s*(\d+)\s*__/iu';

    public function __construct(private readonly TranslationProviderInterface $provider) {}

    /**
     * @param  array<array-key, mixed>  $lines
     * @return array<array-key, mixed>
     *
     * @throws \Language\Exceptions\TranslationProviderException
     */
    public function translate(array $lines, string $from, string $to): array
    {
        $texts = [];
        $prepared = $this->prepare($lines, $texts);

        $translated = $texts === []
            ? []
            : $this->provider->translate($texts, $from, $to);

        return $this->rebuild($prepared, $translated);
    }

    /**
     * @param  array<array-key, mixed>  $node
     * @param  array<int, string>  $texts  Collected texts to send, by id.
     * @return array<array-key, mixed>
     */
    private function prepare(array $node, array &$texts): array
    {
        $result = [];

        foreach ($node as $key => $value) {
            $result[$key] = match (true) {
                is_array($value) => $this->prepare($value, $texts),
                is_string($value) => $this->prepareLine($value, $texts),
                default => $value,
            };
        }

        return $result;
    }

    /**
     * @param  array<int, string>  $texts
     */
    private function prepareLine(string $line, array &$texts): PreparedLine
    {
        $parts = [];

        foreach (explode('|', $line) as $segment) {
            $original = $segment;
            $selector = '';

            if (preg_match(self::SELECTOR_PATTERN, $segment, $match) === 1) {
                $selector = $match[0];
                $segment = substr($segment, strlen($selector));
            }

            preg_match('/^(\s*)(.*?)([.:]*)(\s*)$/su', $segment, $match);
            $leading = $match[1] ?? '';
            $core = $match[2] ?? $segment;
            $suffix = $match[3] ?? '';
            $trailing = $match[4] ?? '';

            $tokens = [];
            $index = 0;
            $protected = (string) preg_replace_callback(
                self::PLACEHOLDER_PATTERN,
                static function (array $found) use (&$tokens, &$index): string {
                    $token = '__P' . $index++ . '__';
                    $tokens[$token] = $found[0];

                    return $token;
                },
                $core,
            );

            $hasText = preg_match('/\p{L}/u', (string) preg_replace('/__P\d+__/', '', $protected)) === 1;

            $id = null;
            if ($hasText) {
                $id = count($texts);
                $texts[$id] = $protected;
            }

            $parts[] = [
                'original' => $original,
                'id' => $id,
                'prefix' => $selector . $leading,
                'suffix' => $suffix,
                'trailing' => $trailing,
                'tokens' => $tokens,
            ];
        }

        return new PreparedLine($line, $parts);
    }

    /**
     * @param  array<array-key, mixed>  $node
     * @param  array<array-key, string>  $translated
     * @return array<array-key, mixed>
     */
    private function rebuild(array $node, array $translated): array
    {
        $result = [];

        foreach ($node as $key => $value) {
            if ($value instanceof PreparedLine) {
                $text = $this->compose($value, $translated);

                if ($text !== null) {
                    $result[$key] = $text;
                }

                continue;
            }

            if (is_array($value)) {
                $child = $this->rebuild($value, $translated);

                // A group whose lines were all skipped is skipped too.
                if ($child !== [] || $value === []) {
                    $result[$key] = $child;
                }

                continue;
            }

            $result[$key] = $value;
        }

        return $result;
    }

    /**
     * @param  array<array-key, string>  $translated
     */
    private function compose(PreparedLine $line, array $translated): ?string
    {
        $segments = [];

        foreach ($line->parts as $part) {
            if ($part['id'] === null) {
                $segments[] = $part['original'];

                continue;
            }

            $text = $translated[$part['id']] ?? null;
            $restored = is_string($text) ? $this->restore($text, $part['tokens']) : null;

            if ($restored === null) {
                Log::warning('Translation skipped: the provider altered a placeholder.', [
                    'line' => $line->original,
                ]);

                return null;
            }

            $restored = trim($restored);

            if ($part['suffix'] !== '') {
                $restored = rtrim($restored, '.: ') . $part['suffix'];
            }

            $segments[] = $part['prefix'] . $restored . $part['trailing'];
        }

        return implode('|', $segments);
    }

    /**
     * Put the original placeholders back; null if any of them went missing or was duplicated.
     *
     * @param  array<string, string>  $tokens
     */
    private function restore(string $text, array $tokens): ?string
    {
        $count = 0;

        $restored = preg_replace_callback(
            self::TOKEN_PATTERN,
            static function (array $found) use ($tokens, &$count): string {
                $token = '__P' . $found[1] . '__';

                if (! isset($tokens[$token])) {
                    return $found[0];
                }

                $count++;

                return $tokens[$token];
            },
            $text,
        );

        if ($restored === null || $count !== count($tokens)) {
            return null;
        }
        return $restored;
    }
}