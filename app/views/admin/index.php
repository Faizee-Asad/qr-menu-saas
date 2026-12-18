<div class="dash-grid-stats">
    <div class="stat-card">
        <span class="stat-label">Total Restaurants</span>
        <strong class="stat-value"><?= (int) $totalRestaurants ?></strong>
    </div>
    <div class="stat-card">
        <span class="stat-label">Estimated MRR</span>
        <strong class="stat-value"><?= e(format_price($mrr)) ?></strong>
    </div>
    <div class="stat-card">
        <span class="stat-label">New Signups (7d)</span>
        <strong class="stat-value"><?= (int) $newSignups7d ?></strong>
    </div>
    <div class="stat-card">
        <span class="stat-label">Total Menu Scans</span>
        <strong class="stat-value"><?= (int) $totalScans ?></strong>
    </div>
</div>

<div class="dash-two-col">
    <section class="card">
        <h2>Tenant Breakdown</h2>
        <div class="dash-grid-stats" style="margin-top:1rem;margin-bottom:0;grid-template-columns:repeat(2,1fr);">
            <div class="mini-card">
                <span class="stat-label">Active Paid</span>
                <strong style="font-size:1.35rem;"><?= (int) $byStatus['active'] ?></strong>
            </div>
            <div class="mini-card">
                <span class="stat-label">On Trial</span>
                <strong style="font-size:1.35rem;"><?= (int) $byStatus['trial'] ?></strong>
            </div>
            <div class="mini-card">
                <span class="stat-label">Expired</span>
                <strong style="font-size:1.35rem;"><?= (int) $byStatus['expired'] ?></strong>
            </div>
            <div class="mini-card">
                <span class="stat-label">Suspended</span>
                <strong style="font-size:1.35rem;"><?= (int) $byStatus['suspended'] ?></strong>
            </div>
        </div>
        <?php if ($pendingPayments > 0): ?>
            <div class="alert alert-warning" style="margin-top:1rem;">
                <span><strong><?= (int) $pendingPayments ?></strong> pending payment(s) awaiting approval.</span>
                <a href="<?= e(url('/admin/payments?status=pending')) ?>" class="btn btn-outline btn-sm">Review</a>
            </div>
        <?php endif; ?>
    </section>

    <section class="card">
        <div class="card-head">
            <h2>Recent Signups</h2>
            <a href="<?= e(url('/admin/restaurants')) ?>" class="btn btn-outline btn-sm">View All</a>
        </div>
        <?php if (empty($recentRestaurants)): ?>
            <p class="muted-text">No restaurants registered yet.</p>
        <?php else: ?>
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr><th>Restaurant</th><th>Status</th><th>Joined</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentRestaurants as $r): ?>
                            <tr>
                                <td>
                                    <strong><?= e($r['name']) ?></strong>
                                    <div class="muted-text" style="font-size:0.78rem;"><?= e($r['owner_email']) ?></div>
                                </td>
                                <td><span class="status-pill status-<?= e($r['status']) ?>"><?= e(ucfirst($r['status'])) ?></span></td>
                                <td><?= e(date('d M', strtotime((string) $r['created_at']))) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
</div>
