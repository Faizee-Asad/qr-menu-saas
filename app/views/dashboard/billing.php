<?php
$formatLimit = static fn (int $limit): string => $limit === -1 ? 'Unlimited' : (string) $limit;
$limits      = $currentPlan['limits'] ?? ['items' => 50, 'categories' => 10, 'tables' => 5];
?>

<!-- Current Plan & Usage -->
<section class="card" style="margin-bottom:1.25rem;">
    <div class="card-head">
        <div>
            <h2>Current Plan: <?= e($currentPlan['name'] ?? 'Trial') ?></h2>
            <p class="muted-text">
                Status:
                <span class="status-pill status-<?= e($subState['state']) ?>"><?= e(ucfirst($subState['state'])) ?></span>
                <?php if (!empty($subState['ends_at'])): ?>
                    · <?= $subState['dashboard_locked'] ? 'Expired on' : 'Valid until' ?>
                    <strong><?= e(date('d M Y', strtotime((string) $subState['ends_at']))) ?></strong>
                <?php endif; ?>
            </p>
        </div>
    </div>

    <div class="dash-grid-stats" style="margin-bottom:0;">
        <div class="stat-card">
            <span class="stat-label">Menu Items</span>
            <strong class="stat-value" style="font-size:1.25rem;">
                <?= (int) $usage['items_count'] ?> / <?= e($formatLimit((int) ($limits['items'] ?? 50))) ?>
            </strong>
        </div>
        <div class="stat-card">
            <span class="stat-label">Categories</span>
            <strong class="stat-value" style="font-size:1.25rem;">
                <?= (int) $usage['categories_count'] ?> / <?= e($formatLimit((int) ($limits['categories'] ?? 10))) ?>
            </strong>
        </div>
        <div class="stat-card">
            <span class="stat-label">Table QRs</span>
            <strong class="stat-value" style="font-size:1.25rem;">
                <?= (int) $usage['tables_count'] ?> / <?= e($formatLimit((int) ($limits['tables'] ?? 5))) ?>
            </strong>
        </div>
        <div class="stat-card">
            <span class="stat-label">GST Rate</span>
            <strong class="stat-value" style="font-size:1.25rem;"><?= e((string) $gstPercent) ?>%</strong>
        </div>
    </div>
</section>

