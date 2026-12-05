<?php

declare(strict_types=1);

namespace Language\Services\Translation;

/**
 * A language-file string prepared for translation.
 *
 * A line is split on "|" (Laravel pluralization); every part keeps its
 * selector/whitespace/punctuation so only the translatable core is sent out.
 */
final readonly class PreparedLine
{
    /**
     * @param  list<array{original: string, id: int|null, prefix: string, suffix: string, trailing: string, tokens: array<string, string>}>  $parts
     */
    public function __construct(
        public string $original,
        public array $parts,
    ) {}
}