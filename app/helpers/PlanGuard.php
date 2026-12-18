<?php
declare(strict_types=1);

/**
 * Central Plan & Feature Guard (PRD §8)
 * Enforces plan limits and feature flags server-side for every tenant.
 */
final class PlanGuard
{
    private static array $planCache = [];

    /**
     * Resolve the active plan for a restaurant (falls back to 'trial' plan).
     */
    public static function currentPlan(int $restaurantId): array
    {
        if (isset(self::$planCache[$restaurantId])) {
            return self::$planCache[$restaurantId];
        }

        $plan = Database::fetch(
            "SELECT p.*
             FROM subscriptions s
             INNER JOIN plans p ON p.id = s.plan_id
             WHERE s.restaurant_id = :rid
               AND s.status = 'active'
               AND s.ends_at >= NOW()
             ORDER BY s.ends_at DESC
             LIMIT 1",
            [':rid' => $restaurantId]
        );

        if (!$plan) {
            $plan = Database::fetch(
                "SELECT * FROM plans WHERE slug = 'trial' LIMIT 1"
            );
        }

        if (!$plan) {
            $plan = [
                'id'            => 0,
                'name'          => 'Trial',
                'slug'          => 'trial',
                'limits_json'   => '{"items":50,"categories":10,"tables":5}',
                'features_json' => '{"images":true,"variants_addons":false,"whatsapp_order":true,"analytics":"basic","multi_language":false,"remove_branding":false,"custom_domain":false}',
            ];
        }

        $plan['limits']   = json_decode((string) ($plan['limits_json'] ?? '{}'), true) ?: [];
        $plan['features'] = json_decode((string) ($plan['features_json'] ?? '{}'), true) ?: [];

        self::$planCache[$restaurantId] = $plan;
        return $plan;
    }

    public static function limit(int $restaurantId, string $key): int
    {
        $plan = self::currentPlan($restaurantId);
        return (int) ($plan['limits'][$key] ?? 0);
    }

    public static function hasFeature(int $restaurantId, string $feature): bool
    {
        $plan = self::currentPlan($restaurantId);
        return !empty($plan['features'][$feature]);
    }

    /**
     * @return array{allowed: bool, current: int, limit: int, message: string}
     */
    public static function checkCategoryLimit(int $restaurantId, int $additional = 1): array
    {
        $limit   = self::limit($restaurantId, 'categories');
        $current = (int) Database::fetchColumn(
            'SELECT COUNT(*) FROM categories WHERE restaurant_id = :rid',
            [':rid' => $restaurantId]
        );

        if ($limit === -1 || ($current + $additional) <= $limit) {
            return ['allowed' => true, 'current' => $current, 'limit' => $limit, 'message' => ''];
        }

        $plan = self::currentPlan($restaurantId);
        return [
            'allowed' => false,
            'current' => $current,
            'limit'   => $limit,
            'message' => "Your {$plan['name']} plan allows up to {$limit} categories. Please upgrade your plan to add more.",
        ];
    }

    /**
     * @return array{allowed: bool, current: int, limit: int, message: string}
     */
    public static function checkItemLimit(int $restaurantId, int $additional = 1): array
    {
        $limit   = self::limit($restaurantId, 'items');
        $current = (int) Database::fetchColumn(
            'SELECT COUNT(*) FROM items WHERE restaurant_id = :rid',
            [':rid' => $restaurantId]
        );

        if ($limit === -1 || ($current + $additional) <= $limit) {
            return ['allowed' => true, 'current' => $current, 'limit' => $limit, 'message' => ''];
        }

        $plan = self::currentPlan($restaurantId);
        return [
            'allowed' => false,
            'current' => $current,
            'limit'   => $limit,
            'message' => "Your {$plan['name']} plan allows up to {$limit} menu items. Please upgrade your plan to add more.",
        ];
    }

    /**
     * @return array{allowed: bool, current: int, limit: int, message: string}
     */
    public static function checkTableLimit(int $restaurantId, int $desiredTotal): array
    {
        $limit   = self::limit($restaurantId, 'tables');
        $current = (int) Database::fetchColumn(
            'SELECT COUNT(*) FROM tables WHERE restaurant_id = :rid',
            [':rid' => $restaurantId]
        );

        if ($limit === -1 || $desiredTotal <= $limit) {
            return ['allowed' => true, 'current' => $current, 'limit' => $limit, 'message' => ''];
        }

        $plan = self::currentPlan($restaurantId);
        return [
            'allowed' => false,
            'current' => $current,
            'limit'   => $limit,
            'message' => "Your {$plan['name']} plan allows up to {$limit} table QR codes. Please upgrade your plan to add more.",
        ];
    }
}
