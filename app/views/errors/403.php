<section class="error-section">
    <div class="container">
        <div class="card error-card">
            <span class="error-code">403</span>
            <h1>Access Denied</h1>
            <p><?= e($message ?: 'You do not have permission to access this resource.') ?></p>
            <a href="<?= e(url('/')) ?>" class="btn btn-primary">Back to Home</a>
        </div>
    </div>
</section>
