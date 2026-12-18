<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title><?= e($restaurant['name'] ?? 'Menu') ?> — Temporarily Unavailable</title>
    <link rel="stylesheet" href="<?= e(asset('css/menu.css')) ?>">
</head>
<body class="theme-classic">
    <main class="unavailable-wrap">
        <div class="unavailable-card">
            <?php if (!empty($restaurant['logo'])): ?>
                <img src="<?= e(url($restaurant['logo'])) ?>" alt="<?= e($restaurant['name']) ?>" class="unavailable-logo">
            <?php endif; ?>
            <h1><?= e($restaurant['name'] ?? 'Restaurant Menu') ?></h1>
            <p class="unavailable-title">Menu Temporarily Unavailable</p>
            <p class="unavailable-desc">
                This digital menu is currently paused. Please ask your server for assistance or check back shortly.
            </p>
            <?php if (!empty($restaurant['phone'])): ?>
                <a href="tel:<?= e(preg_replace('/\s+/', '', (string) $restaurant['phone'])) ?>" class="menu-btn-primary">
                    Call Restaurant
                </a>
            <?php endif; ?>
        </div>
    </main>
</body>
</html>
