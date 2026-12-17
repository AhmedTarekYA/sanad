/*
 * Chat Business CRM — service worker registration and the dashboard install card.
 *
 * Loaded from resources/views/crm/partials/pwa.blade.php (CRM pages only). The card markup
 * lives in resources/views/crm/partials/pwa-install-card.blade.php and carries all copy, so
 * this file only decides which of its blocks to show.
 */
(function () {
    'use strict';

    var DISMISS_KEY = 'crm-pwa-install-dismissed';
    var DISMISS_DAYS = 30;
    var card = document.querySelector('[data-crm-pwa-card]');
    var installEvent = null;

    function isStandalone() {
        if (window.matchMedia && window.matchMedia('(display-mode: standalone)').matches) {
            return true;
        }

        return window.navigator.standalone === true;
    }

    function isIos() {
        var ua = window.navigator.userAgent || '';

        return /iPad|iPhone|iPod/.test(ua) || (ua.indexOf('Macintosh') > -1 && 'ontouchend' in document);
    }

    function isIosSafari() {
        var ua = window.navigator.userAgent || '';

        return /WebKit/.test(ua) && !/CriOS|FxiOS|EdgiOS|OPiOS/.test(ua);
    }

    function isAndroid() {
        return /Android/i.test(window.navigator.userAgent || '');
    }

    function recentlyDismissed() {
        try {
            var at = parseInt(window.localStorage.getItem(DISMISS_KEY) || '0', 10);

            return at > 0 && Date.now() - at < DISMISS_DAYS * 24 * 60 * 60 * 1000;
        } catch (error) {
            return false;
        }
    }

    function rememberDismissal() {
        try {
            window.localStorage.setItem(DISMISS_KEY, String(Date.now()));
        } catch (error) {
            /* private mode: the card simply comes back next visit */
        }
    }

    /* android / desktop only when the browser has actually offered an install prompt. */
    function currentState() {
        if (installEvent) {
            return isAndroid() ? 'android' : 'desktop';
        }

        if (isIos()) {
            return 'ios';
        }

        return 'generic';
    }

    function render() {
        if (!card) {
            return;
        }

        if (isStandalone() || recentlyDismissed()) {
            card.hidden = true;

            return;
        }

        card.setAttribute('data-state', currentState());

        var safariNote = card.querySelector('[data-crm-pwa-safari-note]');
        if (safariNote) {
            safariNote.hidden = !(isIos() && !isIosSafari());
        }

        card.hidden = false;
    }

    function hideCard() {
        if (card) {
            card.hidden = true;
        }
    }

    document.addEventListener('click', function (event) {
        var target = event.target;
        if (!target || !target.closest) {
            return;
        }

        if (target.closest('[data-crm-pwa-install]')) {
            if (!installEvent) {
                return;
            }

            installEvent.prompt();
            installEvent.userChoice.then(function () {
                installEvent = null;
                hideCard();
            });

            return;
        }

        if (target.closest('[data-crm-pwa-dismiss]')) {
            rememberDismissal();
            hideCard();
        }
    });

    window.addEventListener('beforeinstallprompt', function (event) {
        event.preventDefault();
        installEvent = event;
        render();
    });

    window.addEventListener('appinstalled', function () {
        installEvent = null;
        rememberDismissal();
        hideCard();
    });

    var PUSH_TOKEN_KEY = 'crm-push-token';

    /* Earlier versions registered /sw.js, and the host CDN kept browsers on that old worker
       for a week. Any registration still pointing at /sw.js is removed before the new one is
       registered; its push subscription goes with it, so the stored token is cleared and the
       dashboard asks for notifications again. */
    function dropStaleWorker() {
        if (typeof navigator.serviceWorker.getRegistrations !== 'function') {
            return Promise.resolve();
        }

        return navigator.serviceWorker.getRegistrations().then(function (registrations) {
            var stale = registrations.filter(function (registration) {
                var worker = registration.active || registration.waiting || registration.installing;

                if (!worker || !worker.scriptURL) {
                    return false;
                }

                try {
                    return new URL(worker.scriptURL).pathname === '/sw.js';
                } catch (error) {
                    return worker.scriptURL.indexOf('/sw.js') !== -1;
                }
            });

            if (!stale.length) {
                return null;
            }

            return Promise.all(stale.map(function (registration) {
                return registration.unregister();
            })).then(function () {
                try {
                    window.localStorage.removeItem(PUSH_TOKEN_KEY);
                } catch (error) {
                    /* private mode: the token is dead anyway, the gate will ask again */
                }
            });
        }).catch(function () {
            /* nothing to clean up */
        });
    }

    function start() {
        if ('serviceWorker' in navigator) {
            var reloadingForNewWorker = false;
            var hadController = !!navigator.serviceWorker.controller;

            window.addEventListener('load', function () {
                /* Served by the app (route crm.service_worker), not from public/: the host
                   caches public files for a week, and an old worker silently drops pushes. */
                dropStaleWorker().then(function () {
                    return navigator.serviceWorker.register('/service-worker.js', { scope: '/', updateViaCache: 'none' });
                }).then(function (registration) {
                    /* An installed app can sit suspended for days, so look for a new
                       deploy on every launch and whenever it comes back to the front. */
                    registration.update();
                    document.addEventListener('visibilitychange', function () {
                        if (document.visibilityState === 'visible') {
                            registration.update();
                        }
                    });
                }).catch(function () {
                    /* older browsers and private mode: the CRM keeps working without it */
                });
            });

            /* A new worker took over: reload once so the page, its inline styles and
               its scripts all come from the new deploy instead of the old document. */
            navigator.serviceWorker.addEventListener('controllerchange', function () {
                if (!hadController || reloadingForNewWorker) {
                    return;
                }
                reloadingForNewWorker = true;
                window.location.reload();
            });
        }

        render();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', start);
    } else {
        start();
    }
})();
