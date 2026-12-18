<?php
$theme        = preg_replace('/[^a-z]/', '', strtolower((string) ($restaurant['theme'] ?? 'classic'))) ?: 'classic';
$primaryColor = preg_match('/^#[0-9a-fA-F]{6}$/', (string) ($restaurant['primary_color'] ?? '')) ? $restaurant['primary_color'] : '#0F5C4D';
$fontName     = (string) ($restaurant['font'] ?? 'Inter');
$allowedFonts = ['Inter', 'Poppins', 'DM Sans', 'Playfair Display', 'Outfit'];
if (!in_array($fontName, $allowedFonts, true)) {
    $fontName = 'Inter';
}
$googleFontParam = str_replace(' ', '+', $fontName);

$currSym  = (string) ($restaurant['currency_symbol'] ?? '₹');
$currPos  = (string) ($restaurant['currency_position'] ?? 'before');
$hasInfo  = !empty($restaurant['wifi_name']) || !empty($hours['weekdays']) || !empty($hours['weekend']) || !empty($restaurant['tax_label']) || !empty($restaurant['service_charge_note']);

// Build compact JSON payload for bottom-sheet item details
$itemsMap = [];
foreach ($categories as $cat) {
    foreach ($cat['items'] as $it) {
        $itemsMap[(string) $it['id']] = $it;
    }
}
$whatsappDigits  = preg_replace('/\D+/', '', (string) ($restaurant['whatsapp'] ?? ''));
$whatsappEnabled = !empty($restaurant['whatsapp_order_enabled']) && $whatsappDigits !== '';
$callWaiterEnabled = !empty($restaurant['call_waiter_enabled']);

$clientConfig = [
    'restaurantId'      => (int) $restaurant['id'],
    'restaurantName'    => $restaurant['name'],
    'slug'              => $restaurant['slug'],
    'basePath'          => rtrim(url('/'), '/'),
    'trackUrl'          => url('/api/track'),
    'callWaiterUrl'     => url('/api/call-waiter'),
    'currencySymbol'    => $currSym,
    'currencyPos'       => $currPos,
    'tableId'           => $table ? (int) $table['id'] : null,
    'tableToken'        => $table ? $table['token'] : null,
    'tableLabel'        => $tableLabel,
    'whatsappEnabled'   => $whatsappEnabled,
    'whatsappNumber'    => $whatsappDigits,
    'callWaiterEnabled' => $callWaiterEnabled,
    'taxLabel'          => (string) ($restaurant['tax_label'] ?? ''),
    'serviceChargeNote' => (string) ($restaurant['service_charge_note'] ?? ''),
    'items'             => $itemsMap,
];
?>
<!DOCTYPE html>
<html lang="<?= e($restaurant['default_lang'] ?? 'en') ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?php if (!empty($restaurant['noindex_enabled'])): ?>
        <meta name="robots" content="noindex, nofollow">
    <?php endif; ?>
    <title><?= e($restaurant['name']) ?> — Digital Menu</title>
    <meta name="description" content="<?= e($restaurant['tagline'] ?: ('Explore the digital menu for ' . $restaurant['name'])) ?>">
    <meta name="theme-color" content="<?= e($primaryColor) ?>">
    <link rel="icon" type="image/svg+xml" href="<?= e(asset('img/icon.svg')) ?>">
    <link rel="manifest" href="<?= e(($restaurant['slug'] ?? '') === 'demo' ? url('/manifest.json') : url('/m/' . $restaurant['slug'] . '/manifest.json')) ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=<?= e($googleFontParam) ?>:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(asset('css/menu.css')) ?>">
    <style>
        :root {
            --menu-primary: <?= e($primaryColor) ?>;
            --menu-font: '<?= e($fontName) ?>', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
        }
    </style>
