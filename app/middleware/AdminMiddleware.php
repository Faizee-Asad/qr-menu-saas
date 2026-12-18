<?php
declare(strict_types=1);

/**
 * Super Admin Middleware
 * Enforces super_admin role.
 */
final class AdminMiddleware
{
    public function handle(array $params = []): void
    {
        (new AuthMiddleware())->handle($params);

        if (!Auth::isSuperAdmin()) {
            abort(403, 'Super Admin access is required.');
        }
    }
}
