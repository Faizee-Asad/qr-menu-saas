<?php
$nameVal  = Flash::old('name', null) ?? ($user['name'] ?? '');
$phoneVal = Flash::old('phone', null) ?? ($user['phone'] ?? '');
?>

<form method="POST" action="<?= e(url('/app/profile')) ?>" class="settings-form" style="max-width: 680px;" novalidate>
    <?= Csrf::field() ?>

    <section class="card form-section">
        <h2>Account Details</h2>
        <div class="form-group">
            <label for="email">Email Address</label>
            <input type="email" id="email" value="<?= e($user['email'] ?? '') ?>" disabled class="form-control">
        </div>

        <div class="form-grid-2">
            <div class="form-group">
                <label for="name">Full Name *</label>
                <input type="text" id="name" name="name" value="<?= e($nameVal) ?>" required class="form-control <?= !empty($errors['name']) ? 'is-invalid' : '' ?>">
                <?php if (!empty($errors['name'])): ?><span class="field-error"><?= e($errors['name']) ?></span><?php endif; ?>
            </div>

            <div class="form-group">
                <label for="phone">Phone Number</label>
                <input type="tel" id="phone" name="phone" value="<?= e($phoneVal) ?>" class="form-control <?= !empty($errors['phone']) ? 'is-invalid' : '' ?>">
                <?php if (!empty($errors['phone'])): ?><span class="field-error"><?= e($errors['phone']) ?></span><?php endif; ?>
            </div>
        </div>
    </section>

    <section class="card form-section">
        <h2>Change Password</h2>
        <p class="muted-text">Leave blank if you do not want to change your password.</p>

        <div class="form-group">
            <label for="current_password">Current Password</label>
            <input type="password" id="current_password" name="current_password" autocomplete="current-password" class="form-control <?= !empty($errors['current_password']) ? 'is-invalid' : '' ?>">
            <?php if (!empty($errors['current_password'])): ?><span class="field-error"><?= e($errors['current_password']) ?></span><?php endif; ?>
        </div>

        <div class="form-grid-2">
            <div class="form-group">
                <label for="new_password">New Password (min 8 chars)</label>
                <input type="password" id="new_password" name="new_password" autocomplete="new-password" class="form-control <?= !empty($errors['new_password']) ? 'is-invalid' : '' ?>">
                <?php if (!empty($errors['new_password'])): ?><span class="field-error"><?= e($errors['new_password']) ?></span><?php endif; ?>
            </div>
            <div class="form-group">
                <label for="new_password_confirmation">Confirm New Password</label>
                <input type="password" id="new_password_confirmation" name="new_password_confirmation" autocomplete="new-password" class="form-control">
            </div>
        </div>
    </section>

    <div class="form-actions-bar">
        <button type="submit" class="btn btn-primary">Save Profile</button>
    </div>
</form>
