<form method="POST" action="<?= e(url('/app/design')) ?>" class="settings-form" novalidate>
    <?= Csrf::field() ?>

    <section class="card form-section">
        <h2>Choose Menu Theme</h2>
        <p class="muted-text">Pick the layout style your guests see when scanning your QR code.</p>

        <div class="theme-grid">
            <?php foreach ($themes as $key => $meta): ?>
                <label class="theme-option <?= ($restaurant['theme'] ?? 'classic') === $key ? 'is-selected' : '' ?>">
                    <input
                        type="radio"
                        name="theme"
                        value="<?= e($key) ?>"
                        <?= ($restaurant['theme'] ?? 'classic') === $key ? 'checked' : '' ?>
                    >
                    <span class="theme-title"><?= e($meta['name']) ?></span>
                    <span class="theme-desc"><?= e($meta['desc']) ?></span>
                </label>
            <?php endforeach; ?>
        </div>
        <?php if (!empty($errors['theme'])): ?><span class="field-error"><?= e($errors['theme']) ?></span><?php endif; ?>
    </section>

    <section class="card form-section">
        <h2>Brand Color &amp; Typography</h2>

        <div class="form-grid-2">
            <div class="form-group">
                <label for="primary_color">Primary Brand Color</label>
                <div class="color-picker-row">
                    <input
                        type="color"
                        id="primary_color_picker"
                        value="<?= e($restaurant['primary_color'] ?? '#0F5C4D') ?>"
                        class="color-swatch"
                        aria-label="Pick brand color"
                    >
                    <input
                        type="text"
                        id="primary_color"
                        name="primary_color"
                        value="<?= e($restaurant['primary_color'] ?? '#0F5C4D') ?>"
                        pattern="^#[0-9a-fA-F]{6}$"
                        required
                        class="form-control <?= !empty($errors['primary_color']) ? 'is-invalid' : '' ?>"
                    >
                </div>
                <?php if (!empty($errors['primary_color'])): ?><span class="field-error"><?= e($errors['primary_color']) ?></span><?php endif; ?>
            </div>

            <div class="form-group">
                <label for="font">Menu Font</label>
                <select id="font" name="font" class="form-control">
                    <?php foreach ($fonts as $fontName): ?>
                        <option value="<?= e($fontName) ?>" <?= ($restaurant['font'] ?? 'Inter') === $fontName ? 'selected' : '' ?>>
                            <?= e($fontName) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
    </section>

    <div class="form-actions-bar">
        <button type="submit" class="btn btn-primary">Save Appearance</button>
    </div>
</form>

<script>
(function () {
    const picker = document.getElementById('primary_color_picker');
    const textInput = document.getElementById('primary_color');
    if (picker && textInput) {
        picker.addEventListener('input', function () {
            textInput.value = picker.value.toUpperCase();
        });
        textInput.addEventListener('input', function () {
            if (/^#[0-9a-fA-F]{6}$/.test(textInput.value)) {
                picker.value = textInput.value;
            }
        });
    }
})();
</script>
