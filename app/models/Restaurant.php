<?php
declare(strict_types=1);

/**
 * Restaurant Model (Tenant)
 */
final class Restaurant extends Model
{
    protected string $table = 'restaurants';

    public static function findById(int $id): ?array
    {
        return Database::fetch(
            'SELECT * FROM restaurants WHERE id = :id LIMIT 1',
            [':id' => $id]
        );
    }

    public static function findBySlug(string $slug): ?array
    {
        return Database::fetch(
            'SELECT * FROM restaurants WHERE slug = :slug LIMIT 1',
            [':slug' => mb_strtolower(trim($slug), 'UTF-8')]
        );
    }

    /**
     * Generate a URL-safe, unique slug from a restaurant name.
     */
    public static function generateUniqueSlug(string $name): string
    {
        $base = mb_strtolower(trim($name), 'UTF-8');
        $base = preg_replace('/[^a-z0-9]+/', '-', $base) ?? '';
        $base = trim($base, '-');

        if ($base === '') {
            $base = 'restaurant';
        }
        $base = substr($base, 0, 90);

        $slug = $base;
        $counter = 2;

        while (self::findBySlug($slug) !== null) {
            $suffix = '-' . $counter;
            $slug = substr($base, 0, 110 - strlen($suffix)) . $suffix;
            $counter++;
        }

        return $slug;
    }

    /**
     * Create a new restaurant in 14-day free trial and attach the Trial subscription if available.
     */
    public static function createWithTrial(int $ownerId, string $name, ?string $phone = null, int $trialDays = 14): int
    {
        $slug      = self::generateUniqueSlug($name);
        $trialEnds = date('Y-m-d H:i:s', strtotime("+{$trialDays} days"));

        $restaurantId = Database::insert(
            'INSERT INTO restaurants (owner_id, name, slug, phone, whatsapp, status, trial_ends_at)
             VALUES (:owner_id, :name, :slug, :phone, :whatsapp, :status, :trial_ends_at)',
            [
                ':owner_id'      => $ownerId,
                ':name'          => trim($name),
                ':slug'          => $slug,
                ':phone'         => $phone !== null && trim($phone) !== '' ? trim($phone) : null,
                ':whatsapp'      => $phone !== null && trim($phone) !== '' ? trim($phone) : null,
                ':status'        => 'trial',
                ':trial_ends_at' => $trialEnds,
            ]
        );

        // Link initial Trial subscription record if the seeded 'trial' plan exists
        $trialPlan = Database::fetch(
            'SELECT id FROM plans WHERE slug = :slug LIMIT 1',
            [':slug' => 'trial']
        );

        if ($trialPlan) {
            Database::insert(
                'INSERT INTO subscriptions (restaurant_id, plan_id, starts_at, ends_at, status, billing_cycle)
                 VALUES (:restaurant_id, :plan_id, NOW(), :ends_at, :status, :billing_cycle)',
                [
                    ':restaurant_id' => $restaurantId,
                    ':plan_id'       => (int) $trialPlan['id'],
                    ':ends_at'       => $trialEnds,
                    ':status'        => 'active',
                    ':billing_cycle' => 'monthly',
                ]
            );
        }

        return $restaurantId;
    }

    public static function isSlugAvailable(string $slug, ?int $excludeId = null): bool
    {
        $slug = mb_strtolower(trim($slug), 'UTF-8');
        if ($excludeId !== null) {
            $row = Database::fetch(
                'SELECT id FROM restaurants WHERE slug = :slug AND id != :id LIMIT 1',
                [':slug' => $slug, ':id' => $excludeId]
            );
            return $row === null;
        }
        return self::findBySlug($slug) === null;
    }

