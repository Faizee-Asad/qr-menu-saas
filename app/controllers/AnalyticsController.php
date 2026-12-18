<?php
declare(strict_types=1);

/**
 * Owner Analytics Controller
 */
final class AnalyticsController extends Controller
{
    public function index(array $params = []): void
    {
        $restaurantId = (int) Auth::restaurantId();
        $restaurant   = Restaurant::findById($restaurantId);
        if (!$restaurant) {
            abort(404, 'Restaurant not found.');
        }

        $plan        = PlanGuard::currentPlan($restaurantId);
        $isAdvanced  = ($plan['features']['analytics'] ?? 'basic') === 'advanced';
        $allowedDays = $isAdvanced ? [7, 14, 30, 90] : [7, 14, 30];

        $days = (int) ($_GET['days'] ?? 14);
        if (!in_array($days, $allowedDays, true)) {
            $days = 14;
        }

        $summary   = ScanLog::getSummary($restaurantId, $days);
        $series    = ScanLog::getDailySeries($restaurantId, $days);
        $byTable   = ScanLog::getScansByTable($restaurantId, $days);
        $topItems  = ScanLog::getTopItems($restaurantId, $days, 10);
        $devices   = ScanLog::getDeviceBreakdown($restaurantId, $days);

        $this->render('dashboard/analytics', [
            'title'       => 'Analytics — ' . config('app.name', 'MenuQR SaaS'),
            'headerTitle' => 'Menu Analytics',
            'activeNav'   => 'analytics',
            'restaurant'  => $restaurant,
            'days'        => $days,
            'allowedDays' => $allowedDays,
            'isAdvanced'  => $isAdvanced,
            'summary'     => $summary,
            'series'      => $series,
            'byTable'     => $byTable,
            'topItems'    => $topItems,
            'devices'     => $devices,
        ], 'layouts/dashboard');
    }

    public function exportCsv(array $params = []): void
    {
        $restaurantId = (int) Auth::restaurantId();
        $plan         = PlanGuard::currentPlan($restaurantId);
        if (($plan['features']['analytics'] ?? 'basic') !== 'advanced') {
            Flash::error('Analytics CSV export is available on the Pro plan.');
            $this->redirect('/app/analytics');
        }

        $days   = max(7, min(90, (int) ($_GET['days'] ?? 30)));
        $series = ScanLog::getDailySeries($restaurantId, $days);

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="menu-analytics-' . $days . 'd.csv"');

        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, ['date', 'scans', 'whatsapp_orders']);

        foreach ($series as $row) {
            fputcsv($out, [$row['date'], $row['scans'], $row['orders']]);
        }

        fclose($out);
        exit;
    }
}
