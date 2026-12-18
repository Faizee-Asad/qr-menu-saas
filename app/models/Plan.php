<?php
declare(strict_types=1);

/**
 * Subscription Plan Model
 */
final class Plan extends Model
{
    protected string $table = 'plans';

    public static function allActive(): array
    {
        $rows = Database::fetchAll(
            'SELECT * FROM plans WHERE is_active = 1 ORDER BY sort_order ASC, id ASC'
        );

        foreach ($rows as &$row) {
            $row['limits']   = json_decode((string) ($row['limits_json'] ?? '{}'), true) ?: [];
            $row['features'] = json_decode((string) ($row['features_json'] ?? '{}'), true) ?: [];
        }
        return $rows;
    }

    public static function all(): array
    {
        $rows = Database::fetchAll('SELECT * FROM plans ORDER BY sort_order ASC, id ASC');
        foreach ($rows as &$row) {
            $row['limits']   = json_decode((string) ($row['limits_json'] ?? '{}'), true) ?: [];
            $row['features'] = json_decode((string) ($row['features_json'] ?? '{}'), true) ?: [];
        }
        return $rows;
    }

    public static function findById(int $id): ?array
    {
        $row = Database::fetch('SELECT * FROM plans WHERE id = :id LIMIT 1', [':id' => $id]);
        if (!$row) {
            return null;
        }
        $row['limits']   = json_decode((string) ($row['limits_json'] ?? '{}'), true) ?: [];
        $row['features'] = json_decode((string) ($row['features_json'] ?? '{}'), true) ?: [];
        return $row;
    }

    public static function create(array $data): int
    {
        return Database::insert(
            'INSERT INTO plans (name, slug, price_monthly, price_yearly, limits_json, features_json, is_active, sort_order)
             VALUES (:name, :slug, :monthly, :yearly, :limits, :features, :active, :sort_order)',
            [
                ':name'       => $data['name'],
                ':slug'       => $data['slug'],
                ':monthly'    => number_format((float) $data['price_monthly'], 2, '.', ''),
                ':yearly'     => number_format((float) $data['price_yearly'], 2, '.', ''),
                ':limits'     => $data['limits_json'],
                ':features'   => $data['features_json'],
                ':active'     => (int) $data['is_active'],
                ':sort_order' => (int) $data['sort_order'],
            ]
        );
    }

    public static function update(int $id, array $data): void
    {
        Database::execute(
            'UPDATE plans
             SET name = :name,
                 slug = :slug,
                 price_monthly = :monthly,
                 price_yearly = :yearly,
                 limits_json = :limits,
                 features_json = :features,
                 is_active = :active,
                 sort_order = :sort_order
             WHERE id = :id',
            [
                ':id'         => $id,
                ':name'       => $data['name'],
                ':slug'       => $data['slug'],
                ':monthly'    => number_format((float) $data['price_monthly'], 2, '.', ''),
                ':yearly'     => number_format((float) $data['price_yearly'], 2, '.', ''),
                ':limits'     => $data['limits_json'],
                ':features'   => $data['features_json'],
                ':active'     => (int) $data['is_active'],
                ':sort_order' => (int) $data['sort_order'],
            ]
        );
    }
}
