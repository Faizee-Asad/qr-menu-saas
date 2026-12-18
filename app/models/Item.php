<?php
declare(strict_types=1);

/**
 * Menu Item Model (Tenant-isolated, supports Variants & Add-on Groups)
 */
final class Item extends Model
{
    protected string $table = 'items';

    public static function listForRestaurant(int $restaurantId, array $filters = []): array
    {
        $sql = 'SELECT i.*, c.name AS category_name,
                       (SELECT COUNT(*) FROM item_variants v WHERE v.item_id = i.id) AS variants_count,
                       (SELECT COUNT(*) FROM item_addon_groups iag WHERE iag.item_id = i.id) AS addon_groups_count
                FROM items i
                INNER JOIN categories c ON c.id = i.category_id AND c.restaurant_id = i.restaurant_id
                WHERE i.restaurant_id = :rid';
        $params = [':rid' => $restaurantId];

        if (!empty($filters['category_id'])) {
            $sql .= ' AND i.category_id = :category_id';
            $params[':category_id'] = (int) $filters['category_id'];
        }

        if (!empty($filters['food_type']) && in_array($filters['food_type'], ['veg', 'nonveg', 'egg'], true)) {
            $sql .= ' AND i.food_type = :food_type';
            $params[':food_type'] = $filters['food_type'];
        }

        if (isset($filters['status']) && $filters['status'] !== '') {
            if ($filters['status'] === 'active') {
                $sql .= ' AND i.is_active = 1';
            } elseif ($filters['status'] === 'hidden') {
                $sql .= ' AND i.is_active = 0';
            } elseif ($filters['status'] === 'soldout') {
                $sql .= ' AND i.is_soldout = 1';
            }
        }

        if (!empty($filters['search'])) {
            $sql .= ' AND (i.name LIKE :search OR i.description LIKE :search_desc)';
            $term = '%' . trim((string) $filters['search']) . '%';
            $params[':search'] = $term;
            $params[':search_desc'] = $term;
        }

        $sql .= ' ORDER BY c.sort_order ASC, i.sort_order ASC, i.id ASC';

        return Database::fetchAll($sql, $params);
    }

    public static function findForRestaurant(int $id, int $restaurantId): ?array
    {
        $item = Database::fetch(
            'SELECT * FROM items WHERE id = :id AND restaurant_id = :rid LIMIT 1',
            [':id' => $id, ':rid' => $restaurantId]
        );
        if (!$item) {
            return null;
        }

        $item['variants'] = Database::fetchAll(
            'SELECT * FROM item_variants WHERE item_id = :item_id ORDER BY sort_order ASC, id ASC',
            [':item_id' => $id]
        );

        $addonRows = Database::fetchAll(
            'SELECT group_id FROM item_addon_groups WHERE item_id = :item_id',
            [':item_id' => $id]
        );
        $item['addon_group_ids'] = array_map(static fn (array $r): int => (int) $r['group_id'], $addonRows);
        $item['tags'] = json_decode((string) ($item['tags_json'] ?? '[]'), true) ?: [];

        return $item;
    }

    public static function nextSortOrder(int $restaurantId, int $categoryId): int
    {
        $max = Database::fetchColumn(
            'SELECT COALESCE(MAX(sort_order), 0) FROM items WHERE restaurant_id = :rid AND category_id = :cid',
            [':rid' => $restaurantId, ':cid' => $categoryId]
        );
        return ((int) $max) + 1;
    }

