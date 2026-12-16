/*
 * Chat Business CRM — service worker registration and install prompt.
 *
 * Loaded from resources/views/crm/partials/pwa.blade.php, which is included by the
 * CRM layout only. UI strings come from window.crmPwaStrings (set by that partial).
 */
(function () {
    'use strict';

    var strings = window.crmPwaStrings || {};
    var DISMISS_KEY = 'crm-pwa-install-dismissed';
    var DISMISS_DAYS = 30;
    var installEvent = null;
    var root = null;
    var sheet = null;

    function isStandalone() {
        if (window.matchMedia && window.matchMedia('(display-mode: standalone)').matches) {
            return true;
        }

        return window.navigator.standalone === true;
    }

    function isIosSafari() {
        var ua = window.navigator.userAgent || '';
        var isIos = /iPad|iPhone|iPod/.test(ua) || (ua.indexOf('Macintosh') > -1 && 'ontouchend' in document);
        var isSafari = /WebKit/.test(ua) && !/CriOS|FxiOS|EdgiOS|OPiOS/.test(ua);

        return isIos && isSafari;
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
            /* private mode: the prompt simply comes back next visit */
        }
    }

    function hidePrompt() {
        if (root) {
            root.hidden = true;
        }
    }

    function showIosSheet() {
        if (!sheet) {
            sheet = document.createElement('div');
            sheet.className = 'crm-pwa-sheet';

            var card = document.createElement('div');
            card.className = 'crm-pwa-sheet__card';
            card.setAttribute('role', 'dialog');
            card.setAttribute('aria-modal', 'true');

            var title = document.createElement('h2');
            title.className = 'crm-pwa-sheet__title';
            title.textContent = strings.iosTitle || 'Add to Home Screen';

            var body = document.createElement('p');
            body.className = 'crm-pwa-sheet__body';
            body.textContent = strings.iosBody || '';

            var ok = document.createElement('button');
            ok.type = 'button';
            ok.className = 'crm-pwa-sheet__ok';
            ok.textContent = strings.gotIt || 'OK';
            ok.addEventListener('click', function () {
                sheet.hidden = true;
            });

            card.appendChild(title);
            card.appendChild(body);
            card.appendChild(ok);
            sheet.appendChild(card);
            sheet.addEventListener('click', function (event) {
                if (event.target === sheet) {
                    sheet.hidden = true;
                }
            });

            document.body.appendChild(sheet);
        }

        sheet.hidden = false;
    }

    function onInstallClick() {
        if (installEvent) {
            installEvent.prompt();
            installEvent.userChoice.then(function () {
                installEvent = null;
                hidePrompt();
            });

            return;
        }

        if (isIosSafari()) {
            showIosSheet();
        }
    }

    function buildPrompt() {
        if (root) {
            return root;
        }

        root = document.createElement('div');
        root.className = 'crm-pwa-install';
        root.hidden = true;

        var button = document.createElement('button');
        button.type = 'button';
        button.className = 'crm-pwa-install__button';
        button.textContent = strings.install || 'Install app';
        button.addEventListener('click', onInstallClick);

        var close = document.createElement('button');
        close.type = 'button';
        close.className = 'crm-pwa-install__close';
        close.setAttribute('aria-label', strings.dismiss || 'Dismiss');
        close.textContent = '\u00d7';
        close.addEventListener('click', function () {
            rememberDismissal();
            hidePrompt();
        });

        root.appendChild(button);
        root.appendChild(close);
        document.body.appendChild(root);

        return root;
    }

    function showPrompt() {
        if (isStandalone() || recentlyDismissed()) {
            return;
        }

        buildPrompt().hidden = false;
    }

    /* Chrome / Edge / Android: the browser offers an installable app. */
    window.addEventListener('beforeinstallprompt', function (event) {
        event.preventDefault();
        installEvent = event;
        showPrompt();
    });

    window.addEventListener('appinstalled', function () {
        installEvent = null;
        rememberDismissal();
        hidePrompt();
    });

    function start() {
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', function () {
                navigator.serviceWorker.register('/sw.js', { scope: '/' }).catch(function () {
                    /* older browsers and private mode: the CRM keeps working without it */
                });
            });
        }

        if (isStandalone()) {
            return;
        }

        /* Safari on iOS never fires beforeinstallprompt, so offer the manual steps. */
        if (isIosSafari()) {
            showPrompt();
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', start);
    } else {
        start();
    }
})();
