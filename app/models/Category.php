<?php
declare(strict_types=1);

/**
 * Category Model (Tenant-isolated)
 */
final class Category extends Model
{
    protected string $table = 'categories';

    public static function allForRestaurant(int $restaurantId): array
    {
        return Database::fetchAll(
            'SELECT c.*, COUNT(i.id) AS items_count
             FROM categories c
             LEFT JOIN items i ON i.category_id = c.id AND i.restaurant_id = c.restaurant_id
             WHERE c.restaurant_id = :rid
             GROUP BY c.id
             ORDER BY c.sort_order ASC, c.id ASC',
            [':rid' => $restaurantId]
        );
    }

    public static function findForRestaurant(int $id, int $restaurantId): ?array
    {
        return Database::fetch(
            'SELECT * FROM categories WHERE id = :id AND restaurant_id = :rid LIMIT 1',
            [':id' => $id, ':rid' => $restaurantId]
        );
    }

    public static function findByNameForRestaurant(string $name, int $restaurantId): ?array
    {
        return Database::fetch(
            'SELECT * FROM categories WHERE restaurant_id = :rid AND LOWER(name) = LOWER(:name) LIMIT 1',
            [':rid' => $restaurantId, ':name' => trim($name)]
        );
    }

    public static function nextSortOrder(int $restaurantId): int
    {
        $max = Database::fetchColumn(
            'SELECT COALESCE(MAX(sort_order), 0) FROM categories WHERE restaurant_id = :rid',
            [':rid' => $restaurantId]
        );
        return ((int) $max) + 1;
    }

    public static function create(int $restaurantId, array $data): int
    {
        return Database::insert(
            'INSERT INTO categories (restaurant_id, name, name_alt, image, sort_order, is_active, available_from, available_to)
             VALUES (:rid, :name, :name_alt, :image, :sort_order, :is_active, :available_from, :available_to)',
            [
                ':rid'            => $restaurantId,
                ':name'           => $data['name'],
                ':name_alt'       => $data['name_alt'] ?? null,
                ':image'          => $data['image'] ?? null,
                ':sort_order'     => $data['sort_order'] ?? self::nextSortOrder($restaurantId),
                ':is_active'      => isset($data['is_active']) ? (int) $data['is_active'] : 1,
                ':available_from' => $data['available_from'] ?: null,
                ':available_to'   => $data['available_to'] ?: null,
            ]
        );
    }

    public static function update(int $id, int $restaurantId, array $data): int
    {
        return Database::execute(
            'UPDATE categories
             SET name = :name,
                 name_alt = :name_alt,
                 image = :image,
                 is_active = :is_active,
                 available_from = :available_from,
                 available_to = :available_to
             WHERE id = :id AND restaurant_id = :rid',
            [
                ':id'             => $id,
                ':rid'            => $restaurantId,
                ':name'           => $data['name'],
                ':name_alt'       => $data['name_alt'] ?? null,
                ':image'          => $data['image'] ?? null,
                ':is_active'      => isset($data['is_active']) ? (int) $data['is_active'] : 1,
                ':available_from' => $data['available_from'] ?: null,
                ':available_to'   => $data['available_to'] ?: null,
            ]
        );
    }

    public static function delete(int $id, int $restaurantId): int
    {
        return Database::execute(
            'DELETE FROM categories WHERE id = :id AND restaurant_id = :rid',
            [':id' => $id, ':rid' => $restaurantId]
        );
    }

    /**
     * Persist new drag-and-drop sort order for a restaurant's categories.
     *
     * @param array<int, int|string> $orderedIds
     */
    public static function reorder(int $restaurantId, array $orderedIds): void
    {
        Database::beginTransaction();
        try {
            $order = 1;
            foreach ($orderedIds as $rawId) {
                $catId = (int) $rawId;
                if ($catId <= 0) {
                    continue;
                }
                Database::execute(
                    'UPDATE categories SET sort_order = :sort_order WHERE id = :id AND restaurant_id = :rid',
                    [
                        ':sort_order' => $order++,
                        ':id'         => $catId,
                        ':rid'        => $restaurantId,
                    ]
                );
            }
            Database::commit();
        } catch (Throwable $e) {
            if (Database::connection()->inTransaction()) {
                Database::rollBack();
            }
            throw $e;
        }
    }
}
