<?php
$isEdit     = $item !== null;
$formAction = $isEdit ? url('/api/items/' . (int) $item['id']) : url('/api/items');
$val = static function (string $key, mixed $default = '') use ($item): string {
    $old = Flash::old($key, null);
    if ($old !== null) {
        return (string) $old;
    }
    return (string) ($item[$key] ?? $default);
};
$selectedTags   = $isEdit ? ($item['tags'] ?? []) : (array) Flash::old('tags', []);
$selectedAddons = $isEdit ? ($item['addon_group_ids'] ?? []) : array_map('intval', (array) Flash::old('addon_group_ids', []));
$variants       = $isEdit ? ($item['variants'] ?? []) : [];
?>

<div class="page-head-row">
    <a href="<?= e(url('/app/items')) ?>" class="btn btn-outline btn-sm">← Back to Menu Items</a>
    <?php if ($isEdit): ?>
        <form method="POST" action="<?= e(url('/api/items/' . (int) $item['id'])) ?>" class="inline-form" onsubmit="return confirm('Delete this menu item?');">
            <?= Csrf::field() ?>
            <input type="hidden" name="_method" value="DELETE">
            <button type="submit" class="btn btn-danger-outline btn-sm">Delete Item</button>
        </form>
    <?php endif; ?>
</div>

<?php if (empty($categories)): ?>
    <div class="card">
        <div class="alert alert-warning">
            <span>Please create at least one category before adding menu items.</span>
        </div>
        <a href="<?= e(url('/app/categories')) ?>" class="btn btn-primary">Go to Categories</a>
    </div>
