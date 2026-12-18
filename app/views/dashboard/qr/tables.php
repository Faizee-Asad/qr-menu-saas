<?php
$defaultColor = preg_match('/^#[0-9a-fA-F]{6}$/', (string) ($restaurant['primary_color'] ?? ''))
    ? strtoupper((string) $restaurant['primary_color'])
    : '#0F5C4D';
$logoUrl = !empty($restaurant['logo']) ? url($restaurant['logo']) : '';
?>

<div class="page-head-row">
    <p class="muted-text">
        Generate table-specific QR codes and print an A4 sheet for all tables.
        <?php if ($limitCheck['limit'] !== -1): ?>
            <strong><?= count($tables) ?> / <?= (int) $limitCheck['limit'] ?></strong> tables used.
        <?php endif; ?>
    </p>
    <div class="head-actions">
        <a href="<?= e(url('/app/qr')) ?>" class="btn btn-outline btn-sm">Main QR Studio</a>
        <?php if (!empty($tables)): ?>
            <a href="<?= e(url('/app/tables/print?color=' . urlencode($defaultColor) . ($logoUrl ? '&logo=1' : ''))) ?>" target="_blank" rel="noopener" class="btn btn-primary btn-sm">
                Print All Tables (A4 Grid) ↗
            </a>
        <?php endif; ?>
    </div>
</div>

<?php if (!$limitCheck['allowed']): ?>
    <div class="alert alert-warning" style="margin-bottom:1rem;">
        <span><?= e($limitCheck['message']) ?></span>
    </div>
<?php endif; ?>

<div class="dash-two-col" style="margin-bottom:1.25rem;">
    <!-- Batch Generator -->
    <section class="card">
        <h2>Generate Numbered Tables (1…N)</h2>
        <p class="muted-text">Quickly create Table 1 through Table N with unique tracking URLs.</p>

        <form method="POST" action="<?= e(url('/api/tables/generate')) ?>" class="form-stack" style="margin-top:1rem;">
            <?= Csrf::field() ?>
            <div class="inline-pair-row">
                <input type="number" name="count" min="1" max="200" value="5" placeholder="Number of tables" required class="form-control">
                <button type="submit" class="btn btn-primary">Generate Tables</button>
            </div>
        </form>
    </section>

    <!-- Custom Table -->
    <section class="card">
        <h2>Add Custom Table</h2>
        <p class="muted-text">Add a named table like Patio 1, Rooftop 3, or VIP Booth.</p>

        <form method="POST" action="<?= e(url('/api/tables/generate')) ?>" class="form-stack" style="margin-top:1rem;">
            <?= Csrf::field() ?>
            <div class="inline-pair-row">
                <input type="text" name="custom_label" maxlength="60" placeholder="e.g. Patio 1" required class="form-control">
                <button type="submit" class="btn btn-outline">Add Table</button>
            </div>
        </form>
    </section>
</div>

<?php if (empty($tables)): ?>
    <section class="card empty-state">
        <h2>No tables created yet</h2>
        <p class="muted-text">Enter the number of tables above to create printable table QR codes.</p>
    </section>
<?php else: ?>
    <div class="tables-qr-grid">
        <?php foreach ($tables as $t): ?>
            <?php $tableUrl = $baseMenuUrl . '?t=' . urlencode($t['token']); ?>
            <article class="card table-qr-card" data-table-url="<?= e($tableUrl) ?>" data-table-label="<?= e($t['label']) ?>">
                <div class="label-row">
                    <strong><?= e($t['label']) ?></strong>
                    <form method="POST" action="<?= e(url('/api/tables/' . (int) $t['id'])) ?>" class="inline-form" onsubmit="return confirm('Delete <?= e($t['label']) ?>?');">
                        <?= Csrf::field() ?>
                        <input type="hidden" name="_method" value="DELETE">
                        <button type="submit" class="btn btn-danger-outline btn-sm">Delete</button>
                    </form>
                </div>

                <div class="table-qr-box" id="table-qr-<?= (int) $t['id'] ?>"></div>

                <p class="muted-text" style="font-size:0.75rem;word-break:break-all;margin:0;">
                    <code>?t=<?= e($t['token']) ?></code>
                </p>

                <div class="row-actions" style="justify-content:center;">
                    <button type="button" class="btn btn-outline btn-sm js-dl-table-qr">PNG</button>
                    <a href="<?= e(url('/app/qr/print?template=tent&table_id=' . (int) $t['id'] . '&color=' . urlencode($defaultColor) . ($logoUrl ? '&logo=1' : ''))) ?>" target="_blank" rel="noopener" class="btn btn-outline btn-sm">
                        Table Tent
                    </a>
                </div>
            </article>
        <?php endforeach; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/qr-code-styling@1.6.0-rc.1/lib/qr-code-styling.js" defer></script>
    <script>
    document.addEventListener('DOMContentLoaded', function () {
        if (typeof QRCodeStyling === 'undefined') return;
        const accent = <?= json_encode($defaultColor) ?>;
        const logoUrl = <?= json_encode($logoUrl, JSON_UNESCAPED_SLASHES) ?>;
        const slug = <?= json_encode($restaurant['slug']) ?>;

        document.querySelectorAll('.table-qr-card').forEach(function (card) {
            const url = card.getAttribute('data-table-url');
            const label = card.getAttribute('data-table-label') || 'table';
            const mount = card.querySelector('.table-qr-box');
            const dlBtn = card.querySelector('.js-dl-table-qr');
            if (!mount || !url) return;

            const qr = new QRCodeStyling({
                width: 150,
                height: 150,
                type: 'svg',
                data: url,
                image: logoUrl || undefined,
                dotsOptions: { color: accent, type: 'rounded' },
                cornersSquareOptions: { color: accent, type: 'extra-rounded' },
                backgroundOptions: { color: '#ffffff' },
                imageOptions: { crossOrigin: 'anonymous', margin: 4, imageSize: 0.32 }
            });
            qr.append(mount);

            if (dlBtn) {
                dlBtn.addEventListener('click', function () {
                    const safeLabel = label.toLowerCase().replace(/[^a-z0-9]+/g, '-');
                    qr.download({ name: slug + '-' + safeLabel + '-qr', extension: 'png' });
                });
            }
        });
    });
    </script>
<?php endif; ?>
