<?php

declare(strict_types=1);

namespace App;

use RuntimeException;

final class Env
{
    /** @var array<string, string> */
    private static array $values = [];
    private static bool $isLoaded = false;

    public static function load(string $path): void
    {
        if (self::$isLoaded) {
            return;
        }
        if (!is_file($path) || !is_readable($path)) {
            throw new RuntimeException('Configuration file missing.');
        }

        $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if ($lines === false) {
            throw new RuntimeException('Unable to read configuration file.');
        }

        foreach ($lines as $line) {
            $trimmed = trim($line);
            if ($trimmed === '' || str_starts_with($trimmed, '#')) {
                continue;
            }
            $pos = strpos($trimmed, '=');
            if ($pos === false) {
                continue;
            }
            $key = trim(substr($trimmed, 0, $pos));
            $val = trim(substr($trimmed, $pos + 1));
            $val = trim($val, "\"'");
            if ($key !== '') {
                self::$values[$key] = $val;
            }
        }
        self::$isLoaded = true;
    }

    public static function get(string $key, ?string $default = null): string
    {
        $fromProcess = getenv($key);
        if ($fromProcess !== false) {
            return $fromProcess;
        }

        if (array_key_exists($key, $_ENV) && is_string($_ENV[$key])) {
            return $_ENV[$key];
        }

        if (array_key_exists($key, self::$values)) {
            return self::$values[$key];
        }

        if ($default !== null) {
            return $default;
        }
        throw new RuntimeException("Missing required configuration key: {$key}");
    }

    public static function reset(): void
    {
        self::$values = [];
        self::$isLoaded = false;
    }
}
