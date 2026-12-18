<?php
declare(strict_types=1);

/**
 * Authentication Session Context Helper
 * Stores and retrieves the authenticated user & tenant restaurant strictly from session.
 */
final class Auth
{
    private const SESSION_USER_KEY = 'auth_user_id';
    private const SESSION_ROLE_KEY = 'auth_user_role';
    private const SESSION_RESTAURANT_KEY = 'auth_restaurant_id';
    private const SESSION_IMPERSONATOR_KEY = 'auth_impersonator_id';

    private static ?array $cachedUser = null;

    /**
     * Log in a user, regenerate session ID, and rotate CSRF token.
     */
    public static function login(array $user): void
    {
        Session::regenerate();
        Csrf::rotate();

        Session::set(self::SESSION_USER_KEY, (int) $user['id']);
        Session::set(self::SESSION_ROLE_KEY, (string) $user['role']);
        Session::set(
            self::SESSION_RESTAURANT_KEY,
            isset($user['restaurant_id']) && $user['restaurant_id'] !== null ? (int) $user['restaurant_id'] : null
        );

        self::$cachedUser = $user;
    }

    /**
     * Log out the current user and clear session state.
     */
    public static function logout(): void
    {
        self::$cachedUser = null;
        Session::destroy();
    }

    public static function check(): bool
    {
        return self::id() !== null && self::user() !== null;
    }

    public static function id(): ?int
    {
        $id = Session::get(self::SESSION_USER_KEY);
        return is_numeric($id) && (int) $id > 0 ? (int) $id : null;
    }

    public static function role(): ?string
    {
        $user = self::user();
        return $user ? (string) $user['role'] : null;
    }

    /**
     * Always resolve tenant restaurant_id from the authenticated session/user, never from request input.
     */
    public static function restaurantId(): ?int
    {
        $user = self::user();
        if (!$user || $user['restaurant_id'] === null) {
            return null;
        }
        return (int) $user['restaurant_id'];
    }

    public static function isSuperAdmin(): bool
    {
        return self::role() === 'super_admin';
    }

    public static function isOwner(): bool
    {
        return self::role() === 'owner';
    }

    public static function isImpersonating(): bool
    {
        return Session::get(self::SESSION_IMPERSONATOR_KEY) !== null;
    }

    public static function impersonatorId(): ?int
    {
        $id = Session::get(self::SESSION_IMPERSONATOR_KEY);
        return is_numeric($id) && (int) $id > 0 ? (int) $id : null;
    }

    /**
     * Allow a Super Admin to impersonate a restaurant owner without losing their admin return ID.
     */
    public static function startImpersonation(int $adminUserId, array $targetOwner): void
    {
        self::login($targetOwner);
        Session::set(self::SESSION_IMPERSONATOR_KEY, $adminUserId);
    }

    /**
     * Exit impersonation and restore the original Super Admin session.
     */
    public static function stopImpersonation(array $adminUser): void
    {
        Session::remove(self::SESSION_IMPERSONATOR_KEY);
        self::login($adminUser);
    }

    /**
     * Fetch the current active user record from DB (cached for current request).
     */
    public static function user(): ?array
    {
        $userId = self::id();
        if ($userId === null) {
            return null;
        }

        if (self::$cachedUser !== null && (int) self::$cachedUser['id'] === $userId) {
            return self::$cachedUser;
        }

        try {
            $user = Database::fetch(
                'SELECT id, restaurant_id, name, email, phone, role, email_verified_at, last_login_at, status
                 FROM users
                 WHERE id = :id
                 LIMIT 1',
                [':id' => $userId]
            );
        } catch (Throwable $e) {
            app_log('error', 'Failed to load authenticated user', ['error' => $e->getMessage()]);
            return null;
        }

        if (!$user || $user['status'] !== 'active') {
            self::logout();
            return null;
        }

        self::$cachedUser = $user;
        return $user;
    }

    public static function clearCache(): void
    {
        self::$cachedUser = null;
    }
}
