<?php
declare(strict_types=1);

/**
 * Scan & Event Log Model
 * Records anonymized QR scans, item views, WhatsApp orders, and waiter calls.
 */
final class ScanLog extends Model
{
    protected string $table = 'scan_logs';

    private const ALLOWED_EVENTS = ['scan', 'item_view', 'whatsapp_order', 'call_waiter'];
    private const ALLOWED_DEVICES = ['mobile', 'tablet', 'desktop', 'other'];

    public static function record(
        int $restaurantId,
        string $event,
        ?int $tableId = null,
        ?int $itemId = null,
        ?string $device = null
    ): int {
        if (!in_array($event, self::ALLOWED_EVENTS, true)) {
            throw new InvalidArgumentException('Invalid tracking event.');
        }

        $detectedDevice = $device !== null && in_array($device, self::ALLOWED_DEVICES, true)
            ? $device
            : self::detectDevice();

        return Database::insert(
            'INSERT INTO scan_logs (restaurant_id, table_id, item_id, event, device)
             VALUES (:rid, :table_id, :item_id, :event, :device)',
            [
                ':rid'      => $restaurantId,
                ':table_id' => $tableId,
                ':item_id'  => $itemId,
                ':event'    => $event,
                ':device'   => $detectedDevice,
            ]
        );
    }

    public static function detectDevice(): string
    {
        $ua = strtolower((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''));
        if ($ua === '') {
            return 'other';
        }
        if (str_contains($ua, 'ipad') || str_contains($ua, 'tablet') || (str_contains($ua, 'android') && !str_contains($ua, 'mobile'))) {
            return 'tablet';
        }
        if (str_contains($ua, 'mobi') || str_contains($ua, 'iphone') || str_contains($ua, 'android')) {
            return 'mobile';
        }
        if (str_contains($ua, 'windows') || str_contains($ua, 'macintosh') || str_contains($ua, 'linux')) {
            return 'desktop';
        }
        return 'other';
    }

    /**
     * Summary counts: today, last 7 days, last 30 days, plus engagement events in period.
     */
    public static function getSummary(int $restaurantId, int $days = 30): array
    {
        $scansToday = (int) Database::fetchColumn(
            "SELECT COUNT(*) FROM scan_logs
             WHERE restaurant_id = :rid AND event = 'scan' AND created_at >= CURDATE()",
            [':rid' => $restaurantId]
        );

        $scans7d = (int) Database::fetchColumn(
            "SELECT COUNT(*) FROM scan_logs
             WHERE restaurant_id = :rid AND event = 'scan' AND created_at >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)",
            [':rid' => $restaurantId]
        );

        $scans30d = (int) Database::fetchColumn(
            "SELECT COUNT(*) FROM scan_logs
             WHERE restaurant_id = :rid AND event = 'scan' AND created_at >= DATE_SUB(CURDATE(), INTERVAL 29 DAY)",
            [':rid' => $restaurantId]
        );

        $periodRows = Database::fetchAll(
            'SELECT event, COUNT(*) AS total
             FROM scan_logs
             WHERE restaurant_id = :rid AND created_at >= DATE_SUB(CURDATE(), INTERVAL :days DAY)
             GROUP BY event',
            [':rid' => $restaurantId, ':days' => max(0, $days - 1)]
        );

        $events = [
            'scan'           => 0,
            'item_view'      => 0,
            'whatsapp_order' => 0,
            'call_waiter'    => 0,
        ];
        foreach ($periodRows as $row) {
            $events[$row['event']] = (int) $row['total'];
        }

        return [
            'scans_today'     => $scansToday,
            'scans_7d'        => $scans7d,
            'scans_30d'       => $scans30d,
            'period_events'   => $events,
        ];
    }

    /**
     * Daily scan & WhatsApp order series for the last N days (zero-filled).
     *
     * @return array<int, array{date: string, label: string, scans: int, orders: int}>
     */
    public static function getDailySeries(int $restaurantId, int $days = 14): array
    {
        $days = max(1, min(90, $days));
        $rows = Database::fetchAll(
            "SELECT DATE(created_at) AS day,
                    SUM(CASE WHEN event = 'scan' THEN 1 ELSE 0 END) AS scans,
                    SUM(CASE WHEN event = 'whatsapp_order' THEN 1 ELSE 0 END) AS orders
             FROM scan_logs
             WHERE restaurant_id = :rid
               AND created_at >= DATE_SUB(CURDATE(), INTERVAL :days DAY)
             GROUP BY DATE(created_at)
             ORDER BY day ASC",
            [':rid' => $restaurantId, ':days' => $days - 1]
        );

        $byDay = [];
        foreach ($rows as $row) {
            $byDay[$row['day']] = [
                'scans'  => (int) $row['scans'],
                'orders' => (int) $row['orders'],
            ];
        }

        $series = [];
        for ($i = $days - 1; $i >= 0; $i--) {
            $ts   = strtotime("-{$i} days");
            $date = date('Y-m-d', $ts);
            $series[] = [
                'date'   => $date,
                'label'  => date('d M', $ts),
                'scans'  => $byDay[$date]['scans'] ?? 0,
                'orders' => $byDay[$date]['orders'] ?? 0,
            ];
        }

        return $series;
    }

    /**
     * Scans grouped by table.
     */
    public static function getScansByTable(int $restaurantId, int $days = 30): array
    {
        return Database::fetchAll(
            "SELECT COALESCE(t.label, 'Main Menu (No Table)') AS table_label,
                    COUNT(*) AS scans
             FROM scan_logs sl
             LEFT JOIN tables t ON t.id = sl.table_id AND t.restaurant_id = sl.restaurant_id
             WHERE sl.restaurant_id = :rid
               AND sl.event = 'scan'
               AND sl.created_at >= DATE_SUB(CURDATE(), INTERVAL :days DAY)
             GROUP BY sl.table_id, t.label
             ORDER BY scans DESC
             LIMIT 15",
            [':rid' => $restaurantId, ':days' => max(0, $days - 1)]
        );
    }

    /**
     * Most viewed items in the given period.
     */
    public static function getTopItems(int $restaurantId, int $days = 30, int $limit = 10): array
    {
        $limit = max(1, min(50, $limit));
        return Database::fetchAll(
            "SELECT i.id, i.name, c.name AS category_name, COUNT(*) AS views
             FROM scan_logs sl
             INNER JOIN items i ON i.id = sl.item_id AND i.restaurant_id = sl.restaurant_id
             LEFT JOIN categories c ON c.id = i.category_id
             WHERE sl.restaurant_id = :rid
               AND sl.event = 'item_view'
               AND sl.created_at >= DATE_SUB(CURDATE(), INTERVAL :days DAY)
             GROUP BY i.id, i.name, c.name
             ORDER BY views DESC
             LIMIT {$limit}",
            [':rid' => $restaurantId, ':days' => max(0, $days - 1)]
        );
    }

    /**
     * Device breakdown for scans in the given period.
     */
    public static function getDeviceBreakdown(int $restaurantId, int $days = 30): array
    {
        return Database::fetchAll(
            "SELECT device, COUNT(*) AS total
             FROM scan_logs
             WHERE restaurant_id = :rid
               AND event = 'scan'
               AND created_at >= DATE_SUB(CURDATE(), INTERVAL :days DAY)
             GROUP BY device
             ORDER BY total DESC",
            [':rid' => $restaurantId, ':days' => max(0, $days - 1)]
        );
    }
}
