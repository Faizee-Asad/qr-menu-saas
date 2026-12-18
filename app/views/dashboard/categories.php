<?php
$isEdit = $editCategory !== null;
$formAction = $isEdit ? url('/api/categories/' . (int) $editCategory['id']) : url('/api/categories');
$nameVal = $isEdit ? ($editCategory['name'] ?? '') : Flash::old('name', '');
$altVal  = $isEdit ? ($editCategory['name_alt'] ?? '') : Flash::old('name_alt', '');
$fromVal = $isEdit ? substr((string) ($editCategory['available_from'] ?? ''), 0, 5) : Flash::old('available_from', '');
$toVal   = $isEdit ? substr((string) ($editCategory['available_to'] ?? ''), 0, 5) : Flash::old('available_to', '');
$activeChecked = $isEdit ? !empty($editCategory['is_active']) : true;
?>

<div class="page-head-row">
    <div>
        <p class="muted-text">
            Drag and drop categories to reorder how they appear on your menu.
            <?php if ($limitCheck['limit'] !== -1): ?>
                <strong><?= (int) $limitCheck['current'] ?> / <?= (int) $limitCheck['limit'] ?></strong> categories used.
            <?php endif; ?>
        </p>
    </div>
    <div class="head-actions">
        <a href="<?= e(url('/app/items/new')) ?>" class="btn btn-primary btn-sm">+ Add Menu Item</a>
    </div>
</div>

