<?php
$displayPlans = !empty($plans) ? $plans : [
    [
        'name'          => 'Trial (14 Days)',
        'slug'          => 'trial',
        'price_monthly' => 0,
        'price_yearly'  => 0,
        'limits'        => ['items' => 50, 'categories' => 10, 'tables' => 5],
        'features'      => ['variants_addons' => false, 'multi_language' => false, 'remove_branding' => false],
    ],
    [
        'name'          => 'Starter',
        'slug'          => 'starter',
        'price_monthly' => 299,
        'price_yearly'  => 2990,
        'limits'        => ['items' => 150, 'categories' => 30, 'tables' => 25],
        'features'      => ['variants_addons' => true, 'multi_language' => false, 'remove_branding' => false],
    ],
    [
        'name'          => 'Pro',
        'slug'          => 'pro',
        'price_monthly' => 699,
        'price_yearly'  => 6990,
        'limits'        => ['items' => -1, 'categories' => -1, 'tables' => -1],
        'features'      => ['variants_addons' => true, 'multi_language' => true, 'remove_branding' => true],
    ],
];
$fmtLimit = static fn (int $n): string => $n === -1 ? 'Unlimited' : (string) $n;
?>

<!-- Hero -->
<section class="landing-hero">
    <div class="container hero-grid">
        <div class="hero-copy">
            <span class="badge">Go Live in Under 10 Minutes · No App Install</span>
            <h1>Turn Your Restaurant Menu Into a Fast QR Experience</h1>
            <p class="lead">
                Sign up, add your dishes, customize your theme, and download printable table QR codes.
                Your guests scan and browse in under 2 seconds — even on 4G.
            </p>
            <div class="hero-actions">
                <a href="<?= e(url('/signup')) ?>" class="btn btn-primary">Start 14-Day Free Trial</a>
                <a href="<?= e(url('/demo')) ?>" class="btn btn-outline">View Live Demo Menu ↗</a>
            </div>
            <p class="hero-trust">No credit card required · Works on any smartphone browser · Instant WhatsApp ordering</p>
        </div>

        <div class="hero-mockup-wrap" aria-hidden="true">
            <div class="phone-mockup">
                <div class="phone-notch"></div>
                <div class="phone-screen">
                    <div class="mock-header">
                        <strong>Spice Garden Bistro</strong>
                        <span class="mock-table">Table 4</span>
                    </div>
                    <div class="mock-search">Search dishes...</div>
                    <div class="mock-tabs">
                        <span class="is-on">Starters</span>
                        <span>Pizzas</span>
                        <span>Drinks</span>
                    </div>
                    <div class="mock-item">
                        <div>
                            <div class="mock-item-name">Smoked Paneer Tikka</div>
                            <div class="mock-item-price">₹180 · Bestseller</div>
                        </div>
                        <span class="mock-add">+ Add</span>
                    </div>
                    <div class="mock-item">
                        <div>
                            <div class="mock-item-name">Margherita Classica</div>
                            <div class="mock-item-price">₹340 · Veg</div>
                        </div>
                        <span class="mock-add">+ Add</span>
                    </div>
                    <div class="mock-item is-dim">
                        <div>
                            <div class="mock-item-name">Truffle Burrata</div>
                            <div class="mock-item-price">Sold Out</div>
                        </div>
                    </div>
                    <div class="mock-cart-bar">
                        <span>2 items · ₹520</span>
                        <span>WhatsApp Order →</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- How It Works -->
<section class="landing-section">
    <div class="container">
        <div class="section-head">
            <h2>Live in 3 Simple Steps</h2>
            <p>Built for busy restaurant owners — zero technical setup required.</p>
        </div>
        <div class="steps-grid">
            <div class="card step-card">
                <span class="step-num">1</span>
                <h3>Sign Up &amp; Brand</h3>
                <p>Create your account in 60 seconds, upload your logo, and pick from 5 mobile-first menu themes.</p>
            </div>
            <div class="card step-card">
                <span class="step-num">2</span>
                <h3>Add Your Menu</h3>
                <p>Add categories, dishes, veg/non-veg tags, portion variants, add-ons, or import via CSV.</p>
            </div>
            <div class="card step-card">
                <span class="step-num">3</span>
                <h3>Download Table QRs</h3>
                <p>Generate styled QR posters and printable A4 table sheets in one click and place them on tables.</p>
            </div>
        </div>
    </div>
