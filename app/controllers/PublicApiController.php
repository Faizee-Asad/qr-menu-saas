<?php
declare(strict_types=1);

/**
 * Public Customer API Controller
 * Handles rate-limited tracking beacons (/api/track) and Call Waiter (/api/call-waiter).
 */
final class PublicApiController extends Controller
{
    public function track(array $params = []): void
    {
        if (!RateLimiter::hit('track')) {
            $this->json(['ok' => false, 'error' => 'Rate limit exceeded.'], 429);
        }

        $input        = $this->readPayload();
        $restaurantId = (int) ($input['restaurant_id'] ?? 0);
        $event        = trim((string) ($input['event'] ?? 'scan'));

        if ($restaurantId <= 0 || !in_array($event, ['scan', 'item_view', 'whatsapp_order'], true)) {
            $this->json(['ok' => false, 'error' => 'Invalid tracking payload.'], 422);
        }

        $restaurant = Restaurant::findById($restaurantId);
        if (!$restaurant || !Restaurant::isPubliclyAccessible($restaurant)) {
            $this->json(['ok' => false, 'error' => 'Restaurant unavailable.'], 404);
        }

        $tableId = $this->resolveOptionalTableId($restaurantId, $input);
        $itemId  = $this->resolveOptionalItemId($restaurantId, $input);

        ScanLog::record($restaurantId, $event, $tableId, $itemId);
        $this->json(['ok' => true]);
    }

    public function callWaiter(array $params = []): void
    {
        if (!RateLimiter::hit('call_waiter')) {
            $this->json(['ok' => false, 'error' => 'Waiter already notified recently. Please wait a moment.'], 429);
        }

        $input        = $this->readPayload();
        $restaurantId = (int) ($input['restaurant_id'] ?? 0);

        if ($restaurantId <= 0) {
            $this->json(['ok' => false, 'error' => 'Invalid restaurant.'], 422);
        }

        $restaurant = Restaurant::findById($restaurantId);
        if (!$restaurant || !Restaurant::isPubliclyAccessible($restaurant)) {
            $this->json(['ok' => false, 'error' => 'Restaurant unavailable.'], 404);
        }

        if (empty($restaurant['call_waiter_enabled'])) {
            $this->json(['ok' => false, 'error' => 'Call Waiter is disabled for this restaurant.'], 403);
        }

        $tableId = $this->resolveOptionalTableId($restaurantId, $input);
        ScanLog::record($restaurantId, 'call_waiter', $tableId, null);

        $this->json([
            'ok'      => true,
            'message' => 'Waiter has been notified! Someone will assist you shortly.',
        ]);
    }

    private function readPayload(): array
    {
        $json = json_input();
        return $json !== [] ? $json : $_POST;
    }

    private function resolveOptionalTableId(int $restaurantId, array $input): ?int
    {
        if (!empty($input['table_id'])) {
            $table = DiningTable::findForRestaurant((int) $input['table_id'], $restaurantId);
            return $table ? (int) $table['id'] : null;
        }
        if (!empty($input['table_token'])) {
            $table = Restaurant::resolveTable($restaurantId, (string) $input['table_token']);
            return $table ? (int) $table['id'] : null;
        }
        return null;
    }

    private function resolveOptionalItemId(int $restaurantId, array $input): ?int
    {
        if (empty($input['item_id'])) {
            return null;
        }
        $item = Database::fetch(
            'SELECT id FROM items WHERE id = :id AND restaurant_id = :rid LIMIT 1',
            [':id' => (int) $input['item_id'], ':rid' => $restaurantId]
        );
        return $item ? (int) $item['id'] : null;
    }
}