<!-- Choose / Renew Plan -->
<section class="card" style="margin-bottom:1.25rem;">
    <div class="page-head-row">
        <div>
            <h2>Upgrade or Renew Plan</h2>
            <p class="muted-text">Instant activation via Razorpay, or submit a manual UPI/bank reference.</p>
        </div>
        <div class="cycle-switch" role="group" aria-label="Billing Cycle">
            <button type="button" class="btn btn-sm btn-primary js-cycle-btn" data-cycle="monthly">Monthly</button>
            <button type="button" class="btn btn-sm btn-outline js-cycle-btn" data-cycle="yearly">Yearly (Save ~17%)</button>
        </div>
    </div>

    <div class="plans-grid">
        <?php foreach ($plans as $plan): ?>
            <?php
            $monthly = (float) $plan['price_monthly'];
            $yearly  = (float) $plan['price_yearly'];
            $plLimits = $plan['limits'] ?? [];
            $plFeat   = $plan['features'] ?? [];
            ?>
            <article class="plan-card <?= ((int) ($currentPlan['id'] ?? 0) === (int) $plan['id'] && !$subState['dashboard_locked']) ? 'is-current' : '' ?>">
                <div class="label-row">
                    <h3><?= e($plan['name']) ?></h3>
                    <?php if ((int) ($currentPlan['id'] ?? 0) === (int) $plan['id']): ?>
                        <span class="badge" style="margin:0;">Current</span>
                    <?php endif; ?>
                </div>

                <div class="plan-price" data-monthly="<?= e((string) $monthly) ?>" data-yearly="<?= e((string) $yearly) ?>">
                    <strong class="js-plan-amount"><?= e(format_price($monthly)) ?></strong>
                    <span class="muted-text js-plan-period">/month + <?= e((string) $gstPercent) ?>% GST</span>
                </div>

                <ul class="plan-features">
                    <li>Items: <strong><?= e($formatLimit((int) ($plLimits['items'] ?? 0))) ?></strong></li>
                    <li>Categories: <strong><?= e($formatLimit((int) ($plLimits['categories'] ?? 0))) ?></strong></li>
                    <li>Table QRs: <strong><?= e($formatLimit((int) ($plLimits['tables'] ?? 0))) ?></strong></li>
                    <li>Variants &amp; Add-ons: <strong><?= !empty($plFeat['variants_addons']) ? 'Yes' : 'No' ?></strong></li>
                    <li>Multi-language: <strong><?= !empty($plFeat['multi_language']) ? 'Yes' : 'No' ?></strong></li>
                    <li>Remove Branding: <strong><?= !empty($plFeat['remove_branding']) ? 'Yes' : 'No' ?></strong></li>
                </ul>

                <div class="plan-actions">
                    <?php if ($razorpay['configured']): ?>
                        <button
                            type="button"
                            class="btn btn-primary btn-block js-pay-razorpay"
                            data-plan-id="<?= (int) $plan['id'] ?>"
                        >
                            Pay with Razorpay
                        </button>
                    <?php else: ?>
                        <button type="button" class="btn btn-outline btn-block" disabled title="Configure Razorpay keys in Super Admin Settings">
                            Razorpay (Not Configured)
                        </button>
                    <?php endif; ?>
                </div>
            </article>
        <?php endforeach; ?>
    </div>

    <!-- Manual UPI / Bank Transfer Fallback -->
    <details class="csv-import-box" style="margin-top:1.25rem;">
        <summary>Pay via Manual UPI / Bank Transfer (Super Admin Approval)</summary>
        <form method="POST" action="<?= e(url('/app/billing/manual')) ?>" class="form-stack" style="margin-top:0.875rem;max-width:560px;">
            <?= Csrf::field() ?>
            <div class="form-grid-2">
                <div class="form-group">
                    <label for="manual_plan_id">Plan</label>
                    <select id="manual_plan_id" name="plan_id" class="form-control" required>
                        <?php foreach ($plans as $plan): ?>
                            <option value="<?= (int) $plan['id'] ?>"><?= e($plan['name']) ?> (<?= e(format_price($plan['price_monthly'])) ?>/mo)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="manual_cycle">Billing Cycle</label>
                    <select id="manual_cycle" name="billing_cycle" class="form-control">
                        <option value="monthly">Monthly</option>
                        <option value="yearly">Yearly</option>
                    </select>
                </div>
            </div>
            <div class="form-group">
                <label for="utr_ref">UPI / NEFT Transaction Reference (UTR)</label>
                <input type="text" id="utr_ref" name="utr_ref" placeholder="e.g. 432198765432" required minlength="6" class="form-control">
            </div>
            <div>
                <button type="submit" class="btn btn-outline btn-sm">Submit Payment Reference</button>
            </div>
        </form>
    </details>
</section>