</section>

<!-- Features -->
<section class="landing-section section-alt">
    <div class="container">
        <div class="section-head">
            <h2>Everything Your Dining Room Needs</h2>
            <p>Fast menus for guests, effortless updates for your staff.</p>
        </div>
        <div class="features-grid">
            <article class="card feature-card">
                <h3>One-Click Sold Out</h3>
                <p>Out of an ingredient mid-rush? Mark any item Sold Out instantly from your phone.</p>
            </article>
            <article class="card feature-card">
                <h3>WhatsApp Table Orders</h3>
                <p>Guests build a cart with variants and add-ons and send a clean formatted order to your WhatsApp.</p>
            </article>
            <article class="card feature-card">
                <h3>Table QR &amp; A4 Print Sheets</h3>
                <p>Auto-generate Table 1…N with custom colors, your logo in the center, and ready-to-print A4 grids.</p>
            </article>
            <article class="card feature-card">
                <h3>5 Custom Menu Themes</h3>
                <p>Match your café or fine-dine vibe with Classic, Modern, Compact, Dark Lounge, or Chef Editorial.</p>
            </article>
            <article class="card feature-card">
                <h3>Scan &amp; Dish Analytics</h3>
                <p>Track daily scans, busiest tables, most viewed dishes, and customer device types without cookies.</p>
            </article>
            <article class="card feature-card">
                <h3>Fast &amp; Offline-Friendly</h3>
                <p>Server-rendered HTML with cached menus and lazy-loaded WebP photos for instant 4G loading.</p>
            </article>
        </div>
    </div>
</section>

<!-- Pricing Preview -->
<section class="landing-section" id="pricing">
    <div class="container">
        <div class="section-head">
            <h2>Simple, Transparent Pricing</h2>
            <p>Start free for 14 days. Upgrade anytime via Razorpay or UPI.</p>
            <div class="cycle-switch" style="margin-top:0.875rem;">
                <button type="button" class="btn btn-sm btn-primary js-mkt-cycle" data-cycle="monthly">Monthly</button>
                <button type="button" class="btn btn-sm btn-outline js-mkt-cycle" data-cycle="yearly">Yearly (2 Months Free)</button>
            </div>
        </div>

        <div class="pricing-grid">
            <?php foreach ($displayPlans as $p): ?>
                <?php
                $lim  = $p['limits'] ?? [];
                $feat = $p['features'] ?? [];
                $isFeatured = ($p['slug'] ?? '') === 'starter';
                ?>
                <article class="card pricing-card <?= $isFeatured ? 'is-featured' : '' ?>">
                    <?php if ($isFeatured): ?>
                        <span class="badge" style="align-self:flex-start;margin-bottom:0.25rem;">Most Popular</span>
                    <?php endif; ?>
                    <h3><?= e($p['name']) ?></h3>
                    <div class="pricing-amount" data-monthly="<?= e((string) $p['price_monthly']) ?>" data-yearly="<?= e((string) $p['price_yearly']) ?>">
                        <strong class="js-mkt-amount"><?= e(format_price($p['price_monthly'])) ?></strong>
                        <span class="js-mkt-period"><?= (float) $p['price_monthly'] > 0 ? '/month' : 'for 14 days' ?></span>
                    </div>
                    <ul class="plan-features">
                        <li>Up to <strong><?= e($fmtLimit((int) ($lim['items'] ?? 50))) ?></strong> menu items</li>
                        <li>Up to <strong><?= e($fmtLimit((int) ($lim['categories'] ?? 10))) ?></strong> categories</li>
                        <li>Up to <strong><?= e($fmtLimit((int) ($lim['tables'] ?? 5))) ?></strong> table QR codes</li>
                        <li>Variants &amp; Add-ons: <strong><?= !empty($feat['variants_addons']) ? 'Included' : '—' ?></strong></li>
                        <li>Multi-language menu: <strong><?= !empty($feat['multi_language']) ? 'Included' : '—' ?></strong></li>
                        <li>Remove branding: <strong><?= !empty($feat['remove_branding']) ? 'Included' : '—' ?></strong></li>
                    </ul>
                    <a href="<?= e(url('/signup')) ?>" class="btn <?= $isFeatured ? 'btn-primary' : 'btn-outline' ?> btn-block">
                        Start 14-Day Trial
                    </a>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- FAQ -->
