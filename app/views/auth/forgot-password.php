<section class="auth-section">
    <div class="container">
        <div class="card auth-card">
            <div class="auth-header">
                <h1>Forgot Password</h1>
                <p>Enter your account email and we will send you a 1-hour reset link.</p>
            </div>

            <form method="POST" action="<?= e(url('/forgot-password')) ?>" class="form-stack" novalidate>
                <?= Csrf::field() ?>

                <div class="form-group">
                    <label for="email">Email Address</label>
                    <input
                        type="email"
                        id="email"
                        name="email"
                        value="<?= e(Flash::old('email')) ?>"
                        placeholder="you@restaurant.com"
                        autocomplete="email"
                        required
                        class="form-control <?= !empty($errors['email']) ? 'is-invalid' : '' ?>"
                    >
                    <?php if (!empty($errors['email'])): ?>
                        <span class="field-error"><?= e($errors['email']) ?></span>
                    <?php endif; ?>
                </div>

                <button type="submit" class="btn btn-primary btn-block">Send Reset Link</button>
            </form>

            <p class="auth-footer-note">
                Remembered your password? <a href="<?= e(url('/login')) ?>">Back to Sign In</a>
            </p>
        </div>
    </div>
</section>