</head>
<body class="theme-<?= e($theme) ?>">
    <!-- Restaurant Header -->
    <header class="menu-hero">
        <?php if (!empty($restaurant['cover_image'])): ?>
            <div class="menu-cover">
                <img src="<?= e(url($restaurant['cover_image'])) ?>" alt="<?= e($restaurant['name']) ?>" class="menu-cover-img">
            </div>
        <?php endif; ?>

        <div class="menu-container menu-header-card">
            <div class="menu-identity">
                <?php if (!empty($restaurant['logo'])): ?>
                    <img src="<?= e(url($restaurant['logo'])) ?>" alt="<?= e($restaurant['name']) ?>" class="menu-logo">
                <?php endif; ?>
                <div class="menu-title-block">
                    <div class="menu-title-top">
                        <h1><?= e($restaurant['name']) ?></h1>
                        <?php if ($tableLabel !== ''): ?>
                            <span class="table-badge"><?= e($tableLabel) ?></span>
                        <?php endif; ?>
                    </div>
                    <?php if (!empty($restaurant['tagline'])): ?>
                        <p class="menu-tagline"><?= e($restaurant['tagline']) ?></p>
                    <?php endif; ?>
                </div>
            </div>

            <div class="menu-header-actions">
                <?php if ($callWaiterEnabled): ?>
                    <button type="button" id="call-waiter-btn" class="pill-btn pill-btn-accent">
                        🔔 Call Waiter
                    </button>
                <?php endif; ?>
                <?php if ($showLangSwitch): ?>
                    <button type="button" id="lang-toggle-btn" class="pill-btn" aria-pressed="false">
                        Alt Lang
                    </button>
                <?php endif; ?>
                <?php if ($hasInfo): ?>
                    <button type="button" id="info-toggle-btn" class="pill-btn" aria-expanded="false" aria-controls="restaurant-info-drawer">
                        Info &amp; Wi-Fi
                    </button>
                <?php endif; ?>
            </div>

            <?php if ($hasInfo): ?>
                <div id="restaurant-info-drawer" class="info-drawer" hidden>
                    <?php if (!empty($restaurant['wifi_name'])): ?>
                        <div class="info-row">
                            <span><strong>Wi-Fi:</strong> <?= e($restaurant['wifi_name']) ?></span>
                            <?php if (!empty($restaurant['wifi_pass'])): ?>
                                <button type="button" class="copy-wifi-btn" data-pass="<?= e($restaurant['wifi_pass']) ?>">
                                    Pass: <code><?= e($restaurant['wifi_pass']) ?></code> · Copy
                                </button>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                    <?php if (!empty($hours['weekdays']) || !empty($hours['weekend'])): ?>
                        <div class="info-row">
                            <?php if (!empty($hours['weekdays'])): ?>
                                <span><strong>Mon–Fri:</strong> <?= e($hours['weekdays']) ?></span>
                            <?php endif; ?>
                            <?php if (!empty($hours['weekend'])): ?>
                                <span><strong>Sat–Sun:</strong> <?= e($hours['weekend']) ?></span>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                    <?php if (!empty($restaurant['tax_label']) || !empty($restaurant['service_charge_note'])): ?>
                        <div class="info-row info-notes">
                            <?php if (!empty($restaurant['tax_label'])): ?>
                                <span><?= e($restaurant['tax_label']) ?></span>
                            <?php endif; ?>
                            <?php if (!empty($restaurant['service_charge_note'])): ?>
                                <span><?= e($restaurant['service_charge_note']) ?></span>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </header>

    <!-- Sticky Search, Veg Filter & Category Tabs -->
    <div class="sticky-controls">
        <div class="menu-container">
            <div class="search-filter-row">
                <div class="search-input-wrap">
                    <span class="search-icon" aria-hidden="true">⌕</span>
                    <input
                        type="search"
                        id="menu-search"
                        placeholder="Search dishes..."
                        aria-label="Search menu items"
                        class="menu-search-input"
                    >
                </div>
                <button type="button" id="veg-only-btn" class="veg-filter-btn" aria-pressed="false">
                    <span class="diet-dot diet-veg" aria-hidden="true"></span>
                    <span>Veg Only</span>
                </button>
            </div>

            <?php if (!empty($categories)): ?>
                <nav class="cat-tabs-scroll" aria-label="Menu Categories">
                    <?php foreach ($categories as $idx => $cat): ?>
                        <a
                            href="#cat-<?= (int) $cat['id'] ?>"
                            class="cat-tab <?= $idx === 0 ? 'is-active' : '' ?>"
                            data-cat-target="cat-<?= (int) $cat['id'] ?>"
                            data-primary="<?= e($cat['name']) ?>"
                            data-alt="<?= e($cat['name_alt'] ?? '') ?>"
                        >
                            <?= e($cat['name']) ?>
                        </a>
                    <?php endforeach; ?>
                </nav>
            <?php endif; ?>
        </div>
    </div>

    <!-- Menu Content -->
    <main class="menu-container menu-main">
        <?php if (empty($categories)): ?>
            <div class="menu-empty-card">
                <h2>Menu Coming Soon</h2>
                <p>No active dishes are published right now. Please check back shortly.</p>
            </div>
        <?php else: ?>
            <div id="menu-no-results" class="menu-empty-card" hidden>
                <h3>No matching dishes</h3>
                <p>Try clearing your search or turning off the Veg Only filter.</p>
            </div>

            <?php foreach ($categories as $cat): ?>
                <section id="cat-<?= (int) $cat['id'] ?>" class="menu-cat-section" data-cat-section>
                    <div class="cat-section-head">
                        <h2 data-primary="<?= e($cat['name']) ?>" data-alt="<?= e($cat['name_alt'] ?? '') ?>">
                            <?= e($cat['name']) ?>
                        </h2>
                        <span class="cat-count"><?= count($cat['items']) ?></span>
                    </div>

                    <div class="menu-items-grid">
                        <?php foreach ($cat['items'] as $item): ?>
                            <?php
                            $hasVariants = !empty($item['variants']);
                            $displayPrice = $hasVariants
                                ? min(array_column($item['variants'], 'price'))
                                : $item['price'];
                            $priceText = ($hasVariants ? 'From ' : '') . format_price($displayPrice, $currSym, $currPos);
                            $searchBlob = mb_strtolower(
                                $item['name'] . ' ' . ($item['name_alt'] ?? '') . ' ' . ($item['description'] ?? '') . ' ' . implode(' ', $item['tags']),
                                'UTF-8'
                            );
                            ?>
                            <article
                                class="menu-item-card <?= $item['is_soldout'] ? 'is-soldout' : '' ?>"
                                data-item-id="<?= (int) $item['id'] ?>"
                                data-food-type="<?= e($item['food_type']) ?>"
                                data-search="<?= e($searchBlob) ?>"
                                tabindex="0"
                                role="button"
                                aria-label="<?= e($item['name'] . ' — ' . $priceText . ($item['is_soldout'] ? ', Sold out' : '')) ?>"
                            >
                                <div class="item-card-body">
                                    <div class="item-badges-row">
                                        <span class="diet-dot diet-<?= e($item['food_type']) ?>" title="<?= e(ucfirst($item['food_type'])) ?>"></span>
                                        <?php if ($item['is_soldout']): ?>
                                            <span class="tag-pill tag-soldout">Sold Out</span>
                                        <?php endif; ?>
                                        <?php foreach ($item['tags'] as $tag): ?>
                                            <span class="tag-pill"><?= e($tag) ?></span>
                                        <?php endforeach; ?>
                                        <?php if ($item['spice_level'] !== 'none'): ?>
                                            <span class="spice-pill"><?= e(ucfirst($item['spice_level'])) ?></span>
                                        <?php endif; ?>
                                    </div>

                                    <h3 class="item-card-title" data-primary="<?= e($item['name']) ?>" data-alt="<?= e($item['name_alt'] ?? '') ?>">
                                        <?= e($item['name']) ?>
                                    </h3>

                                    <?php if (!empty($item['description'])): ?>
                                        <p class="item-card-desc" data-primary="<?= e($item['description']) ?>" data-alt="<?= e($item['description_alt'] ?? '') ?>">
                                            <?= e($item['description']) ?>
                                        </p>
                                    <?php endif; ?>

                                    <div class="item-card-footer">
                                        <span class="item-card-price"><?= e($priceText) ?></span>
                                        <?php if (!$item['is_soldout'] && ($hasVariants || !empty($item['addon_groups']))): ?>
                                            <span class="customizable-hint">Customizable</span>
                                        <?php endif; ?>
                                    </div>
                                </div>

                                <?php if (!empty($item['image'])): ?>
                                    <div class="item-card-media">
                                        <img
                                            src="<?= e(url($item['image'])) ?>"
                                            alt="<?= e($item['name']) ?>"
                                            loading="lazy"
                                            decoding="async"
                                            class="item-card-img"
                                        >
                                    </div>
                                <?php endif; ?>
                            </article>
                        <?php endforeach; ?>
                    </div>
                </section>
            <?php endforeach; ?>
        <?php endif; ?>
    </main>

    <!-- Restaurant Footer -->
    <footer class="menu-footer">
        <div class="menu-container menu-footer-inner">
            <?php if (!empty($restaurant['address'])): ?>
                <p class="footer-address"><?= e($restaurant['address']) ?></p>
            <?php endif; ?>

            <div class="footer-links-row">
                <?php if (!empty($restaurant['phone'])): ?>
                    <a href="tel:<?= e(preg_replace('/\s+/', '', (string) $restaurant['phone'])) ?>" class="footer-pill">Call</a>
                <?php endif; ?>
                <?php if (!empty($restaurant['whatsapp'])): ?>
                    <a href="https://wa.me/<?= e(preg_replace('/\D+/', '', (string) $restaurant['whatsapp'])) ?>" target="_blank" rel="noopener" class="footer-pill">WhatsApp</a>
                <?php endif; ?>
                <?php if (!empty($restaurant['maps_url'])): ?>
                    <a href="<?= e($restaurant['maps_url']) ?>" target="_blank" rel="noopener" class="footer-pill">Directions</a>
                <?php endif; ?>
                <?php if (!empty($social['instagram'])): ?>
                    <a href="<?= e($social['instagram']) ?>" target="_blank" rel="noopener" class="footer-pill">Instagram</a>
                <?php endif; ?>
                <?php if (!empty($social['facebook'])): ?>
                    <a href="<?= e($social['facebook']) ?>" target="_blank" rel="noopener" class="footer-pill">Facebook</a>
                <?php endif; ?>
                <?php if (!empty($social['website'])): ?>
                    <a href="<?= e($social['website']) ?>" target="_blank" rel="noopener" class="footer-pill">Website</a>
                <?php endif; ?>
            </div>

            <?php if (!$removeBranding): ?>
                <p class="powered-by">
                    Powered by <a href="<?= e(url('/')) ?>"><?= e(config('app.name', 'MenuQR SaaS')) ?></a>
                </p>
            <?php endif; ?>
        </div>
    </footer>

    <!-- Floating Cart Bar (WhatsApp Order) -->
    <?php if ($whatsappEnabled): ?>
        <div id="cart-floating-bar" class="cart-floating-bar" hidden>
            <button type="button" id="open-cart-btn" class="cart-bar-btn">
                <span id="cart-bar-summary">0 items · ₹0</span>
                <span class="cart-bar-cta">View Order →</span>
            </button>
        </div>

        <!-- Cart & WhatsApp Order Bottom-Sheet -->
        <div id="cart-sheet-backdrop" class="sheet-backdrop" hidden>
            <div class="item-sheet" role="dialog" aria-modal="true" aria-labelledby="cart-sheet-title">
                <div class="sheet-handle" aria-hidden="true"></div>
                <button type="button" id="cart-close-btn" class="sheet-close" aria-label="Close">&times;</button>
                <div id="cart-sheet-body" class="sheet-body"></div>
            </div>
        </div>
    <?php endif; ?>

    <!-- Toast Notification -->
    <div id="menu-toast" class="menu-toast" role="status" aria-live="polite" hidden></div>

    <!-- Item Detail Bottom-Sheet -->
    <div id="item-sheet-backdrop" class="sheet-backdrop" hidden>
        <div class="item-sheet" role="dialog" aria-modal="true" aria-labelledby="sheet-title">
            <div class="sheet-handle" aria-hidden="true"></div>
            <button type="button" id="sheet-close-btn" class="sheet-close" aria-label="Close">&times;</button>
            <div id="sheet-body" class="sheet-body"></div>
        </div>
    </div>

    <script type="application/json" id="menu-data"><?= json_encode($clientConfig, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?></script>
    <script src="<?= e(asset('js/menu.js')) ?>" defer></script>
    <script>
    if ('serviceWorker' in navigator) {
        window.addEventListener('load', function () {
            navigator.serviceWorker.register('<?= e(url('/sw.js')) ?>').catch(function () {});
        });
    }
    </script>
</body>
</html>
