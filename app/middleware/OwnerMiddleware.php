<?php
declare(strict_types=1);

/**
 * Owner / Restaurant Staff Middleware
 * Enforces authenticated tenant access (role owner or staff + valid restaurant_id).
 */
final class OwnerMiddleware
{
    public function handle(array $params = []): void
    {
        (new AuthMiddleware())->handle($params);

        $role = Auth::role();
        $restaurantId = Auth::restaurantId();

        if (!in_array($role, ['owner', 'staff'], true) || $restaurantId === null) {
            if (Auth::isSuperAdmin()) {
                redirect('/admin');
            }
            abort(403, 'You do not have permission to access the restaurant dashboard.');
        }

        // Enforce expiry lock (allows renewal on /app/billing & payment endpoints only)
        $restaurant = Restaurant::findById($restaurantId);
        if ($restaurant) {
            $subState = Restaurant::subscriptionState($restaurant);
            if ($subState['dashboard_locked']) {
                $path = (string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
                $allowed = str_starts_with($path, '/app/billing')
                    || str_starts_with($path, '/api/payments/')
                    || $path === '/logout';

                if (!$allowed) {
                    if (is_json_request()) {
                        json_response([
                            'ok'    => false,
                            'error' => 'Your subscription has expired. Please renew on the Billing page.',
                        ], 402);
                    }
                    Flash::error($subState['state'] === 'suspended'
                        ? 'Your restaurant account is suspended. Please contact support or review Billing.'
                        : 'Your plan or trial has expired. Please renew to restore your public menu and dashboard.');
                    redirect('/app/billing');
                }
            }
        }
    }
}
