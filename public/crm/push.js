/*
 * Chat Business CRM — push notifications (Firebase Cloud Messaging).
 *
 * Loaded from resources/views/crm/partials/push-notifications.blade.php, which also
 * writes window.CRM_PUSH (Firebase web config, the three URLs and the copy) and only
 * does so when Firebase is configured on the server.
 *
 * The bell in the header asks the browser for permission, gets an FCM device token for
 * this browser or installed app, and hands it to the server. The server sends the
 * notification when a new WhatsApp message arrives; the service worker (public/sw.js)
 * shows it, and tapping it opens that conversation.
 */
(function () {
    'use strict';

    var cfg = window.CRM_PUSH;
    var button = document.getElementById('crm-push-toggle');
    var menu = document.getElementById('crm-push-menu');

    if (!cfg || !button || !menu) {
        return;
    }

    var STORAGE_KEY = 'crm-push-token';
    var statusLine = menu.querySelector('[data-crm-push-status]');
    var enableItem = menu.querySelector('[data-crm-push-enable]');
    var testItem = menu.querySelector('[data-crm-push-test]');
    var disableItem = menu.querySelector('[data-crm-push-disable]');
    var dot = button.querySelector('[data-crm-push-dot]');
    var messaging = null;

    function copy(key, fallback) {
        return (cfg.copy && cfg.copy[key]) || fallback;
    }

    function csrfToken() {
        var meta = document.querySelector('meta[name="csrf-token"]');

        return meta ? meta.getAttribute('content') : '';
    }

    function request(url, method, body) {
        return fetch(url, {
            method: method,
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-CSRF-TOKEN': csrfToken()
            },
            body: JSON.stringify(body || {})
        }).then(function (response) {
            if (!response.ok) {
                throw new Error('HTTP ' + response.status);
            }

            return response;
        });
    }

    function storedToken() {
        try {
            return window.localStorage.getItem(STORAGE_KEY) || '';
        } catch (error) {
            return '';
        }
    }

    function rememberToken(token) {
        try {
            if (token) {
                window.localStorage.setItem(STORAGE_KEY, token);
            } else {
                window.localStorage.removeItem(STORAGE_KEY);
            }
        } catch (error) {
            /* private mode: the token still works for this visit */
        }
    }

    function setStatus(text) {
        if (statusLine) {
            statusLine.textContent = text;
        }
    }

    function setState(state) {
        var on = state === 'on';
        var blocked = state === 'blocked';
        var label = on ? copy('on', 'Notifications are on') : copy('enable', 'Enable notifications');

        button.setAttribute('data-state', state);
        button.setAttribute('title', label);
        button.setAttribute('aria-label', label);

        if (dot) {
            dot.hidden = !on;
        }

        if (enableItem) {
            enableItem.hidden = on;
        }

        if (testItem) {
            testItem.hidden = !on;
        }

        if (disableItem) {
            disableItem.hidden = !on;
        }

        if (on) {
            setStatus(copy('on', 'Notifications are on'));
        } else if (blocked) {
            setStatus(copy('blocked', 'Notifications are blocked. Allow them from your browser settings for this site.'));
        } else {
            setStatus(copy('off', 'Notifications are off'));
        }
    }

    function isIos() {
        var ua = window.navigator.userAgent || '';

        return /iPad|iPhone|iPod/.test(ua) || (ua.indexOf('Macintosh') > -1 && 'ontouchend' in document);
    }

    function isInstalled() {
        if (window.matchMedia && window.matchMedia('(display-mode: standalone)').matches) {
            return true;
        }

        return window.navigator.standalone === true;
    }

    function openMenu() {
        document.querySelectorAll('.pc-header .pc-h-dropdown').forEach(function (other) {
            if (other !== menu) {
                other.classList.remove('show');
            }
        });
        menu.classList.add('show');
        button.setAttribute('aria-expanded', 'true');
    }

    function closeMenu() {
        menu.classList.remove('show');
        button.setAttribute('aria-expanded', 'false');
    }

    function firebaseMessaging() {
        if (messaging) {
            return messaging;
        }

        if (!window.firebase || typeof window.firebase.messaging !== 'function') {
            throw new Error('firebase messaging sdk missing');
        }

        if (!window.firebase.apps || window.firebase.apps.length === 0) {
            window.firebase.initializeApp(cfg.web);
        }

        messaging = window.firebase.messaging();

        return messaging;
    }

    function currentToken() {
        return navigator.serviceWorker.ready.then(function (registration) {
            return firebaseMessaging().getToken({
                vapidKey: cfg.vapidKey,
                serviceWorkerRegistration: registration
            });
        });
    }

    /* Ask for the token again and re-send it, so a token the browser rotated is replaced. */
    function refresh() {
        if (!('serviceWorker' in navigator) || !window.Notification || window.Notification.permission !== 'granted') {
            return Promise.resolve();
        }

        return currentToken()
            .then(function (token) {
                if (!token) {
                    return null;
                }

                rememberToken(token);

                return request(cfg.urls.store, 'POST', { token: token }).then(function () {
                    setState('on');
                });
            })
            .catch(function () {
                /* a silent refresh must never bother the user */
            });
    }

    function enable() {
        if (!('serviceWorker' in navigator) || !('Notification' in window) || !window.PushManager) {
            setStatus(copy('unsupported', 'This browser does not support notifications.'));

            return;
        }

        if (isIos() && !isInstalled()) {
            setStatus(copy('ios', 'To get notifications on iPhone, add the app to your home screen first.'));

            return;
        }

        var permission = window.Notification.permission;
        var asked = permission === 'granted' ? Promise.resolve(permission) : window.Notification.requestPermission();

        asked
            .then(function (result) {
                if (result !== 'granted') {
                    setState(result === 'denied' ? 'blocked' : 'off');

                    return null;
                }

                return currentToken().then(function (token) {
                    if (!token) {
                        setStatus(copy('failed', 'Could not enable notifications. Try again.'));

                        return null;
                    }

                    return request(cfg.urls.store, 'POST', { token: token }).then(function () {
                        rememberToken(token);
                        setState('on');
                        closeMenu();
                    });
                });
            })
            .catch(function () {
                setStatus(copy('failed', 'Could not enable notifications. Try again.'));
            });
    }

    function disable() {
        var token = storedToken();

        var removal = token ? request(cfg.urls.destroy, 'DELETE', { token: token }).catch(function () {}) : Promise.resolve();

        removal
            .then(function () {
                if (messaging) {
                    return messaging.deleteToken().catch(function () {});
                }

                return null;
            })
            .then(function () {
                rememberToken('');
                setState('off');
                closeMenu();
            });
    }

    function sendTest() {
        setStatus(copy('sending', 'Sending...'));

        request(cfg.urls.test, 'POST', {})
            .then(function () {
                setStatus(copy('sent', 'Test notification sent.'));
            })
            .catch(function () {
                setStatus(copy('failed', 'Could not enable notifications. Try again.'));
            });
    }

    button.addEventListener('click', function (event) {
        event.preventDefault();
        event.stopPropagation();

        if (window.Notification && window.Notification.permission === 'granted' && storedToken()) {
            if (menu.classList.contains('show')) {
                closeMenu();
            } else {
                openMenu();
            }

            return;
        }

        enable();
    });

    menu.addEventListener('click', function (event) {
        event.stopPropagation();

        var target = event.target;
        if (!target || !target.closest) {
            return;
        }

        if (target.closest('[data-crm-push-enable]')) {
            enable();
        } else if (target.closest('[data-crm-push-test]')) {
            sendTest();
        } else if (target.closest('[data-crm-push-disable]')) {
            disable();
        }
    });

    document.addEventListener('click', function () {
        closeMenu();
    });

    if (!('serviceWorker' in navigator) || !('Notification' in window)) {
        setState('off');

        return;
    }

    if (window.Notification.permission === 'denied') {
        setState('blocked');
    } else if (window.Notification.permission === 'granted' && storedToken()) {
        setState('on');
        refresh();
    } else {
        setState('off');
    }
})();
