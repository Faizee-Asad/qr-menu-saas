<?php
declare(strict_types=1);

/**
 * QR Code & Table Management Controller
 */
final class QrController extends Controller
{
    public function index(array $params = []): void
    {
        $restaurantId = (int) Auth::restaurantId();
        $restaurant   = Restaurant::findById($restaurantId);
        if (!$restaurant) {
            abort(404, 'Restaurant not found.');
        }

        $tables    = DiningTable::allForRestaurant($restaurantId);
        $menuUrl   = base_url() . '/m/' . $restaurant['slug'];
        $planLimit = PlanGuard::limit($restaurantId, 'tables');

        $this->render('dashboard/qr/index', [
            'title'       => 'QR Code Studio — ' . config('app.name', 'MenuQR SaaS'),
            'headerTitle' => 'QR Code Studio',
            'activeNav'   => 'qr',
            'restaurant'  => $restaurant,
            'tables'      => $tables,
            'menuUrl'     => $menuUrl,
            'planLimit'   => $planLimit,
        ], 'layouts/dashboard');
    }

    public function printMain(array $params = []): void
    {
        $restaurantId = (int) Auth::restaurantId();
        $restaurant   = Restaurant::findById($restaurantId);
        if (!$restaurant) {
            abort(404, 'Restaurant not found.');
        }

        $template  = in_array($_GET['template'] ?? 'poster', ['poster', 'tent'], true) ? (string) $_GET['template'] : 'poster';
        $color     = preg_match('/^#[0-9a-fA-F]{6}$/', (string) ($_GET['color'] ?? '')) ? strtoupper((string) $_GET['color']) : ($restaurant['primary_color'] ?? '#0F5C4D');
        $frameText = mb_substr(trim((string) ($_GET['frame'] ?? 'Scan for Menu')), 0, 60, 'UTF-8');
        $useLogo   = !empty($_GET['logo']) && !empty($restaurant['logo']);

        $tableId = !empty($_GET['table_id']) ? (int) $_GET['table_id'] : 0;
        $table   = $tableId > 0 ? DiningTable::findForRestaurant($tableId, $restaurantId) : null;

        $targetUrl = base_url() . '/m/' . $restaurant['slug'] . ($table ? '?t=' . urlencode($table['token']) : '');

        $this->render('dashboard/qr/print', [
            'restaurant' => $restaurant,
            'template'   => $template,
            'color'      => $color,
            'frameText'  => $frameText !== '' ? $frameText : 'Scan for Menu',
            'useLogo'    => $useLogo,
            'table'      => $table,
            'targetUrl'  => $targetUrl,
            'tables'     => [],
        ], null);
    }

    public function tables(array $params = []): void
    {
        $restaurantId = (int) Auth::restaurantId();
        $restaurant   = Restaurant::findById($restaurantId);
        if (!$restaurant) {
            abort(404, 'Restaurant not found.');
        }

        $tables     = DiningTable::allForRestaurant($restaurantId);
        $limitCheck = PlanGuard::checkTableLimit($restaurantId, count($tables) + 1);

        $this->render('dashboard/qr/tables', [
            'title'       => 'Tables & Bulk QR — ' . config('app.name', 'MenuQR SaaS'),
            'headerTitle' => 'Tables & Table QR Codes',
            'activeNav'   => 'tables',
            'restaurant'  => $restaurant,
            'tables'      => $tables,
            'baseMenuUrl' => base_url() . '/m/' . $restaurant['slug'],
            'limitCheck'  => $limitCheck,
        ], 'layouts/dashboard');
    }

