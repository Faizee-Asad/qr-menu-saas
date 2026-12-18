<?php
declare(strict_types=1);

/**
 * CSRF Middleware
 * Verifies CSRF tokens on state-changing requests (POST, PUT, PATCH, DELETE).
 */
final class CsrfMiddleware
{
    public function handle(array $params = []): void
    {
        $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
        if (in_array($method, ['GET', 'HEAD', 'OPTIONS'], true)) {
            return;
        }

        if (!Csrf::verify()) {
            if (is_json_request()) {
                json_response([
                    'ok'    => false,
                    'error' => 'Invalid or expired CSRF token. Please refresh and try again.',
                ], 419);
            }

            Flash::error('Your session token expired. Please submit the form again.');
            $referer = $_SERVER['HTTP_REFERER'] ?? '/';
            redirect($referer);
        }
    }
}
