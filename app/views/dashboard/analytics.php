<?php
$events = $summary['period_events'];
$chartPayload = [
    'labels'  => array_column($series, 'label'),
    'scans'   => array_column($series, 'scans'),
    'orders'  => array_column($series, 'orders'),
    'devices' => [
        'labels' => array_map(static fn (array $d): string => ucfirst((string) $d['device']), $devices),
        'values' => array_map(static fn (array $d): int => (int) $d['total'], $devices),
    ],
];
?>

<div class="page-head-row">
    <div class="range-pills">
        <?php foreach ($allowedDays as $opt): ?>
            <a href="<?= e(url('/app/analytics?days=' . $opt)) ?>" class="btn btn-sm <?= $days === $opt ? 'btn-primary' : 'btn-outline' ?>">
                Last <?= (int) $opt ?>d
            </a>
        <?php endforeach; ?>
        <?php if (!$isAdvanced): ?>
            <span class="soon-tag" title="Available on Pro plan">90d (Pro)</span>
        <?php endif; ?>
    </div>

    <div class="head-actions">
        <?php if ($isAdvanced): ?>
            <a href="<?= e(url('/app/analytics/export?days=' . (int) $days)) ?>" class="btn btn-outline btn-sm">Export CSV</a>
        <?php endif; ?>
    </div>
</div>

<!-- Summary Cards -->
<div class="dash-grid-stats">
    <div class="stat-card">
        <span class="stat-label">Scans Today</span>
        <strong class="stat-value"><?= (int) $summary['scans_today'] ?></strong>
    </div>
    <div class="stat-card">
        <span class="stat-label">Last 7 Days</span>
        <strong class="stat-value"><?= (int) $summary['scans_7d'] ?></strong>
    </div>
    <div class="stat-card">
        <span class="stat-label">Last 30 Days</span>
        <strong class="stat-value"><?= (int) $summary['scans_30d'] ?></strong>
    </div>
    <div class="stat-card">
        <span class="stat-label">WhatsApp Orders (<?= (int) $days ?>d)</span>
        <strong class="stat-value"><?= (int) ($events['whatsapp_order'] ?? 0) ?></strong>
    </div>
</div>

<div class="analytics-substats">
    <span>Item Views (<?= (int) $days ?>d): <strong><?= (int) ($events['item_view'] ?? 0) ?></strong></span>
    <span>Waiter Calls (<?= (int) $days ?>d): <strong><?= (int) ($events['call_waiter'] ?? 0) ?></strong></span>
</div>

<!-- Charts -->
<div class="dash-two-col" style="margin-bottom:1.25rem;">
    <section class="card">
        <div class="card-head">
            <div>
                <h2>Scans &amp; Orders Over Time</h2>
                <p class="muted-text">Daily QR menu visits and WhatsApp orders (last <?= (int) $days ?> days).</p>
            </div>
        </div>
        <div class="chart-wrap">
            <canvas id="scansChart" height="220"></canvas>
        </div>
    </section>

    <section class="card">
        <div class="card-head">
            <div>
                <h2>Device Breakdown</h2>
                <p class="muted-text">Customer devices scanning your menu.</p>
            </div>
        </div>
        <?php if (empty($devices)): ?>
            <p class="muted-text">No scan device data recorded yet.</p>
        <?php else: ?>
            <div class="chart-wrap" style="max-width:260px;margin:0 auto;">
                <canvas id="devicesChart" height="220"></canvas>
            </div>
        <?php endif; ?>
    </section>
</div>

<!-- Tables & Top Items -->
<div class="dash-two-col">
    <section class="card">
        <h2>Scans per Table (<?= (int) $days ?>d)</h2>
        <?php if (empty($byTable)): ?>
            <p class="muted-text" style="margin-top:0.75rem;">No table scans recorded in this period.</p>
        <?php else: ?>
            <div class="analytics-list">
                <?php $maxTableScans = max(1, (int) $byTable[0]['scans']); ?>
                <?php foreach ($byTable as $row): ?>
                    <div class="analytics-bar-row">
                        <div class="label-row">
                            <span><?= e($row['table_label']) ?></span>
                            <strong><?= (int) $row['scans'] ?></strong>
                        </div>
                        <div class="progress-track">
                            <div class="progress-fill" style="width: <?= round(((int) $row['scans'] / $maxTableScans) * 100) ?>%;"></div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <section class="card">
        <h2>Most Viewed Items (<?= (int) $days ?>d)</h2>
        <?php if (empty($topItems)): ?>
            <p class="muted-text" style="margin-top:0.75rem;">No item views recorded yet. Customers tapping items on your menu will appear here.</p>
        <?php else: ?>
            <div class="analytics-list">
                <?php $maxItemViews = max(1, (int) $topItems[0]['views']); ?>
                <?php foreach ($topItems as $row): ?>
                    <div class="analytics-bar-row">
                        <div class="label-row">
                            <span>
                                <strong><?= e($row['name']) ?></strong>
                                <?php if (!empty($row['category_name'])): ?>
                                    <span class="muted-text" style="font-size:0.8rem;">· <?= e($row['category_name']) ?></span>
                                <?php endif; ?>
                            </span>
                            <strong><?= (int) $row['views'] ?></strong>
                        </div>
                        <div class="progress-track">
                            <div class="progress-fill progress-accent" style="width: <?= round(((int) $row['views'] / $maxItemViews) * 100) ?>%;"></div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
</div>

<script type="application/json" id="analytics-chart-data"><?= json_encode($chartPayload, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js" defer></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const dataEl = document.getElementById('analytics-chart-data');
    if (!dataEl || typeof Chart === 'undefined') return;
    const payload = JSON.parse(dataEl.textContent || '{}');

    const scansCtx = document.getElementById('scansChart');
    if (scansCtx) {
        new Chart(scansCtx, {
            type: 'line',
            data: {
                labels: payload.labels || [],
                datasets: [
                    {
                        label: 'Menu Scans',
                        data: payload.scans || [],
                        borderColor: '#0F5C4D',
                        backgroundColor: 'rgba(15, 92, 77, 0.12)',
                        fill: true,
                        tension: 0.3
                    },
                    {
                        label: 'WhatsApp Orders',
                        data: payload.orders || [],
                        borderColor: '#EA580C',
                        backgroundColor: 'rgba(234, 88, 12, 0.12)',
                        fill: false,
                        tension: 0.3
                    }
                ]
            },
            options: {
                responsive: true,
                plugins: { legend: { position: 'bottom' } },
                scales: { y: { beginAtZero: true, ticks: { precision: 0 } } }
            }
        });
    }

    const devCtx = document.getElementById('devicesChart');
    if (devCtx && payload.devices && payload.devices.values && payload.devices.values.length > 0) {
        new Chart(devCtx, {
            type: 'doughnut',
            data: {
                labels: payload.devices.labels,
                datasets: [{
                    data: payload.devices.values,
                    backgroundColor: ['#0F5C4D', '#EA580C', '#2563EB', '#6B7280']
                }]
            },
            options: {
                responsive: true,
                plugins: { legend: { position: 'bottom' } }
            }
        });
    }
});
</script>
