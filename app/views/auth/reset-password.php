<section class="auth-section">
    <div class="container">
        <div class="card auth-card">
            <div class="auth-header">
                <h1>Reset Password</h1>
                <p>Choose a new password for your account.</p>
            </div>

            <?php if (!$isValid): ?>
                <div class="alert alert-error">
                    <span>This password reset link is invalid or has expired (links expire after 1 hour).</span>
                </div>
                <div style="margin-top: 1rem;">
                    <a href="<?= e(url('/forgot-password')) ?>" class="btn btn-primary btn-block">Request a New Reset Link</a>
                </div>
            <?php else: ?>
                <form method="POST" action="<?= e(url('/reset-password')) ?>" class="form-stack" novalidate>
                    <?= Csrf::field() ?>
                    <input type="hidden" name="token" value="<?= e($token) ?>">

                    <div class="form-group">
                        <label for="password">New Password (min 8 characters)</label>
                        <input
                            type="password"
                            id="password"
                            name="password"
                            placeholder="Enter new password"
                            autocomplete="new-password"
                            required
                            class="form-control <?= !empty($errors['password']) ? 'is-invalid' : '' ?>"
                        >
                        <?php if (!empty($errors['password'])): ?>
                            <span class="field-error"><?= e($errors['password']) ?></span>
                        <?php endif; ?>
                    </div>

                    <div class="form-group">
                        <label for="password_confirmation">Confirm New Password</label>
                        <input
                            type="password"
                            id="password_confirmation"
                            name="password_confirmation"
                            placeholder="Re-enter new password"
                            autocomplete="new-password"
                            required
                            class="form-control"
                        >
                    </div>

                    <button type="submit" class="btn btn-primary btn-block">Update Password</button>
                </form>
            <?php endif; ?>

            <p class="auth-footer-note">
                <a href="<?= e(url('/login')) ?>">Back to Sign In</a>
            </p>
        </div>
    </div>
</section>
