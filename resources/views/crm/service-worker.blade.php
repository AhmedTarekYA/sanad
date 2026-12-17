/*
 * Chat Business CRM service worker.
 *
 * Served by the app (route crm.service_worker) instead of a file in public/, because the
 * public files are cached by the host CDN for a week and an old worker on one domain
 * silently drops every push notification. Registered from resources/views/crm/partials/pwa.blade.php
 * through public/crm/pwa.js, so it never runs on the marketing website.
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
 * The CRM page asks this worker for a device token (public/crm/push.js). When
 * Firebase is configured the server serves /firebase-sw-config.js with the public
 * web app config, the messaging SDK takes over showing notifications that arrive
 * while the app is closed or in the background, and tapping one opens the
 * conversation the server put in its web push link.
 *
 * If the SDK cannot load, a plain push listener below still shows the notification
 * and opens the conversation, so a CDN problem can never make pushes disappear.
 * ------------------------------------------------------------------------- */
self.CRM_PUSH_FALLBACK = false;

try {
    importScripts('/firebase-sw-config.js');

    if (self.FIREBASE_WEB_CONFIG && self.FIREBASE_WEB_CONFIG.apiKey) {
        importScripts(
            'https://www.gstatic.com/firebasejs/10.12.2/firebase-app-compat.js',
            'https://www.gstatic.com/firebasejs/10.12.2/firebase-messaging-compat.js'
        );

        firebase.initializeApp(self.FIREBASE_WEB_CONFIG);
        firebase.messaging();
    } else {
        self.CRM_PUSH_FALLBACK = true;
    }
} catch (error) {
    self.CRM_PUSH_FALLBACK = true;
}

if (self.CRM_PUSH_FALLBACK) {
    const pushPayload = (event) => {
        try {
            return event.data ? event.data.json() : {};
        } catch (error) {
            return {};
        }
    };

    self.addEventListener('push', (event) => {
        const payload = pushPayload(event);
        const notification = payload.notification || {};
        const data = payload.data || {};
        const url = data.url || '/dashboard';

        event.waitUntil(
            self.registration.showNotification(notification.title || 'Chat Business', {
                body: notification.body || '',
                icon: data.icon || '/crm/icons/icon-192.png',
                badge: data.badge || data.icon || '/crm/icons/icon-192.png',
                tag: data.tag || (data.conversation_id ? 'wa-conversation-' + data.conversation_id : 'crm-push'),
                renotify: true,
                data: { url: url },
            })
        );
    });

    self.addEventListener('notificationclick', (event) => {
        event.notification.close();

        const target = (event.notification.data && event.notification.data.url) || '/dashboard';
        const base = target.split('?')[0];

        event.waitUntil(
            self.clients.matchAll({ type: 'window', includeUncontrolled: true }).then((list) => {
                for (const client of list) {
                    if (client.url.indexOf(base) === 0) {
                        return client.focus();
                    }
                }

                return self.clients.openWindow(target);
            })
        );
    });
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