<!-- Payment & Invoice History -->
<section class="card">
    <h2>Payment History &amp; GST Invoices</h2>
    <?php if (empty($payments)): ?>
        <p class="muted-text" style="margin-top:0.75rem;">No payments recorded yet.</p>
    <?php else: ?>
        <div class="table-responsive" style="margin-top:0.875rem;">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Plan</th>
                        <th>Method</th>
                        <th>Amount</th>
                        <th>Status</th>
                        <th>Invoice</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($payments as $p): ?>
                        <tr>
                            <td><?= e(date('d M Y', strtotime((string) ($p['paid_at'] ?: $p['created_at'])))) ?></td>
                            <td>
                                <?= e($p['plan_name'] ?? 'Plan') ?>
                                <?php if (!empty($p['billing_cycle'])): ?>
                                    <span class="muted-text">(<?= e(ucfirst((string) $p['billing_cycle'])) ?>)</span>
                                <?php endif; ?>
                            </td>
                            <td><?= e(strtoupper((string) $p['method'])) ?></td>
                            <td><strong><?= e(format_price($p['amount'])) ?></strong></td>
                            <td>
                                <span class="status-pill <?= $p['status'] === 'paid' ? '' : 'status-expired' ?>">
                                    <?= e(ucfirst((string) $p['status'])) ?>
                                </span>
                            </td>
                            <td>
                                <?php if ($p['status'] === 'paid'): ?>
                                    <a href="<?= e(url('/app/billing/invoice/' . (int) $p['id'])) ?>" target="_blank" rel="noopener" class="btn btn-outline btn-sm">
                                        <?= e($p['invoice_no'] ?: 'Invoice') ?> ↗
                                    </a>
                                <?php else: ?>
                                    <span class="muted-text">—</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<?php if ($razorpay['configured']): ?>
    <script src="https://checkout.razorpay.com/v1/checkout.js" defer></script>
<?php endif; ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
    let selectedCycle = 'monthly';
    const cycleBtns = document.querySelectorAll('.js-cycle-btn');

    cycleBtns.forEach(function (btn) {
        btn.addEventListener('click', function () {
            selectedCycle = btn.getAttribute('data-cycle') === 'yearly' ? 'yearly' : 'monthly';
            cycleBtns.forEach(function (b) {
                const active = b.getAttribute('data-cycle') === selectedCycle;
                b.classList.toggle('btn-primary', active);
                b.classList.toggle('btn-outline', !active);
            });

            document.querySelectorAll('.plan-price').forEach(function (box) {
                const amt = Number(box.getAttribute(selectedCycle === 'yearly' ? 'data-yearly' : 'data-monthly') || 0);
                box.querySelector('.js-plan-amount').textContent = '₹' + amt;
                box.querySelector('.js-plan-period').textContent = (selectedCycle === 'yearly' ? '/year' : '/month') + ' + <?= e((string) $gstPercent) ?>% GST';
            });
        });
    });

    document.querySelectorAll('.js-pay-razorpay').forEach(function (btn) {
        btn.addEventListener('click', async function () {
            if (typeof Razorpay === 'undefined') {
                alert('Razorpay Checkout script failed to load. Please check your internet connection.');
                return;
            }
            const planId = Number(btn.getAttribute('data-plan-id'));
            btn.disabled = true;
            const origText = btn.textContent;
            btn.textContent = 'Creating order...';

            try {
                const order = await window.MenuQR.fetchJson('<?= e(url('/api/payments/create')) ?>', {
                    method: 'POST',
                    body: { plan_id: planId, billing_cycle: selectedCycle }
                });

                const rzp = new Razorpay({
                    key: order.key_id,
                    amount: order.amount_paise,
                    currency: order.currency || 'INR',
                    name: '<?= e(config('app.name', 'MenuQR SaaS')) ?>',
                    description: order.plan_name,
                    order_id: order.order_id,
                    prefill: {
                        name: order.user_name || '',
                        email: order.user_email || '',
                        contact: order.user_phone || ''
                    },
                    handler: async function (response) {
                        try {
                            await window.MenuQR.fetchJson('<?= e(url('/api/payments/verify')) ?>', {
                                method: 'POST',
                                body: {
                                    payment_id: order.payment_id,
                                    razorpay_order_id: response.razorpay_order_id,
                                    razorpay_payment_id: response.razorpay_payment_id,
                                    razorpay_signature: response.razorpay_signature
                                }
                            });
                            window.location.reload();
                        } catch (err) {
                            alert(err.message || 'Verification failed. Webhook will reconcile automatically if paid.');
                        }
                    },
                    modal: {
                        ondismiss: function () {
                            btn.disabled = false;
                            btn.textContent = origText;
                        }
                    }
                });
                rzp.open();
            } catch (err) {
                alert(err.message || 'Could not initiate payment.');
                btn.disabled = false;
                btn.textContent = origText;
            }
        });
    });
});
</script>
