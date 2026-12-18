/**
 * MenuQR SaaS — PWA-Lite Service Worker
 * Caches public menu shell assets and the last visited /m/{slug} menu for offline viewing.
 */
const SHELL_CACHE = 'menuqr-shell-v1';
const MENU_CACHE = 'menuqr-pages-v1';
const MEDIA_CACHE = 'menuqr-media-v1';

const SHELL_ASSETS = [
    '/assets/css/menu.css',
    '/assets/js/menu.js',
    '/assets/img/icon.svg'
];

self.addEventListener('install', function (event) {
    event.waitUntil(
        caches.open(SHELL_CACHE).then(function (cache) {
            return cache.addAll(SHELL_ASSETS).catch(function () {});
        }).then(function () {
            return self.skipWaiting();
        })
    );
});

self.addEventListener('activate', function (event) {
    const allowed = [SHELL_CACHE, MENU_CACHE, MEDIA_CACHE];
    event.waitUntil(
        caches.keys().then(function (keys) {
            return Promise.all(
                keys.filter(function (k) { return allowed.indexOf(k) === -1; })
                    .map(function (k) { return caches.delete(k); })
            );
        }).then(function () {
            return self.clients.claim();
        })
    );
});

self.addEventListener('fetch', function (event) {
    const req = event.request;
    if (req.method !== 'GET') return;

    const url = new URL(req.url);
    if (url.origin !== self.location.origin) return;

    // Never intercept authenticated dashboards or APIs
    if (
        url.pathname.startsWith('/app') ||
        url.pathname.startsWith('/admin') ||
        url.pathname.startsWith('/api') ||
        url.pathname === '/login' ||
        url.pathname === '/signup'
    ) {
        return;
    }

    // Public menu pages: network-first, falling back to last cached menu offline
    if (url.pathname.startsWith('/m/') || url.pathname === '/demo') {
        event.respondWith(
            fetch(req).then(function (res) {
                if (res && res.status === 200) {
                    const copy = res.clone();
                    caches.open(MENU_CACHE).then(function (cache) {
                        cache.put(req, copy);
                    });
                }
                return res;
            }).catch(function () {
                return caches.match(req).then(function (cached) {
                    return cached || caches.match(url.pathname);
                });
            })
        );
        return;
    }

    // Static CSS/JS/images & uploaded dish WebP photos: cache-first with background refresh
    if (url.pathname.startsWith('/assets/') || url.pathname.startsWith('/uploads/')) {
        event.respondWith(
            caches.match(req).then(function (cached) {
                const networkFetch = fetch(req).then(function (res) {
                    if (res && res.status === 200) {
                        const copy = res.clone();
                        caches.open(MEDIA_CACHE).then(function (cache) {
                            cache.put(req, copy);
                        });
                    }
                    return res;
                }).catch(function () {
                    return cached;
                });

                return cached || networkFetch;
            })
        );
    }
});
