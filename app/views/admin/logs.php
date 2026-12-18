<section class="card" style="margin-bottom:1rem;">
    <form method="GET" action="<?= e(url('/admin/logs')) ?>" class="filter-bar" style="grid-template-columns:1fr auto;">
        <input type="text" name="action" value="<?= e($actionFilter) ?>" placeholder="Filter by action (e.g. auth.login, admin., billing.)" class="form-control">
        <button type="submit" class="btn btn-primary btn-sm">Filter</button>
    </form>
</section>

<section class="card">
    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Time</th>
                    <th>Action</th>
                    <th>User</th>
                    <th>Restaurant</th>
                    <th>IP</th>
                    <th>Details</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($logs)): ?>
                    <tr><td colspan="6" class="muted-text">No audit logs recorded yet.</td></tr>
                <?php else: ?>
                    <?php foreach ($logs as $log): ?>
                        <tr>
                            <td><?= e(date('d M H:i:s', strtotime((string) $log['created_at']))) ?></td>
                            <td><code><?= e($log['action']) ?></code></td>
                            <td><?= e($log['user_email'] ?? 'System') ?></td>
                            <td><?= e($log['restaurant_name'] ?? '—') ?></td>
                            <td><?= e($log['ip'] ?? '—') ?></td>
                            <td style="max-width:260px;overflow:hidden;text-overflow:ellipsis;">
                                <?= e($log['meta_json'] ?? '—') ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
