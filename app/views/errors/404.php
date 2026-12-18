<section class="error-section">
    <div class="container">
        <div class="card error-card">
            <span class="error-code">404</span>
            <h1>Page Not Found</h1>
            <p><?= e($message ?: 'The page you requested could not be found.') ?></p>
            <a href="<?= e(url('/')) ?>" class="btn btn-primary">Back to Home</a>
        </div>
    </div>
</section>
