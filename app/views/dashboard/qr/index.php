<?php
$defaultColor = preg_match('/^#[0-9a-fA-F]{6}$/', (string) ($restaurant['primary_color'] ?? ''))
    ? strtoupper((string) $restaurant['primary_color'])
    : '#0F5C4D';
$logoUrl = !empty($restaurant['logo']) ? url($restaurant['logo']) : '';
?>

<div class="page-head-row">
    <p class="muted-text">Customize your restaurant QR code, download PNG/SVG, or print A4 posters and table tents.</p>
    <a href="<?= e(url('/app/tables')) ?>" class="btn btn-outline btn-sm">Manage Table QRs (<?= count($tables) ?>)</a>
</div>

<div class="dash-two-col">
    <!-- Controls -->
    <section class="card form-section">
        <h2>QR Style &amp; Target</h2>

        <div class="form-group">
            <label for="qr-target">Target Menu Link</label>
            <select id="qr-target" class="form-control">
                <option value="<?= e($menuUrl) ?>" data-table-id="" data-label="">Main Menu (All Tables)</option>
                <?php foreach ($tables as $t): ?>
                    <option value="<?= e($menuUrl . '?t=' . urlencode($t['token'])) ?>" data-table-id="<?= (int) $t['id'] ?>" data-label="<?= e($t['label']) ?>">
                        <?= e($t['label']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-grid-2">
            <div class="form-group">
                <label for="qr-color">QR Color</label>
                <div class="color-picker-row">
                    <input type="color" id="qr-color-picker" value="<?= e($defaultColor) ?>" class="color-swatch" aria-label="Pick QR color">
                    <input type="text" id="qr-color" value="<?= e($defaultColor) ?>" class="form-control">
                </div>
            </div>

            <div class="form-group">
                <label for="qr-dot-style">Pattern Style</label>
                <select id="qr-dot-style" class="form-control">
                    <option value="rounded">Rounded</option>
                    <option value="dots">Dots</option>
                    <option value="square">Classic Square</option>
                    <option value="classy-rounded">Classy</option>
                </select>
            </div>
        </div>

        <div class="form-group">
            <label for="qr-frame-text">Frame Text</label>
            <input type="text" id="qr-frame-text" value="Scan for Menu" maxlength="60" class="form-control">
        </div>

        <?php if ($logoUrl !== ''): ?>
            <label class="toggle-row">
                <input type="checkbox" id="qr-use-logo" checked>
                <span>Embed restaurant logo in QR center</span>
            </label>
        <?php else: ?>
            <p class="muted-text" style="font-size:0.85rem;">
                Upload a logo in <a href="<?= e(url('/app/settings')) ?>">Settings</a> to embed it in the center of your QR code.
            </p>
        <?php endif; ?>

        <div class="quick-actions-row">
            <button type="button" id="download-png-btn" class="btn btn-primary">Download PNG</button>
            <button type="button" id="download-svg-btn" class="btn btn-outline">Download SVG</button>
        </div>

        <div class="quick-actions-row" style="margin-top:0;">
            <a href="#" id="print-poster-link" target="_blank" rel="noopener" class="btn btn-outline btn-sm">Print A4 Poster ↗</a>
            <a href="#" id="print-tent-link" target="_blank" rel="noopener" class="btn btn-outline btn-sm">Print Table Tent ↗</a>
        </div>
    </section>

    <!-- Live Preview -->
    <section class="card qr-preview-panel">
        <h2>Live Preview</h2>
        <div class="qr-standee" id="qr-standee" style="--qr-accent: <?= e($defaultColor) ?>;">
            <div class="qr-standee-brand"><?= e($restaurant['name']) ?></div>
            <div id="qr-table-pill" class="qr-table-pill" hidden></div>
            <div id="qr-canvas-mount" class="qr-canvas-mount"></div>
            <div id="qr-frame-preview" class="qr-frame-banner">Scan for Menu</div>
        </div>
        <p class="muted-text" id="qr-url-preview" style="font-size:0.8rem;word-break:break-all;text-align:center;margin-top:0.75rem;">
            <?= e($menuUrl) ?>
        </p>
    </section>
</div>

<script src="https://cdn.jsdelivr.net/npm/qr-code-styling@1.6.0-rc.1/lib/qr-code-styling.js" defer></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const mount = document.getElementById('qr-canvas-mount');
    const targetEl = document.getElementById('qr-target');
    const colorInput = document.getElementById('qr-color');
    const colorPicker = document.getElementById('qr-color-picker');
    const dotStyleEl = document.getElementById('qr-dot-style');
    const frameInput = document.getElementById('qr-frame-text');
    const useLogoEl = document.getElementById('qr-use-logo');
    const standeeEl = document.getElementById('qr-standee');
    const framePreview = document.getElementById('qr-frame-preview');
    const tablePill = document.getElementById('qr-table-pill');
    const urlPreview = document.getElementById('qr-url-preview');
    const posterLink = document.getElementById('print-poster-link');
    const tentLink = document.getElementById('print-tent-link');

    const logoUrl = <?= json_encode($logoUrl, JSON_UNESCAPED_SLASHES) ?>;
    const slug = <?= json_encode($restaurant['slug']) ?>;

    if (!mount || typeof QRCodeStyling === 'undefined') return;

    function getState() {
        const selectedOpt = targetEl.options[targetEl.selectedIndex];
        const color = /^#[0-9a-fA-F]{6}$/.test(colorInput.value) ? colorInput.value : '#0F5C4D';
        return {
            url: targetEl.value,
            tableId: selectedOpt ? selectedOpt.getAttribute('data-table-id') || '' : '',
            tableLabel: selectedOpt ? selectedOpt.getAttribute('data-label') || '' : '',
            color: color,
            dotsType: dotStyleEl.value || 'rounded',
            frame: (frameInput.value || 'Scan for Menu').trim(),
            withLogo: Boolean(useLogoEl && useLogoEl.checked && logoUrl)
        };
    }

    const qrCode = new QRCodeStyling({
        width: 240,
        height: 240,
        type: 'svg',
        data: getState().url,
        image: getState().withLogo ? logoUrl : undefined,
        dotsOptions: { color: getState().color, type: getState().dotsType },
        cornersSquareOptions: { color: getState().color, type: 'extra-rounded' },
        backgroundOptions: { color: '#ffffff' },
        imageOptions: { crossOrigin: 'anonymous', margin: 6, imageSize: 0.35 }
    });
    qrCode.append(mount);

    function sync() {
        const st = getState();
        qrCode.update({
            data: st.url,
            image: st.withLogo ? logoUrl : undefined,
            dotsOptions: { color: st.color, type: st.dotsType },
            cornersSquareOptions: { color: st.color, type: 'extra-rounded' }
        });
        standeeEl.style.setProperty('--qr-accent', st.color);
        framePreview.textContent = st.frame || 'Scan for Menu';
        urlPreview.textContent = st.url;

        if (st.tableLabel) {
            tablePill.textContent = st.tableLabel;
            tablePill.hidden = false;
        } else {
            tablePill.hidden = true;
        }

        const qs = 'color=' + encodeURIComponent(st.color)
            + '&frame=' + encodeURIComponent(st.frame)
            + '&logo=' + (st.withLogo ? '1' : '0')
            + (st.tableId ? '&table_id=' + encodeURIComponent(st.tableId) : '');
        posterLink.href = '<?= e(url('/app/qr/print')) ?>?template=poster&' + qs;
        tentLink.href = '<?= e(url('/app/qr/print')) ?>?template=tent&' + qs;
    }

    [targetEl, dotStyleEl, frameInput, useLogoEl].forEach(function (el) {
        if (el) el.addEventListener('input', sync);
        if (el) el.addEventListener('change', sync);
    });

    if (colorPicker && colorInput) {
        colorPicker.addEventListener('input', function () {
            colorInput.value = colorPicker.value.toUpperCase();
            sync();
        });
        colorInput.addEventListener('input', function () {
            if (/^#[0-9a-fA-F]{6}$/.test(colorInput.value)) {
                colorPicker.value = colorInput.value;
                sync();
            }
        });
    }

    document.getElementById('download-png-btn')?.addEventListener('click', function () {
        const st = getState();
        const suffix = st.tableLabel ? '-' + st.tableLabel.toLowerCase().replace(/[^a-z0-9]+/g, '-') : '';
        qrCode.download({ name: slug + suffix + '-qr', extension: 'png' });
    });

    document.getElementById('download-svg-btn')?.addEventListener('click', function () {
        const st = getState();
        const suffix = st.tableLabel ? '-' + st.tableLabel.toLowerCase().replace(/[^a-z0-9]+/g, '-') : '';
        qrCode.download({ name: slug + suffix + '-qr', extension: 'svg' });
    });

    sync();
});
</script>