    public static function updateSettings(int $restaurantId, array $data): void
    {
        Database::execute(
            'UPDATE restaurants SET
                name = :name,
                slug = :slug,
                logo = :logo,
                cover_image = :cover_image,
                tagline = :tagline,
                address = :address,
                phone = :phone,
                whatsapp = :whatsapp,
                maps_url = :maps_url,
                social_json = :social_json,
                wifi_name = :wifi_name,
                wifi_pass = :wifi_pass,
                opening_hours_json = :opening_hours_json,
                currency_symbol = :currency_symbol,
                currency_position = :currency_position,
                tax_label = :tax_label,
                service_charge_note = :service_charge_note,
                whatsapp_order_enabled = :whatsapp_order_enabled,
                call_waiter_enabled = :call_waiter_enabled,
                default_lang = :default_lang,
                noindex_enabled = :noindex_enabled
             WHERE id = :id',
            [
                ':id'                     => $restaurantId,
                ':name'                   => $data['name'],
                ':slug'                   => $data['slug'],
                ':logo'                   => $data['logo'],
                ':cover_image'            => $data['cover_image'],
                ':tagline'                => $data['tagline'],
                ':address'                => $data['address'],
                ':phone'                  => $data['phone'],
                ':whatsapp'               => $data['whatsapp'],
                ':maps_url'               => $data['maps_url'],
                ':social_json'            => $data['social_json'],
                ':wifi_name'              => $data['wifi_name'],
                ':wifi_pass'              => $data['wifi_pass'],
                ':opening_hours_json'     => $data['opening_hours_json'],
                ':currency_symbol'        => $data['currency_symbol'],
                ':currency_position'      => $data['currency_position'],
                ':tax_label'              => $data['tax_label'],
                ':service_charge_note'    => $data['service_charge_note'],
                ':whatsapp_order_enabled' => (int) $data['whatsapp_order_enabled'],
                ':call_waiter_enabled'    => (int) $data['call_waiter_enabled'],
                ':default_lang'           => $data['default_lang'],
                ':noindex_enabled'        => (int) $data['noindex_enabled'],
            ]
        );
    }

    public static function updateDesign(int $restaurantId, string $theme, string $primaryColor, string $font): void
    {
        Database::execute(
            'UPDATE restaurants
             SET theme = :theme, primary_color = :primary_color, font = :font
             WHERE id = :id',
            [
                ':id'            => $restaurantId,
                ':theme'         => $theme,
                ':primary_color' => $primaryColor,
                ':font'          => $font,
            ]
        );
    }

    /**
     * Fetch tenant-scoped overview stats and onboarding checklist flags.
     */
    public static function getDashboardSummary(int $restaurantId): array
    {
        $categoriesCount = (int) Database::fetchColumn(
            'SELECT COUNT(*) FROM categories WHERE restaurant_id = :rid',
            [':rid' => $restaurantId]
        );
        $itemsCount = (int) Database::fetchColumn(
            'SELECT COUNT(*) FROM items WHERE restaurant_id = :rid',
            [':rid' => $restaurantId]
        );
        $tablesCount = (int) Database::fetchColumn(
            'SELECT COUNT(*) FROM tables WHERE restaurant_id = :rid',
            [':rid' => $restaurantId]
        );
        $scansToday = (int) Database::fetchColumn(
            "SELECT COUNT(*) FROM scan_logs WHERE restaurant_id = :rid AND event = 'scan' AND created_at >= CURDATE()",
            [':rid' => $restaurantId]
        );

        return [
            'categories_count' => $categoriesCount,
            'items_count'      => $itemsCount,
            'tables_count'     => $tablesCount,
            'scans_today'      => $scansToday,
        ];
    }

