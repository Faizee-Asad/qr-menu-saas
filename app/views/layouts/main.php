<?php
$pageTitle    = $title ?? config('app.name', 'MenuQR SaaS');
$metaDesc     = $metaDescription ?? 'Create a fast, mobile-first digital QR menu for your restaurant or café in under 10 minutes.';
$canonical    = $canonicalUrl ?? '';
$flashes      = Flash::consume();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?></title>
    <meta name="description" content="<?= e($metaDesc) ?>">
    <meta property="og:title" content="<?= e($pageTitle) ?>">
    <meta property="og:description" content="<?= e($metaDesc) ?>">
    <meta property="og:type" content="website">
    <?php if ($canonical !== ''): ?>
        <link rel="canonical" href="<?= e($canonical) ?>">
        <meta property="og:url" content="<?= e($canonical) ?>">
    <?php endif; ?>
    <?= Csrf::meta() ?>
    <link rel="icon" type="image/svg+xml" href="<?= e(asset('img/icon.svg')) ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
</head>
<body>
    <header class="site-header">
        <div class="container header-inner">
            <a href="<?= e(url('/')) ?>" class="brand">
                <span class="brand-mark" aria-hidden="true">QR</span>
                <span class="brand-text"><?= e(config('app.name', 'MenuQR SaaS')) ?></span>
            </a>
            <nav class="nav-links" aria-label="Primary navigation">
                <a href="<?= e(url('/pricing')) ?>" class="nav-link">Pricing</a>
                <a href="<?= e(url('/demo')) ?>" class="nav-link">Demo</a>
                <?php if (Auth::check()): ?>
                    <?php if (Auth::isSuperAdmin()): ?>
                        <a href="<?= e(url('/admin')) ?>" class="nav-link">Admin</a>
                    <?php else: ?>
                        <a href="<?= e(url('/app')) ?>" class="nav-link">Dashboard</a>
                    <?php endif; ?>
                    <form method="POST" action="<?= e(url('/logout')) ?>" class="inline-form">
                        <?= Csrf::field() ?>
                        <button type="submit" class="btn btn-outline btn-sm">Sign Out</button>
                    </form>
                <?php else: ?>
                    <a href="<?= e(url('/login')) ?>" class="nav-link">Sign In</a>
                    <a href="<?= e(url('/signup')) ?>" class="btn btn-primary btn-sm">Start Free Trial</a>
                <?php endif; ?>
            </nav>
        </div>
    </header>

    <main class="main-content">
        <?php if (!empty($flashes)): ?>
            <div class="container flash-stack" role="status" aria-live="polite">
                <?php foreach ($flashes as $flash): ?>
                    <div class="alert alert-<?= e($flash['type']) ?>" data-auto-dismiss>
                        <span><?= e($flash['message']) ?></span>
                        <button type="button" class="alert-close" aria-label="Dismiss">&times;</button>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <?= $content ?>
    </main>

    <footer class="site-footer">
        <div class="container footer-inner">
            <p>&copy; <?= date('Y') ?> <?= e(config('app.name', 'MenuQR SaaS')) ?>. Built with plain PHP + MySQL.</p>
        </div>
    </footer>

    <script src="<?= e(asset('js/app.js')) ?>" defer></script>
</body>
</html>