<div class="dash-two-col">
    <!-- Category Form -->
    <section class="card">
        <h2><?= $isEdit ? 'Edit Category' : 'Add Category' ?></h2>

        <?php if (!$isEdit && !$limitCheck['allowed']): ?>
            <div class="alert alert-warning" style="margin-top:0.75rem;">
                <span><?= e($limitCheck['message']) ?></span>
            </div>
        <?php else: ?>
            <form method="POST" action="<?= e($formAction) ?>" enctype="multipart/form-data" class="form-stack" style="margin-top:1rem;" novalidate>
                <?= Csrf::field() ?>
                <?php if ($isEdit): ?>
                    <input type="hidden" name="_method" value="PUT">
                <?php endif; ?>

                <div class="form-group">
                    <label for="cat_name">Category Name *</label>
                    <input type="text" id="cat_name" name="name" value="<?= e($nameVal) ?>" placeholder="e.g. Starters, Wood-Fired Pizzas" required class="form-control <?= !empty($errors['name']) ? 'is-invalid' : '' ?>">
                    <?php if (!empty($errors['name'])): ?><span class="field-error"><?= e($errors['name']) ?></span><?php endif; ?>
                </div>

                <?php if ($hasMultiLang): ?>
                    <div class="form-group">
                        <label for="cat_name_alt">Secondary Language Name (Pro)</label>
                        <input type="text" id="cat_name_alt" name="name_alt" value="<?= e($altVal) ?>" placeholder="Optional translated name" class="form-control">
                    </div>
                <?php endif; ?>

                <div class="form-grid-2">
                    <div class="form-group">
                        <label for="available_from">Available From (Optional)</label>
                        <input type="time" id="available_from" name="available_from" value="<?= e($fromVal) ?>" class="form-control">
                    </div>
                    <div class="form-group">
                        <label for="available_to">Available To (Optional)</label>
                        <input type="time" id="available_to" name="available_to" value="<?= e($toVal) ?>" class="form-control">
                    </div>
                </div>

                <div class="form-group">
                    <label for="cat_image">Category Image (Optional)</label>
                    <?php if ($isEdit && !empty($editCategory['image'])): ?>
                        <div class="media-preview">
                            <img src="<?= e(url($editCategory['image'])) ?>" alt="Category" class="preview-thumb">
                            <label class="checkbox-inline">
                                <input type="checkbox" name="remove_image" value="1"> Remove image
                            </label>
                        </div>
                    <?php endif; ?>
                    <input type="file" id="cat_image" name="image" accept="image/jpeg,image/png,image/webp" class="form-control file-input">
                </div>

                <label class="toggle-row">
                    <input type="checkbox" name="is_active" value="1" <?= $activeChecked ? 'checked' : '' ?>>
                    <span>Active (visible on public menu)</span>
                </label>

                <div class="quick-actions-row" style="margin-top:0.25rem;">
                    <button type="submit" class="btn btn-primary"><?= $isEdit ? 'Update Category' : 'Create Category' ?></button>
                    <?php if ($isEdit): ?>
                        <a href="<?= e(url('/app/categories')) ?>" class="btn btn-outline">Cancel</a>
                    <?php endif; ?>
                </div>
            </form>
        <?php endif; ?>
    </section>

    <!-- Category Sortable List -->
    <section class="card">
        <div class="card-head">
            <div>
                <h2>Your Categories (<?= count($categories) ?>)</h2>
                <p class="muted-text">Use the drag handle ☰ to reorder.</p>
            </div>
            <span id="reorder-status" class="muted-text" style="font-size:0.8rem;"></span>
        </div>

        <?php if (empty($categories)): ?>
            <div class="empty-state">
                <p>No categories yet. Create your first category (e.g., Starters, Beverages) on the left.</p>
            </div>
        <?php else: ?>
            <ul id="sortable-categories" class="sortable-list">
                <?php foreach ($categories as $cat): ?>
                    <li class="sortable-item" data-id="<?= (int) $cat['id'] ?>">
                        <span class="drag-handle" title="Drag to reorder" aria-label="Drag to reorder">☰</span>
                        <?php if (!empty($cat['image'])): ?>
                            <img src="<?= e(url($cat['image'])) ?>" alt="" class="cat-mini-thumb">
                        <?php endif; ?>
                        <div class="sortable-item-body">
                            <div class="sortable-title">
                                <strong><?= e($cat['name']) ?></strong>
                                <?php if (empty($cat['is_active'])): ?>
                                    <span class="status-pill status-expired">Hidden</span>
                                <?php endif; ?>
                            </div>
                            <div class="muted-text" style="font-size:0.8rem;">
                                <?= (int) $cat['items_count'] ?> item(s)
                                <?php if (!empty($cat['available_from']) && !empty($cat['available_to'])): ?>
                                    · <?= e(substr((string) $cat['available_from'], 0, 5)) ?>–<?= e(substr((string) $cat['available_to'], 0, 5)) ?>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="row-actions">
                            <a href="<?= e(url('/app/categories?edit=' . (int) $cat['id'])) ?>" class="btn btn-outline btn-sm">Edit</a>
                            <form method="POST" action="<?= e(url('/api/categories/' . (int) $cat['id'])) ?>" class="inline-form" onsubmit="return confirm('Delete this category and all its items?');">
                                <?= Csrf::field() ?>
                                <input type="hidden" name="_method" value="DELETE">
                                <button type="submit" class="btn btn-danger-outline btn-sm">Delete</button>
                            </form>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>
</div>

<script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.2/Sortable.min.js" defer></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const list = document.getElementById('sortable-categories');
    const statusEl = document.getElementById('reorder-status');
    if (!list || typeof Sortable === 'undefined') return;

    Sortable.create(list, {
        handle: '.drag-handle',
        animation: 150,
        onEnd: async function () {
            const order = Array.from(list.querySelectorAll('.sortable-item')).map(function (el) {
                return Number(el.getAttribute('data-id'));
            });
            if (statusEl) statusEl.textContent = 'Saving order...';
            try {
                await window.MenuQR.fetchJson('<?= e(url('/api/categories/reorder')) ?>', {
                    method: 'POST',
                    body: { order: order }
                });
                if (statusEl) {
                    statusEl.textContent = 'Saved';
                    setTimeout(function () { statusEl.textContent = ''; }, 2000);
                }
            } catch (err) {
                if (statusEl) statusEl.textContent = err.message || 'Save failed';
            }
        }
    });
});
</script>