    public static function create(int $restaurantId, array $data, array $variants = [], array $addonGroupIds = []): int
    {
        Database::beginTransaction();
        try {
            $itemId = Database::insert(
                'INSERT INTO items (
                    restaurant_id, category_id, name, name_alt, description, description_alt,
                    price, image, food_type, spice_level, tags_json, is_active, is_soldout, sort_order
                 ) VALUES (
                    :rid, :category_id, :name, :name_alt, :description, :description_alt,
                    :price, :image, :food_type, :spice_level, :tags_json, :is_active, :is_soldout, :sort_order
                 )',
                [
                    ':rid'             => $restaurantId,
                    ':category_id'     => (int) $data['category_id'],
                    ':name'            => $data['name'],
                    ':name_alt'        => $data['name_alt'] ?? null,
                    ':description'     => $data['description'] ?? null,
                    ':description_alt' => $data['description_alt'] ?? null,
                    ':price'           => number_format((float) $data['price'], 2, '.', ''),
                    ':image'           => $data['image'] ?? null,
                    ':food_type'       => $data['food_type'] ?? 'veg',
                    ':spice_level'     => $data['spice_level'] ?? 'none',
                    ':tags_json'       => $data['tags_json'] ?? null,
                    ':is_active'       => isset($data['is_active']) ? (int) $data['is_active'] : 1,
                    ':is_soldout'      => isset($data['is_soldout']) ? (int) $data['is_soldout'] : 0,
                    ':sort_order'      => $data['sort_order'] ?? self::nextSortOrder($restaurantId, (int) $data['category_id']),
                ]
            );

            self::syncVariants($itemId, $variants);
            self::syncAddonGroups($itemId, $restaurantId, $addonGroupIds);

            Database::commit();
            return $itemId;
        } catch (Throwable $e) {
            if (Database::connection()->inTransaction()) {
                Database::rollBack();
            }
            throw $e;
        }
    }

    public static function update(int $id, int $restaurantId, array $data, array $variants = [], array $addonGroupIds = []): void
    {
        Database::beginTransaction();
        try {
            Database::execute(
                'UPDATE items SET
                    category_id = :category_id,
                    name = :name,
                    name_alt = :name_alt,
                    description = :description,
                    description_alt = :description_alt,
                    price = :price,
                    image = :image,
                    food_type = :food_type,
                    spice_level = :spice_level,
                    tags_json = :tags_json,
                    is_active = :is_active,
                    is_soldout = :is_soldout
                 WHERE id = :id AND restaurant_id = :rid',
                [
                    ':id'              => $id,
                    ':rid'             => $restaurantId,
                    ':category_id'     => (int) $data['category_id'],
                    ':name'            => $data['name'],
                    ':name_alt'        => $data['name_alt'] ?? null,
                    ':description'     => $data['description'] ?? null,
                    ':description_alt' => $data['description_alt'] ?? null,
                    ':price'           => number_format((float) $data['price'], 2, '.', ''),
                    ':image'           => $data['image'] ?? null,
                    ':food_type'       => $data['food_type'] ?? 'veg',
                    ':spice_level'     => $data['spice_level'] ?? 'none',
                    ':tags_json'       => $data['tags_json'] ?? null,
                    ':is_active'       => isset($data['is_active']) ? (int) $data['is_active'] : 1,
                    ':is_soldout'      => isset($data['is_soldout']) ? (int) $data['is_soldout'] : 0,
                ]
            );

            self::syncVariants($id, $variants);
            self::syncAddonGroups($id, $restaurantId, $addonGroupIds);

            Database::commit();
        } catch (Throwable $e) {
            if (Database::connection()->inTransaction()) {
                Database::rollBack();
            }
            throw $e;
        }
    }

    public static function toggleActive(int $id, int $restaurantId): ?int
    {
        $item = Database::fetch(
            'SELECT is_active FROM items WHERE id = :id AND restaurant_id = :rid LIMIT 1',
            [':id' => $id, ':rid' => $restaurantId]
        );
        if (!$item) {
            return null;
        }

        $next = ((int) $item['is_active']) === 1 ? 0 : 1;
        Database::execute(
            'UPDATE items SET is_active = :val WHERE id = :id AND restaurant_id = :rid',
            [':val' => $next, ':id' => $id, ':rid' => $restaurantId]
        );
        return $next;
    }

    public static function toggleSoldout(int $id, int $restaurantId): ?int
    {
        $item = Database::fetch(
            'SELECT is_soldout FROM items WHERE id = :id AND restaurant_id = :rid LIMIT 1',
            [':id' => $id, ':rid' => $restaurantId]
        );
        if (!$item) {
            return null;
        }

        $next = ((int) $item['is_soldout']) === 1 ? 0 : 1;
        Database::execute(
            'UPDATE items SET is_soldout = :val WHERE id = :id AND restaurant_id = :rid',
            [':val' => $next, ':id' => $id, ':rid' => $restaurantId]
        );
        return $next;
    }

    public static function delete(int $id, int $restaurantId): int
    {
        return Database::execute(
            'DELETE FROM items WHERE id = :id AND restaurant_id = :rid',
            [':id' => $id, ':rid' => $restaurantId]
        );
    }

    public static function bulkAction(int $restaurantId, array $itemIds, string $action, ?int $targetCategoryId = null): int
    {
        $cleanIds = array_values(array_unique(array_filter(array_map('intval', $itemIds), static fn (int $id): bool => $id > 0)));
        if ($cleanIds === []) {
            return 0;
        }

        $placeholders = implode(',', array_fill(0, count($cleanIds), '?'));
        $params = array_merge([$restaurantId], $cleanIds);

        return match ($action) {
            'show' => Database::execute(
                "UPDATE items SET is_active = 1 WHERE restaurant_id = ? AND id IN ({$placeholders})",
                $params
            ),
            'hide' => Database::execute(
                "UPDATE items SET is_active = 0 WHERE restaurant_id = ? AND id IN ({$placeholders})",
                $params
            ),
            'soldout' => Database::execute(
                "UPDATE items SET is_soldout = 1 WHERE restaurant_id = ? AND id IN ({$placeholders})",
                $params
            ),
            'available' => Database::execute(
                "UPDATE items SET is_soldout = 0 WHERE restaurant_id = ? AND id IN ({$placeholders})",
                $params
            ),
            'move' => $targetCategoryId !== null
                ? Database::execute(
                    "UPDATE items SET category_id = ? WHERE restaurant_id = ? AND id IN ({$placeholders})",
                    array_merge([$targetCategoryId, $restaurantId], $cleanIds)
                )
                : 0,
            'delete' => self::bulkDeleteWithMedia($restaurantId, $cleanIds, $placeholders, $params),
            default => 0,
        };
    }

    private static function bulkDeleteWithMedia(int $restaurantId, array $cleanIds, string $placeholders, array $params): int
    {
        $rows = Database::fetchAll(
            "SELECT image FROM items WHERE restaurant_id = ? AND id IN ({$placeholders})",
            $params
        );
        $count = Database::execute(
            "DELETE FROM items WHERE restaurant_id = ? AND id IN ({$placeholders})",
            $params
        );
        foreach ($rows as $row) {
            ImageUploader::delete($row['image'] ?? null, $restaurantId);
        }
        return $count;
    }

    private static function syncVariants(int $itemId, array $variants): void
    {
        Database::execute('DELETE FROM item_variants WHERE item_id = :item_id', [':item_id' => $itemId]);
        $order = 1;
        foreach ($variants as $variant) {
            $label = trim((string) ($variant['label'] ?? ''));
            if ($label === '') {
                continue;
            }
            $price = max(0, (float) ($variant['price'] ?? 0));
            Database::insert(
                'INSERT INTO item_variants (item_id, label, price, sort_order)
                 VALUES (:item_id, :label, :price, :sort_order)',
                [
                    ':item_id'    => $itemId,
                    ':label'      => $label,
                    ':price'      => number_format($price, 2, '.', ''),
                    ':sort_order' => $order++,
                ]
            );
        }
    }

    private static function syncAddonGroups(int $itemId, int $restaurantId, array $addonGroupIds): void
    {
        Database::execute('DELETE FROM item_addon_groups WHERE item_id = :item_id', [':item_id' => $itemId]);
        $ownedIds = AddonGroup::filterOwnedIds($restaurantId, $addonGroupIds);
        foreach ($ownedIds as $gid) {
            Database::insert(
                'INSERT INTO item_addon_groups (item_id, group_id) VALUES (:item_id, :group_id)',
                [':item_id' => $itemId, ':group_id' => $gid]
            );
        }
    }
}
