<?php
$currSym = $restaurant['currency_symbol'] ?? '₹';
$currPos = $restaurant['currency_position'] ?? 'before';
?>

<div class="page-head-row">
    <div class="muted-text">
        <?php if ($limitCheck['limit'] !== -1): ?>
            <strong><?= (int) $limitCheck['current'] ?> / <?= (int) $limitCheck['limit'] ?></strong> menu items used.
        <?php else: ?>
            <strong><?= count($items) ?></strong> menu item(s).
        <?php endif; ?>
    </div>
    <div class="head-actions">
        <a href="<?= e(url('/app/addons')) ?>" class="btn btn-outline btn-sm">Manage Add-ons</a>
        <a href="<?= e(url('/app/items/export')) ?>" class="btn btn-outline btn-sm">Export CSV</a>
        <?php if ($limitCheck['allowed']): ?>
            <a href="<?= e(url('/app/items/new')) ?>" class="btn btn-primary btn-sm">+ Add Item</a>
        <?php endif; ?>
    </div>
</div>

<?php if (!$limitCheck['allowed']): ?>
    <div class="alert alert-warning" style="margin-bottom:1rem;">
        <span><?= e($limitCheck['message']) ?></span>
    </div>
<?php endif; ?>

<!-- Filters + CSV Import -->
<section class="card" style="margin-bottom:1rem;">
    <form method="GET" action="<?= e(url('/app/items')) ?>" class="filter-bar">
        <input type="text" name="search" value="<?= e($filters['search'] ?? '') ?>" placeholder="Search items..." class="form-control">

        <select name="category_id" class="form-control">
            <option value="">All Categories</option>
            <?php foreach ($categories as $cat): ?>
                <option value="<?= (int) $cat['id'] ?>" <?= (string) ($filters['category_id'] ?? '') === (string) $cat['id'] ? 'selected' : '' ?>>
                    <?= e($cat['name']) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <select name="food_type" class="form-control">
            <option value="">All Types</option>
            <option value="veg" <?= ($filters['food_type'] ?? '') === 'veg' ? 'selected' : '' ?>>Veg</option>
            <option value="nonveg" <?= ($filters['food_type'] ?? '') === 'nonveg' ? 'selected' : '' ?>>Non-Veg</option>
            <option value="egg" <?= ($filters['food_type'] ?? '') === 'egg' ? 'selected' : '' ?>>Egg</option>
        </select>

        <select name="status" class="form-control">
            <option value="">All Status</option>
            <option value="active" <?= ($filters['status'] ?? '') === 'active' ? 'selected' : '' ?>>Active</option>
            <option value="hidden" <?= ($filters['status'] ?? '') === 'hidden' ? 'selected' : '' ?>>Hidden</option>
            <option value="soldout" <?= ($filters['status'] ?? '') === 'soldout' ? 'selected' : '' ?>>Sold Out</option>
        </select>

        <button type="submit" class="btn btn-primary btn-sm">Filter</button>
    </form>

    <details class="csv-import-box">
        <summary>Import Menu from CSV</summary>
        <form method="POST" action="<?= e(url('/app/items/import')) ?>" enctype="multipart/form-data" class="csv-import-form">
            <?= Csrf::field() ?>
            <p class="muted-text" style="font-size:0.82rem;">
                Required columns: <code>category, name, price</code>. Optional: <code>description, food_type, spice_level, tags, is_active, is_soldout</code>.
            </p>
            <div class="inline-pair-row">
                <input type="file" name="csv_file" accept=".csv,text/csv" required class="form-control file-input">
                <button type="submit" class="btn btn-outline btn-sm">Upload CSV</button>
            </div>
        </form>
    </details>
</section>

<?php if (empty($items)): ?>
    <section class="card empty-state">
        <h2>No menu items found</h2>
        <p class="muted-text">
            <?php if (empty($categories)): ?>
                Start by creating a category, then add your dishes.
            <?php else: ?>
                Add your first dish or adjust your filters.
            <?php endif; ?>
        </p>
        <div class="quick-actions-row" style="justify-content:center;">
            <?php if (empty($categories)): ?>
                <a href="<?= e(url('/app/categories')) ?>" class="btn btn-primary">Create Category</a>
            <?php else: ?>
                <a href="<?= e(url('/app/items/new')) ?>" class="btn btn-primary">+ Add First Item</a>
            <?php endif; ?>
        </div>
    </section>
