<?php
declare(strict_types=1);

/**
 * Configuration Registry
 * Loads config/config.php once and exposes dot-notation access.
 */
final class Config
{
    private static array $items = [];
    private static bool $loaded = false;

    public static function load(string $path): void
    {
        if (!is_file($path)) {
            throw new RuntimeException("Configuration file not found: {$path}");
        }

        $data = require $path;
        if (!is_array($data)) {
            throw new RuntimeException('Configuration file must return an array.');
        }

        self::$items = $data;
        self::$loaded = true;
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        if (!self::$loaded) {
            throw new RuntimeException('Config has not been loaded.');
        }

        $segments = explode('.', $key);
        $value = self::$items;

        foreach ($segments as $segment) {
            if (!is_array($value) || !array_key_exists($segment, $value)) {
                return $default;
            }
            $value = $value[$segment];
        }

        return $value;
    }

    public static function all(): array
    {
        return self::$items;
    }
}
