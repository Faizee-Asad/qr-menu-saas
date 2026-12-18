<?php
$displayPlans = !empty($plans) ? $plans : [
    [
        'name'          => 'Trial (14 Days)',
        'slug'          => 'trial',
        'price_monthly' => 0,
        'price_yearly'  => 0,
        'limits'        => ['items' => 50, 'categories' => 10, 'tables' => 5],
        'features'      => ['images' => true, 'variants_addons' => false, 'whatsapp_order' => true, 'analytics' => 'basic', 'multi_language' => false, 'remove_branding' => false],
    ],
    [
        'name'          => 'Starter',
        'slug'          => 'starter',
        'price_monthly' => 299,
        'price_yearly'  => 2990,
        'limits'        => ['items' => 150, 'categories' => 30, 'tables' => 25],
        'features'      => ['images' => true, 'variants_addons' => true, 'whatsapp_order' => true, 'analytics' => 'basic', 'multi_language' => false, 'remove_branding' => false],
    ],
    [
        'name'          => 'Pro',
        'slug'          => 'pro',
        'price_monthly' => 699,
        'price_yearly'  => 6990,
        'limits'        => ['items' => -1, 'categories' => -1, 'tables' => -1],
        'features'      => ['images' => true, 'variants_addons' => true, 'whatsapp_order' => true, 'analytics' => 'advanced', 'multi_language' => true, 'remove_branding' => true],
    ],
];
$fmtLimit = static fn (int $n): string => $n === -1 ? 'Unlimited' : (string) $n;
?>

<section class="landing-section">
    <div class="container">
        <div class="section-head">
            <span class="badge">14-Day Free Trial · No Credit Card Required</span>
            <h1 style="margin:0 0 0.5rem;">Plans That Grow With Your Restaurant</h1>
            <p>Upgrade, renew, or switch anytime. GST invoices generated automatically.</p>
            <div class="cycle-switch" style="margin-top:1rem;">
                <button type="button" class="btn btn-sm btn-primary js-mkt-cycle" data-cycle="monthly">Monthly</button>
                <button type="button" class="btn btn-sm btn-outline js-mkt-cycle" data-cycle="yearly">Yearly (2 Months Free)</button>
            </div>
        </div>

        <div class="pricing-grid" style="margin-bottom:2rem;">
            <?php foreach ($displayPlans as $p): ?>
                <?php
                $lim  = $p['limits'] ?? [];
                $feat = $p['features'] ?? [];
                $isFeatured = ($p['slug'] ?? '') === 'starter';
                ?>
                <article class="card pricing-card <?= $isFeatured ? 'is-featured' : '' ?>">
                    <?php if ($isFeatured): ?>
                        <span class="badge" style="align-self:flex-start;margin-bottom:0.25rem;">Recommended</span>
                    <?php endif; ?>
                    <h3><?= e($p['name']) ?></h3>
                    <div class="pricing-amount" data-monthly="<?= e((string) $p['price_monthly']) ?>" data-yearly="<?= e((string) $p['price_yearly']) ?>">
                        <strong class="js-mkt-amount"><?= e(format_price($p['price_monthly'])) ?></strong>
                        <span class="js-mkt-period"><?= (float) $p['price_monthly'] > 0 ? '/month' : 'for 14 days' ?></span>
                    </div>
                    <ul class="plan-features">
                        <li>Menu items: <strong><?= e($fmtLimit((int) ($lim['items'] ?? 50))) ?></strong></li>
                        <li>Categories: <strong><?= e($fmtLimit((int) ($lim['categories'] ?? 10))) ?></strong></li>
                        <li>Table QR codes: <strong><?= e($fmtLimit((int) ($lim['tables'] ?? 5))) ?></strong></li>
                        <li>Variants &amp; Add-ons: <strong><?= !empty($feat['variants_addons']) ? 'Yes' : 'No' ?></strong></li>
                        <li>Analytics: <strong><?= e(ucfirst((string) ($feat['analytics'] ?? 'basic'))) ?></strong></li>
                        <li>Multi-language menu: <strong><?= !empty($feat['multi_language']) ? 'Yes' : 'No' ?></strong></li>
                        <li>Remove "Powered by": <strong><?= !empty($feat['remove_branding']) ? 'Yes' : 'No' ?></strong></li>
                    </ul>
                    <a href="<?= e(url('/signup')) ?>" class="btn <?= $isFeatured ? 'btn-primary' : 'btn-outline' ?> btn-block">
                        Start Free Trial
                    </a>
                </article>
            <?php endforeach; ?>
        </div>

        <div class="card" style="text-align:center;">
            <h2 style="margin:0 0 0.35rem;">Want to see how guests experience it?</h2>
            <p class="muted-text" style="margin:0 0 1rem;">Open our interactive demo menu with variants, add-ons, veg filters, and WhatsApp cart.</p>
            <a href="<?= e(url('/demo')) ?>" class="btn btn-outline">Open Live Demo Menu ↗</a>
        </div>
    </div>
</section>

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
