<?php
declare(strict_types=1);

/**
 * Password Reset Token Model
 * Stores SHA-256 hashed tokens with a strict 1-hour expiration.
 */
final class PasswordReset extends Model
{
    protected string $table = 'password_resets';

    /**
     * Create a new 1-hour reset token for a user, clearing any older tokens first.
     *
     * @return string Raw unhashed token to embed in the reset URL.
     */
    public static function createToken(int $userId): string
    {
        self::deleteForUser($userId);

        $rawToken  = bin2hex(random_bytes(32));
        $tokenHash = hash('sha256', $rawToken);
        $expiresAt = date('Y-m-d H:i:s', time() + 3600); // 1 hour

        Database::insert(
            'INSERT INTO password_resets (user_id, token_hash, expires_at)
             VALUES (:user_id, :token_hash, :expires_at)',
            [
                ':user_id'    => $userId,
                ':token_hash' => $tokenHash,
                ':expires_at' => $expiresAt,
            ]
        );

        return $rawToken;
    }

    /**
     * Find a valid, unexpired reset record matching a raw token.
     */
    public static function findValidByToken(string $rawToken): ?array
    {
        $rawToken = trim($rawToken);
        if ($rawToken === '' || !ctype_xdigit($rawToken)) {
            return null;
        }

        $tokenHash = hash('sha256', $rawToken);

        return Database::fetch(
            'SELECT pr.*, u.email, u.name, u.status AS user_status
             FROM password_resets pr
             INNER JOIN users u ON u.id = pr.user_id
             WHERE pr.token_hash = :token_hash
               AND pr.expires_at > NOW()
             LIMIT 1',
            [':token_hash' => $tokenHash]
        );
    }

    public static function deleteForUser(int $userId): void
    {
        Database::execute(
            'DELETE FROM password_resets WHERE user_id = :user_id',
            [':user_id' => $userId]
        );
    }
}
