<?php
$publicMenuUrl = base_url() . '/m/' . $restaurant['slug'];
?>

<div class="dash-grid-stats">
    <div class="stat-card">
        <span class="stat-label">Categories</span>
        <strong class="stat-value"><?= (int) $summary['categories_count'] ?></strong>
    </div>
    <div class="stat-card">
        <span class="stat-label">Menu Items</span>
        <strong class="stat-value"><?= (int) $summary['items_count'] ?></strong>
    </div>
    <div class="stat-card">
        <span class="stat-label">Tables</span>
        <strong class="stat-value"><?= (int) $summary['tables_count'] ?></strong>
    </div>
    <div class="stat-card">
        <span class="stat-label">Scans Today</span>
        <strong class="stat-value"><?= (int) $summary['scans_today'] ?></strong>
    </div>
</div>

<div class="dash-two-col">
    <!-- Onboarding Checklist -->
    <section class="card">
        <div class="card-head">
            <div>
                <h2>Go Live Checklist</h2>
                <p class="muted-text"><?= (int) $completedSteps ?> of <?= count($checklist) ?> steps completed</p>
            </div>
            <span class="badge"><?= round(($completedSteps / max(1, count($checklist))) * 100) ?>%</span>
        </div>

        <ul class="checklist">
            <?php foreach ($checklist as $step): ?>
                <li class="checklist-item <?= $step['done'] ? 'is-done' : '' ?>">
                    <span class="check-dot" aria-hidden="true"><?= $step['done'] ? '✓' : '' ?></span>
                    <span class="check-label"><?= e($step['label']) ?></span>
                    <?php if (($step['ready'] ?? true) && !$step['done']): ?>
                        <a href="<?= e(url($step['href'])) ?>" class="btn btn-outline btn-sm"><?= e($step['cta']) ?></a>
                    <?php elseif (!$step['done']): ?>
                        <span class="soon-tag"><?= e($step['cta']) ?></span>
                    <?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ul>
    </section>

    <!-- Restaurant Quick Info -->
    <section class="card">
        <div class="card-head">
            <div>
                <h2>Your Public Menu</h2>
                <p class="muted-text">Share this link or turn it into a QR code.</p>
            </div>
            <span class="status-pill status-<?= e($restaurant['status']) ?>"><?= e(ucfirst((string) $restaurant['status'])) ?></span>
        </div>

        <div class="public-url-box">
            <code><?= e($publicMenuUrl) ?></code>
        </div>

        <?php if (!empty($restaurant['trial_ends_at']) && $restaurant['status'] === 'trial'): ?>
            <p class="muted-text" style="margin-top: 0.75rem;">
                Free trial ends on <strong><?= e(date('d M Y', strtotime((string) $restaurant['trial_ends_at']))) ?></strong>.
            </p>
        <?php endif; ?>

        <div class="quick-actions-row">
            <a href="<?= e(url('/app/settings')) ?>" class="btn btn-primary">Edit Restaurant Profile</a>
            <a href="<?= e(url('/app/design')) ?>" class="btn btn-outline">Customize Theme</a>
        </div>
    </section>
</div>
