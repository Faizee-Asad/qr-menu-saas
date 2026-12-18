<?php
declare(strict_types=1);

/**
 * User Model
 */
final class User extends Model
{
    protected string $table = 'users';

    public static function findById(int $id): ?array
    {
        return Database::fetch(
            'SELECT * FROM users WHERE id = :id LIMIT 1',
            [':id' => $id]
        );
    }

    public static function findByEmail(string $email): ?array
    {
        return Database::fetch(
            'SELECT * FROM users WHERE email = :email LIMIT 1',
            [':email' => mb_strtolower(trim($email), 'UTF-8')]
        );
    }

    public static function emailExists(string $email): bool
    {
        $row = Database::fetch(
            'SELECT id FROM users WHERE email = :email LIMIT 1',
            [':email' => mb_strtolower(trim($email), 'UTF-8')]
        );
        return $row !== null;
    }

    /**
     * Create a user record and return its new ID.
     */
    public static function create(array $data): int
    {
        $algo = Config::get('security.password_algo', PASSWORD_BCRYPT);
        $hash = password_hash((string) $data['password'], $algo);

        return Database::insert(
            'INSERT INTO users (restaurant_id, name, email, phone, password_hash, role, email_verified_at, status)
             VALUES (:restaurant_id, :name, :email, :phone, :password_hash, :role, :email_verified_at, :status)',
            [
                ':restaurant_id'     => $data['restaurant_id'] ?? null,
                ':name'              => trim((string) $data['name']),
                ':email'             => mb_strtolower(trim((string) $data['email']), 'UTF-8'),
                ':phone'             => isset($data['phone']) && trim((string) $data['phone']) !== '' ? trim((string) $data['phone']) : null,
                ':password_hash'     => $hash,
                ':role'              => $data['role'] ?? 'owner',
                ':email_verified_at' => $data['email_verified_at'] ?? null,
                ':status'            => $data['status'] ?? 'active',
            ]
        );
    }

    public static function attachRestaurant(int $userId, int $restaurantId): void
    {
        Database::execute(
            'UPDATE users SET restaurant_id = :restaurant_id WHERE id = :id',
            [':restaurant_id' => $restaurantId, ':id' => $userId]
        );
    }

    public static function touchLastLogin(int $userId): void
    {
        Database::execute(
            'UPDATE users SET last_login_at = NOW() WHERE id = :id',
            [':id' => $userId]
        );
    }

    public static function updatePassword(int $userId, string $newPassword): void
    {
        $algo = Config::get('security.password_algo', PASSWORD_BCRYPT);
        $hash = password_hash($newPassword, $algo);

        Database::execute(
            'UPDATE users SET password_hash = :password_hash WHERE id = :id',
            [':password_hash' => $hash, ':id' => $userId]
        );
    }

    public static function updateProfile(int $userId, string $name, ?string $phone): void
    {
        Database::execute(
            'UPDATE users SET name = :name, phone = :phone WHERE id = :id',
            [
                ':id'    => $userId,
                ':name'  => trim($name),
                ':phone' => $phone !== null && trim($phone) !== '' ? trim($phone) : null,
            ]
        );
    }
}
