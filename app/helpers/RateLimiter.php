<?php
declare(strict_types=1);

/**
 * IP-Based Rate Limiter (MySQL-backed for shared hosting without Redis)
 */
final class RateLimiter
{
    /**
     * Check whether the IP has exceeded the allowed attempts and record an attempt.
     *
     * @return bool True if request is allowed, false if rate-limited.
     */
    public static function hit(string $key, ?int $maxAttempts = null, ?int $windowSeconds = null): bool
    {
        $defaults = Config::get("security.rate_limits.{$key}", ['max' => 20, 'window' => 300]);
        $max      = $maxAttempts ?? (int) ($defaults['max'] ?? 20);
        $window   = $windowSeconds ?? (int) ($defaults['window'] ?? 300);
        $ip       = client_ip();

        try {
            $row = Database::fetch(
                'SELECT id, attempts, window_start
                 FROM rate_limits
                 WHERE rate_key = :rate_key AND ip = :ip
                 LIMIT 1',
                [':rate_key' => $key, ':ip' => $ip]
            );

            $now = time();

            if (!$row) {
                Database::insert(
                    'INSERT INTO rate_limits (rate_key, ip, attempts, window_start)
                     VALUES (:rate_key, :ip, 1, :window_start)',
                    [
                        ':rate_key'     => $key,
                        ':ip'           => $ip,
                        ':window_start' => date('Y-m-d H:i:s', $now),
                    ]
                );
                return true;
            }

            $windowStart = strtotime((string) $row['window_start']) ?: 0;
            if (($now - $windowStart) >= $window) {
                Database::execute(
                    'UPDATE rate_limits
                     SET attempts = 1, window_start = :window_start
                     WHERE id = :id',
                    [
                        ':window_start' => date('Y-m-d H:i:s', $now),
                        ':id'           => (int) $row['id'],
                    ]
                );
                return true;
            }

            if ((int) $row['attempts'] >= $max) {
                return false;
            }

            Database::execute(
                'UPDATE rate_limits SET attempts = attempts + 1 WHERE id = :id',
                [':id' => (int) $row['id']]
            );
            return true;
        } catch (Throwable $e) {
            // Do not crash auth pages if rate_limits table is unreachable; log the failure.
            app_log('warning', 'RateLimiter fallback allow', ['key' => $key, 'error' => $e->getMessage()]);
            return true;
        }
    }

    /**
     * Reset attempts for a key + current IP (e.g. after successful login).
     */
    public static function clear(string $key): void
    {
        try {
            Database::execute(
                'DELETE FROM rate_limits WHERE rate_key = :rate_key AND ip = :ip',
                [':rate_key' => $key, ':ip' => client_ip()]
            );
        } catch (Throwable $e) {
            app_log('warning', 'RateLimiter clear failed', ['key' => $key, 'error' => $e->getMessage()]);
        }
    }
}
