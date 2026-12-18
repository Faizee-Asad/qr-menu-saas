<?php
declare(strict_types=1);

/**
 * Flash Message Helper
 * Stores one-time status messages across redirects.
 */
final class Flash
{
    private const SESSION_KEY = '_flash';
    private const OLD_KEY     = '_old_input';
    private const ERRORS_KEY  = '_flash_errors';

    public static function set(string $type, string $message): void
    {
        $messages = Session::get(self::SESSION_KEY, []);
        if (!is_array($messages)) {
            $messages = [];
        }
        $messages[] = [
            'type'    => $type,
            'message' => $message,
        ];
        Session::set(self::SESSION_KEY, $messages);
    }

    public static function success(string $message): void
    {
        self::set('success', $message);
    }

    public static function error(string $message): void
    {
        self::set('error', $message);
    }

    public static function warning(string $message): void
    {
        self::set('warning', $message);
    }

    public static function info(string $message): void
    {
        self::set('info', $message);
    }

    public static function hasMessages(): bool
    {
        $messages = Session::get(self::SESSION_KEY, []);
        return is_array($messages) && count($messages) > 0;
    }

    /**
     * Retrieve and clear all flash messages.
     *
     * @return array<int, array{type: string, message: string}>
     */
    public static function consume(): array
    {
        $messages = Session::get(self::SESSION_KEY, []);
        Session::remove(self::SESSION_KEY);
        return is_array($messages) ? $messages : [];
    }

    /**
     * Store old form input (excluding passwords/tokens) for re-populating forms.
     */
    public static function setOldInput(array $input): void
    {
        unset($input['password'], $input['password_confirmation'], $input['_csrf_token']);
        Session::set(self::OLD_KEY, $input);
    }

    public static function old(string $key, mixed $default = ''): mixed
    {
        $old = Session::get(self::OLD_KEY, []);
        return is_array($old) && array_key_exists($key, $old) ? $old[$key] : $default;
    }

    public static function clearOldInput(): void
    {
        Session::remove(self::OLD_KEY);
    }

    public static function setErrors(array $errors): void
    {
        Session::set(self::ERRORS_KEY, $errors);
    }

    public static function errors(): array
    {
        $errors = Session::get(self::ERRORS_KEY, []);
        return is_array($errors) ? $errors : [];
    }

    public static function consumeErrors(): array
    {
        $errors = self::errors();
        Session::remove(self::ERRORS_KEY);
        return $errors;
    }
}
