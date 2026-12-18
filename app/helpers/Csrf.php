<?php
declare(strict_types=1);

/**
 * CSRF Protection Helper
 * Generates and verifies per-session cryptographically random tokens.
 */
final class Csrf
{
    private const SESSION_KEY = '_csrf_token';

    public static function token(): string
    {
        $token = Session::get(self::SESSION_KEY);
        if (!is_string($token) || strlen($token) < 32) {
            $token = bin2hex(random_bytes(32));
            Session::set(self::SESSION_KEY, $token);
        }
        return $token;
    }

    public static function fieldName(): string
    {
        return (string) Config::get('security.csrf_token_name', '_csrf_token');
    }

    /**
     * Render a hidden HTML input with the CSRF token.
     */
    public static function field(): string
    {
        $name  = htmlspecialchars(self::fieldName(), ENT_QUOTES, 'UTF-8');
        $value = htmlspecialchars(self::token(), ENT_QUOTES, 'UTF-8');
        return '<input type="hidden" name="' . $name . '" value="' . $value . '">';
    }

    /**
     * Render a meta tag for JS fetch() calls.
     */
    public static function meta(): string
    {
        $value = htmlspecialchars(self::token(), ENT_QUOTES, 'UTF-8');
        return '<meta name="csrf-token" content="' . $value . '">';
    }

    /**
     * Verify token from POST body or X-CSRF-Token header.
     */
    public static function verify(?string $provided = null): bool
    {
        $expected = Session::get(self::SESSION_KEY);
        if (!is_string($expected) || $expected === '') {
            return false;
        }

        if ($provided === null) {
            $field = self::fieldName();
            $provided = $_POST[$field] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null);
        }

        if (!is_string($provided) || $provided === '') {
            return false;
        }

        return hash_equals($expected, $provided);
    }

    /**
     * Rotate CSRF token (call after login or sensitive actions).
     */
    public static function rotate(): string
    {
        $token = bin2hex(random_bytes(32));
        Session::set(self::SESSION_KEY, $token);
        return $token;
    }
}