    /**
     * Compute subscription state including 3-day grace period.
     *
     * @return array{state: string, ends_at: ?string, grace_ends_at: ?string, days_remaining: int, dashboard_locked: bool}
     */
    public static function subscriptionState(array $restaurant): array
    {
        $status = (string) ($restaurant['status'] ?? 'trial');
        if ($status === 'suspended') {
            return [
                'state'            => 'suspended',
                'ends_at'          => null,
                'grace_ends_at'    => null,
                'days_remaining'   => 0,
                'dashboard_locked' => true,
            ];
        }

        if ($status === 'expired') {
            return [
                'state'            => 'expired',
                'ends_at'          => $restaurant['trial_ends_at'] ?? null,
                'grace_ends_at'    => null,
                'days_remaining'   => 0,
                'dashboard_locked' => true,
            ];
        }

        $graceDays = 3;
        try {
            $g = Database::fetchColumn('SELECT value FROM settings WHERE `key` = :k LIMIT 1', [':k' => 'grace_days']);
            if (is_numeric($g) && (int) $g >= 0) {
                $graceDays = (int) $g;
            }
        } catch (Throwable $e) {
            $graceDays = 3;
        }

        $endsAt = null;
        if ($status === 'trial') {
            $endsAt = $restaurant['trial_ends_at'] ?? null;
        } elseif ($status === 'active') {
            $sub = Database::fetch(
                "SELECT ends_at FROM subscriptions
                 WHERE restaurant_id = :rid AND status = 'active'
                 ORDER BY ends_at DESC
                 LIMIT 1",
                [':rid' => (int) $restaurant['id']]
            );
            $endsAt = $sub['ends_at'] ?? null;
        }

        if (empty($endsAt)) {
            return [
                'state'            => $status,
                'ends_at'          => null,
                'grace_ends_at'    => null,
                'days_remaining'   => 0,
                'dashboard_locked' => false,
            ];
        }

        $now        = time();
        $endTs      = strtotime((string) $endsAt);
        $graceEndTs = $endTs + ($graceDays * 86400);

        if ($now <= $endTs) {
            return [
                'state'            => $status,
                'ends_at'          => (string) $endsAt,
                'grace_ends_at'    => date('Y-m-d H:i:s', $graceEndTs),
                'days_remaining'   => max(0, (int) ceil(($endTs - $now) / 86400)),
                'dashboard_locked' => false,
            ];
        }

        if ($now <= $graceEndTs) {
            return [
                'state'            => 'grace',
                'ends_at'          => (string) $endsAt,
                'grace_ends_at'    => date('Y-m-d H:i:s', $graceEndTs),
                'days_remaining'   => max(0, (int) ceil(($graceEndTs - $now) / 86400)),
                'dashboard_locked' => false,
            ];
        }

        return [
            'state'            => 'expired',
            'ends_at'          => (string) $endsAt,
            'grace_ends_at'    => date('Y-m-d H:i:s', $graceEndTs),
            'days_remaining'   => 0,
            'dashboard_locked' => true,
        ];
    }

    /**
     * Check whether a restaurant's public menu is currently accessible (with 3-day grace period).
     */
    public static function isPubliclyAccessible(array $restaurant): bool
    {
        $subState = self::subscriptionState($restaurant);
        return !$subState['dashboard_locked'];
    }

    /**
     * Resolve a table query parameter (?t=...) by token or table label/number.
     */
    public static function resolveTable(int $restaurantId, string $tableParam): ?array
    {
        $clean = trim($tableParam);
        if ($clean === '') {
            return null;
        }

        $table = Database::fetch(
            'SELECT id, label, token FROM tables WHERE restaurant_id = :rid AND token = :token LIMIT 1',
            [':rid' => $restaurantId, ':token' => $clean]
        );
        if ($table) {
            return $table;
        }

        // Also match numeric shorthand (?t=5 -> "Table 5" or "5")
        return Database::fetch(
            'SELECT id, label, token FROM tables
             WHERE restaurant_id = :rid AND (label = :exact OR label = :prefixed)
             LIMIT 1',
            [
                ':rid'      => $restaurantId,
                ':exact'    => $clean,
                ':prefixed' => 'Table ' . $clean,
            ]
        );
    }

