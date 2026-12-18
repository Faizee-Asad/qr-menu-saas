<?php
declare(strict_types=1);

/**
 * Add-on Group & Add-on Model (Tenant-isolated)
 */
final class AddonGroup extends Model
{
    protected string $table = 'addon_groups';

    /**
     * Fetch all add-on groups for a restaurant with their child add-ons.
     */
    public static function allWithAddons(int $restaurantId): array
    {
        $groups = Database::fetchAll(
            'SELECT * FROM addon_groups WHERE restaurant_id = :rid ORDER BY id ASC',
            [':rid' => $restaurantId]
        );

        if ($groups === []) {
            return [];
        }

        $groupIds = array_map(static fn (array $g): int => (int) $g['id'], $groups);
        $placeholders = implode(',', array_fill(0, count($groupIds), '?'));
        $addons = Database::fetchAll(
            "SELECT * FROM addons WHERE group_id IN ({$placeholders}) ORDER BY id ASC",
            $groupIds
        );

        $byGroup = [];
        foreach ($addons as $addon) {
            $byGroup[(int) $addon['group_id']][] = $addon;
        }

        foreach ($groups as &$group) {
            $group['addons'] = $byGroup[(int) $group['id']] ?? [];
        }

        return $groups;
    }

    public static function findForRestaurant(int $id, int $restaurantId): ?array
    {
        $group = Database::fetch(
            'SELECT * FROM addon_groups WHERE id = :id AND restaurant_id = :rid LIMIT 1',
            [':id' => $id, ':rid' => $restaurantId]
        );
        if (!$group) {
            return null;
        }

        $group['addons'] = Database::fetchAll(
            'SELECT * FROM addons WHERE group_id = :gid ORDER BY id ASC',
            [':gid' => $id]
        );
        return $group;
    }

    public static function createWithAddons(int $restaurantId, string $name, int $minSelect, int $maxSelect, array $addons): int
    {
        Database::beginTransaction();
        try {
            $groupId = Database::insert(
                'INSERT INTO addon_groups (restaurant_id, name, min_select, max_select)
                 VALUES (:rid, :name, :min_select, :max_select)',
                [
                    ':rid'        => $restaurantId,
                    ':name'       => trim($name),
                    ':min_select' => max(0, $minSelect),
                    ':max_select' => max(1, $maxSelect),
                ]
            );

            self::syncAddons($groupId, $addons);
            Database::commit();
            return $groupId;
        } catch (Throwable $e) {
            if (Database::connection()->inTransaction()) {
                Database::rollBack();
            }
            throw $e;
        }
    }

    public static function updateWithAddons(int $groupId, int $restaurantId, string $name, int $minSelect, int $maxSelect, array $addons): void
    {
        Database::beginTransaction();
        try {
            $affected = Database::execute(
                'UPDATE addon_groups
                 SET name = :name, min_select = :min_select, max_select = :max_select
                 WHERE id = :id AND restaurant_id = :rid',
                [
                    ':id'         => $groupId,
                    ':rid'        => $restaurantId,
                    ':name'       => trim($name),
                    ':min_select' => max(0, $minSelect),
                    ':max_select' => max(1, $maxSelect),
                ]
            );

            if ($affected === 0 && !self::findForRestaurant($groupId, $restaurantId)) {
                throw new RuntimeException('Add-on group not found.');
            }

            Database::execute('DELETE FROM addons WHERE group_id = :gid', [':gid' => $groupId]);
            self::syncAddons($groupId, $addons);
            Database::commit();
        } catch (Throwable $e) {
            if (Database::connection()->inTransaction()) {
                Database::rollBack();
            }
            throw $e;
        }
    }

    public static function delete(int $groupId, int $restaurantId): int
    {
        return Database::execute(
            'DELETE FROM addon_groups WHERE id = :id AND restaurant_id = :rid',
            [':id' => $groupId, ':rid' => $restaurantId]
        );
    }

    /**
     * Filter a list of group IDs down to only those owned by the given restaurant.
     *
     * @return array<int, int>
     */
    public static function filterOwnedIds(int $restaurantId, array $groupIds): array
    {
        $cleanIds = array_values(array_unique(array_filter(array_map('intval', $groupIds), static fn (int $id): bool => $id > 0)));
        if ($cleanIds === []) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($cleanIds), '?'));
        $params = array_merge([$restaurantId], $cleanIds);
        $rows = Database::fetchAll(
            "SELECT id FROM addon_groups WHERE restaurant_id = ? AND id IN ({$placeholders})",
            $params
        );

        return array_map(static fn (array $row): int => (int) $row['id'], $rows);
    }

    private static function syncAddons(int $groupId, array $addons): void
    {
        foreach ($addons as $addon) {
            $addonName = trim((string) ($addon['name'] ?? ''));
            if ($addonName === '') {
                continue;
            }
            $addonPrice = max(0, (float) ($addon['price'] ?? 0));
            Database::insert(
                'INSERT INTO addons (group_id, name, price) VALUES (:gid, :name, :price)',
                [
                    ':gid'   => $groupId,
                    ':name'  => $addonName,
                    ':price' => number_format($addonPrice, 2, '.', ''),
                ]
            );
        }
    }
}
