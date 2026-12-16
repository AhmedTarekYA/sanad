/*
 * Chat Business CRM service worker.
 *
 * Registered only from the CRM layout (resources/views/crm/partials/pwa.blade.php),
 * so it never runs on the marketing website.
 *
 * Caching policy: static, non-personal files only. HTML pages, dashboard data,
 * API responses and every non-GET request always go straight to the network.
 * A navigation that fails offline gets the offline page instead of a cached copy.
 */
const CACHE_VERSION = 'crm-static-v1';
const OFFLINE_URL = '/crm/offline.html';
const PRECACHE_URLS = [
    OFFLINE_URL,
    '/crm/manifest.webmanifest',
    '/crm/icons/icon-192.png',
    '/crm/icons/icon-512.png',
];

/* Same-origin path prefixes that only ever hold static assets. */
const STATIC_PREFIXES = ['/build/', '/brand/', '/crm/icons/', '/admin/assets/', '/light-able/assets/'];

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches
            .open(CACHE_VERSION)
            .then((cache) => cache.addAll(PRECACHE_URLS))
            .then(() => self.skipWaiting())
    );
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches
            .keys()
            .then((keys) => Promise.all(keys.filter((key) => key !== CACHE_VERSION).map((key) => caches.delete(key))))
            .then(() => self.clients.claim())
    );
});

const isStaticAsset = (url) =>
    url.origin === self.location.origin && STATIC_PREFIXES.some((prefix) => url.pathname.startsWith(prefix));

self.addEventListener('fetch', (event) => {
    const request = event.request;

    if (request.method !== 'GET') {
        return;
    }

    /* Ranged media and authenticated calls are never cached. */
    if (request.headers.has('range') || request.headers.has('authorization')) {
        return;
    }

    const url = new URL(request.url);

    if (url.origin !== self.location.origin) {
        return;
    }

    /* Pages: network only, with the offline page as the fallback. */
    if (request.mode === 'navigate') {
        event.respondWith(
            fetch(request).catch(() =>
                caches.match(OFFLINE_URL).then((cached) => cached || Response.error())
            )
        );
        return;
    }

    if (!isStaticAsset(url)) {
        return;
    }

    event.respondWith(
        caches.match(request).then((cached) => {
            if (cached) {
                return cached;
            }

            return fetch(request).then((response) => {
                if (response && response.ok && response.type === 'basic') {
                    const copy = response.clone();
                    caches.open(CACHE_VERSION).then((cache) => cache.put(request, copy));
                }

                return response;
            });
        })
    );
});
