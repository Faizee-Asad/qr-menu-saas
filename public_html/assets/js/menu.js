/**
 * MenuQR SaaS — Public Menu Interactive Behavior (Vanilla ES6+)
 * Handles search/veg filtering, scroll-spy, item bottom-sheet, local cart,
 * WhatsApp ordering, Call Waiter, and anonymized tracking beacons.
 */
(function () {
    'use strict';

    const dataEl = document.getElementById('menu-data');
    if (!dataEl) return;

    const config = JSON.parse(dataEl.textContent || '{}');
    const itemsMap = config.items || {};
    const cartStorageKey = 'menuqr_cart_' + String(config.restaurantId || '0');

    function esc(str) {
        return String(str == null ? '' : str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function formatPrice(amount) {
        let num = Number(amount || 0).toFixed(2);
        if (num.endsWith('.00')) num = num.slice(0, -3);
        const sym = config.currencySymbol || '₹';
        return config.currencyPos === 'after' ? num + ' ' + sym : sym + num;
    }

    // Toast notification helper
    const toastEl = document.getElementById('menu-toast');
    let toastTimer = null;
    function showToast(message) {
        if (!toastEl) return;
        toastEl.textContent = message;
        toastEl.hidden = false;
        clearTimeout(toastTimer);
        toastTimer = setTimeout(function () {
            toastEl.hidden = true;
        }, 3500);
    }

    // Lightweight tracking beacon
    function sendTrack(eventName, itemId) {
        if (!config.trackUrl || !config.restaurantId || Number(config.restaurantId) <= 0) return;
        const payload = JSON.stringify({
            restaurant_id: config.restaurantId,
            table_id: config.tableId || null,
            table_token: config.tableToken || null,
            item_id: itemId || null,
            event: eventName
        });

        try {
            if (navigator.sendBeacon) {
                const blob = new Blob([payload], { type: 'application/json' });
                navigator.sendBeacon(config.trackUrl, blob);
                return;
            }
        } catch (e) { /* fall back to fetch */ }

        fetch(config.trackUrl, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: payload,
            keepalive: true
        }).catch(function () {});
    }

    // Fire initial page scan beacon
    sendTrack('scan', null);

    // 1. Info & Wi-Fi Drawer + Copy Password
    const infoBtn = document.getElementById('info-toggle-btn');
    const infoDrawer = document.getElementById('restaurant-info-drawer');
    if (infoBtn && infoDrawer) {
        infoBtn.addEventListener('click', function () {
            const expanded = infoBtn.getAttribute('aria-expanded') === 'true';
            infoBtn.setAttribute('aria-expanded', String(!expanded));
            infoDrawer.hidden = expanded;
        });
    }

    document.querySelectorAll('.copy-wifi-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const pass = btn.getAttribute('data-pass') || '';
            if (navigator.clipboard && pass) {
                navigator.clipboard.writeText(pass).then(function () {
                    const orig = btn.innerHTML;
                    btn.textContent = 'Copied!';
                    setTimeout(function () { btn.innerHTML = orig; }, 1500);
                });
            }
        });
    });

    // 2. Call Waiter Button
    const callWaiterBtn = document.getElementById('call-waiter-btn');
    if (callWaiterBtn && config.callWaiterUrl) {
        callWaiterBtn.addEventListener('click', async function () {
            if (callWaiterBtn.disabled) return;
            if (Number(config.restaurantId) <= 0) {
                showToast('Demo mode: Waiter notification sent for ' + (config.tableLabel || 'your table') + '!');
                return;
            }
            callWaiterBtn.disabled = true;
            const origText = callWaiterBtn.textContent;
            callWaiterBtn.textContent = 'Notifying...';

            try {
                const res = await fetch(config.callWaiterUrl, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                    body: JSON.stringify({
                        restaurant_id: config.restaurantId,
                        table_id: config.tableId || null,
                        table_token: config.tableToken || null
                    })
                });
                const data = await res.json().catch(function () { return {}; });
                showToast(data.message || data.error || 'Waiter has been notified!');
            } catch (e) {
                showToast('Could not send request. Please try again.');
            } finally {
                setTimeout(function () {
                    callWaiterBtn.disabled = false;
                    callWaiterBtn.textContent = origText;
                }, 15000);
            }
        });
    }

    // 3. Language Toggle (when Pro alternate text exists)
    const langBtn = document.getElementById('lang-toggle-btn');
    let useAltLang = false;
    if (langBtn) {
        langBtn.addEventListener('click', function () {
            useAltLang = !useAltLang;
            langBtn.setAttribute('aria-pressed', String(useAltLang));
            langBtn.textContent = useAltLang ? 'English' : 'Alt Lang';

            document.querySelectorAll('[data-primary][data-alt]').forEach(function (el) {
                const alt = el.getAttribute('data-alt') || '';
                const primary = el.getAttribute('data-primary') || '';
                el.textContent = (useAltLang && alt !== '') ? alt : primary;
            });
        });
    }

    // 4. Live Search & Veg-Only Filter
    const searchInput = document.getElementById('menu-search');
    const vegBtn = document.getElementById('veg-only-btn');
    const noResultsEl = document.getElementById('menu-no-results');
    let vegOnly = false;

    function applyFilters() {
        const query = (searchInput ? searchInput.value : '').trim().toLowerCase();
        let visibleSections = 0;

        document.querySelectorAll('[data-cat-section]').forEach(function (section) {
            let visibleCards = 0;
            section.querySelectorAll('.menu-item-card').forEach(function (card) {
                const foodType = card.getAttribute('data-food-type') || 'veg';
                const blob = card.getAttribute('data-search') || '';
                const show = (!vegOnly || foodType === 'veg') && (query === '' || blob.indexOf(query) !== -1);
                card.style.display = show ? '' : 'none';
                if (show) visibleCards++;
            });

            section.style.display = visibleCards > 0 ? '' : 'none';
            if (visibleCards > 0) visibleSections++;
        });

        if (noResultsEl) {
            noResultsEl.hidden = visibleSections > 0;
        }
    }

    searchInput?.addEventListener('input', applyFilters);
    vegBtn?.addEventListener('click', function () {
        vegOnly = !vegOnly;
        vegBtn.setAttribute('aria-pressed', String(vegOnly));
        applyFilters();
    });

    // 5. Category Tab Highlighting
    const catTabs = Array.from(document.querySelectorAll('.cat-tab'));
    catTabs.forEach(function (tab) {
        tab.addEventListener('click', function () {
            catTabs.forEach(function (t) { t.classList.remove('is-active'); });
            tab.classList.add('is-active');
        });
    });

    if ('IntersectionObserver' in window && catTabs.length > 0) {
        const observer = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting) {
                    const id = entry.target.getAttribute('id');
                    catTabs.forEach(function (t) {
                        const active = t.getAttribute('data-cat-target') === id;
                        t.classList.toggle('is-active', active);
                        if (active) {
                            t.scrollIntoView({ behavior: 'smooth', block: 'nearest', inline: 'center' });
                        }
                    });
                }
            });
        }, { rootMargin: '-130px 0px -65% 0px', threshold: 0 });

        document.querySelectorAll('[data-cat-section]').forEach(function (sec) {
            observer.observe(sec);
        });
    }

    // 6. LocalStorage Cart State
    function loadCart() {
        try {
            const raw = localStorage.getItem(cartStorageKey);
            const parsed = raw ? JSON.parse(raw) : [];
            return Array.isArray(parsed) ? parsed : [];
        } catch (e) {
            return [];
        }
    }

    function saveCart(cart) {
        try {
            localStorage.setItem(cartStorageKey, JSON.stringify(cart));
        } catch (e) {}
        renderCartBar();
    }

    let cart = loadCart();

    const cartBar = document.getElementById('cart-floating-bar');
    const cartBarSummary = document.getElementById('cart-bar-summary');

    function renderCartBar() {
        if (!config.whatsappEnabled || !cartBar || !cartBarSummary) return;
        const totalQty = cart.reduce(function (sum, line) { return sum + Number(line.qty || 0); }, 0);
        const totalAmt = cart.reduce(function (sum, line) { return sum + (Number(line.unitPrice || 0) * Number(line.qty || 0)); }, 0);

        if (totalQty <= 0) {
            cartBar.hidden = true;
            document.body.classList.remove('has-floating-cart');
            return;
        }

        cartBarSummary.textContent = totalQty + (totalQty === 1 ? ' item · ' : ' items · ') + formatPrice(totalAmt);
        cartBar.hidden = false;
        document.body.classList.add('has-floating-cart');
    }

    function addToCart(line) {
        const key = line.key;
        const existing = cart.find(function (c) { return c.key === key; });
        if (existing) {
            existing.qty += line.qty;
        } else {
            cart.push(line);
        }
        saveCart(cart);
        showToast('Added ' + line.qty + '× ' + line.name + ' to order');
    }

    renderCartBar();

    // 7. Item Detail Bottom-Sheet
    const backdrop = document.getElementById('item-sheet-backdrop');
    const sheetBody = document.getElementById('sheet-body');
    const closeBtn = document.getElementById('sheet-close-btn');

    function closeSheet() {
        if (!backdrop) return;
        backdrop.hidden = true;
        document.body.style.overflow = '';
    }

    function openItemSheet(item) {
        if (!backdrop || !sheetBody || !item) return;

        sendTrack('item_view', item.id);

        let qty = 1;
        let selectedVariant = (item.variants && item.variants.length > 0) ? item.variants[0] : null;
        const itemName = (useAltLang && item.name_alt) ? item.name_alt : item.name;
        const itemDesc = (useAltLang && item.description_alt) ? item.description_alt : (item.description || '');

        let html = '';
        if (item.image) {
            const imgSrc = (config.basePath || '') + '/' + item.image.replace(/^\/+/, '');
            html += '<img src="' + esc(imgSrc) + '" alt="' + esc(itemName) + '" class="sheet-img">';
        }

        html += '<div class="item-badges-row">'
            + '<span class="diet-dot diet-' + esc(item.food_type) + '"></span>'
            + (item.is_soldout ? '<span class="tag-pill tag-soldout">Sold Out</span>' : '')
            + (item.tags || []).map(function (t) { return '<span class="tag-pill">' + esc(t) + '</span>'; }).join('')
            + (item.spice_level && item.spice_level !== 'none' ? '<span class="spice-pill">' + esc(item.spice_level) + '</span>' : '')
            + '</div>';

        html += '<h2 id="sheet-title" class="sheet-title">' + esc(itemName) + '</h2>';
        if (itemDesc) {
            html += '<p class="sheet-desc">' + esc(itemDesc) + '</p>';
        }

        if (item.variants && item.variants.length > 0) {
            html += '<div class="sheet-group"><div class="sheet-group-head"><span>Choose Portion</span><span class="sheet-group-rule">Required</span></div>';
            item.variants.forEach(function (v, idx) {
                html += '<label class="sheet-option">'
                    + '<span class="sheet-option-left">'
                    + '<input type="radio" name="sheet_variant" value="' + esc(v.id) + '" data-price="' + esc(v.price) + '"' + (idx === 0 ? ' checked' : '') + '>'
                    + '<span>' + esc(v.label) + '</span>'
                    + '</span>'
                    + '<strong>' + esc(formatPrice(v.price)) + '</strong>'
                    + '</label>';
            });
            html += '</div>';
        }

        if (item.addon_groups && item.addon_groups.length > 0) {
            item.addon_groups.forEach(function (g) {
                const isSingle = Number(g.max_select) === 1;
                const ruleText = g.min_select > 0
                    ? 'Select ' + g.min_select + '–' + g.max_select
                    : 'Optional · Max ' + g.max_select;

                html += '<div class="sheet-group" data-addon-group="' + esc(g.id) + '" data-name="' + esc(g.name) + '" data-min="' + esc(g.min_select) + '" data-max="' + esc(g.max_select) + '">'
                    + '<div class="sheet-group-head"><span>' + esc(g.name) + '</span><span class="sheet-group-rule">' + esc(ruleText) + '</span></div>';

                (g.addons || []).forEach(function (a) {
                    html += '<label class="sheet-option">'
                        + '<span class="sheet-option-left">'
                        + '<input type="' + (isSingle ? 'radio' : 'checkbox') + '" name="addon_group_' + esc(g.id) + '" value="' + esc(a.id) + '" data-label="' + esc(a.name) + '" data-price="' + esc(a.price) + '">'
                        + '<span>' + esc(a.name) + '</span>'
                        + '</span>'
                        + '<span>+' + esc(formatPrice(a.price)) + '</span>'
                        + '</label>';
                });
                html += '</div>';
            });
        }

        const btnPrefix = config.whatsappEnabled ? 'Add to Cart · ' : 'Done · ';
        html += '<div class="sheet-footer">'
            + '<div class="qty-stepper">'
            + '<button type="button" class="qty-btn" id="sheet-qty-minus" aria-label="Decrease quantity">−</button>'
            + '<span class="qty-val" id="sheet-qty-val">1</span>'
            + '<button type="button" class="qty-btn" id="sheet-qty-plus" aria-label="Increase quantity">+</button>'
            + '</div>'
            + '<button type="button" class="menu-btn-primary" id="sheet-action-btn"' + (item.is_soldout ? ' disabled' : '') + '>'
            + (item.is_soldout ? 'Currently Sold Out' : esc(btnPrefix + formatPrice(selectedVariant ? selectedVariant.price : item.price)))
            + '</button>'
            + '</div>';

        sheetBody.innerHTML = html;
        backdrop.hidden = false;
        document.body.style.overflow = 'hidden';

        const qtyValEl = document.getElementById('sheet-qty-val');
        const actionBtn = document.getElementById('sheet-action-btn');

        function getSelectedAddons() {
            const addons = [];
            sheetBody.querySelectorAll('input[name^="addon_group_"]:checked').forEach(function (inp) {
                addons.push({
                    id: Number(inp.value),
                    name: inp.getAttribute('data-label') || '',
                    price: Number(inp.getAttribute('data-price') || 0)
                });
            });
            return addons;
        }

        function computeUnitPrice() {
            let unitPrice = selectedVariant ? Number(selectedVariant.price) : Number(item.price);
            getSelectedAddons().forEach(function (a) {
                unitPrice += a.price;
            });
            return unitPrice;
        }

        function recalc() {
            const total = computeUnitPrice() * qty;
            if (actionBtn && !item.is_soldout) {
                actionBtn.textContent = btnPrefix + formatPrice(total);
            }
        }

        sheetBody.querySelectorAll('input[name="sheet_variant"]').forEach(function (radio) {
            radio.addEventListener('change', function () {
                const vid = Number(radio.value);
                selectedVariant = (item.variants || []).find(function (v) { return Number(v.id) === vid; }) || selectedVariant;
                recalc();
            });
        });

        sheetBody.querySelectorAll('[data-addon-group]').forEach(function (groupEl) {
            const max = Number(groupEl.getAttribute('data-max') || 1);
            groupEl.addEventListener('change', function (e) {
                if (max > 1) {
                    const checked = groupEl.querySelectorAll('input:checked');
                    if (checked.length > max) {
                        e.target.checked = false;
                    }
                }
                recalc();
            });
        });

        document.getElementById('sheet-qty-minus')?.addEventListener('click', function () {
            if (qty > 1) {
                qty--;
                qtyValEl.textContent = String(qty);
                recalc();
            }
        });

        document.getElementById('sheet-qty-plus')?.addEventListener('click', function () {
            qty++;
            qtyValEl.textContent = String(qty);
            recalc();
        });

        actionBtn?.addEventListener('click', function () {
            if (!config.whatsappEnabled || item.is_soldout) {
                closeSheet();
                return;
            }

            // Validate min_select for required add-on groups
            let invalidGroup = null;
            sheetBody.querySelectorAll('[data-addon-group]').forEach(function (groupEl) {
                const min = Number(groupEl.getAttribute('data-min') || 0);
                const checkedCount = groupEl.querySelectorAll('input:checked').length;
                if (checkedCount < min && !invalidGroup) {
                    invalidGroup = groupEl.getAttribute('data-name') || 'Add-ons';
                }
            });
            if (invalidGroup) {
                showToast('Please select required options for ' + invalidGroup);
                return;
            }

            const addons = getSelectedAddons();
            const addonIds = addons.map(function (a) { return a.id; }).sort().join(',');
            const variantId = selectedVariant ? selectedVariant.id : 0;
            const lineKey = [item.id, variantId, addonIds].join(':');

            addToCart({
                key: lineKey,
                itemId: item.id,
                name: item.name,
                variantLabel: selectedVariant ? selectedVariant.label : '',
                addons: addons,
                unitPrice: computeUnitPrice(),
                qty: qty
            });

            closeSheet();
        });
    }

    document.querySelectorAll('.menu-item-card').forEach(function (card) {
        function handleOpen() {
            const id = card.getAttribute('data-item-id');
            if (id && itemsMap[id]) {
                openItemSheet(itemsMap[id]);
            }
        }
        card.addEventListener('click', handleOpen);
        card.addEventListener('keydown', function (e) {
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                handleOpen();
            }
        });
    });

    closeBtn?.addEventListener('click', closeSheet);
    backdrop?.addEventListener('click', function (e) {
        if (e.target === backdrop) closeSheet();
    });

    // 8. Cart & WhatsApp Order Bottom-Sheet
    const cartBackdrop = document.getElementById('cart-sheet-backdrop');
    const cartBody = document.getElementById('cart-sheet-body');
    const cartCloseBtn = document.getElementById('cart-close-btn');
    const openCartBtn = document.getElementById('open-cart-btn');

    function closeCartSheet() {
        if (!cartBackdrop) return;
        cartBackdrop.hidden = true;
        document.body.style.overflow = '';
    }

    function renderCartSheet() {
        if (!cartBackdrop || !cartBody) return;

        if (cart.length === 0) {
            cartBody.innerHTML = '<h2 id="cart-sheet-title" class="sheet-title">Your Order</h2>'
                + '<p class="sheet-desc">Your cart is empty. Tap any dish to add it.</p>';
            return;
        }

        const totalAmt = cart.reduce(function (sum, l) { return sum + (Number(l.unitPrice) * Number(l.qty)); }, 0);
        const savedName = localStorage.getItem('menuqr_customer_name') || '';

        let html = '<div class="cart-sheet-head"><h2 id="cart-sheet-title" class="sheet-title" style="margin:0;">Your Order</h2>'
            + '<button type="button" id="clear-cart-btn" class="text-btn">Clear all</button></div>';

        html += '<div class="cart-lines">';
        cart.forEach(function (line, idx) {
            const addonText = (line.addons || []).map(function (a) { return a.name; }).join(', ');
            html += '<div class="cart-line">'
                + '<div class="cart-line-info">'
                + '<strong>' + esc(line.name) + (line.variantLabel ? ' (' + esc(line.variantLabel) + ')' : '') + '</strong>'
                + (addonText ? '<div class="cart-line-addons">+ ' + esc(addonText) + '</div>' : '')
                + '<div class="cart-line-price">' + esc(formatPrice(line.unitPrice * line.qty)) + '</div>'
                + '</div>'
                + '<div class="qty-stepper">'
                + '<button type="button" class="qty-btn js-cart-dec" data-idx="' + idx + '" aria-label="Decrease">−</button>'
                + '<span class="qty-val">' + esc(line.qty) + '</span>'
                + '<button type="button" class="qty-btn js-cart-inc" data-idx="' + idx + '" aria-label="Increase">+</button>'
                + '</div>'
                + '</div>';
        });
        html += '</div>';

        html += '<div class="cart-total-row"><span>Total</span><strong>' + esc(formatPrice(totalAmt)) + '</strong></div>';
        if (config.taxLabel || config.serviceChargeNote) {
            html += '<p class="cart-notes-hint">' + esc([config.taxLabel, config.serviceChargeNote].filter(Boolean).join(' · ')) + '</p>';
        }

        html += '<div class="cart-form">'
            + '<input type="text" id="cust-name" value="' + esc(savedName) + '" placeholder="Your Name (optional)" class="cart-input">'
            + '<input type="text" id="cust-table" value="' + esc(config.tableLabel || '') + '" placeholder="Table No. / Takeaway" class="cart-input">'
            + '<input type="text" id="cust-note" placeholder="Cooking instructions (optional)" class="cart-input">'
            + '<button type="button" id="send-whatsapp-btn" class="menu-btn-primary btn-whatsapp">Send Order on WhatsApp</button>'
            + '</div>';

        cartBody.innerHTML = html;

        document.getElementById('clear-cart-btn')?.addEventListener('click', function () {
            cart = [];
            saveCart(cart);
            closeCartSheet();
        });

        cartBody.querySelectorAll('.js-cart-dec').forEach(function (btn) {
            btn.addEventListener('click', function () {
                const idx = Number(btn.getAttribute('data-idx'));
                if (!cart[idx]) return;
                if (cart[idx].qty > 1) {
                    cart[idx].qty--;
                } else {
                    cart.splice(idx, 1);
                }
                saveCart(cart);
                if (cart.length === 0) {
                    closeCartSheet();
                } else {
                    renderCartSheet();
                }
            });
        });

        cartBody.querySelectorAll('.js-cart-inc').forEach(function (btn) {
            btn.addEventListener('click', function () {
                const idx = Number(btn.getAttribute('data-idx'));
                if (!cart[idx]) return;
                cart[idx].qty++;
                saveCart(cart);
                renderCartSheet();
            });
        });

        document.getElementById('send-whatsapp-btn')?.addEventListener('click', function () {
            const nameVal = (document.getElementById('cust-name')?.value || '').trim();
            const tableVal = (document.getElementById('cust-table')?.value || '').trim();
            const noteVal = (document.getElementById('cust-note')?.value || '').trim();

            if (nameVal) {
                try { localStorage.setItem('menuqr_customer_name', nameVal); } catch (e) {}
            }

            const lines = [];
            lines.push('*New Order - ' + (config.restaurantName || 'Menu') + '*');
            if (tableVal) lines.push('Table: ' + tableVal);
            if (nameVal) lines.push('Customer: ' + nameVal);
            lines.push('');

            cart.forEach(function (l, i) {
                const variantPart = l.variantLabel ? ' (' + l.variantLabel + ')' : '';
                const addonPart = (l.addons && l.addons.length > 0)
                    ? ' [' + l.addons.map(function (a) { return a.name; }).join(', ') + ']'
                    : '';
                lines.push((i + 1) + '. ' + l.qty + 'x ' + l.name + variantPart + addonPart + ' - ' + formatPrice(l.unitPrice * l.qty));
            });

            lines.push('');
            lines.push('*Total: ' + formatPrice(totalAmt) + '*');
            if (noteVal) lines.push('Notes: ' + noteVal);

            sendTrack('whatsapp_order', null);

            const waUrl = 'https://wa.me/' + encodeURIComponent(config.whatsappNumber) + '?text=' + encodeURIComponent(lines.join('\n'));
            window.open(waUrl, '_blank', 'noopener');
        });
    }

    openCartBtn?.addEventListener('click', function () {
        if (!cartBackdrop) return;
        renderCartSheet();
        cartBackdrop.hidden = false;
        document.body.style.overflow = 'hidden';
    });

    cartCloseBtn?.addEventListener('click', closeCartSheet);
    cartBackdrop?.addEventListener('click', function (e) {
        if (e.target === cartBackdrop) closeCartSheet();
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            if (backdrop && !backdrop.hidden) closeSheet();
            if (cartBackdrop && !cartBackdrop.hidden) closeCartSheet();
        }
    });
})();
