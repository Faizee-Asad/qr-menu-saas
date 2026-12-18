<section class="error-section">
    <div class="container">
        <div class="card error-card">
            <span class="error-code"><?= (int) ($code ?? 500) ?></span>
            <h1>Something Went Wrong</h1>
            <p><?= e($message ?: 'An unexpected server error occurred.') ?></p>
            <a href="<?= e(url('/')) ?>" class="btn btn-primary">Back to Home</a>
        </div>
    </div>
</section>
