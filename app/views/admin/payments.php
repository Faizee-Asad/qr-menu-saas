<div class="page-head-row">
    <div class="range-pills">
        <?php foreach (['' => 'All', 'pending' => 'Pending', 'paid' => 'Paid', 'failed' => 'Failed'] as $val => $label): ?>
            <a href="<?= e(url('/admin/payments' . ($val !== '' ? '?status=' . $val : ''))) ?>" class="btn btn-sm <?= $statusFilter === $val ? 'btn-primary' : 'btn-outline' ?>">
                <?= e($label) ?>
            </a>
        <?php endforeach; ?>
    </div>
</div>

<!-- Manual Payment Entry -->
<section class="card" style="margin-bottom:1.25rem;">
    <details>
        <summary style="cursor:pointer;font-weight:700;">+ Record Manual Payment &amp; Activate Plan</summary>
        <form method="POST" action="<?= e(url('/admin/payments/manual')) ?>" class="form-stack" style="margin-top:1rem;">
            <?= Csrf::field() ?>
            <div class="form-grid-3">
                <div class="form-group">
                    <label for="mp_rest">Restaurant *</label>
                    <select id="mp_rest" name="restaurant_id" required class="form-control">
                        <option value="">Select restaurant...</option>
                        <?php foreach ($restaurants as $r): ?>
                            <option value="<?= (int) $r['id'] ?>"><?= e($r['name']) ?> (/m/<?= e($r['slug']) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="mp_plan">Plan *</label>
                    <select id="mp_plan" name="plan_id" required class="form-control">
                        <?php foreach ($plans as $pl): ?>
                            <option value="<?= (int) $pl['id'] ?>"><?= e($pl['name']) ?> (<?= e(format_price($pl['price_monthly'])) ?>/mo)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="mp_cycle">Cycle</label>
                    <select id="mp_cycle" name="billing_cycle" class="form-control">
                        <option value="monthly">Monthly</option>
                        <option value="yearly">Yearly</option>
                    </select>
                </div>
            </div>
            <div class="form-grid-3">
                <div class="form-group">
                    <label for="mp_amount">Amount Paid (₹)</label>
                    <input type="number" step="0.01" min="0" id="mp_amount" name="amount" placeholder="Leave blank for plan price" class="form-control">
                </div>
                <div class="form-group">
                    <label for="mp_method">Method</label>
                    <select id="mp_method" name="method" class="form-control">
                        <option value="manual_upi">Manual UPI</option>
                        <option value="manual_bank">Bank Transfer / NEFT</option>
                        <option value="cash">Cash</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="mp_ref">Reference / UTR</label>
                    <input type="text" id="mp_ref" name="gateway_ref" placeholder="Optional UTR" class="form-control">
                </div>
            </div>
            <div>
                <button type="submit" class="btn btn-primary btn-sm">Record Payment &amp; Activate</button>
            </div>
        </form>
    </details>
</section>

<!-- Payments Table -->
<section class="card">
    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Restaurant</th>
                    <th>Plan</th>
                    <th>Amount</th>
                    <th>Method / Ref</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($payments)): ?>
                    <tr><td colspan="7" class="muted-text">No payments found.</td></tr>
                <?php else: ?>
                    <?php foreach ($payments as $p): ?>
                        <tr>
                            <td>#<?= (int) $p['id'] ?></td>
                            <td>
                                <strong><?= e($p['restaurant_name']) ?></strong>
                                <div class="muted-text" style="font-size:0.78rem;"><?= e(date('d M Y H:i', strtotime((string) $p['created_at']))) ?></div>
                            </td>
                            <td>
                                <?= e($p['plan_name'] ?? '—') ?>
                                <?php if (!empty($p['billing_cycle'])): ?>
                                    <span class="muted-text">(<?= e($p['billing_cycle']) ?>)</span>
                                <?php endif; ?>
                            </td>
                            <td><strong><?= e(format_price($p['amount'])) ?></strong></td>
                            <td>
                                <div><?= e(strtoupper((string) $p['method'])) ?></div>
                                <div class="muted-text" style="font-size:0.78rem;"><?= e($p['gateway_ref'] ?? '—') ?></div>
                            </td>
                            <td><span class="status-pill <?= $p['status'] === 'paid' ? '' : 'status-expired' ?>"><?= e(ucfirst($p['status'])) ?></span></td>
                            <td>
                                <?php if ($p['status'] === 'pending'): ?>
                                    <div class="row-actions">
                                        <form method="POST" action="<?= e(url('/admin/payments/' . (int) $p['id'] . '/approve')) ?>" class="inline-form">
                                            <?= Csrf::field() ?>
                                            <button type="submit" class="btn btn-primary btn-sm">Approve</button>
                                        </form>
                                        <form method="POST" action="<?= e(url('/admin/payments/' . (int) $p['id'] . '/reject')) ?>" class="inline-form">
                                            <?= Csrf::field() ?>
                                            <button type="submit" class="btn btn-danger-outline btn-sm">Reject</button>
                                        </form>
                                    </div>
                                <?php else: ?>
                                    <span class="muted-text"><?= e($p['invoice_no'] ?? '—') ?></span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
