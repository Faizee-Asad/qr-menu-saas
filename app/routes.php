<?php
declare(strict_types=1);

/**
 * Route Definitions
 * Registered on the Router instance provided by public_html/index.php.
 */

/** @var Router $router */

// Public
$router->get('/', [HomeController::class, 'index']);
$router->get('/pricing', [HomeController::class, 'pricing']);
$router->get('/demo', [HomeController::class, 'demo']);
$router->get('/manifest.json', [HomeController::class, 'manifest']);
$router->get('/sitemap.xml', [HomeController::class, 'sitemap']);
$router->get('/health', [HomeController::class, 'health']);
$router->get('/m/{slug}', [PublicMenuController::class, 'show']);
$router->get('/m/{slug}/manifest.json', [PublicMenuController::class, 'manifest']);

// Public Rate-Limited Beacons
$router->post('/api/track', [PublicApiController::class, 'track']);
$router->post('/api/call-waiter', [PublicApiController::class, 'callWaiter']);

// Auth (Guest-only for forms; CSRF-protected for POST)
$router->get('/login', [AuthController::class, 'showLogin'], [GuestMiddleware::class]);
$router->post('/login', [AuthController::class, 'login'], [CsrfMiddleware::class, GuestMiddleware::class]);

$router->get('/signup', [AuthController::class, 'showSignup'], [GuestMiddleware::class]);
$router->post('/signup', [AuthController::class, 'signup'], [CsrfMiddleware::class, GuestMiddleware::class]);

$router->get('/forgot-password', [AuthController::class, 'showForgotPassword'], [GuestMiddleware::class]);
$router->post('/forgot-password', [AuthController::class, 'sendResetLink'], [CsrfMiddleware::class, GuestMiddleware::class]);

$router->get('/reset-password', [AuthController::class, 'showResetPassword'], [GuestMiddleware::class]);
$router->post('/reset-password', [AuthController::class, 'resetPassword'], [CsrfMiddleware::class, GuestMiddleware::class]);

$router->post('/logout', [AuthController::class, 'logout'], [CsrfMiddleware::class, AuthMiddleware::class]);

// Protected Owner Dashboard & Menu Management
$router->get('/app', [DashboardController::class, 'index'], [OwnerMiddleware::class]);
$router->get('/app/categories', [CategoryController::class, 'index'], [OwnerMiddleware::class]);
$router->get('/app/addons', [AddonController::class, 'index'], [OwnerMiddleware::class]);
$router->post('/app/addons', [AddonController::class, 'store'], [CsrfMiddleware::class, OwnerMiddleware::class]);
$router->put('/app/addons/{id}', [AddonController::class, 'update'], [CsrfMiddleware::class, OwnerMiddleware::class]);
$router->delete('/app/addons/{id}', [AddonController::class, 'destroy'], [CsrfMiddleware::class, OwnerMiddleware::class]);

$router->get('/app/items', [ItemController::class, 'index'], [OwnerMiddleware::class]);
$router->get('/app/items/new', [ItemController::class, 'create'], [OwnerMiddleware::class]);
$router->get('/app/items/{id}/edit', [ItemController::class, 'edit'], [OwnerMiddleware::class]);
$router->post('/app/items/bulk', [ItemController::class, 'bulk'], [CsrfMiddleware::class, OwnerMiddleware::class]);
$router->get('/app/items/export', [ItemController::class, 'exportCsv'], [OwnerMiddleware::class]);
$router->post('/app/items/import', [ItemController::class, 'importCsv'], [CsrfMiddleware::class, OwnerMiddleware::class]);

$router->get('/app/settings', [SettingsController::class, 'edit'], [OwnerMiddleware::class]);
$router->post('/app/settings', [SettingsController::class, 'update'], [CsrfMiddleware::class, OwnerMiddleware::class]);
$router->get('/app/qr', [QrController::class, 'index'], [OwnerMiddleware::class]);
$router->get('/app/qr/print', [QrController::class, 'printMain'], [OwnerMiddleware::class]);
$router->get('/app/tables', [QrController::class, 'tables'], [OwnerMiddleware::class]);
$router->get('/app/tables/print', [QrController::class, 'printTables'], [OwnerMiddleware::class]);
$router->get('/app/design', [SettingsController::class, 'design'], [OwnerMiddleware::class]);
$router->post('/app/design', [SettingsController::class, 'updateDesign'], [CsrfMiddleware::class, OwnerMiddleware::class]);
$router->get('/app/analytics', [AnalyticsController::class, 'index'], [OwnerMiddleware::class]);
$router->get('/app/analytics/export', [AnalyticsController::class, 'exportCsv'], [OwnerMiddleware::class]);
$router->get('/app/billing', [BillingController::class, 'index'], [OwnerMiddleware::class]);
$router->post('/app/billing/manual', [BillingController::class, 'submitManual'], [CsrfMiddleware::class, OwnerMiddleware::class]);
$router->get('/app/billing/invoice/{id}', [BillingController::class, 'invoice'], [OwnerMiddleware::class]);
$router->get('/app/profile', [SettingsController::class, 'profile'], [OwnerMiddleware::class]);
$router->post('/app/profile', [SettingsController::class, 'updateProfile'], [CsrfMiddleware::class, OwnerMiddleware::class]);

