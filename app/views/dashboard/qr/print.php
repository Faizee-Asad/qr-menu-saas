<?php
$logoUrl = $useLogo && !empty($restaurant['logo']) ? url($restaurant['logo']) : '';
$baseMenuUrl = base_url() . '/m/' . $restaurant['slug'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Print QR — <?= e($restaurant['name']) ?></title>
    <style>
        :root {
            --print-accent: <?= e($color) ?>;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: #f3f4f6;
            color: #111827;
        }
        .print-toolbar {
            position: sticky;
            top: 0;
            z-index: 10;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
            padding: 0.875rem 1.25rem;
            background: #ffffff;
            border-bottom: 1px solid #e5e7eb;
        }
        .toolbar-btn {
            display: inline-flex;
            align-items: center;
            padding: 0.55rem 1rem;
            border-radius: 8px;
            border: 1px solid #d1d5db;
            background: #ffffff;
            color: #111827;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            font-size: 0.9rem;
        }
        .toolbar-btn.primary {
            background: var(--print-accent);
            border-color: var(--print-accent);
            color: #ffffff;
        }
        .print-stage {
            max-width: 900px;
            margin: 1.5rem auto;
            padding: 0 1rem 3rem;
        }

        /* A4 Poster */
        .poster-sheet {
            background: #ffffff;
            border: 2px solid var(--print-accent);
            border-radius: 20px;
            padding: 3rem 2rem;
            text-align: center;
            max-width: 640px;
            margin: 0 auto;
        }
        .poster-logo {
            width: 84px;
            height: 84px;
            object-fit: cover;
            border-radius: 16px;
            margin-bottom: 0.75rem;
            border: 1px solid #e5e7eb;
        }
        .poster-title {
            margin: 0 0 0.35rem;
            font-size: 2rem;
        }
        .poster-tagline {
            margin: 0 0 1.5rem;
            color: #4b5563;
            font-size: 1.05rem;
        }
        .poster-table-pill {
            display: inline-block;
            padding: 0.35rem 1rem;
            border-radius: 999px;
            background: var(--print-accent);
            color: #ffffff;
            font-weight: 700;
            margin-bottom: 1.25rem;
        }
        .poster-qr-frame {
            display: inline-flex;
            flex-direction: column;
            align-items: center;
            padding: 1.5rem;
            border: 3px solid var(--print-accent);
            border-radius: 18px;
            background: #ffffff;
        }
        .poster-frame-text {
            margin-top: 1rem;
            padding: 0.5rem 1.5rem;
            border-radius: 999px;
            background: var(--print-accent);
            color: #ffffff;
            font-weight: 700;
            font-size: 1.15rem;
        }
        .poster-url {
            margin-top: 1.5rem;
            font-size: 0.85rem;
            color: #6b7280;
            word-break: break-all;
        }

        /* Table Tent */
        .tent-sheet {
            max-width: 420px;
            margin: 0 auto;
            background: #ffffff;
            border: 1px solid #d1d5db;
        }
        .tent-half {
            padding: 2rem 1.5rem;
            text-align: center;
        }
        .tent-half.upside-down {
            transform: rotate(180deg);
            border-bottom: 2px dashed #9ca3af;
            background: #f9fafb;
        }

        /* A4 Bulk Grid */
        .bulk-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 1rem;
        }
        .grid-card {
            background: #ffffff;
            border: 1.5px solid var(--print-accent);
            border-radius: 12px;
            padding: 1rem 0.75rem;
            text-align: center;
            break-inside: avoid;
            page-break-inside: avoid;
        }
        .grid-rest-name {
            font-size: 0.8rem;
            color: #4b5563;
            font-weight: 600;
        }
        .grid-table-label {
            font-size: 1.05rem;
            font-weight: 700;
            margin: 0.15rem 0 0.5rem;
        }
        .grid-frame-text {
            margin-top: 0.45rem;
            display: inline-block;
            padding: 0.25rem 0.75rem;
            border-radius: 999px;
            background: var(--print-accent);
            color: #ffffff;
            font-size: 0.78rem;
            font-weight: 700;
        }

        @media print {
            body { background: #ffffff; }
            .print-toolbar { display: none; }
            .print-stage { margin: 0; padding: 0; max-width: none; }
            @page { size: A4; margin: 12mm; }
        }
    </style>
</head>
<body>
    <div class="print-toolbar">
        <a href="<?= e(url($template === 'grid' ? '/app/tables' : '/app/qr')) ?>" class="toolbar-btn">← Back</a>
        <button type="button" onclick="window.print()" class="toolbar-btn primary">Print / Save PDF</button>
    </div>

    <main class="print-stage">
        <?php if ($template === 'grid'): ?>
            <?php if (empty($tables)): ?>
                <div class="poster-sheet"><p>No tables found to print.</p></div>
            <?php else: ?>
                <div class="bulk-grid">
                    <?php foreach ($tables as $t): ?>
                        <div class="grid-card" data-qr-url="<?= e($baseMenuUrl . '?t=' . urlencode($t['token'])) ?>" data-qr-size="145">
                            <div class="grid-rest-name"><?= e($restaurant['name']) ?></div>
                            <div class="grid-table-label"><?= e($t['label']) ?></div>
                            <div class="qr-target-box"></div>
                            <div class="grid-frame-text"><?= e($frameText) ?></div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

        <?php elseif ($template === 'tent'): ?>
            <div class="tent-sheet">
                <div class="tent-half upside-down">
                    <h2 style="margin:0 0 0.25rem;"><?= e($restaurant['name']) ?></h2>
                    <?php if ($table): ?>
                        <span class="poster-table-pill"><?= e($table['label']) ?></span>
                    <?php endif; ?>
                    <p style="color:#4b5563;margin:0.5rem 0 0;">Fold along the dashed line to stand on table.</p>
                </div>
                <div class="tent-half" data-qr-url="<?= e($targetUrl) ?>" data-qr-size="210">
                    <?php if ($logoUrl): ?>
                        <img src="<?= e($logoUrl) ?>" alt="" class="poster-logo" style="width:56px;height:56px;">
                    <?php endif; ?>
                    <h2 style="margin:0 0 0.5rem;"><?= e($restaurant['name']) ?></h2>
                    <?php if ($table): ?>
                        <div class="poster-table-pill"><?= e($table['label']) ?></div>
                    <?php endif; ?>
                    <div class="qr-target-box"></div>
                    <div class="poster-frame-text" style="display:inline-block;font-size:0.95rem;"><?= e($frameText) ?></div>
                </div>
            </div>

        <?php else: ?>
            <div class="poster-sheet" data-qr-url="<?= e($targetUrl) ?>" data-qr-size="280">
                <?php if ($logoUrl): ?>
                    <img src="<?= e($logoUrl) ?>" alt="" class="poster-logo">
                <?php endif; ?>
                <h1 class="poster-title"><?= e($restaurant['name']) ?></h1>
                <?php if (!empty($restaurant['tagline'])): ?>
                    <p class="poster-tagline"><?= e($restaurant['tagline']) ?></p>
                <?php endif; ?>
                <?php if ($table): ?>
                    <div class="poster-table-pill"><?= e($table['label']) ?></div>
                <?php endif; ?>
                <div>
                    <div class="poster-qr-frame">
                        <div class="qr-target-box"></div>
                        <div class="poster-frame-text"><?= e($frameText) ?></div>
                    </div>
                </div>
                <p class="poster-url"><?= e($targetUrl) ?></p>
            </div>
        <?php endif; ?>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/qr-code-styling@1.6.0-rc.1/lib/qr-code-styling.js"></script>
    <script>
    (function () {
        if (typeof QRCodeStyling === 'undefined') return;
        const accent = <?= json_encode($color) ?>;
        const logoUrl = <?= json_encode($logoUrl, JSON_UNESCAPED_SLASHES) ?>;

        document.querySelectorAll('[data-qr-url]').forEach(function (container) {
            const url = container.getAttribute('data-qr-url');
            const size = Number(container.getAttribute('data-qr-size') || 200);
            const mount = container.querySelector('.qr-target-box');
            if (!mount || !url) return;

            const qr = new QRCodeStyling({
                width: size,
                height: size,
                type: 'svg',
                data: url,
                image: logoUrl || undefined,
                dotsOptions: { color: accent, type: 'rounded' },
                cornersSquareOptions: { color: accent, type: 'extra-rounded' },
                backgroundOptions: { color: '#ffffff' },
                imageOptions: { crossOrigin: 'anonymous', margin: 4, imageSize: 0.34 }
            });
            qr.append(mount);
        });
    })();
    </script>
</body>
</html>