<?php else: ?>
    <form method="POST" action="<?= e(url('/app/items/bulk')) ?>" id="bulk-items-form">
        <?= Csrf::field() ?>

        <div class="bulk-bar card">
            <label class="checkbox-inline">
                <input type="checkbox" id="select-all-items"> Select all
            </label>
            <select name="bulk_action" id="bulk_action" class="form-control bulk-select">
                <option value="">Bulk action...</option>
                <option value="show">Show selected</option>
                <option value="hide">Hide selected</option>
                <option value="soldout">Mark Sold Out</option>
                <option value="available">Mark Available</option>
                <option value="move">Move to category</option>
                <option value="delete">Delete selected</option>
            </select>
            <select name="target_category_id" id="target_category_id" class="form-control bulk-select" style="display:none;">
                <option value="">Target category...</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?= (int) $cat['id'] ?>"><?= e($cat['name']) ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="btn btn-outline btn-sm" onclick="return confirmBulkAction();">Apply</button>
        </div>

        <div class="items-list">
            <?php foreach ($items as $item): ?>
                <div class="item-row card">
                    <div class="item-row-left">
                        <input type="checkbox" name="item_ids[]" value="<?= (int) $item['id'] ?>" class="item-checkbox">
                        <?php if (!empty($item['image'])): ?>
                            <img src="<?= e(url($item['image'])) ?>" alt="" class="item-thumb">
                        <?php else: ?>
                            <div class="item-thumb item-thumb-placeholder">🍽</div>
                        <?php endif; ?>

                        <div class="item-row-meta">
                            <div class="item-title-line">
                                <span class="food-dot food-<?= e($item['food_type']) ?>" title="<?= e(ucfirst($item['food_type'])) ?>"></span>
                                <strong><?= e($item['name']) ?></strong>
                                <span class="item-price"><?= e(format_price($item['price'], $currSym, $currPos)) ?></span>
                            </div>
                            <div class="muted-text" style="font-size:0.82rem;">
                                <?= e($item['category_name']) ?>
                                <?php if ((int) $item['variants_count'] > 0): ?>
                                    · <?= (int) $item['variants_count'] ?> variant(s)
                                <?php endif; ?>
                                <?php if ((int) $item['addon_groups_count'] > 0): ?>
                                    · <?= (int) $item['addon_groups_count'] ?> add-on group(s)
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <div class="item-row-actions">
                        <button
                            type="button"
                            class="toggle-chip js-toggle-soldout <?= !empty($item['is_soldout']) ? 'is-soldout' : '' ?>"
                            data-id="<?= (int) $item['id'] ?>"
                        >
                            <?= !empty($item['is_soldout']) ? 'Sold Out' : 'In Stock' ?>
                        </button>

                        <button
                            type="button"
                            class="toggle-chip js-toggle-active <?= !empty($item['is_active']) ? 'is-active' : 'is-hidden' ?>"
                            data-id="<?= (int) $item['id'] ?>"
                        >
                            <?= !empty($item['is_active']) ? 'Visible' : 'Hidden' ?>
                        </button>

                        <a href="<?= e(url('/app/items/' . (int) $item['id'] . '/edit')) ?>" class="btn btn-outline btn-sm">Edit</a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </form>
<?php endif; ?>

<script>
function confirmBulkAction() {
    const action = document.getElementById('bulk_action')?.value;
    if (action === 'delete') {
        return confirm('Delete all selected menu items? This cannot be undone.');
    }
    return true;
}

document.addEventListener('DOMContentLoaded', function () {
    const selectAll = document.getElementById('select-all-items');
    const checkboxes = document.querySelectorAll('.item-checkbox');
    if (selectAll) {
        selectAll.addEventListener('change', function () {
            checkboxes.forEach(function (cb) { cb.checked = selectAll.checked; });
        });
    }

    const bulkSelect = document.getElementById('bulk_action');
    const targetCat = document.getElementById('target_category_id');
    if (bulkSelect && targetCat) {
        bulkSelect.addEventListener('change', function () {
            targetCat.style.display = bulkSelect.value === 'move' ? 'inline-block' : 'none';
        });
    }

    document.querySelectorAll('.js-toggle-soldout').forEach(function (btn) {
        btn.addEventListener('click', async function () {
            const id = btn.getAttribute('data-id');
            btn.disabled = true;
            try {
                const res = await window.MenuQR.fetchJson('<?= e(url('/api/items')) ?>/' + id + '/soldout', { method: 'POST' });
                const isSoldOut = Number(res.is_soldout) === 1;
                btn.classList.toggle('is-soldout', isSoldOut);
                btn.textContent = isSoldOut ? 'Sold Out' : 'In Stock';
            } catch (err) {
                alert(err.message || 'Could not update status');
            } finally {
                btn.disabled = false;
            }
        });
    });

    document.querySelectorAll('.js-toggle-active').forEach(function (btn) {
        btn.addEventListener('click', async function () {
            const id = btn.getAttribute('data-id');
            btn.disabled = true;
            try {
                const res = await window.MenuQR.fetchJson('<?= e(url('/api/items')) ?>/' + id + '/toggle', { method: 'POST' });
                const isActive = Number(res.is_active) === 1;
                btn.classList.toggle('is-active', isActive);
                btn.classList.toggle('is-hidden', !isActive);
                btn.textContent = isActive ? 'Visible' : 'Hidden';
            } catch (err) {
                alert(err.message || 'Could not update visibility');
            } finally {
                btn.disabled = false;
            }
        });
    });
});
</script>
