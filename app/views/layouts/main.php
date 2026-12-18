<?php
$pageTitle = $title ?? config('app.name', 'MenuQR SaaS');
$flashes   = Flash::consume();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?></title>
    <?= Csrf::meta() ?>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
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
                <a href="<?= e(url('/health')) ?>" class="nav-link">Health</a>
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
