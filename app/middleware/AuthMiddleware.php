<?php
declare(strict_types=1);

/**
 * Auth Middleware
 * Ensures the request has a valid authenticated active user.
 */
final class AuthMiddleware
{
    public function handle(array $params = []): void
    {
        if (Auth::check()) {
            return;
        }

        if (is_json_request()) {
            json_response([
                'ok'    => false,
                'error' => 'Authentication required.',
            ], 401);
        }

        $requestUri = $_SERVER['REQUEST_URI'] ?? '/app';
        $path = (string) parse_url($requestUri, PHP_URL_PATH);
        if ($path !== '' && $path !== '/login' && $path !== '/logout') {
            Session::set('_intended_url', $requestUri);
        }

        Flash::warning('Please sign in to continue.');
        redirect('/login');
    }
}