    /**
     * Build (or read from file cache) the complete public menu dataset for a restaurant.
     */
    public static function getPublicMenuPayload(int $restaurantId): array
    {
        $cached = MenuCache::get($restaurantId);
        if ($cached !== null) {
            return $cached;
        }

        $categories = Database::fetchAll(
            'SELECT id, name, name_alt, image, sort_order, available_from, available_to
             FROM categories
             WHERE restaurant_id = :rid AND is_active = 1
             ORDER BY sort_order ASC, id ASC',
            [':rid' => $restaurantId]
        );

        $items = Database::fetchAll(
            'SELECT id, category_id, name, name_alt, description, description_alt, price, image,
                    food_type, spice_level, tags_json, is_soldout, sort_order
             FROM items
             WHERE restaurant_id = :rid AND is_active = 1
             ORDER BY sort_order ASC, id ASC',
            [':rid' => $restaurantId]
        );

        $variantsByItem = [];
        $addonGroupIdsByItem = [];
        $addonGroupsMap = [];

        if ($items !== []) {
            $itemIds = array_map(static fn (array $i): int => (int) $i['id'], $items);
            $ph = implode(',', array_fill(0, count($itemIds), '?'));

            $variants = Database::fetchAll(
                "SELECT id, item_id, label, price FROM item_variants WHERE item_id IN ({$ph}) ORDER BY sort_order ASC, id ASC",
                $itemIds
            );
            foreach ($variants as $v) {
                $variantsByItem[(int) $v['item_id']][] = [
                    'id'    => (int) $v['id'],
                    'label' => $v['label'],
                    'price' => (float) $v['price'],
                ];
            }

            $iagRows = Database::fetchAll(
                "SELECT item_id, group_id FROM item_addon_groups WHERE item_id IN ({$ph})",
                $itemIds
            );
            foreach ($iagRows as $row) {
                $addonGroupIdsByItem[(int) $row['item_id']][] = (int) $row['group_id'];
            }

            $allGroups = AddonGroup::allWithAddons($restaurantId);
            foreach ($allGroups as $g) {
                $addonGroupsMap[(int) $g['id']] = [
                    'id'         => (int) $g['id'],
                    'name'       => $g['name'],
                    'min_select' => (int) $g['min_select'],
                    'max_select' => (int) $g['max_select'],
                    'addons'     => array_map(static fn (array $a): array => [
                        'id'    => (int) $a['id'],
                        'name'  => $a['name'],
                        'price' => (float) $a['price'],
                    ], $g['addons']),
                ];
            }
        }

        $hasVariantsAddon = PlanGuard::hasFeature($restaurantId, 'variants_addons');
        $hasMultiLang     = PlanGuard::hasFeature($restaurantId, 'multi_language');
        $removeBranding   = PlanGuard::hasFeature($restaurantId, 'remove_branding');

        $itemsByCategory = [];
        foreach ($items as $item) {
            $iid = (int) $item['id'];
            $itemVariants = $hasVariantsAddon ? ($variantsByItem[$iid] ?? []) : [];
            $itemGroups = [];
            if ($hasVariantsAddon && !empty($addonGroupIdsByItem[$iid])) {
                foreach ($addonGroupIdsByItem[$iid] as $gid) {
                    if (isset($addonGroupsMap[$gid])) {
                        $itemGroups[] = $addonGroupsMap[$gid];
                    }
                }
            }

            $itemsByCategory[(int) $item['category_id']][] = [
                'id'              => $iid,
                'category_id'     => (int) $item['category_id'],
                'name'            => $item['name'],
                'name_alt'        => $hasMultiLang ? $item['name_alt'] : null,
                'description'     => $item['description'],
                'description_alt' => $hasMultiLang ? $item['description_alt'] : null,
                'price'           => (float) $item['price'],
                'image'           => $item['image'],
                'food_type'       => $item['food_type'],
                'spice_level'     => $item['spice_level'],
                'tags'            => json_decode((string) ($item['tags_json'] ?? '[]'), true) ?: [],
                'is_soldout'      => ((int) $item['is_soldout']) === 1,
                'variants'        => $itemVariants,
                'addon_groups'    => $itemGroups,
            ];
        }

        $structuredCategories = [];
        foreach ($categories as $cat) {
            $cid = (int) $cat['id'];
            $catItems = $itemsByCategory[$cid] ?? [];
            if ($catItems === []) {
                continue;
            }
            $structuredCategories[] = [
                'id'             => $cid,
                'name'           => $cat['name'],
                'name_alt'       => $hasMultiLang ? $cat['name_alt'] : null,
                'image'          => $cat['image'],
                'available_from' => $cat['available_from'],
                'available_to'   => $cat['available_to'],
                'items'          => $catItems,
            ];
        }

        $payload = [
            'categories'      => $structuredCategories,
            'has_multi_lang'  => $hasMultiLang,
            'remove_branding' => $removeBranding,
        ];

        MenuCache::put($restaurantId, $payload);
        return $payload;
    }
}
