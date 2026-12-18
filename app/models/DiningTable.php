<?php
declare(strict_types=1);

/**
 * Dining Table Model (Tenant-isolated QR table mapping)
 * Named DiningTable to avoid any ambiguity with generic terms.
 */
final class DiningTable extends Model
{
    protected string $table = 'tables';

    public static function allForRestaurant(int $restaurantId): array
    {
        return Database::fetchAll(
            'SELECT * FROM tables WHERE restaurant_id = :rid ORDER BY id ASC',
            [':rid' => $restaurantId]
        );
    }

    public static function countForRestaurant(int $restaurantId): int
    {
        return (int) Database::fetchColumn(
            'SELECT COUNT(*) FROM tables WHERE restaurant_id = :rid',
            [':rid' => $restaurantId]
        );
    }

    public static function findForRestaurant(int $id, int $restaurantId): ?array
    {
        return Database::fetch(
            'SELECT * FROM tables WHERE id = :id AND restaurant_id = :rid LIMIT 1',
            [':id' => $id, ':rid' => $restaurantId]
        );
    }

    public static function create(int $restaurantId, string $label): int
    {
        $token = self::generateUniqueToken();

        return Database::insert(
            'INSERT INTO tables (restaurant_id, label, token) VALUES (:rid, :label, :token)',
            [
                ':rid'   => $restaurantId,
                ':label' => mb_substr(trim($label), 0, 60, 'UTF-8'),
                ':token' => $token,
            ]
        );
    }

    /**
     * Generate numbered tables ("Table 1" .. "Table N") skipping labels that already exist.
     *
     * @return int Number of newly created tables.
     */
    public static function generateBatch(int $restaurantId, int $count): int
    {
        $existing = self::allForRestaurant($restaurantId);
        $existingLabels = [];
        foreach ($existing as $row) {
            $existingLabels[mb_strtolower(trim((string) $row['label']), 'UTF-8')] = true;
        }

        $created = 0;
        Database::beginTransaction();
        try {
            for ($i = 1; $i <= $count; $i++) {
                $label = 'Table ' . $i;
                if (isset($existingLabels[mb_strtolower($label, 'UTF-8')])) {
                    continue;
                }
                self::create($restaurantId, $label);
                $created++;
            }
            Database::commit();
        } catch (Throwable $e) {
            if (Database::connection()->inTransaction()) {
                Database::rollBack();
            }
            throw $e;
        }

        return $created;
    }

    public static function delete(int $id, int $restaurantId): int
    {
        return Database::execute(
            'DELETE FROM tables WHERE id = :id AND restaurant_id = :rid',
            [':id' => $id, ':rid' => $restaurantId]
        );
    }

    private static function generateUniqueToken(): string
    {
        do {
            $token = bin2hex(random_bytes(8));
            $exists = Database::fetch(
                'SELECT id FROM tables WHERE token = :token LIMIT 1',
                [':token' => $token]
            );
        } while ($exists !== null);

        return $token;
    }
}
