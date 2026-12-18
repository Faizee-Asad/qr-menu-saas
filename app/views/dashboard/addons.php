<?php
$isEdit = $editGroup !== null;
$formAction = $isEdit ? url('/app/addons/' . (int) $editGroup['id']) : url('/app/addons');
$existingAddons = $isEdit && !empty($editGroup['addons']) ? $editGroup['addons'] : [['name' => '', 'price' => '0']];
?>

<div class="page-head-row">
    <p class="muted-text">Create reusable add-on groups (e.g. Extra Toppings, Sauces) and attach them to menu items.</p>
    <a href="<?= e(url('/app/items')) ?>" class="btn btn-outline btn-sm">← Back to Menu Items</a>
</div>

<?php if (!$allowed): ?>
    <div class="card">
        <div class="alert alert-warning">
            <span>Variants &amp; Add-ons are available on <strong>Starter</strong> and <strong>Pro</strong> plans. Upgrade your plan in Billing (Milestone 9) to unlock reusable add-on groups.</span>
        </div>
    </div>
<?php else: ?>
<div class="dash-two-col">
    <section class="card">
        <h2><?= $isEdit ? 'Edit Add-on Group' : 'New Add-on Group' ?></h2>
        <form method="POST" action="<?= e($formAction) ?>" class="form-stack" style="margin-top:1rem;" novalidate>
            <?= Csrf::field() ?>
            <?php if ($isEdit): ?>
                <input type="hidden" name="_method" value="PUT">
            <?php endif; ?>

            <div class="form-group">
                <label for="group_name">Group Name *</label>
                <input type="text" id="group_name" name="name" value="<?= e($isEdit ? $editGroup['name'] : '') ?>" placeholder="e.g. Extra Toppings, Dips" required class="form-control">
            </div>

            <div class="form-grid-2">
                <div class="form-group">
                    <label for="min_select">Min Select (0 = Optional)</label>
                    <input type="number" id="min_select" name="min_select" min="0" value="<?= (int) ($isEdit ? $editGroup['min_select'] : 0) ?>" class="form-control">
                </div>
                <div class="form-group">
                    <label for="max_select">Max Select</label>
                    <input type="number" id="max_select" name="max_select" min="1" value="<?= (int) ($isEdit ? $editGroup['max_select'] : 3) ?>" class="form-control">
                </div>
            </div>

            <div>
                <div class="label-row" style="margin-bottom:0.5rem;">
                    <strong>Options</strong>
                    <button type="button" id="add-addon-row" class="btn btn-outline btn-sm">+ Add Option</button>
                </div>
                <div id="addon-rows" class="form-stack" style="gap:0.5rem;">
                    <?php foreach ($existingAddons as $addon): ?>
                        <div class="inline-pair-row">
                            <input type="text" name="addon_name[]" value="<?= e($addon['name'] ?? '') ?>" placeholder="Option name (e.g. Extra Cheese)" class="form-control" required>
                            <input type="number" step="0.01" min="0" name="addon_price[]" value="<?= e($addon['price'] ?? '0') ?>" placeholder="Price" class="form-control price-input" required>
                            <button type="button" class="btn btn-danger-outline btn-sm remove-pair-row" title="Remove">&times;</button>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="quick-actions-row">
                <button type="submit" class="btn btn-primary"><?= $isEdit ? 'Update Group' : 'Save Add-on Group' ?></button>
                <?php if ($isEdit): ?>
                    <a href="<?= e(url('/app/addons')) ?>" class="btn btn-outline">Cancel</a>
                <?php endif; ?>
            </div>
        </form>
    </section>

    <section class="card">
        <h2>Existing Add-on Groups (<?= count($groups) ?>)</h2>
        <?php if (empty($groups)): ?>
            <p class="muted-text" style="margin-top:0.75rem;">No add-on groups created yet.</p>
        <?php else: ?>
            <div class="form-stack" style="margin-top:1rem;">
                <?php foreach ($groups as $g): ?>
                    <div class="mini-card">
                        <div class="label-row">
                            <strong><?= e($g['name']) ?></strong>
                            <div class="row-actions">
                                <a href="<?= e(url('/app/addons?edit=' . (int) $g['id'])) ?>" class="btn btn-outline btn-sm">Edit</a>
                                <form method="POST" action="<?= e(url('/app/addons/' . (int) $g['id'])) ?>" class="inline-form" onsubmit="return confirm('Delete this add-on group?');">
                                    <?= Csrf::field() ?>
                                    <input type="hidden" name="_method" value="DELETE">
                                    <button type="submit" class="btn btn-danger-outline btn-sm">Delete</button>
                                </form>
                            </div>
                        </div>
                        <p class="muted-text" style="font-size:0.8rem;margin:0.25rem 0 0.5rem;">
                            Select <?= (int) $g['min_select'] ?> to <?= (int) $g['max_select'] ?>
                        </p>
                        <div class="chips-wrap">
                            <?php foreach ($g['addons'] as $opt): ?>
                                <span class="badge"><?= e($opt['name']) ?> (+<?= e($opt['price']) ?>)</span>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const container = document.getElementById('addon-rows');
    const addBtn = document.getElementById('add-addon-row');
    if (!container || !addBtn) return;

    addBtn.addEventListener('click', function () {
        const row = document.createElement('div');
        row.className = 'inline-pair-row';
        row.innerHTML = '<input type="text" name="addon_name[]" placeholder="Option name" class="form-control" required>'
            + '<input type="number" step="0.01" min="0" name="addon_price[]" value="0" placeholder="Price" class="form-control price-input" required>'
            + '<button type="button" class="btn btn-danger-outline btn-sm remove-pair-row" title="Remove">&times;</button>';
        container.appendChild(row);
    });

    container.addEventListener('click', function (e) {
        const btn = e.target.closest('.remove-pair-row');
        if (!btn) return;
        if (container.querySelectorAll('.inline-pair-row').length > 1) {
            btn.closest('.inline-pair-row').remove();
        }
    });
});
</script>
<?php endif; ?>
