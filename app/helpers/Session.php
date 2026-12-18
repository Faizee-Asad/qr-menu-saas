<?php
declare(strict_types=1);

/**
 * Secure Session Manager
 * Enforces HttpOnly, SameSite, and HTTPS-aware Secure cookie attributes.
 */
final class Session
{
    public static function start(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        $isHttps = self::isHttps();
        $name     = (string) Config::get('session.name', 'menuqr_session');
        $lifetime = (int) Config::get('session.lifetime', 7200);
        $path     = (string) Config::get('session.path', '/');
        $samesite = (string) Config::get('session.samesite', 'Lax');

        session_name($name);
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.gc_maxlifetime', (string) $lifetime);

        $savePath = (string) Config::get('session.save_path', '');
        if ($savePath !== '') {
            if (!is_dir($savePath)) {
                @mkdir($savePath, 0700, true);
            }
            if (is_dir($savePath)) {
                session_save_path($savePath);
            }
        }

        session_set_cookie_params([
            'lifetime' => 0, // Session cookie; idle timeout managed explicitly below
            'path'     => $path,
            'domain'   => '',
            'secure'   => $isHttps,
            'httponly' => true,
            'samesite' => $samesite,
        ]);

        session_start();

        // Enforce server-side idle expiration
        $now = time();
        $lastActivity = $_SESSION['_last_activity'] ?? null;
        if (is_int($lastActivity) && ($now - $lastActivity) > $lifetime) {
            self::destroy();
            session_start();
        }
        $_SESSION['_last_activity'] = $now;
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        self::start();
        return $_SESSION[$key] ?? $default;
    }

    public static function set(string $key, mixed $value): void
    {
        self::start();
        $_SESSION[$key] = $value;
    }

    public static function has(string $key): bool
    {
        self::start();
        return array_key_exists($key, $_SESSION);
    }

    public static function remove(string $key): void
    {
        self::start();
        unset($_SESSION[$key]);
    }

    /**
     * Regenerate session ID (must be called on login/privilege change).
     */
    public static function regenerate(): void
    {
        self::start();
        session_regenerate_id(true);
    }

    public static function destroy(): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            return;
        }

        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                (bool) $params['secure'],
                (bool) $params['httponly']
            );
        }

        session_destroy();
    }

    private static function isHttps(): bool
    {
        if (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off') {
            return true;
        }
        if (isset($_SERVER['SERVER_PORT']) && (int) $_SERVER['SERVER_PORT'] === 443) {
            return true;
        }
        if (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower((string) $_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https') {
            return true;
        }
        return false;
    }
}