    public function generateTables(array $params = []): void
    {
        $restaurantId = (int) Auth::restaurantId();
        $wantsJson    = is_json_request();

        $json = str_contains($_SERVER['CONTENT_TYPE'] ?? '', 'application/json') ? json_input() : [];
        $src  = $json !== [] ? $json : $_POST;

        $customLabel = trim((string) ($src['custom_label'] ?? ''));
        $count       = (int) ($src['count'] ?? 0);

        if ($customLabel !== '') {
            $current = DiningTable::countForRestaurant($restaurantId);
            $limit   = PlanGuard::checkTableLimit($restaurantId, $current + 1);
            if (!$limit['allowed']) {
                if ($wantsJson) {
                    $this->json(['ok' => false, 'error' => $limit['message']], 403);
                }
                Flash::error($limit['message']);
                $this->redirect('/app/tables');
            }

            $id = DiningTable::create($restaurantId, $customLabel);
            AuditLog::record('table.created', Auth::id(), $restaurantId, ['table_id' => $id, 'label' => $customLabel]);

            if ($wantsJson) {
                $this->json(['ok' => true, 'table' => DiningTable::findForRestaurant($id, $restaurantId)], 201);
            }
            Flash::success("Added {$customLabel}.");
            $this->redirect('/app/tables');
        }

        if ($count < 1 || $count > 200) {
            $msg = 'Please enter a table count between 1 and 200.';
            if ($wantsJson) {
                $this->json(['ok' => false, 'error' => $msg], 422);
            }
            Flash::error($msg);
            $this->redirect('/app/tables');
        }

        // Compute resulting total tables if batch adds missing Table 1..N
        $existing = DiningTable::allForRestaurant($restaurantId);
        $existingMap = [];
        foreach ($existing as $t) {
            $existingMap[mb_strtolower(trim((string) $t['label']), 'UTF-8')] = true;
        }
        $toAdd = 0;
        for ($i = 1; $i <= $count; $i++) {
            if (!isset($existingMap['table ' . $i])) {
                $toAdd++;
            }
        }

        $limit = PlanGuard::checkTableLimit($restaurantId, count($existing) + $toAdd);
        if (!$limit['allowed']) {
            if ($wantsJson) {
                $this->json(['ok' => false, 'error' => $limit['message']], 403);
            }
            Flash::error($limit['message']);
            $this->redirect('/app/tables');
        }

        $created = DiningTable::generateBatch($restaurantId, $count);
        AuditLog::record('table.batch_generated', Auth::id(), $restaurantId, ['requested' => $count, 'created' => $created]);

        if ($wantsJson) {
            $this->json(['ok' => true, 'created' => $created, 'tables' => DiningTable::allForRestaurant($restaurantId)], 201);
        }

        Flash::success($created > 0 ? "Generated {$created} new table QR code(s)." : 'All numbered tables 1–' . $count . ' already exist.');
        $this->redirect('/app/tables');
    }

    public function deleteTable(array $params = []): void
    {
        $restaurantId = (int) Auth::restaurantId();
        $tableId      = (int) ($params['id'] ?? 0);
        $wantsJson    = is_json_request();

        $deleted = DiningTable::delete($tableId, $restaurantId);
        if ($deleted === 0) {
            if ($wantsJson) {
                $this->json(['ok' => false, 'error' => 'Table not found.'], 404);
            }
            abort(404, 'Table not found.');
        }

        AuditLog::record('table.deleted', Auth::id(), $restaurantId, ['table_id' => $tableId]);

        if ($wantsJson) {
            $this->json(['ok' => true]);
        }
        Flash::success('Table deleted.');
        $this->redirect('/app/tables');
    }

    public function printTables(array $params = []): void
    {
        $restaurantId = (int) Auth::restaurantId();
        $restaurant   = Restaurant::findById($restaurantId);
        if (!$restaurant) {
            abort(404, 'Restaurant not found.');
        }

        $tables    = DiningTable::allForRestaurant($restaurantId);
        $color     = preg_match('/^#[0-9a-fA-F]{6}$/', (string) ($_GET['color'] ?? '')) ? strtoupper((string) $_GET['color']) : ($restaurant['primary_color'] ?? '#0F5C4D');
        $frameText = mb_substr(trim((string) ($_GET['frame'] ?? 'Scan for Menu')), 0, 60, 'UTF-8');
        $useLogo   = !empty($_GET['logo']) && !empty($restaurant['logo']);

        $this->render('dashboard/qr/print', [
            'restaurant' => $restaurant,
            'template'   => 'grid',
            'color'      => $color,
            'frameText'  => $frameText !== '' ? $frameText : 'Scan for Menu',
            'useLogo'    => $useLogo,
            'table'      => null,
            'targetUrl'  => base_url() . '/m/' . $restaurant['slug'],
            'tables'     => $tables,
        ], null);
    }
}
