<?php
$val = static function (string $key, mixed $fallback = '') use ($restaurant): string {
    $old = Flash::old($key, null);
    if ($old !== null) {
        return (string) $old;
    }
    return (string) ($restaurant[$key] ?? $fallback);
};
$socialVal = static function (string $key) use ($social): string {
    $old = Flash::old($key, null);
    if ($old !== null) {
        return (string) $old;
    }
    return (string) ($social[$key] ?? '');
};
$hoursVal = static function (string $key) use ($hours): string {
    $old = Flash::old($key, null);
    if ($old !== null) {
        return (string) $old;
    }
    return (string) ($hours[$key] ?? '');
};
?>

<form method="POST" action="<?= e(url('/app/settings')) ?>" enctype="multipart/form-data" class="settings-form" novalidate>
    <?= Csrf::field() ?>

    <!-- Branding & Media -->
    <section class="card form-section">
        <h2>Branding &amp; Images</h2>
        <p class="muted-text">JPG, PNG, or WebP up to 3 MB. Automatically resized to max 800px WebP.</p>

        <div class="form-grid-2">
            <div class="form-group">
                <label for="name">Restaurant Name *</label>
                <input type="text" id="name" name="name" value="<?= e($val('name')) ?>" required class="form-control <?= !empty($errors['name']) ? 'is-invalid' : '' ?>">
                <?php if (!empty($errors['name'])): ?><span class="field-error"><?= e($errors['name']) ?></span><?php endif; ?>
            </div>

            <div class="form-group">
                <label for="slug">Menu URL Slug *</label>
                <div class="input-prefix-wrap">
                    <span class="input-prefix">/m/</span>
                    <input type="text" id="slug" name="slug" value="<?= e($val('slug')) ?>" required class="form-control <?= !empty($errors['slug']) ? 'is-invalid' : '' ?>">
                </div>
                <?php if (!empty($errors['slug'])): ?><span class="field-error"><?= e($errors['slug']) ?></span><?php endif; ?>
            </div>
        </div>

        <div class="form-group">
            <label for="tagline">Tagline / Short Bio</label>
            <input type="text" id="tagline" name="tagline" value="<?= e($val('tagline')) ?>" placeholder="e.g. Authentic North Indian &amp; Wood-Fired Kitchen" class="form-control <?= !empty($errors['tagline']) ? 'is-invalid' : '' ?>">
            <?php if (!empty($errors['tagline'])): ?><span class="field-error"><?= e($errors['tagline']) ?></span><?php endif; ?>
        </div>

        <div class="form-grid-2">
            <div class="form-group">
                <label for="logo">Logo</label>
                <?php if (!empty($restaurant['logo'])): ?>
                    <div class="media-preview">
                        <img src="<?= e(url($restaurant['logo'])) ?>" alt="Restaurant Logo" class="preview-thumb">
                        <label class="checkbox-inline">
                            <input type="checkbox" name="remove_logo" value="1"> Remove current logo
                        </label>
                    </div>
                <?php endif; ?>
                <input type="file" id="logo" name="logo" accept="image/jpeg,image/png,image/webp" class="form-control file-input">
            </div>

            <div class="form-group">
                <label for="cover_image">Cover Banner</label>
                <?php if (!empty($restaurant['cover_image'])): ?>
                    <div class="media-preview">
                        <img src="<?= e(url($restaurant['cover_image'])) ?>" alt="Restaurant Cover" class="preview-cover">
                        <label class="checkbox-inline">
                            <input type="checkbox" name="remove_cover" value="1"> Remove current cover
                        </label>
                    </div>
                <?php endif; ?>
                <input type="file" id="cover_image" name="cover_image" accept="image/jpeg,image/png,image/webp" class="form-control file-input">
            </div>
        </div>
    </section>

    <!-- Contact, Location & Hours -->
    <section class="card form-section">
        <h2>Contact, Location &amp; Wi-Fi</h2>

        <div class="form-grid-2">
            <div class="form-group">
                <label for="phone">Phone Number</label>
                <input type="tel" id="phone" name="phone" value="<?= e($val('phone')) ?>" placeholder="+91 98765 43210" class="form-control <?= !empty($errors['phone']) ? 'is-invalid' : '' ?>">
                <?php if (!empty($errors['phone'])): ?><span class="field-error"><?= e($errors['phone']) ?></span><?php endif; ?>
            </div>

            <div class="form-group">
                <label for="whatsapp">WhatsApp Order Number</label>
                <input type="tel" id="whatsapp" name="whatsapp" value="<?= e($val('whatsapp')) ?>" placeholder="+91 98765 43210" class="form-control <?= !empty($errors['whatsapp']) ? 'is-invalid' : '' ?>">
                <?php if (!empty($errors['whatsapp'])): ?><span class="field-error"><?= e($errors['whatsapp']) ?></span><?php endif; ?>
            </div>
        </div>

        <div class="form-group">
            <label for="address">Street Address</label>
            <textarea id="address" name="address" rows="2" class="form-control"><?= e($val('address')) ?></textarea>
        </div>

        <div class="form-group">
            <label for="maps_url">Google Maps Link</label>
            <input type="url" id="maps_url" name="maps_url" value="<?= e($val('maps_url')) ?>" placeholder="https://maps.google.com/..." class="form-control <?= !empty($errors['maps_url']) ? 'is-invalid' : '' ?>">
            <?php if (!empty($errors['maps_url'])): ?><span class="field-error"><?= e($errors['maps_url']) ?></span><?php endif; ?>
        </div>

        <div class="form-grid-3">
            <div class="form-group">
                <label for="instagram">Instagram URL</label>
                <input type="url" id="instagram" name="instagram" value="<?= e($socialVal('instagram')) ?>" placeholder="https://instagram.com/..." class="form-control <?= !empty($errors['instagram']) ? 'is-invalid' : '' ?>">
            </div>
            <div class="form-group">
                <label for="facebook">Facebook URL</label>
                <input type="url" id="facebook" name="facebook" value="<?= e($socialVal('facebook')) ?>" placeholder="https://facebook.com/..." class="form-control <?= !empty($errors['facebook']) ? 'is-invalid' : '' ?>">
            </div>
            <div class="form-group">
                <label for="website">Website URL</label>
                <input type="url" id="website" name="website" value="<?= e($socialVal('website')) ?>" placeholder="https://..." class="form-control <?= !empty($errors['website']) ? 'is-invalid' : '' ?>">
            </div>
        </div>

        <div class="form-grid-2">
            <div class="form-group">
                <label for="wifi_name">Guest Wi-Fi Name (SSID)</label>
                <input type="text" id="wifi_name" name="wifi_name" value="<?= e($val('wifi_name')) ?>" placeholder="Shown on public menu" class="form-control">
            </div>
            <div class="form-group">
                <label for="wifi_pass">Guest Wi-Fi Password</label>
                <input type="text" id="wifi_pass" name="wifi_pass" value="<?= e($val('wifi_pass')) ?>" class="form-control">
            </div>
        </div>

        <div class="form-grid-2">
            <div class="form-group">
                <label for="hours_weekdays">Weekday Hours (Mon–Fri)</label>
                <input type="text" id="hours_weekdays" name="hours_weekdays" value="<?= e($hoursVal('hours_weekdays') ?: ($hours['weekdays'] ?? '')) ?>" placeholder="11:00 AM – 11:00 PM" class="form-control">
            </div>
            <div class="form-group">
                <label for="hours_weekend">Weekend Hours (Sat–Sun)</label>
                <input type="text" id="hours_weekend" name="hours_weekend" value="<?= e($hoursVal('hours_weekend') ?: ($hours['weekend'] ?? '')) ?>" placeholder="11:00 AM – 11:30 PM" class="form-control">
            </div>
        </div>
    </section>

    <!-- Currency, Tax & Menu Features -->
    <section class="card form-section">
        <h2>Currency, Tax &amp; Menu Preferences</h2>

        <div class="form-grid-3">
            <div class="form-group">
                <label for="currency_symbol">Currency Symbol *</label>
                <input type="text" id="currency_symbol" name="currency_symbol" value="<?= e($val('currency_symbol', '₹')) ?>" maxlength="10" required class="form-control">
            </div>
            <div class="form-group">
                <label for="currency_position">Currency Position</label>
                <select id="currency_position" name="currency_position" class="form-control">
                    <option value="before" <?= $val('currency_position', 'before') === 'before' ? 'selected' : '' ?>>Before price (₹250)</option>
                    <option value="after" <?= $val('currency_position', 'before') === 'after' ? 'selected' : '' ?>>After price (250 ₹)</option>
                </select>
            </div>
            <div class="form-group">
                <label for="default_lang">Default Menu Language</label>
                <select id="default_lang" name="default_lang" class="form-control">
                    <?php foreach ($languages as $code => $label): ?>
                        <option value="<?= e($code) ?>" <?= $val('default_lang', 'en') === $code ? 'selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="form-grid-2">
            <div class="form-group">
                <label for="tax_label">Tax / GST Note (Display Only)</label>
                <input type="text" id="tax_label" name="tax_label" value="<?= e($val('tax_label')) ?>" placeholder="e.g. Prices inclusive of 5% GST" class="form-control">
            </div>
            <div class="form-group">
                <label for="service_charge_note">Service Charge Note</label>
                <input type="text" id="service_charge_note" name="service_charge_note" value="<?= e($val('service_charge_note')) ?>" placeholder="e.g. No service charge" class="form-control">
            </div>
        </div>

        <div class="toggle-stack">
            <label class="toggle-row">
                <input type="checkbox" name="whatsapp_order_enabled" value="1" <?= !empty($restaurant['whatsapp_order_enabled']) ? 'checked' : '' ?>>
                <span><strong>Enable WhatsApp Ordering</strong> — Allow customers to build a cart and send orders on WhatsApp.</span>
            </label>
            <label class="toggle-row">
                <input type="checkbox" name="call_waiter_enabled" value="1" <?= !empty($restaurant['call_waiter_enabled']) ? 'checked' : '' ?>>
                <span><strong>Enable Call Waiter Button</strong> — Show a quick Call Waiter button on the public menu.</span>
            </label>
            <label class="toggle-row">
                <input type="checkbox" name="noindex_enabled" value="1" <?= !empty($restaurant['noindex_enabled']) ? 'checked' : '' ?>>
                <span><strong>Hide Menu from Search Engines (noindex)</strong> — Prevent Google from indexing your dine-in menu URL.</span>
            </label>
        </div>
    </section>

    <div class="form-actions-bar">
        <button type="submit" class="btn btn-primary">Save Settings</button>
    </div>
</form>