// Protected Owner API (JSON + CSRF)
$router->post('/api/upload', [UploadController::class, 'store'], [CsrfMiddleware::class, OwnerMiddleware::class]);

$router->post('/api/categories', [CategoryController::class, 'store'], [CsrfMiddleware::class, OwnerMiddleware::class]);
$router->put('/api/categories/{id}', [CategoryController::class, 'update'], [CsrfMiddleware::class, OwnerMiddleware::class]);
$router->delete('/api/categories/{id}', [CategoryController::class, OwnerMiddleware::class]);
$router->post('/api/categories/reorder', [CategoryController::class, 'reorder'], [CsrfMiddleware::class, OwnerMiddleware::class]);

$router->post('/api/items', [ItemController::class, 'store'], [CsrfMiddleware::class, OwnerMiddleware::class]);
$router->put('/api/items/{id}', [ItemController::class, 'update'], [CsrfMiddleware::class, OwnerMiddleware::class]);
$router->delete('/api/items/{id}', [ItemController::class, 'destroy'], [CsrfMiddleware::class, OwnerMiddleware::class]);
$router->post('/api/items/{id}/toggle', [ItemController::class, 'toggle'], [CsrfMiddleware::class, OwnerMiddleware::class]);
$router->post('/api/items/{id}/soldout', [ItemController::class, 'soldout'], [CsrfMiddleware::class, OwnerMiddleware::class]);

$router->post('/api/tables/generate', [QrController::class, 'generateTables'], [CsrfMiddleware::class, OwnerMiddleware::class]);
$router->delete('/api/tables/{id}', [QrController::class, 'deleteTable'], [CsrfMiddleware::class, OwnerMiddleware::class]);

$router->post('/api/payments/create', [BillingController::class, 'createOrder'], [CsrfMiddleware::class, OwnerMiddleware::class]);
$router->post('/api/payments/verify', [BillingController::class, 'verify'], [CsrfMiddleware::class, OwnerMiddleware::class]);
$router->post('/api/payments/webhook', [BillingController::class, 'webhook']);

$router->post('/app/stop-impersonate', [AdminController::class, 'stopImpersonate'], [CsrfMiddleware::class, AuthMiddleware::class]);

// Super Admin Panel
$router->get('/admin', [AdminController::class, 'index'], [AdminMiddleware::class]);
$router->get('/admin/restaurants', [AdminController::class, 'restaurants'], [AdminMiddleware::class]);
$router->post('/admin/restaurants/{id}/status', [AdminController::class, 'updateRestaurantStatus'], [CsrfMiddleware::class, AdminMiddleware::class]);
$router->post('/admin/restaurants/{id}/extend', [AdminController::class, 'extendRestaurant'], [CsrfMiddleware::class, AdminMiddleware::class]);
$router->post('/admin/restaurants/{id}/impersonate', [AdminController::class, 'impersonate'], [CsrfMiddleware::class, AdminMiddleware::class]);

$router->get('/admin/plans', [AdminController::class, 'plans'], [AdminMiddleware::class]);
$router->post('/admin/plans', [AdminController::class, 'savePlan'], [CsrfMiddleware::class, AdminMiddleware::class]);
$router->post('/admin/plans/{id}', [AdminController::class, 'savePlan'], [CsrfMiddleware::class, AdminMiddleware::class]);

$router->get('/admin/payments', [AdminController::class, 'payments'], [AdminMiddleware::class]);
$router->post('/admin/payments/{id}/approve', [AdminController::class, 'approvePayment'], [CsrfMiddleware::class, AdminMiddleware::class]);
$router->post('/admin/payments/{id}/reject', [AdminController::class, 'rejectPayment'], [CsrfMiddleware::class, AdminMiddleware::class]);
$router->post('/admin/payments/manual', [AdminController::class, 'manualPayment'], [CsrfMiddleware::class, AdminMiddleware::class]);

$router->get('/admin/settings', [AdminController::class, 'settings'], [AdminMiddleware::class]);
$router->post('/admin/settings', [AdminController::class, 'updateSettings'], [CsrfMiddleware::class, AdminMiddleware::class]);
$router->get('/admin/logs', [AdminController::class, 'logs'], [AdminMiddleware::class]);