<section class="landing-section section-alt">
    <div class="container" style="max-width:780px;">
        <div class="section-head">
            <h2>Frequently Asked Questions</h2>
        </div>
        <div class="faq-list">
            <details class="card faq-item" open>
                <summary>Do customers need to download an app to scan the QR menu?</summary>
                <p>No. Guests simply point their phone camera at the QR code and your menu opens directly in Chrome or Safari in under 2 seconds.</p>
            </details>
            <details class="card faq-item">
                <summary>Can I change prices or hide out-of-stock dishes without reprinting QR codes?</summary>
                <p>Yes! Your QR codes never change. Every price update, photo change, or Sold-Out toggle updates your live menu immediately.</p>
            </details>
            <details class="card faq-item">
                <summary>How does WhatsApp ordering work?</summary>
                <p>Guests add dishes, variants, and add-ons to their cart, enter their table number, and tap Send Order on WhatsApp to send a pre-formatted message directly to your restaurant's WhatsApp number.</p>
            </details>
            <details class="card faq-item">
                <summary>What happens when my 14-day trial ends?</summary>
                <p>You get a 3-day grace period to pick a Starter or Pro plan. Your menu and items stay safely saved so you can renew anytime.</p>
            </details>
        </div>
    </div>
</section>

<!-- Final CTA -->
<section class="landing-section">
    <div class="container">
        <div class="card cta-banner">
            <h2>Ready to Launch Your Digital QR Menu?</h2>
            <p>Join restaurants going paperless in under 10 minutes.</p>
            <div class="hero-actions" style="justify-content:center;margin-bottom:0;">
                <a href="<?= e(url('/signup')) ?>" class="btn btn-accent">Create Free Account</a>
                <a href="<?= e(url('/demo')) ?>" class="btn btn-outline" style="background:#fff;">Try Live Demo</a>
            </div>
        </div>
    </div>
</section>

<script type="application/ld+json">
<?= json_encode([
    '@context'            => 'https://schema.org',
    '@type'               => 'SoftwareApplication',
    'name'                => config('app.name', 'MenuQR SaaS'),
    'applicationCategory' => 'BusinessApplication',
    'operatingSystem'     => 'Web',
    'description'         => 'Cloud-based multi-tenant digital QR menu platform for restaurants and cafés.',
    'offers'              => [
        '@type'         => 'Offer',
        'price'         => '0',
        'priceCurrency' => 'INR',
    ],
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?>
</script>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const btns = document.querySelectorAll('.js-mkt-cycle');
    btns.forEach(function (btn) {
        btn.addEventListener('click', function () {
            const cycle = btn.getAttribute('data-cycle') === 'yearly' ? 'yearly' : 'monthly';
            btns.forEach(function (b) {
                const active = b.getAttribute('data-cycle') === cycle;
                b.classList.toggle('btn-primary', active);
                b.classList.toggle('btn-outline', !active);
            });
            document.querySelectorAll('.pricing-amount').forEach(function (box) {
                const m = Number(box.getAttribute('data-monthly') || 0);
                const y = Number(box.getAttribute('data-yearly') || 0);
                if (m <= 0) return;
                const val = cycle === 'yearly' ? y : m;
                box.querySelector('.js-mkt-amount').textContent = '₹' + val;
                box.querySelector('.js-mkt-period').textContent = cycle === 'yearly' ? '/year' : '/month';
            });
        });
    });
});
</script>
