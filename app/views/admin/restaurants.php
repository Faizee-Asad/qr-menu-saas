<section class="card" style="margin-bottom:1rem;">
    <form method="GET" action="<?= e(url('/admin/restaurants')) ?>" class="filter-bar" style="grid-template-columns:2fr 1fr auto;">
        <input type="text" name="search" value="<?= e($search) ?>" placeholder="Search by restaurant name, slug, or owner email..." class="form-control">
        <select name="status" class="form-control">
            <option value="">All Statuses</option>
            <?php foreach (['trial', 'active', 'expired', 'suspended'] as $st): ?>
                <option value="<?= e($st) ?>" <?= $status === $st ? 'selected' : '' ?>><?= e(ucfirst($st)) ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="btn btn-primary btn-sm">Search</button>
    </form>
</section>

<section class="card">
    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Restaurant</th>
                    <th>Owner</th>
                    <th>Plan / Expiry</th>
                    <th>Usage</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($restaurants)): ?>
                    <tr><td colspan="6" class="muted-text">No restaurants found.</td></tr>
                <?php else: ?>
                    <?php foreach ($restaurants as $r): ?>
                        <tr>
                            <td>
                                <strong><?= e($r['name']) ?></strong>
                                <div class="muted-text" style="font-size:0.78rem;">
                                    <a href="<?= e(url('/m/' . $r['slug'])) ?>" target="_blank" rel="noopener">/m/<?= e($r['slug']) ?> ↗</a>
                                </div>
                            </td>
                            <td>
                                <div><?= e($r['owner_name']) ?></div>
                                <div class="muted-text" style="font-size:0.78rem;"><?= e($r['owner_email']) ?></div>
                            </td>
                            <td>
                                <div><?= e($r['active_plan_name'] ?? 'Trial') ?></div>
                                <?php $exp = $r['sub_ends_at'] ?: $r['trial_ends_at']; ?>
                                <?php if (!empty($exp)): ?>
                                    <div class="muted-text" style="font-size:0.78rem;">Ends <?= e(date('d M Y', strtotime((string) $exp))) ?></div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span><?= (int) $r['items_count'] ?> items</span>
                                <div class="muted-text" style="font-size:0.78rem;"><?= (int) $r['scans_count'] ?> scans</div>
                            </td>
                            <td>
                                <span class="status-pill status-<?= e($r['status']) ?>"><?= e(ucfirst($r['status'])) ?></span>
                            </td>
                            <td>
                                <div class="row-actions">
                                    <!-- Impersonate -->
                                    <form method="POST" action="<?= e(url('/admin/restaurants/' . (int) $r['id'] . '/impersonate')) ?>" class="inline-form">
                                        <?= Csrf::field() ?>
                                        <button type="submit" class="btn btn-outline btn-sm">Login As</button>
                                    </form>

                                    <!-- Suspend / Activate -->
                                    <form method="POST" action="<?= e(url('/admin/restaurants/' . (int) $r['id'] . '/status')) ?>" class="inline-form">
                                        <?= Csrf::field() ?>
                                        <?php if ($r['status'] === 'suspended'): ?>
                                            <input type="hidden" name="status" value="active">
                                            <button type="submit" class="btn btn-outline btn-sm">Activate</button>
                                        <?php else: ?>
                                            <input type="hidden" name="status" value="suspended">
                                            <button type="submit" class="btn btn-danger-outline btn-sm" onclick="return confirm('Suspend <?= e($r['name']) ?>?');">Suspend</button>
                                        <?php endif; ?>
                                    </form>

                                    <!-- Quick Extend +30d -->
                                    <form method="POST" action="<?= e(url('/admin/restaurants/' . (int) $r['id'] . '/extend')) ?>" class="inline-form">
                                        <?= Csrf::field() ?>
                                        <input type="hidden" name="days" value="30">
                                        <button type="submit" class="btn btn-outline btn-sm" title="Extend expiry by 30 days">+30d</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
