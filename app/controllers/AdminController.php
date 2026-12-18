<?php
declare(strict_types=1);

/**
 * Super Admin Panel Controller
 */
final class AdminController extends Controller
{
    public function index(array $params = []): void
    {
        $totalRestaurants = (int) Database::fetchColumn('SELECT COUNT(*) FROM restaurants');
        $statusRows = Database::fetchAll('SELECT status, COUNT(*) AS cnt FROM restaurants GROUP BY status');
        $byStatus = ['trial' => 0, 'active' => 0, 'expired' => 0, 'suspended' => 0];
        foreach ($statusRows as $row) {
            $byStatus[$row['status']] = (int) $row['cnt'];
        }

        $newSignups7d = (int) Database::fetchColumn(
            'SELECT COUNT(*) FROM restaurants WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)'
        );
        $totalScans = (int) Database::fetchColumn(
            "SELECT COUNT(*) FROM scan_logs WHERE event = 'scan'"
        );
        $pendingPayments = (int) Database::fetchColumn(
            "SELECT COUNT(*) FROM payments WHERE status = 'pending'"
        );

        // Estimate MRR from active paid subscriptions
        $mrrRow = Database::fetch(
            "SELECT COALESCE(SUM(
                CASE
                    WHEN s.billing_cycle = 'yearly' THEN p.price_yearly / 12
                    ELSE p.price_monthly
                END
            ), 0) AS mrr
             FROM subscriptions s
             INNER JOIN plans p ON p.id = s.plan_id
             WHERE s.status = 'active' AND s.ends_at >= NOW() AND p.price_monthly > 0"
        );
        $mrr = (float) ($mrrRow['mrr'] ?? 0);

        $recentRestaurants = Database::fetchAll(
            'SELECT r.id, r.name, r.slug, r.status, r.created_at, u.email AS owner_email
             FROM restaurants r
             INNER JOIN users u ON u.id = r.owner_id
             ORDER BY r.id DESC
             LIMIT 6'
        );

        $this->render('admin/index', [
            'title'             => 'Super Admin — ' . config('app.name', 'MenuQR SaaS'),
            'headerTitle'       => 'Platform Overview',
            'activeNav'         => 'overview',
            'totalRestaurants'  => $totalRestaurants,
            'byStatus'          => $byStatus,
            'mrr'               => $mrr,
            'newSignups7d'      => $newSignups7d,
            'totalScans'        => $totalScans,
            'pendingPayments'   => $pendingPayments,
            'recentRestaurants' => $recentRestaurants,
        ], 'layouts/admin');
    }

    public function restaurants(array $params = []): void
    {
        $search = trim((string) ($_GET['search'] ?? ''));
        $status = trim((string) ($_GET['status'] ?? ''));

        $sql = 'SELECT r.*, u.name AS owner_name, u.email AS owner_email, u.phone AS owner_phone,
                       (SELECT COUNT(*) FROM items i WHERE i.restaurant_id = r.id) AS items_count,
                       (SELECT COUNT(*) FROM scan_logs sl WHERE sl.restaurant_id = r.id AND sl.event = "scan") AS scans_count,
                       (SELECT pl.name FROM subscriptions s INNER JOIN plans pl ON pl.id = s.plan_id
                        WHERE s.restaurant_id = r.id AND s.status = "active" ORDER BY s.ends_at DESC LIMIT 1) AS active_plan_name,
                       (SELECT s.ends_at FROM subscriptions s
                        WHERE s.restaurant_id = r.id AND s.status = "active" ORDER BY s.ends_at DESC LIMIT 1) AS sub_ends_at
                FROM restaurants r
                INNER JOIN users u ON u.id = r.owner_id
                WHERE 1 = 1';
        $bind = [];

        if ($search !== '') {
            $sql .= ' AND (r.name LIKE :s1 OR r.slug LIKE :s2 OR u.email LIKE :s3)';
            $term = '%' . $search . '%';
            $bind[':s1'] = $term;
            $bind[':s2'] = $term;
            $bind[':s3'] = $term;
        }

        if (in_array($status, ['trial', 'active', 'expired', 'suspended'], true)) {
            $sql .= ' AND r.status = :status';
            $bind[':status'] = $status;
        }

        $sql .= ' ORDER BY r.id DESC LIMIT 100';

        $restaurants = Database::fetchAll($sql, $bind);
        $plans       = Plan::allActive();

        $this->render('admin/restaurants', [
            'title'       => 'Restaurants — Super Admin',
            'headerTitle' => 'Restaurants',
            'activeNav'   => 'restaurants',
            'restaurants' => $restaurants,
            'plans'       => $plans,
            'search'      => $search,
            'status'      => $status,
        ], 'layouts/admin');
    }

    public function updateRestaurantStatus(array $params = []): void
    {
        $restaurantId = (int) ($params['id'] ?? 0);
        $newStatus    = trim((string) ($_POST['status'] ?? ''));

        if (!in_array($newStatus, ['trial', 'active', 'expired', 'suspended'], true)) {
            Flash::error('Invalid status.');
            $this->redirect('/admin/restaurants');
        }

        $restaurant = Restaurant::findById($restaurantId);
        if (!$restaurant) {
            abort(404, 'Restaurant not found.');
        }

        Database::execute(
            'UPDATE restaurants SET status = :status WHERE id = :id',
            [':status' => $newStatus, ':id' => $restaurantId]
        );
        MenuCache::forget($restaurantId);
        AuditLog::record('admin.restaurant_status', Auth::id(), $restaurantId, ['status' => $newStatus]);

        Flash::success("Updated {$restaurant['name']} status to {$newStatus}.");
        $this->redirect('/admin/restaurants');
    }

    public function extendRestaurant(array $params = []): void
    {
        $restaurantId = (int) ($params['id'] ?? 0);
        $days         = max(1, min(365, (int) ($_POST['days'] ?? 30)));
        $planId       = (int) ($_POST['plan_id'] ?? 0);

        $restaurant = Restaurant::findById($restaurantId);
        if (!$restaurant) {
            abort(404, 'Restaurant not found.');
        }

        if ($planId > 0) {
            $plan = Plan::findById($planId);
            if (!$plan) {
                Flash::error('Invalid plan selected.');
                $this->redirect('/admin/restaurants');
            }

            $endsAt = date('Y-m-d H:i:s', strtotime("+{$days} days"));
            Database::beginTransaction();
            try {
                Database::execute(
                    "UPDATE subscriptions SET status = 'expired' WHERE restaurant_id = :rid AND status = 'active'",
                    [':rid' => $restaurantId]
                );
                Database::insert(
                    "INSERT INTO subscriptions (restaurant_id, plan_id, starts_at, ends_at, status, billing_cycle)
                     VALUES (:rid, :plan_id, NOW(), :ends_at, 'active', 'monthly')",
                    [':rid' => $restaurantId, ':plan_id' => $planId, ':ends_at' => $endsAt]
                );
                $newStatus = $plan['slug'] === 'trial' ? 'trial' : 'active';
                Database::execute(
                    'UPDATE restaurants SET status = :status, trial_ends_at = :trial_ends WHERE id = :rid',
                    [
                        ':status'     => $newStatus,
                        ':trial_ends' => $plan['slug'] === 'trial' ? $endsAt : $restaurant['trial_ends_at'],
                        ':rid'        => $restaurantId,
                    ]
                );
                Database::commit();
            } catch (Throwable $e) {
                if (Database::connection()->inTransaction()) {
                    Database::rollBack();
                }
                throw $e;
            }
        } else {
            // Extend existing trial_ends_at or active subscription
            $baseTrial = !empty($restaurant['trial_ends_at']) && strtotime((string) $restaurant['trial_ends_at']) > time()
                ? strtotime((string) $restaurant['trial_ends_at'])
                : time();
            $newTrialEnd = date('Y-m-d H:i:s', strtotime("+{$days} days", $baseTrial));

            Database::execute(
                "UPDATE restaurants
                 SET trial_ends_at = :ends,
                     status = CASE WHEN status = 'expired' THEN 'trial' ELSE status END
                 WHERE id = :id",
                [':ends' => $newTrialEnd, ':id' => $restaurantId]
            );

            $activeSub = Database::fetch(
                "SELECT id, ends_at FROM subscriptions WHERE restaurant_id = :rid AND status = 'active' ORDER BY ends_at DESC LIMIT 1",
                [':rid' => $restaurantId]
            );
            if ($activeSub) {
                $baseSub = max(time(), strtotime((string) $activeSub['ends_at']));
                Database::execute(
                    'UPDATE subscriptions SET ends_at = :ends WHERE id = :id',
                    [':ends' => date('Y-m-d H:i:s', strtotime("+{$days} days", $baseSub)), ':id' => (int) $activeSub['id']]
                );
            }
        }

        MenuCache::forget($restaurantId);
        AuditLog::record('admin.restaurant_extended', Auth::id(), $restaurantId, ['days' => $days, 'plan_id' => $planId]);
        Flash::success("Extended {$restaurant['name']} by {$days} day(s).");
        $this->redirect('/admin/restaurants');
    }

    public function impersonate(array $params = []): void
    {
        $restaurantId = (int) ($params['id'] ?? 0);
        $restaurant   = Restaurant::findById($restaurantId);
        if (!$restaurant) {
            abort(404, 'Restaurant not found.');
        }

        $owner = User::findById((int) $restaurant['owner_id']);
        if (!$owner || $owner['status'] !== 'active') {
            Flash::error('Restaurant owner user account is not active.');
            $this->redirect('/admin/restaurants');
        }

        $adminId = (int) Auth::id();
        AuditLog::record('admin.impersonate_start', $adminId, $restaurantId);
        Auth::startImpersonation($adminId, $owner);

        Flash::info("Impersonating {$restaurant['name']} ({$owner['email']}).");
        $this->redirect('/app');
    }

    public function stopImpersonate(array $params = []): void
    {
        $impersonatorId = Auth::impersonatorId();
        if ($impersonatorId === null) {
            $this->redirect('/app');
        }

        $admin = User::findById($impersonatorId);
        if (!$admin || $admin['role'] !== 'super_admin' || $admin['status'] !== 'active') {
            Auth::logout();
            Session::start();
            Flash::error('Original admin session is no longer valid.');
            $this->redirect('/login');
        }

        $restaurantId = Auth::restaurantId();
        Auth::stopImpersonation($admin);
        AuditLog::record('admin.impersonate_stop', (int) $admin['id'], $restaurantId);

        Flash::success('Returned to Super Admin session.');
        $this->redirect('/admin/restaurants');
    }

    public function plans(array $params = []): void
    {
        $plans    = Plan::all();
        $editPlan = !empty($_GET['edit']) ? Plan::findById((int) $_GET['edit']) : null;

        $this->render('admin/plans', [
            'title'       => 'Plans — Super Admin',
            'headerTitle' => 'Subscription Plans',
            'activeNav'   => 'plans',
            'plans'       => $plans,
            'editPlan'    => $editPlan,
        ], 'layouts/admin');
    }

    public function savePlan(array $params = []): void
    {
        $planId = (int) ($params['id'] ?? 0);
        $name   = trim((string) ($_POST['name'] ?? ''));
        $slug   = mb_strtolower(trim((string) ($_POST['slug'] ?? '')), 'UTF-8');

        $validator = $this->validate(['name' => $name, 'slug' => $slug], [
            'name' => 'required|min:2|max:80',
            'slug' => 'required|slug|min:2|max:60',
        ]);
        if ($validator->fails()) {
            Flash::error($validator->firstError() ?? 'Invalid plan details.');
            $this->redirect('/admin/plans' . ($planId > 0 ? '?edit=' . $planId : ''));
        }

        $limitsJson = json_encode([
            'items'      => (int) ($_POST['limit_items'] ?? 50),
            'categories' => (int) ($_POST['limit_categories'] ?? 10),
            'tables'     => (int) ($_POST['limit_tables'] ?? 5),
        ]);

        $featuresJson = json_encode([
            'images'          => true,
            'variants_addons' => !empty($_POST['feat_variants_addons']),
            'whatsapp_order'  => !empty($_POST['feat_whatsapp_order']),
            'analytics'       => ($_POST['feat_analytics'] ?? 'basic') === 'advanced' ? 'advanced' : 'basic',
            'multi_language'  => !empty($_POST['feat_multi_language']),
            'remove_branding' => !empty($_POST['feat_remove_branding']),
            'custom_domain'   => !empty($_POST['feat_custom_domain']),
        ]);

        $data = [
            'name'          => $name,
            'slug'          => $slug,
            'price_monthly' => max(0, (float) ($_POST['price_monthly'] ?? 0)),
            'price_yearly'  => max(0, (float) ($_POST['price_yearly'] ?? 0)),
            'limits_json'   => $limitsJson,
            'features_json' => $featuresJson,
            'is_active'     => !empty($_POST['is_active']) ? 1 : 0,
            'sort_order'    => (int) ($_POST['sort_order'] ?? 0),
        ];

        if ($planId > 0) {
            Plan::update($planId, $data);
            AuditLog::record('admin.plan_updated', Auth::id(), null, ['plan_id' => $planId]);
            Flash::success('Plan updated.');
        } else {
            $newId = Plan::create($data);
            AuditLog::record('admin.plan_created', Auth::id(), null, ['plan_id' => $newId]);
            Flash::success('Plan created.');
        }

        $this->redirect('/admin/plans');
    }

    public function payments(array $params = []): void
    {
        $statusFilter = trim((string) ($_GET['status'] ?? ''));
        $sql = 'SELECT p.*, r.name AS restaurant_name, r.slug AS restaurant_slug,
                       s.billing_cycle, pl.name AS plan_name
                FROM payments p
                INNER JOIN restaurants r ON r.id = p.restaurant_id
                LEFT JOIN subscriptions s ON s.id = p.subscription_id
                LEFT JOIN plans pl ON pl.id = s.plan_id';
        $bind = [];

        if (in_array($statusFilter, ['pending', 'paid', 'failed', 'refunded'], true)) {
            $sql .= ' WHERE p.status = :status';
            $bind[':status'] = $statusFilter;
        }

        $sql .= ' ORDER BY p.id DESC LIMIT 100';

        $payments    = Database::fetchAll($sql, $bind);
        $restaurants = Database::fetchAll('SELECT id, name, slug FROM restaurants ORDER BY name ASC');
        $plans       = Plan::allActive();

        $this->render('admin/payments', [
            'title'        => 'Payments — Super Admin',
            'headerTitle'  => 'Payments & Manual Approval',
            'activeNav'    => 'payments',
            'payments'     => $payments,
            'restaurants'  => $restaurants,
            'plans'        => $plans,
            'statusFilter' => $statusFilter,
        ], 'layouts/admin');
    }

    public function approvePayment(array $params = []): void
    {
        $paymentId = (int) ($params['id'] ?? 0);
        $payment   = Database::fetch('SELECT * FROM payments WHERE id = :id LIMIT 1', [':id' => $paymentId]);
        if (!$payment) {
            abort(404, 'Payment not found.');
        }

        Payment::markPaidAndActivate($paymentId);
        AuditLog::record('admin.payment_approved', Auth::id(), (int) $payment['restaurant_id'], ['payment_id' => $paymentId]);

        Flash::success('Payment approved and subscription activated.');
        $this->redirect('/admin/payments');
    }

    public function rejectPayment(array $params = []): void
    {
        $paymentId = (int) ($params['id'] ?? 0);
        $payment   = Database::fetch('SELECT * FROM payments WHERE id = :id LIMIT 1', [':id' => $paymentId]);
        if (!$payment) {
            abort(404, 'Payment not found.');
        }

        Database::execute(
            "UPDATE payments SET status = 'failed' WHERE id = :id AND status = 'pending'",
            [':id' => $paymentId]
        );
        AuditLog::record('admin.payment_rejected', Auth::id(), (int) $payment['restaurant_id'], ['payment_id' => $paymentId]);

        Flash::warning('Pending payment marked as failed.');
        $this->redirect('/admin/payments');
    }

    public function manualPayment(array $params = []): void
    {
        $restaurantId = (int) ($_POST['restaurant_id'] ?? 0);
        $planId       = (int) ($_POST['plan_id'] ?? 0);
        $cycle        = ($_POST['billing_cycle'] ?? 'monthly') === 'yearly' ? 'yearly' : 'monthly';
        $method       = trim((string) ($_POST['method'] ?? 'manual_bank'));
        $ref          = trim((string) ($_POST['gateway_ref'] ?? ''));

        $restaurant = Restaurant::findById($restaurantId);
        $plan       = Plan::findById($planId);
        if (!$restaurant || !$plan) {
            Flash::error('Please choose a valid restaurant and plan.');
            $this->redirect('/admin/payments');
        }

        $amount = is_numeric($_POST['amount'] ?? null)
            ? max(0, (float) $_POST['amount'])
            : ($cycle === 'yearly' ? (float) $plan['price_yearly'] : (float) $plan['price_monthly']);

        $gstPct = (float) ($this->allSettings()['gst_percent'] ?? 18);
        $tax    = round($amount - ($amount / (1 + ($gstPct / 100))), 2);
        $refVal = $ref !== '' ? $ref : ('ADM-' . date('YmdHis') . '-' . $restaurantId);

        $created = Payment::createPendingWithSubscription($restaurantId, $planId, $cycle, $amount, $tax, $method, $refVal);
        Payment::markPaidAndActivate($created['payment_id'], $refVal);

        AuditLog::record('admin.manual_payment_recorded', Auth::id(), $restaurantId, [
            'payment_id' => $created['payment_id'],
            'amount'     => $amount,
        ]);

        Flash::success("Recorded payment and activated {$plan['name']} for {$restaurant['name']}.");
        $this->redirect('/admin/payments');
    }

    public function settings(array $params = []): void
    {
        $this->render('admin/settings', [
            'title'       => 'Global Settings — Super Admin',
            'headerTitle' => 'Global Platform Settings',
            'activeNav'   => 'settings',
            'settings'    => $this->allSettings(),
        ], 'layouts/admin');
    }

    public function updateSettings(array $params = []): void
    {
        $plainKeys = [
            'site_name',
            'support_email',
            'support_phone',
            'announcement_banner',
            'trial_days',
            'grace_days',
            'gst_percent',
            'smtp_host',
            'smtp_port',
            'smtp_user',
            'razorpay_key_id',
        ];

        foreach ($plainKeys as $key) {
            $val = trim((string) ($_POST[$key] ?? ''));
            $this->upsertSetting($key, $val);
        }

        $this->upsertSetting('require_email_verification', !empty($_POST['require_email_verification']) ? '1' : '0');

        // Preserve secrets if left blank
        foreach (['smtp_pass', 'razorpay_key_secret', 'razorpay_webhook_secret'] as $secretKey) {
            $val = trim((string) ($_POST[$secretKey] ?? ''));
            if ($val !== '') {
                $this->upsertSetting($secretKey, $val);
            }
        }

        AuditLog::record('admin.settings_updated', Auth::id(), null);
        Flash::success('Global settings saved.');
        $this->redirect('/admin/settings');
    }

    public function logs(array $params = []): void
    {
        $actionFilter = trim((string) ($_GET['action'] ?? ''));
        $sql = 'SELECT al.*, u.email AS user_email, r.name AS restaurant_name
                FROM audit_logs al
                LEFT JOIN users u ON u.id = al.user_id
                LEFT JOIN restaurants r ON r.id = al.restaurant_id';
        $bind = [];

        if ($actionFilter !== '') {
            $sql .= ' WHERE al.action LIKE :act';
            $bind[':act'] = '%' . $actionFilter . '%';
        }

        $sql .= ' ORDER BY al.id DESC LIMIT 100';
        $logs = Database::fetchAll($sql, $bind);

        $this->render('admin/logs', [
            'title'        => 'Audit Logs — Super Admin',
            'headerTitle'  => 'Audit Logs',
            'activeNav'    => 'logs',
            'logs'         => $logs,
            'actionFilter' => $actionFilter,
        ], 'layouts/admin');
    }

    private function allSettings(): array
    {
        $rows = Database::fetchAll('SELECT `key`, value FROM settings');
        $map  = [];
        foreach ($rows as $row) {
            $map[$row['key']] = $row['value'];
        }
        return $map;
    }

    private function upsertSetting(string $key, string $value): void
    {
        Database::execute(
            'INSERT INTO settings (`key`, value) VALUES (:k, :v)
             ON DUPLICATE KEY UPDATE value = VALUES(value)',
            [':k' => $key, ':v' => $value]
        );
    }
}
