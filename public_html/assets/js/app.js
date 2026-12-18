/**
 * MenuQR SaaS — Core Frontend Utilities (Vanilla ES6+)
 */
(function () {
    'use strict';

    // Dismiss flash alerts on click or automatically after 5 seconds
    document.querySelectorAll('.alert').forEach(function (alertEl) {
        const closeBtn = alertEl.querySelector('.alert-close');
        if (closeBtn) {
            closeBtn.addEventListener('click', function () {
                alertEl.remove();
            });
        }

        if (alertEl.hasAttribute('data-auto-dismiss')) {
            setTimeout(function () {
                if (alertEl.isConnected) {
                    alertEl.remove();
                }
            }, 5000);
        }
    });

    // Global CSRF-aware fetch helper for future dashboard/API calls
    window.MenuQR = {
        getCsrfToken: function () {
            const meta = document.querySelector('meta[name="csrf-token"]');
            return meta ? meta.getAttribute('content') || '' : '';
        },
        fetchJson: async function (url, options) {
            const opts = Object.assign({ method: 'GET', headers: {} }, options || {});
            opts.headers = Object.assign(
                {
                    'Accept': 'application/json',
                    'X-CSRF-Token': this.getCsrfToken()
                },
                opts.headers
            );

            if (opts.body && typeof opts.body === 'object' && !(opts.body instanceof FormData)) {
                opts.headers['Content-Type'] = 'application/json';
                opts.body = JSON.stringify(opts.body);
            }

            const response = await fetch(url, opts);
            const data = await response.json().catch(function () {
                return { ok: false, error: 'Invalid server response' };
            });

            if (!response.ok) {
                throw Object.assign(new Error(data.error || 'Request failed'), { status: response.status, data: data });
            }
            return data;
        }
    };
})();
