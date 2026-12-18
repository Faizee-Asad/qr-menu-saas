<?php
declare(strict_types=1);

/**
 * Per-Restaurant Public Menu File Cache (PRD §12)
 * Stores serialized public menu payloads in /storage/cache/ and invalidates on menu/settings edits.
 */
final class MenuCache
{
    private const TTL_SECONDS = 3600; // 1 hour safety TTL

    public static function get(int $restaurantId): ?array
    {
        $path = self::filePath($restaurantId);
        if (!is_file($path)) {
            return null;
        }

        $mtime = @filemtime($path);
        if ($mtime === false || (time() - $mtime) > self::TTL_SECONDS) {
            @unlink($path);
            return null;
        }

        $raw = @file_get_contents($path);
        if ($raw === false || $raw === '') {
            return null;
        }

        $decoded = json_decode($raw, true);
        return is_array($decoded) ? $decoded : null;
    }

    public static function put(int $restaurantId, array $payload): void
    {
        $cacheDir = self::cacheDir();
        if (!is_dir($cacheDir)) {
            @mkdir($cacheDir, 0755, true);
        }

        $encoded = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($encoded !== false) {
            @file_put_contents(self::filePath($restaurantId), $encoded, LOCK_EX);
        }
    }

    public static function forget(int $restaurantId): void
    {
        $path = self::filePath($restaurantId);
        if (is_file($path)) {
            @unlink($path);
        }
    }

    private static function cacheDir(): string
    {
        return rtrim((string) Config::get('paths.cache', dirname(__DIR__, 2) . '/storage/cache'), '/\\');
    }

    private static function filePath(int $restaurantId): string
    {
        return self::cacheDir() . '/menu_' . $restaurantId . '.json';
    }
}
