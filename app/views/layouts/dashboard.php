<?php
$pageTitle    = $title ?? ('Dashboard — ' . config('app.name', 'MenuQR SaaS'));
$flashes      = Flash::consume();
$currentUser  = $user ?? Auth::user();
$currentRest  = $restaurant ?? (Auth::restaurantId() ? Restaurant::findById(Auth::restaurantId()) : null);
$activeNav    = $activeNav ?? 'overview';

$announcement = '';
try {
    $banner = Database::fetchColumn('SELECT value FROM settings WHERE `key` = :k LIMIT 1', [':k' => 'announcement_banner']);
    if (is_string($banner)) {
        $announcement = trim($banner);
    }
} catch (Throwable $e) {
    $announcement = '';
}
$subState = $currentRest ? Restaurant::subscriptionState($currentRest) : null;

$sidebarLinks = [
    ['key' => 'overview',   'label' => 'Overview',    'href' => '/app',            'ready' => true],
    ['key' => 'categories', 'label' => 'Categories',  'href' => '/app/categories', 'ready' => true],
    ['key' => 'items',      'label' => 'Menu Items',  'href' => '/app/items',      'ready' => true],
    ['key' => 'qr',         'label' => 'QR Codes',    'href' => '/app/qr',         'ready' => true],
    ['key' => 'tables',     'label' => 'Tables',      'href' => '/app/tables',     'ready' => true],
    ['key' => 'design',     'label' => 'Menu Design', 'href' => '/app/design',     'ready' => true],
    ['key' => 'settings',   'label' => 'Settings',    'href' => '/app/settings',   'ready' => true],
    ['key' => 'analytics',  'label' => 'Analytics',   'href' => '/app/analytics',  'ready' => true],
    ['key' => 'billing',    'label' => 'Billing',     'href' => '/app/billing',    'ready' => true],
    ['key' => 'profile',    'label' => 'My Profile',  'href' => '/app/profile',    'ready' => true],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?></title>
    <?= Csrf::meta() ?>
    <link rel="icon" type="image/svg+xml" href="<?= e(asset('img/icon.svg')) ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/dashboard.css')) ?>">
</head>
<body class="dash-body">
    <div class="dash-shell">
        <!-- Desktop Sidebar -->
        <aside class="dash-sidebar" aria-label="Owner Navigation">
            <div class="dash-brand">
                <a href="<?= e(url('/app')) ?>" class="brand">
                    <span class="brand-mark" aria-hidden="true">QR</span>
                    <span class="brand-text"><?= e(config('app.name', 'MenuQR SaaS')) ?></span>
                </a>
            </div>

            <?php if ($currentRest): ?>
                <div class="dash-tenant-pill">
                    <div class="dash-tenant-name"><?= e($currentRest['name']) ?></div>
                    <div class="dash-tenant-meta">
                        <span class="status-pill status-<?= e($currentRest['status']) ?>"><?= e(ucfirst((string) $currentRest['status'])) ?></span>
                        <span class="slug-hint">/m/<?= e($currentRest['slug']) ?></span>
                    </div>
                </div>
            <?php endif; ?>

            <nav class="dash-nav">
                <?php foreach ($sidebarLinks as $item): ?>
                    <?php if ($item['ready']): ?>
                        <a href="<?= e(url($item['href'])) ?>" class="dash-nav-link <?= $activeNav === $item['key'] ? 'is-active' : '' ?>">
                            <span><?= e($item['label']) ?></span>
                        </a>
                    <?php else: ?>
                        <span class="dash-nav-link is-disabled" title="Coming in upcoming milestone">
                            <span><?= e($item['label']) ?></span>
                            <span class="soon-tag">Soon</span>
                        </span>
                    <?php endif; ?>
                <?php endforeach; ?>
            </nav>

            <div class="dash-sidebar-footer">
                <div class="user-summary">
                    <strong><?= e($currentUser['name'] ?? 'Owner') ?></strong>
                    <span><?= e($currentUser['email'] ?? '') ?></span>
                </div>
                <form method="POST" action="<?= e(url('/logout')) ?>">
                    <?= Csrf::field() ?>
                    <button type="submit" class="btn btn-outline btn-sm btn-block">Sign Out</button>
                </form>
            </div>
        </aside>

        <!-- Main Workspace -->
        <div class="dash-main-wrap">
            <header class="dash-topbar">
                <div class="dash-topbar-left">
                    <a href="<?= e(url('/app')) ?>" class="brand mobile-brand">
                        <span class="brand-mark" aria-hidden="true">QR</span>
                        <span class="brand-text"><?= e($currentRest['name'] ?? config('app.name', 'MenuQR SaaS')) ?></span>
                    </a>
                    <span class="desktop-page-title"><?= e($headerTitle ?? 'Owner Dashboard') ?></span>
                </div>
                <div class="dash-topbar-actions">
                    <?php if ($currentRest): ?>
                        <a href="<?= e(url('/m/' . $currentRest['slug'])) ?>" class="btn btn-outline btn-sm" target="_blank" rel="noopener">
                            Public Menu ↗
                        </a>
                    <?php endif; ?>
                    <form method="POST" action="<?= e(url('/logout')) ?>" class="inline-form mobile-logout">
                        <?= Csrf::field() ?>
                        <button type="submit" class="btn btn-outline btn-sm">Sign Out</button>
                    </form>
                </div>
            </header>

            <?php if (Auth::isImpersonating()): ?>
                <div class="dash-announcement" style="background:#eff6ff;color:#1e40af;border-bottom-color:#bfdbfe;" role="status">
                    <div class="dash-content-inner" style="display:flex;align-items:center;justify-content:space-between;gap:0.75rem;flex-wrap:wrap;">
                        <span><strong>Super Admin Impersonation:</strong> Viewing dashboard as <?= e($currentRest['name'] ?? 'Owner') ?>.</span>
                        <form method="POST" action="<?= e(url('/app/stop-impersonate')) ?>" class="inline-form">
                            <?= Csrf::field() ?>
                            <button type="submit" class="btn btn-outline btn-sm">Return to Super Admin</button>
                        </form>
                    </div>
                </div>
            <?php endif; ?>

            <?php if ($subState && $subState['state'] === 'grace'): ?>
                <div class="dash-announcement" style="background:#fef2f2;color:#991b1b;border-bottom-color:#fecaca;" role="alert">
                    <div class="dash-content-inner">
                        <strong>Grace Period:</strong> Your plan expired. Renew within <?= (int) $subState['days_remaining'] ?> day(s) to avoid menu downtime.
                        <a href="<?= e(url('/app/billing')) ?>" style="font-weight:700;text-decoration:underline;color:inherit;margin-left:0.5rem;">Renew Now →</a>
                    </div>
                </div>
            <?php endif; ?>

            <?php if ($announcement !== ''): ?>
                <div class="dash-announcement" role="region" aria-label="Announcement">
                    <div class="dash-content-inner">
                        <strong>Notice:</strong> <?= e($announcement) ?>
                    </div>
                </div>
            <?php endif; ?>

            <main class="dash-content">
                <div class="dash-content-inner">
                    <?php if (!empty($flashes)): ?>
                        <div class="flash-stack" role="status" aria-live="polite">
                            <?php foreach ($flashes as $flash): ?>
                                <div class="alert alert-<?= e($flash['type']) ?>" data-auto-dismiss>
                                    <span><?= e($flash['message']) ?></span>
                                    <button type="button" class="alert-close" aria-label="Dismiss">&times;</button>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <?= $content ?>
                </div>
            </main>
        </div>
    </div>

    <!-- Mobile Bottom Navigation -->
    <nav class="mobile-bottom-nav" aria-label="Mobile Navigation">
        <a href="<?= e(url('/app')) ?>" class="bottom-nav-item <?= $activeNav === 'overview' ? 'is-active' : '' ?>">
            <span class="bottom-nav-icon" aria-hidden="true">⌂</span>
            <span>Home</span>
        </a>
        <a href="<?= e(url('/app/categories')) ?>" class="bottom-nav-item <?= $activeNav === 'categories' ? 'is-active' : '' ?>">
            <span class="bottom-nav-icon" aria-hidden="true">☰</span>
            <span>Categories</span>
        </a>
        <a href="<?= e(url('/app/items')) ?>" class="bottom-nav-item <?= $activeNav === 'items' ? 'is-active' : '' ?>">
            <span class="bottom-nav-icon" aria-hidden="true">🍽</span>
            <span>Items</span>
        </a>
        <a href="<?= e(url('/app/settings')) ?>" class="bottom-nav-item <?= $activeNav === 'settings' ? 'is-active' : '' ?>">
            <span class="bottom-nav-icon" aria-hidden="true">⚙</span>
            <span>Settings</span>
        </a>
    </nav>

    <script src="<?= e(asset('js/app.js')) ?>" defer></script>
</body>
</html>
