<?php
declare(strict_types=1);

/**
 * Audit Log Helper
 * Records security and tenant lifecycle events into audit_logs.
 */
final class AuditLog
{
    public static function record(string $action, ?int $userId = null, ?int $restaurantId = null, array $meta = []): void
    {
        try {
            Database::insert(
                'INSERT INTO audit_logs (user_id, restaurant_id, action, meta_json, ip)
                 VALUES (:user_id, :restaurant_id, :action, :meta_json, :ip)',
                [
                    ':user_id'       => $userId,
                    ':restaurant_id' => $restaurantId,
                    ':action'        => substr($action, 0, 120),
                    ':meta_json'     => $meta !== [] ? json_encode($meta, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null,
                    ':ip'            => client_ip(),
                ]
            );
        } catch (Throwable $e) {
            app_log('warning', 'AuditLog insert failed', ['action' => $action, 'error' => $e->getMessage()]);
        }
    }
}
