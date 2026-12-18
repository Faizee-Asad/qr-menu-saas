<?php
$total    = (float) $payment['amount'];
$tax      = (float) $payment['tax'];
$subtotal = max(0, $total - $tax);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tax Invoice <?= e($payment['invoice_no'] ?? '') ?></title>
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: #f3f4f6;
            color: #111827;
            padding: 1.5rem 1rem;
        }
        .toolbar {
            max-width: 760px;
            margin: 0 auto 1rem;
            display: flex;
            justify-content: space-between;
            gap: 0.5rem;
        }
        .btn {
            padding: 0.55rem 1rem;
            border-radius: 8px;
            border: 1px solid #d1d5db;
            background: #ffffff;
            color: #111827;
            text-decoration: none;
            font-weight: 600;
            cursor: pointer;
        }
        .btn-primary {
            background: #0f5c4d;
            border-color: #0f5c4d;
            color: #ffffff;
        }
        .invoice-sheet {
            max-width: 760px;
            margin: 0 auto;
            background: #ffffff;
            border: 1px solid #e5e7eb;
            border-radius: 12px;
            padding: 2rem;
        }
        .inv-head {
            display: flex;
            justify-content: space-between;
            gap: 1rem;
            flex-wrap: wrap;
            border-bottom: 2px solid #0f5c4d;
            padding-bottom: 1.25rem;
            margin-bottom: 1.5rem;
        }
        .inv-head h1 { margin: 0 0 0.25rem; font-size: 1.5rem; color: #0f5c4d; }
        .inv-meta { text-align: right; font-size: 0.9rem; }
        .inv-parties {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 1rem;
            margin-bottom: 1.5rem;
            font-size: 0.9rem;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 1.5rem;
        }
        th, td {
            padding: 0.75rem;
            border-bottom: 1px solid #e5e7eb;
            text-align: left;
        }
        th { background: #f9fafb; font-size: 0.85rem; text-transform: uppercase; }
        .num { text-align: right; }
        .totals {
            max-width: 300px;
            margin-left: auto;
            font-size: 0.95rem;
        }
        .totals-row {
            display: flex;
            justify-content: space-between;
            padding: 0.35rem 0;
        }
        .totals-row.grand {
            border-top: 2px solid #111827;
            margin-top: 0.35rem;
            padding-top: 0.6rem;
            font-size: 1.1rem;
            font-weight: 700;
        }
        @media print {
            body { background: #ffffff; padding: 0; }
            .toolbar { display: none; }
            .invoice-sheet { border: none; padding: 0; }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <a href="<?= e(url('/app/billing')) ?>" class="btn">← Back to Billing</a>
        <button type="button" onclick="window.print()" class="btn btn-primary">Print / Save PDF</button>
    </div>

    <div class="invoice-sheet">
        <div class="inv-head">
            <div>
                <h1><?= e($siteName) ?></h1>
                <div>GST Tax Invoice</div>
            </div>
            <div class="inv-meta">
                <div><strong>Invoice #:</strong> <?= e($payment['invoice_no'] ?? ('PAY-' . $payment['id'])) ?></div>
                <div><strong>Date:</strong> <?= e(date('d M Y', strtotime((string) ($payment['paid_at'] ?: $payment['created_at'])))) ?></div>
                <div><strong>Status:</strong> PAID</div>
            </div>
        </div>

        <div class="inv-parties">
            <div>
                <strong>Billed From:</strong><br>
                <?= e($siteName) ?><br>
                <?= e($supportEmail) ?>
            </div>
            <div>
                <strong>Billed To:</strong><br>
                <?= e($restaurant['name']) ?><br>
                <?php if (!empty($restaurant['address'])): ?>
                    <?= nl2br(e($restaurant['address'])) ?><br>
                <?php endif; ?>
                <?php if (!empty($restaurant['phone'])): ?>
                    Phone: <?= e($restaurant['phone']) ?>
                <?php endif; ?>
            </div>
        </div>

        <table>
            <thead>
                <tr>
                    <th>Description</th>
                    <th>Cycle</th>
                    <th>Reference</th>
                    <th class="num">Amount</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>
                        <strong><?= e($payment['plan_name'] ?? 'Subscription Plan') ?></strong>
                        <?php if (!empty($payment['starts_at']) && !empty($payment['ends_at'])): ?>
                            <div style="font-size:0.8rem;color:#4b5563;">
                                Period: <?= e(date('d M Y', strtotime((string) $payment['starts_at']))) ?> – <?= e(date('d M Y', strtotime((string) $payment['ends_at']))) ?>
                            </div>
                        <?php endif; ?>
                    </td>
                    <td><?= e(ucfirst((string) ($payment['billing_cycle'] ?? 'monthly'))) ?></td>
                    <td><?= e($payment['gateway_ref'] ?? '—') ?></td>
                    <td class="num"><?= e(format_price($subtotal)) ?></td>
                </tr>
            </tbody>
        </table>

        <div class="totals">
            <div class="totals-row">
                <span>Subtotal</span>
                <span><?= e(format_price($subtotal)) ?></span>
            </div>
            <div class="totals-row">
                <span>GST / Tax</span>
                <span><?= e(format_price($tax)) ?></span>
            </div>
            <div class="totals-row grand">
                <span>Total Paid</span>
                <span><?= e(format_price($total)) ?></span>
            </div>
        </div>
    </div>
</body>
</html>
