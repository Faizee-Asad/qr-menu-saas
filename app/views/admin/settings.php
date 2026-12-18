<form method="POST" action="<?= e(url('/admin/settings')) ?>" class="settings-form" style="max-width:780px;">
    <?= Csrf::field() ?>

    <section class="card form-section">
        <h2>Platform &amp; Announcements</h2>
        <div class="form-grid-2">
            <div class="form-group">
                <label for="site_name">Site Name</label>
                <input type="text" id="site_name" name="site_name" value="<?= e($settings['site_name'] ?? 'MenuQR SaaS') ?>" class="form-control">
            </div>
            <div class="form-group">
                <label for="support_email">Support Email</label>
                <input type="email" id="support_email" name="support_email" value="<?= e($settings['support_email'] ?? '') ?>" class="form-control">
            </div>
        </div>
        <div class="form-grid-2">
            <div class="form-group">
                <label for="support_phone">Support Phone / WhatsApp</label>
                <input type="text" id="support_phone" name="support_phone" value="<?= e($settings['support_phone'] ?? '') ?>" class="form-control">
            </div>
            <div class="form-group">
                <label for="gst_percent">GST Percentage (%)</label>
                <input type="number" step="0.1" min="0" id="gst_percent" name="gst_percent" value="<?= e($settings['gst_percent'] ?? '18') ?>" class="form-control">
            </div>
        </div>
        <div class="form-grid-2">
            <div class="form-group">
                <label for="trial_days">Default Trial Days</label>
                <input type="number" min="1" id="trial_days" name="trial_days" value="<?= e($settings['trial_days'] ?? '14') ?>" class="form-control">
            </div>
            <div class="form-group">
                <label for="grace_days">Expiry Grace Days</label>
                <input type="number" min="0" id="grace_days" name="grace_days" value="<?= e($settings['grace_days'] ?? '3') ?>" class="form-control">
            </div>
        </div>
        <div class="form-group">
            <label for="announcement_banner">Owner Dashboard Announcement Banner (Leave blank to hide)</label>
            <input type="text" id="announcement_banner" name="announcement_banner" value="<?= e($settings['announcement_banner'] ?? '') ?>" placeholder="e.g. Scheduled maintenance on Sunday 2 AM IST" class="form-control">
        </div>
        <label class="toggle-row">
            <input type="checkbox" name="require_email_verification" value="1" <?= ($settings['require_email_verification'] ?? '0') === '1' ? 'checked' : '' ?>>
            <span>Require email verification on signup</span>
        </label>
    </section>

    <section class="card form-section">
        <h2>Razorpay Keys</h2>
        <p class="muted-text">Leave secret fields blank to keep existing saved secrets.</p>
        <div class="form-group">
            <label for="razorpay_key_id">Razorpay Key ID</label>
            <input type="text" id="razorpay_key_id" name="razorpay_key_id" value="<?= e($settings['razorpay_key_id'] ?? '') ?>" placeholder="rzp_test_..." class="form-control">
        </div>
        <div class="form-grid-2">
            <div class="form-group">
                <label for="razorpay_key_secret">Razorpay Key Secret <?= !empty($settings['razorpay_key_secret']) ? '(Configured)' : '' ?></label>
                <input type="password" id="razorpay_key_secret" name="razorpay_key_secret" placeholder="Enter to update" class="form-control">
            </div>
            <div class="form-group">
                <label for="razorpay_webhook_secret">Webhook Secret <?= !empty($settings['razorpay_webhook_secret']) ? '(Configured)' : '' ?></label>
                <input type="password" id="razorpay_webhook_secret" name="razorpay_webhook_secret" placeholder="Enter to update" class="form-control">
            </div>
        </div>
    </section>

    <section class="card form-section">
        <h2>SMTP Settings</h2>
        <div class="form-grid-2">
            <div class="form-group">
                <label for="smtp_host">SMTP Host</label>
                <input type="text" id="smtp_host" name="smtp_host" value="<?= e($settings['smtp_host'] ?? '') ?>" placeholder="smtp.hostinger.com" class="form-control">
            </div>
            <div class="form-group">
                <label for="smtp_port">SMTP Port</label>
                <input type="number" id="smtp_port" name="smtp_port" value="<?= e($settings['smtp_port'] ?? '587') ?>" class="form-control">
            </div>
        </div>
        <div class="form-grid-2">
            <div class="form-group">
                <label for="smtp_user">SMTP Username</label>
                <input type="text" id="smtp_user" name="smtp_user" value="<?= e($settings['smtp_user'] ?? '') ?>" class="form-control">
            </div>
            <div class="form-group">
                <label for="smtp_pass">SMTP Password <?= !empty($settings['smtp_pass']) ? '(Configured)' : '' ?></label>
                <input type="password" id="smtp_pass" name="smtp_pass" placeholder="Enter to update" class="form-control">
            </div>
        </div>
    </section>

    <div class="form-actions-bar">
        <button type="submit" class="btn btn-primary">Save Global Settings</button>
    </div>
</form>
