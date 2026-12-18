<?php
$isEdit = $editPlan !== null;
$formAction = $isEdit ? url('/admin/plans/' . (int) $editPlan['id']) : url('/admin/plans');
$lim = $editPlan['limits'] ?? ['items' => 50, 'categories' => 10, 'tables' => 5];
$feat = $editPlan['features'] ?? [];
?>

<div class="dash-two-col">
    <section class="card">
        <h2><?= $isEdit ? 'Edit Plan: ' . e($editPlan['name']) : 'Create Plan' ?></h2>
        <form method="POST" action="<?= e($formAction) ?>" class="form-stack" style="margin-top:1rem;">
            <?= Csrf::field() ?>
            <div class="form-grid-2">
                <div class="form-group">
                    <label for="plan_name">Plan Name *</label>
                    <input type="text" id="plan_name" name="name" value="<?= e($editPlan['name'] ?? '') ?>" required class="form-control">
                </div>
                <div class="form-group">
                    <label for="plan_slug">Slug *</label>
                    <input type="text" id="plan_slug" name="slug" value="<?= e($editPlan['slug'] ?? '') ?>" required class="form-control">
                </div>
            </div>

            <div class="form-grid-2">
                <div class="form-group">
                    <label for="price_monthly">Monthly Price (₹)</label>
                    <input type="number" step="0.01" min="0" id="price_monthly" name="price_monthly" value="<?= e($editPlan['price_monthly'] ?? '0') ?>" class="form-control">
                </div>
                <div class="form-group">
                    <label for="price_yearly">Yearly Price (₹)</label>
                    <input type="number" step="0.01" min="0" id="price_yearly" name="price_yearly" value="<?= e($editPlan['price_yearly'] ?? '0') ?>" class="form-control">
                </div>
            </div>

            <div class="form-grid-3">
                <div class="form-group">
                    <label for="limit_items">Items Limit (-1 = ∞)</label>
                    <input type="number" id="limit_items" name="limit_items" value="<?= (int) ($lim['items'] ?? 50) ?>" class="form-control">
                </div>
                <div class="form-group">
                    <label for="limit_categories">Categories (-1 = ∞)</label>
                    <input type="number" id="limit_categories" name="limit_categories" value="<?= (int) ($lim['categories'] ?? 10) ?>" class="form-control">
                </div>
                <div class="form-group">
                    <label for="limit_tables">Tables (-1 = ∞)</label>
                    <input type="number" id="limit_tables" name="limit_tables" value="<?= (int) ($lim['tables'] ?? 5) ?>" class="form-control">
                </div>
            </div>

            <div class="form-grid-2">
                <div class="form-group">
                    <label for="feat_analytics">Analytics Level</label>
                    <select id="feat_analytics" name="feat_analytics" class="form-control">
                        <option value="basic" <?= ($feat['analytics'] ?? 'basic') === 'basic' ? 'selected' : '' ?>>Basic</option>
                        <option value="advanced" <?= ($feat['analytics'] ?? 'basic') === 'advanced' ? 'selected' : '' ?>>Advanced</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="sort_order">Sort Order</label>
                    <input type="number" id="sort_order" name="sort_order" value="<?= (int) ($editPlan['sort_order'] ?? 0) ?>" class="form-control">
                </div>
            </div>

            <div class="toggle-stack">
                <label class="toggle-row"><input type="checkbox" name="feat_variants_addons" value="1" <?= !empty($feat['variants_addons']) ? 'checked' : '' ?>><span>Variants &amp; Add-ons</span></label>
                <label class="toggle-row"><input type="checkbox" name="feat_whatsapp_order" value="1" <?= (!$isEdit || !empty($feat['whatsapp_order'])) ? 'checked' : '' ?>><span>WhatsApp Ordering</span></label>
                <label class="toggle-row"><input type="checkbox" name="feat_multi_language" value="1" <?= !empty($feat['multi_language']) ? 'checked' : '' ?>><span>Multi-language Menu</span></label>
                <label class="toggle-row"><input type="checkbox" name="feat_remove_branding" value="1" <?= !empty($feat['remove_branding']) ? 'checked' : '' ?>><span>Remove "Powered by" Branding</span></label>
                <label class="toggle-row"><input type="checkbox" name="feat_custom_domain" value="1" <?= !empty($feat['custom_domain']) ? 'checked' : '' ?>><span>Custom Domain (Phase 2)</span></label>
                <label class="toggle-row"><input type="checkbox" name="is_active" value="1" <?= (!$isEdit || !empty($editPlan['is_active'])) ? 'checked' : '' ?>><span>Active Plan</span></label>
            </div>

            <div class="quick-actions-row">
                <button type="submit" class="btn btn-primary"><?= $isEdit ? 'Update Plan' : 'Create Plan' ?></button>
                <?php if ($isEdit): ?>
                    <a href="<?= e(url('/admin/plans')) ?>" class="btn btn-outline">Cancel</a>
                <?php endif; ?>
            </div>
        </form>
    </section>

    <section class="card">
        <h2>All Plans (<?= count($plans) ?>)</h2>
        <div class="table-responsive" style="margin-top:1rem;">
            <table class="data-table">
                <thead>
                    <tr><th>Plan</th><th>Monthly / Yearly</th><th>Limits</th><th>Status</th><th></th></tr>
                </thead>
                <tbody>
                    <?php foreach ($plans as $p): ?>
                        <?php $l = $p['limits'] ?? []; ?>
                        <tr>
                            <td>
                                <strong><?= e($p['name']) ?></strong>
                                <div class="muted-text" style="font-size:0.78rem;"><?= e($p['slug']) ?></div>
                            </td>
                            <td><?= e(format_price($p['price_monthly'])) ?> / <?= e(format_price($p['price_yearly'])) ?></td>
                            <td style="font-size:0.82rem;">
                                Items: <?= (int) ($l['items'] ?? 0) === -1 ? '∞' : (int) ($l['items'] ?? 0) ?> ·
                                Cats: <?= (int) ($l['categories'] ?? 0) === -1 ? '∞' : (int) ($l['categories'] ?? 0) ?> ·
                                Tables: <?= (int) ($l['tables'] ?? 0) === -1 ? '∞' : (int) ($l['tables'] ?? 0) ?>
                            </td>
                            <td><span class="status-pill <?= !empty($p['is_active']) ? '' : 'status-expired' ?>"><?= !empty($p['is_active']) ? 'Active' : 'Inactive' ?></span></td>
                            <td><a href="<?= e(url('/admin/plans?edit=' . (int) $p['id'])) ?>" class="btn btn-outline btn-sm">Edit</a></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>
