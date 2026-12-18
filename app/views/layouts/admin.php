<?php
$pageTitle   = $title ?? ('Super Admin — ' . config('app.name', 'MenuQR SaaS'));
$flashes     = Flash::consume();
$currentUser = Auth::user();
$activeNav   = $activeNav ?? 'overview';

$adminNav = [
    ['key' => 'overview',    'label' => 'Overview',     'href' => '/admin'],
    ['key' => 'restaurants', 'label' => 'Restaurants',  'href' => '/admin/restaurants'],
    ['key' => 'plans',       'label' => 'Plans',        'href' => '/admin/plans'],
    ['key' => 'payments',    'label' => 'Payments',     'href' => '/admin/payments'],
    ['key' => 'settings',    'label' => 'Settings',     'href' => '/admin/settings'],
    ['key' => 'logs',        'label' => 'Audit Logs',   'href' => '/admin/logs'],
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
        <aside class="dash-sidebar" aria-label="Super Admin Navigation">
            <div class="dash-brand">
                <a href="<?= e(url('/admin')) ?>" class="brand">
                    <span class="brand-mark" style="background:#ea580c;" aria-hidden="true">SA</span>
                    <span class="brand-text">Super Admin</span>
                </a>
            </div>

            <nav class="dash-nav">
                <?php foreach ($adminNav as $item): ?>
                    <a href="<?= e(url($item['href'])) ?>" class="dash-nav-link <?= $activeNav === $item['key'] ? 'is-active' : '' ?>">
                        <span><?= e($item['label']) ?></span>
                    </a>
                <?php endforeach; ?>
            </nav>

            <div class="dash-sidebar-footer">
                <div class="user-summary">
                    <strong><?= e($currentUser['name'] ?? 'Admin') ?></strong>
                    <span><?= e($currentUser['email'] ?? '') ?></span>
                </div>
                <form method="POST" action="<?= e(url('/logout')) ?>">
                    <?= Csrf::field() ?>
                    <button type="submit" class="btn btn-outline btn-sm btn-block">Sign Out</button>
                </form>
            </div>
        </aside>

        <div class="dash-main-wrap">
            <header class="dash-topbar">
                <div class="dash-topbar-left">
                    <a href="<?= e(url('/admin')) ?>" class="brand mobile-brand">
                        <span class="brand-mark" style="background:#ea580c;" aria-hidden="true">SA</span>
                        <span class="brand-text">Super Admin</span>
                    </a>
                    <span class="desktop-page-title"><?= e($headerTitle ?? 'Super Admin') ?></span>
                </div>
                <div class="dash-topbar-actions">
                    <a href="<?= e(url('/')) ?>" class="btn btn-outline btn-sm">Public Site ↗</a>
                    <form method="POST" action="<?= e(url('/logout')) ?>" class="inline-form mobile-logout">
                        <?= Csrf::field() ?>
                        <button type="submit" class="btn btn-outline btn-sm">Sign Out</button>
                    </form>
                </div>
            </header>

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

    <nav class="mobile-bottom-nav" aria-label="Admin Mobile Navigation">
        <a href="<?= e(url('/admin')) ?>" class="bottom-nav-item <?= $activeNav === 'overview' ? 'is-active' : '' ?>">
            <span class="bottom-nav-icon">⌂</span><span>Overview</span>
        </a>
        <a href="<?= e(url('/admin/restaurants')) ?>" class="bottom-nav-item <?= $activeNav === 'restaurants' ? 'is-active' : '' ?>">
            <span class="bottom-nav-icon">🏪</span><span>Tenants</span>
        </a>
        <a href="<?= e(url('/admin/payments')) ?>" class="bottom-nav-item <?= $activeNav === 'payments' ? 'is-active' : '' ?>">
            <span class="bottom-nav-icon">₹</span><span>Payments</span>
        </a>
        <a href="<?= e(url('/admin/settings')) ?>" class="bottom-nav-item <?= $activeNav === 'settings' ? 'is-active' : '' ?>">
            <span class="bottom-nav-icon">⚙</span><span>Settings</span>
        </a>
    </nav>

    <script src="<?= e(asset('js/app.js')) ?>" defer></script>
</body>
</html>