<?php else: ?>
<form method="POST" action="<?= e($formAction) ?>" enctype="multipart/form-data" class="settings-form" novalidate>
    <?= Csrf::field() ?>
    <?php if ($isEdit): ?>
        <input type="hidden" name="_method" value="PUT">
    <?php endif; ?>

    <section class="card form-section">
        <h2>Basic Information</h2>

        <div class="form-grid-2">
            <div class="form-group">
                <label for="category_id">Category *</label>
                <select id="category_id" name="category_id" required class="form-control <?= !empty($errors['category_id']) ? 'is-invalid' : '' ?>">
                    <option value="">Select category...</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= (int) $cat['id'] ?>" <?= (string) $val('category_id') === (string) $cat['id'] ? 'selected' : '' ?>>
                            <?= e($cat['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if (!empty($errors['category_id'])): ?><span class="field-error"><?= e($errors['category_id']) ?></span><?php endif; ?>
            </div>

            <div class="form-group">
                <label for="price">Base Price (<?= e($restaurant['currency_symbol'] ?? '₹') ?>) *</label>
                <input type="number" step="0.01" min="0" id="price" name="price" value="<?= e($val('price', '0')) ?>" required class="form-control <?= !empty($errors['price']) ? 'is-invalid' : '' ?>">
                <?php if (!empty($errors['price'])): ?><span class="field-error"><?= e($errors['price']) ?></span><?php endif; ?>
            </div>
        </div>

        <div class="form-group">
            <label for="item_name">Item Name *</label>
            <input type="text" id="item_name" name="name" value="<?= e($val('name')) ?>" placeholder="e.g. Paneer Tikka Masala" required class="form-control <?= !empty($errors['name']) ? 'is-invalid' : '' ?>">
            <?php if (!empty($errors['name'])): ?><span class="field-error"><?= e($errors['name']) ?></span><?php endif; ?>
        </div>

        <div class="form-group">
            <label for="description">Description</label>
            <textarea id="description" name="description" rows="2" placeholder="Ingredients, portion note, allergens..." class="form-control"><?= e($val('description')) ?></textarea>
        </div>

        <?php if ($hasMultiLang): ?>
            <div class="form-grid-2">
                <div class="form-group">
                    <label for="name_alt">Secondary Language Name (Pro)</label>
                    <input type="text" id="name_alt" name="name_alt" value="<?= e($val('name_alt')) ?>" class="form-control">
                </div>
                <div class="form-group">
                    <label for="description_alt">Secondary Language Description (Pro)</label>
                    <input type="text" id="description_alt" name="description_alt" value="<?= e($val('description_alt')) ?>" class="form-control">
                </div>
            </div>
        <?php endif; ?>

        <div class="form-grid-2">
            <div class="form-group">
                <label for="food_type">Dietary Type</label>
                <select id="food_type" name="food_type" class="form-control">
                    <option value="veg" <?= $val('food_type', 'veg') === 'veg' ? 'selected' : '' ?>>Veg</option>
                    <option value="nonveg" <?= $val('food_type', 'veg') === 'nonveg' ? 'selected' : '' ?>>Non-Veg</option>
                    <option value="egg" <?= $val('food_type', 'veg') === 'egg' ? 'selected' : '' ?>>Contains Egg</option>
                </select>
            </div>
            <div class="form-group">
                <label for="spice_level">Spice Level</label>
                <select id="spice_level" name="spice_level" class="form-control">
                    <option value="none" <?= $val('spice_level', 'none') === 'none' ? 'selected' : '' ?>>None / Not Applicable</option>
                    <option value="mild" <?= $val('spice_level', 'none') === 'mild' ? 'selected' : '' ?>>Mild</option>
                    <option value="medium" <?= $val('spice_level', 'none') === 'medium' ? 'selected' : '' ?>>Medium</option>
                    <option value="hot" <?= $val('spice_level', 'none') === 'hot' ? 'selected' : '' ?>>Hot / Spicy</option>
                </select>
            </div>
        </div>

        <div class="form-group">
            <label>Highlight Tags</label>
            <div class="chips-wrap">
                <?php foreach ($allowedTags as $tag): ?>
                    <label class="chip-checkbox">
                        <input type="checkbox" name="tags[]" value="<?= e($tag) ?>" <?= in_array($tag, $selectedTags, true) ? 'checked' : '' ?>>
                        <span><?= e($tag) ?></span>
                    </label>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="form-group">
            <label for="item_image">Dish Photo (JPG/PNG/WebP, max 3 MB)</label>
            <?php if ($isEdit && !empty($item['image'])): ?>
                <div class="media-preview">
                    <img src="<?= e(url($item['image'])) ?>" alt="Item" class="preview-thumb">
                    <label class="checkbox-inline">
                        <input type="checkbox" name="remove_image" value="1"> Remove image
                    </label>
                </div>
            <?php endif; ?>
            <input type="file" id="item_image" name="image" accept="image/jpeg,image/png,image/webp" class="form-control file-input">
        </div>

        <div class="form-grid-2">
            <label class="toggle-row">
                <input type="checkbox" name="is_active" value="1" <?= ($isEdit ? !empty($item['is_active']) : true) ? 'checked' : '' ?>>
                <span>Visible on public menu</span>
            </label>
            <label class="toggle-row">
                <input type="checkbox" name="is_soldout" value="1" <?= ($isEdit && !empty($item['is_soldout'])) ? 'checked' : '' ?>>
                <span>Mark as Sold Out</span>
            </label>
        </div>
    </section>

    <!-- Variants & Add-ons -->
    <section class="card form-section">
        <div class="card-head">
            <div>
                <h2>Portion Variants &amp; Add-ons</h2>
                <p class="muted-text">Optional size options (e.g. Half / Full) and extra topping groups.</p>
            </div>
        </div>

        <?php if (!$hasVariantsAddon): ?>
            <div class="alert alert-info">
                <span>Variants &amp; Add-ons are unlocked on <strong>Starter</strong> and <strong>Pro</strong> plans.</span>
            </div>
        <?php else: ?>
            <div>
                <div class="label-row" style="margin-bottom:0.5rem;">
                    <strong>Variants (e.g. Half ₹120, Full ₹220)</strong>
                    <button type="button" id="add-variant-row" class="btn btn-outline btn-sm">+ Add Variant</button>
                </div>
                <div id="variant-rows" class="form-stack" style="gap:0.5rem;">
                    <?php foreach ($variants as $v): ?>
                        <div class="inline-pair-row">
                            <input type="text" name="variant_label[]" value="<?= e($v['label']) ?>" placeholder="Label (e.g. Half)" class="form-control">
                            <input type="number" step="0.01" min="0" name="variant_price[]" value="<?= e($v['price']) ?>" placeholder="Price" class="form-control price-input">
                            <button type="button" class="btn btn-danger-outline btn-sm remove-pair-row" title="Remove">&times;</button>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="form-group">
                <div class="label-row">
                    <label>Attach Add-on Groups</label>
                    <a href="<?= e(url('/app/addons')) ?>" class="text-link">Manage Add-on Groups</a>
                </div>
                <?php if (empty($addonGroups)): ?>
                    <p class="muted-text" style="font-size:0.85rem;">No add-on groups created yet.</p>
                <?php else: ?>
                    <div class="chips-wrap">
                        <?php foreach ($addonGroups as $g): ?>
                            <label class="chip-checkbox">
                                <input type="checkbox" name="addon_group_ids[]" value="<?= (int) $g['id'] ?>" <?= in_array((int) $g['id'], $selectedAddons, true) ? 'checked' : '' ?>>
                                <span><?= e($g['name']) ?> (<?= count($g['addons']) ?>)</span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </section>

    <div class="form-actions-bar">
        <button type="submit" class="btn btn-primary"><?= $isEdit ? 'Save Changes' : 'Create Menu Item' ?></button>
    </div>
</form>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const container = document.getElementById('variant-rows');
    const addBtn = document.getElementById('add-variant-row');
    if (!container || !addBtn) return;

    addBtn.addEventListener('click', function () {
        const row = document.createElement('div');
        row.className = 'inline-pair-row';
        row.innerHTML = '<input type="text" name="variant_label[]" placeholder="Label (e.g. Half)" class="form-control">'
            + '<input type="number" step="0.01" min="0" name="variant_price[]" placeholder="Price" class="form-control price-input">'
            + '<button type="button" class="btn btn-danger-outline btn-sm remove-pair-row" title="Remove">&times;</button>';
        container.appendChild(row);
    });

    container.addEventListener('click', function (e) {
        const btn = e.target.closest('.remove-pair-row');
        if (btn) btn.closest('.inline-pair-row').remove();
    });
});
</script>
<?php endif; ?>
