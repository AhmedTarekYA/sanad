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
const CACHE_VERSION = 'crm-static-v2';
const OFFLINE_URL = '/crm/offline.html';
const PRECACHE_URLS = [
    OFFLINE_URL,
    '/crm/manifest.webmanifest',
    '/crm/icons/icon-192.png',
    '/crm/icons/icon-512.png',
];

/* Same-origin path prefixes that only ever hold static assets. */
const STATIC_PREFIXES = ['/build/', '/brand/', '/crm/icons/', '/admin/assets/', '/light-able/assets/'];

/* ---------------------------------------------------------------------------
 * Push notifications (Firebase Cloud Messaging).
 *
 * The CRM page registers this same worker for the installed app and asks it for a
 * device token (public/crm/push.js). When Firebase is configured, the server serves
 * /firebase-sw-config.js with the public web app config, the messaging SDK takes over
 * showing notifications that arrive while the app is closed or in the background, and
 * tapping one opens the conversation the server put in its web push link.
 *
 * Without Firebase this whole block does nothing and the app keeps working as before.
 * ------------------------------------------------------------------------- */
try {
    importScripts('/firebase-sw-config.js');

    if (self.FIREBASE_WEB_CONFIG && self.FIREBASE_WEB_CONFIG.apiKey) {
        importScripts(
            'https://www.gstatic.com/firebasejs/10.12.2/firebase-app-compat.js',
            'https://www.gstatic.com/firebasejs/10.12.2/firebase-messaging-compat.js'
        );

        firebase.initializeApp(self.FIREBASE_WEB_CONFIG);
        firebase.messaging();
    }
} catch (error) {
    /* no push on this deploy, or the CDN is unreachable: the app keeps working */
}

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

    /* Pages: always revalidated with the server, with the offline page as the fallback. */
    if (request.mode === 'navigate') {
        event.respondWith(
            fetch(request, { cache: 'no-cache' }).catch(() =>
                caches.match(OFFLINE_URL).then((cached) => cached || Response.error())
            )
        );
        return;
    }

    if (!isStaticAsset(url)) {
        return;
    }

    /* Static assets: serve the cached copy and refresh it in the background, so a
       new deploy lands on the next load instead of being cached forever. */
    event.respondWith(
        caches.open(CACHE_VERSION).then((cache) =>
            cache.match(request).then((cached) => {
                const network = fetch(request)
                    .then((response) => {
                        if (response && response.ok && response.type === 'basic') {
                            cache.put(request, response.clone());
                        }

                        return response;
                    })
                    .catch(() => cached || Response.error());

                return cached || network;
            })
        )
    );
});
