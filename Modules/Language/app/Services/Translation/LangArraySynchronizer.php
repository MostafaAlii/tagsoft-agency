<?php

declare(strict_types=1);

namespace Language\Services\Translation;

/**
 * Pure array logic to keep a target language file in sync with the source one.
 *
 * Rules:
 *  - a key that already exists in the target is NEVER overwritten (manual edits survive)
 *  - keys missing from the target are the only ones that need translation
 *  - keys that exist only in the target ("orphans") are kept or pruned by policy
 */
final class LangArraySynchronizer
{
    /**
     * Source entries that are absent from the target (nested structure kept).
     *
     * @param  array<array-key, mixed>  $source
     * @param  array<array-key, mixed>  $target
     * @return array<array-key, mixed>
     */
    public function missing(array $source, array $target): array
    {
        $missing = [];

        foreach ($source as $key => $value) {
            if (! array_key_exists($key, $target)) {
                $missing[$key] = $value;

                continue;
            }

            if (is_array($value) && is_array($target[$key])) {
                $nested = $this->missing($value, $target[$key]);

                if ($nested !== []) {
                    $missing[$key] = $nested;
                }
            }
        }

        return $missing;
    }

    /**
     * Dotted paths of keys that exist in the target but not in the source.
     *
     * @param  array<array-key, mixed>  $source
     * @param  array<array-key, mixed>  $target
     * @return list<string>
     */
    public function orphans(array $source, array $target, string $prefix = ''): array
    {
        $orphans = [];

        foreach ($target as $key => $value) {
            $path = $prefix === '' ? (string) $key : $prefix . '.' . $key;

            if (! array_key_exists($key, $source)) {
                $orphans[] = $path;

                continue;
            }

            if (is_array($value) && is_array($source[$key])) {
                array_push($orphans, ...$this->orphans($source[$key], $value, $path));
            }
        }

        return $orphans;
    }

    /**
     * Source order is followed. Existing target values win; translated values
     * fill the gaps; orphans are appended at the end unless pruned.
     *
     * @param  array<array-key, mixed>  $source
     * @param  array<array-key, mixed>  $target
     * @param  array<array-key, mixed>  $translated  Translation of missing().
     * @return array<array-key, mixed>
     */
    public function merge(array $source, array $target, array $translated, bool $pruneOrphans = false): array
    {
        $result = [];

        foreach ($source as $key => $value) {
            if (array_key_exists($key, $target)) {
                $result[$key] = is_array($value) && is_array($target[$key])
                    ? $this->merge(
                        $value,
                        $target[$key],
                        is_array($translated[$key] ?? null) ? $translated[$key] : [],
                        $pruneOrphans,
                    )
                    : $target[$key];

                continue;
            }

            if (array_key_exists($key, $translated)) {
                $result[$key] = $translated[$key];
            }
        }

        if (! $pruneOrphans) {
            foreach ($target as $key => $value) {
                if (! array_key_exists($key, $source)) {
                    $result[$key] = $value;
                }
            }
        }

        return $result;
    }
}