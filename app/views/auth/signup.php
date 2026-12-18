<section class="auth-section">
    <div class="container">
        <div class="card auth-card">
            <div class="auth-header">
                <span class="badge">14-Day Free Trial · No Card Needed</span>
                <h1>Create Your Menu Account</h1>
                <p>Go live with your restaurant QR menu in under 10 minutes.</p>
            </div>

            <form method="POST" action="<?= e(url('/signup')) ?>" class="form-stack" novalidate>
                <?= Csrf::field() ?>

                <div class="form-group">
                    <label for="name">Your Name</label>
                    <input
                        type="text"
                        id="name"
                        name="name"
                        value="<?= e(Flash::old('name')) ?>"
                        placeholder="e.g. Rahul Sharma"
                        autocomplete="name"
                        required
                        class="form-control <?= !empty($errors['name']) ? 'is-invalid' : '' ?>"
                    >
                    <?php if (!empty($errors['name'])): ?>
                        <span class="field-error"><?= e($errors['name']) ?></span>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="restaurant_name">Restaurant / Café Name</label>
                    <input
                        type="text"
                        id="restaurant_name"
                        name="restaurant_name"
                        value="<?= e(Flash::old('restaurant_name')) ?>"
                        placeholder="e.g. Spice Garden Bistro"
                        required
                        class="form-control <?= !empty($errors['restaurant_name']) ? 'is-invalid' : '' ?>"
                    >
                    <?php if (!empty($errors['restaurant_name'])): ?>
                        <span class="field-error"><?= e($errors['restaurant_name']) ?></span>
                    <?php endif; ?>
                </div>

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
                    <label for="phone">Phone / WhatsApp Number</label>
                    <input
                        type="tel"
                        id="phone"
                        name="phone"
                        value="<?= e(Flash::old('phone')) ?>"
                        placeholder="e.g. +91 98765 43210"
                        autocomplete="tel"
                        required
                        class="form-control <?= !empty($errors['phone']) ? 'is-invalid' : '' ?>"
                    >
                    <?php if (!empty($errors['phone'])): ?>
                        <span class="field-error"><?= e($errors['phone']) ?></span>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="password">Password (min 8 characters)</label>
                    <input
                        type="password"
                        id="password"
                        name="password"
                        placeholder="Create a strong password"
                        autocomplete="new-password"
                        required
                        class="form-control <?= !empty($errors['password']) ? 'is-invalid' : '' ?>"
                    >
                    <?php if (!empty($errors['password'])): ?>
                        <span class="field-error"><?= e($errors['password']) ?></span>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="password_confirmation">Confirm Password</label>
                    <input
                        type="password"
                        id="password_confirmation"
                        name="password_confirmation"
                        placeholder="Re-enter your password"
                        autocomplete="new-password"
                        required
                        class="form-control"
                    >
                </div>

                <button type="submit" class="btn btn-primary btn-block">Create Free Account</button>
            </form>

            <p class="auth-footer-note">
                Already have an account? <a href="<?= e(url('/login')) ?>">Sign in</a>
            </p>
        </div>
    </div>
</section>
