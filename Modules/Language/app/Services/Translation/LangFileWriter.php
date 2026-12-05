<?php

declare(strict_types=1);

namespace Language\Services\Translation;

use RuntimeException;

/**
 * Writes a language array as a PHP file (short array syntax), atomically.
 */
final class LangFileWriter
{
    /**
     * @param  array<array-key, mixed>  $lines
     */
    public function write(string $path, array $lines): void
    {
        $directory = dirname($path);

        if (! is_dir($directory) && ! mkdir($directory, 0755, true) && ! is_dir($directory)) {
            throw new RuntimeException("Unable to create directory [{$directory}].");
        }

        $content = "<?php\n\ndeclare(strict_types=1);\n\nreturn " . $this->export($lines) . ";\n";
        $temporary = $path . '.tmp';

        if (file_put_contents($temporary, $content, LOCK_EX) === false) {
            throw new RuntimeException("Unable to write translation file [{$path}].");
        }

        if (! rename($temporary, $path)) {
            @unlink($temporary);

            throw new RuntimeException("Unable to save translation file [{$path}].");
        }
    }

    /**
     * @param  array<array-key, mixed>  $lines
     */
    private function export(array $lines, int $depth = 0): string
    {
        if ($lines === []) {
            return '[]';
        }

        $indent = str_repeat('    ', $depth + 1);
        $isList = array_is_list($lines);
        $output = "[\n";

        foreach ($lines as $key => $value) {
            $prefix = $isList ? '' : $this->exportScalar($key) . ' => ';
            $body = is_array($value) ? $this->export($value, $depth + 1) : $this->exportScalar($value);

            $output .= $indent . $prefix . $body . ",\n";
        }

        return $output . str_repeat('    ', $depth) . ']';
    }

    private function exportScalar(mixed $value): string
    {
        if (is_string($value)) {
            return "'" . strtr($value, ['\\' => '\\\\', "'" => "\\'"]) . "'";
        }

        return match (true) {
            $value === null => 'null',
            is_bool($value) => $value ? 'true' : 'false',
            default => var_export($value, true),
        };
    }
}