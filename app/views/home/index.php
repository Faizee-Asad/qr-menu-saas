<section class="hero-section">
    <div class="container">
        <div class="card hero-card">
            <span class="badge">Milestone 1 · Foundation Ready</span>
            <h1>Restaurant QR Menu SaaS</h1>
            <p class="lead">
                Sign up, add your menu, download your QR code, and go live in under 10 minutes.
                Built with plain PHP 8, PDO/MySQL, and mobile-first vanilla HTML/CSS/JS.
            </p>

            <div class="hero-actions">
                <a href="<?= e(url('/health')) ?>" class="btn btn-primary">Check System Health</a>
            </div>

            <div class="foundation-grid">
                <div class="mini-card">
                    <h3>Architecture</h3>
                    <p>Front controller (<code>public_html/index.php</code>), custom <code>Router</code>, MVC folders, and Apache <code>.htaccess</code>.</p>
                </div>
                <div class="mini-card">
                    <h3>Security</h3>
                    <p>PDO prepared statements, CSRF tokens, secure session cookies, output escaping, and upload dir lock.</p>
                </div>
                <div class="mini-card">
                    <h3>Database</h3>
                    <p>Multi-tenant InnoDB <code>utf8mb4</code> schema with all 17 core tables and default SaaS plans seeded.</p>
                </div>
            </div>
        </div>
    </div>
</section>
