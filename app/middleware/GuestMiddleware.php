<?php
declare(strict_types=1);

/**
 * Guest Middleware
 * Redirects already-authenticated users away from login/signup pages.
 */
final class GuestMiddleware
{
    public function handle(array $params = []): void
    {
        if (!Auth::check()) {
            return;
        }

        if (Auth::isSuperAdmin()) {
            redirect('/admin');
        }

        redirect('/app');
    }
}
