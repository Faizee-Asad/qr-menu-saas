<section class="auth-section">
    <div class="container">
        <div class="card auth-card">
            <div class="auth-header">
                <h1>Sign In</h1>
                <p>Manage your restaurant menu and QR codes.</p>
            </div>

            <form method="POST" action="<?= e(url('/login')) ?>" class="form-stack" novalidate>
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

                <div class="form-group">
                    <div class="label-row">
                        <label for="password">Password</label>
                        <a href="<?= e(url('/forgot-password')) ?>" class="text-link">Forgot password?</a>
                    </div>
                    <input
                        type="password"
                        id="password"
                        name="password"
                        placeholder="Enter your password"
                        autocomplete="current-password"
                        required
                        class="form-control <?= !empty($errors['password']) ? 'is-invalid' : '' ?>"
                    >
                    <?php if (!empty($errors['password'])): ?>
                        <span class="field-error"><?= e($errors['password']) ?></span>
                    <?php endif; ?>
                </div>

                <button type="submit" class="btn btn-primary btn-block">Sign In</button>
            </form>

            <p class="auth-footer-note">
                New restaurant? <a href="<?= e(url('/signup')) ?>">Start your 14-day free trial</a>
            </p>
        </div>
    </div>
</section>
