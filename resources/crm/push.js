/*
 * Chat Business CRM — push notifications (Firebase Cloud Messaging).
 *
 * Loaded from resources/views/crm/partials/push-notifications.blade.php, which also
 * writes window.CRM_PUSH (Firebase web config, the three URLs and the copy) and only
 * does so when Firebase is configured on the server.
 *
 * The bell in the header asks the browser for permission, gets an FCM device token for
 * this browser or installed app, and hands it to the server. The server sends the
 * notification when a new WhatsApp message arrives; the service worker
 * (resources/views/crm/service-worker.blade.php, served at /service-worker.js) shows it,
 * and tapping it opens that conversation.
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
    var gate = document.querySelector('[data-crm-push-prompt]');
    var check = document.querySelector('[data-crm-push-check]');
    var messaging = null;

    /* Temporary debug trail. Silent unless the page is opened with ?pushdebug=1 or the
       client sets localStorage crm_push_debug = '1' (window.crmPushDebug(true) does that).
       Never logs a full device token. */
    var DEBUG = (function () {
        try {
            if (window.localStorage && window.localStorage.getItem('crm_push_debug') === '1') {
                return true;
            }
        } catch (error) {
            /* private mode */
        }

        return String(window.location.search || '').indexOf('pushdebug=1') !== -1;
    })();

    function debug() {
        if (!DEBUG) {
            return;
        }

        try {
            var args = Array.prototype.slice.call(arguments);
            args.unshift('[crm-push]');
            console.log.apply(console, args);
        } catch (error) {
            /* console unavailable */
        }
    }

    function debugFailure() {
        if (!DEBUG) {
            return;
        }

        try {
            var args = Array.prototype.slice.call(arguments);
            args.unshift('[crm-push]');
            console.error.apply(console, args);
        } catch (error) {
            /* console unavailable */
        }
    }

    window.crmPushDebug = function (on) {
        try {
            window.localStorage.setItem('crm_push_debug', on === false ? '0' : '1');
            console.log('[crm-push] debug ' + (on === false ? 'off' : 'on') + ', reload the page to apply');
        } catch (error) {
            /* private mode */
        }
    };

    function shortToken(token) {
        return token ? String(token).slice(0, 12) + '... (length ' + String(token).length + ')' : 'none';
    }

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
            body: method === 'GET' ? undefined : JSON.stringify(body || {})
        }).then(function (response) {
            return response.text().then(function (text) {
                var parsed = null;

                try {
                    parsed = text ? JSON.parse(text) : null;
                } catch (error) {
                    parsed = null;
                }

                debug(method + ' ' + url + ' -> HTTP ' + response.status, parsed === null ? text : parsed);

                if (!response.ok) {
                    var failure = new Error('HTTP ' + response.status);
                    failure.status = response.status;
                    failure.body = parsed === null ? text : parsed;

                    throw failure;
                }

                return parsed || {};
            });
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
                window.localStorage.setItem(STORAGE_KEY + '-at', new Date().toISOString());
            } else {
                window.localStorage.removeItem(STORAGE_KEY);
                window.localStorage.removeItem(STORAGE_KEY + '-at');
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
            /* Look for a newer worker first, so the token binds to the worker that is
               actually running and not to an older one still controlling the page. */
            var updated = typeof registration.update === 'function'
                ? registration.update().catch(function () {})
                : Promise.resolve();

            return updated.then(function () {
                return firebaseMessaging().getToken({
                    vapidKey: cfg.vapidKey,
                    serviceWorkerRegistration: registration
                });
            });
        });
    }

    /* A worker that has just been installed does not control the open page until the next
       navigation, so take that navigation once here: it is what makes the first
       notification arrive without the client reloading by hand. */
    function reloadForNewWorker() {
        try {
            if (!('serviceWorker' in navigator)) {
                return;
            }

            var controller = navigator.serviceWorker.controller;
            if (controller && controller.scriptURL && controller.scriptURL.indexOf('/service-worker.js') !== -1) {
                return;
            }

            window.setTimeout(function () {
                window.location.reload();
            }, 900);
        } catch (error) {
            /* the card already tells them to reload the page themselves */
        }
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

    function enable(onDone) {
        var finish = function (ok) {
            if (typeof onDone === 'function') {
                onDone(ok);
            }
        };

        if (!('serviceWorker' in navigator) || !('Notification' in window) || !window.PushManager) {
            setStatus(copy('unsupported', 'This browser does not support notifications.'));
            finish(false);

            return;
        }

        if (isIos() && !isInstalled()) {
            setStatus(copy('ios', 'To get notifications on iPhone, add the app to your home screen first.'));
            finish(false);

            return;
        }

        var permission = window.Notification.permission;
        var asked = permission === 'granted' ? Promise.resolve(permission) : window.Notification.requestPermission();

        asked
            .then(function (result) {
                if (result !== 'granted') {
                    setState(result === 'denied' ? 'blocked' : 'off');
                    finish(false);

                    return null;
                }

                return currentToken().then(function (token) {
                    debug('fcm token', shortToken(token));

                    if (!token) {
                        setStatus(copy('failed', 'Could not enable notifications. Try again.'));
                        finish(false);

                        return null;
                    }

                    return request(cfg.urls.store, 'POST', { token: token }).then(function () {
                        rememberToken(token);
                        setState('on');
                        closeMenu();
                        reloadForNewWorker();
                        finish(true);
                    });
                });
            })
            .catch(function (error) {
                debugFailure('enable failed', error && error.message, error && error.body);
                setStatus(copy('failed', 'Could not enable notifications. Try again.'));
                finish(false);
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
            .then(function (result) {
                if (result && result.errors && result.errors.length) {
                    debugFailure('fcm rejected the test notification', result.errors);
                }

                if (result && result.devices === 0) {
                    setStatus(copy('no_devices', 'No device is registered for notifications yet.'));

                    return;
                }

                if (result && result.sent === 0) {
                    setStatus(copy('failed', 'Could not enable notifications. Try again.'));

                    return;
                }

                setStatus(copy('sent', 'Test notification sent.'));
            })
            .catch(function (error) {
                debugFailure('test send failed', error && error.message, error && error.body);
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

    /* ---------------------------------------------------------------------
     * Dashboard gate: blur the dashboard and ask for notifications on the way
     * in, until this browser has a token. Only the dashboard renders the gate,
     * and it renders nothing at all when Firebase is not configured.
     * ------------------------------------------------------------------- */

    /* The card carries its own copy in data-copy-* attributes, so the server owns the wording. */
    function gateText(key, fallback) {
        if (!gate) {
            return fallback;
        }

        var value = gate.getAttribute('data-copy-' + String(key).replace(/_/g, '-'));

        return value || fallback;
    }

    function gateMode() {
        /* The SDK did not load (offline, blocked CDN): never block the dashboard. */
        if (!window.firebase || typeof window.firebase.messaging !== 'function') {
            return null;
        }

        if (!('serviceWorker' in navigator) || !('Notification' in window) || !window.PushManager) {
            return 'unsupported';
        }

        if (window.Notification.permission === 'granted' && storedToken()) {
            return null;
        }

        if (window.Notification.permission === 'denied') {
            return 'blocked';
        }

        if (isIos() && !isInstalled()) {
            return 'ios';
        }

        return 'ask';
    }

    function showGate(mode) {
        if (!gate) {
            return;
        }

        var title = gate.querySelector('[data-crm-push-prompt-title]');
        var body = gate.querySelector('[data-crm-push-prompt-body]');
        var steps = gate.querySelector('[data-crm-push-prompt-steps]');
        var stepsTitle = gate.querySelector('[data-crm-push-prompt-steps-title]');
        var stepsBody = gate.querySelector('[data-crm-push-prompt-steps-body]');
        var stepsHint = gate.querySelector('[data-crm-push-prompt-steps-hint]');
        var error = gate.querySelector('[data-crm-push-prompt-error]');

        gate.setAttribute('data-mode', mode);

        if (error) {
            error.hidden = true;
        }

        if (mode === 'ask') {
            if (body) {
                body.hidden = false;
                body.textContent = gateText('body', '');
            }
            if (steps) {
                steps.hidden = true;
            }
        } else {
            var titles = { blocked: 'blocked_title', ios: 'ios_title', unsupported: 'unsupported_title' };
            var bodies = { blocked: 'blocked_body', ios: 'ios_body', unsupported: 'unsupported_body' };

            if (title && titles[mode]) {
                title.textContent = gateText(titles[mode], '');
            }

            if (body) {
                body.hidden = false;
                body.textContent = gateText(bodies[mode], '');
            }

            if (steps) {
                steps.hidden = mode !== 'blocked';
            }

            if (stepsTitle) {
                stepsTitle.textContent = gateText('steps_title', '');
            }

            if (stepsBody) {
                stepsBody.textContent = gateText('blocked_steps', '');
            }

            if (stepsHint) {
                stepsHint.textContent = gateText('blocked_hint', '');
            }
        }

        gate.hidden = false;
        document.body.classList.add('crm-push-gate');
    }

    function hideGate() {
        if (!gate) {
            return;
        }

        gate.hidden = true;
        document.body.classList.remove('crm-push-gate');
    }

    function yesNo(value) {
        return value ? copy('yes', 'yes') : copy('no', 'no');
    }

    function checkRow(key) {
        return check ? check.querySelector('[data-check-row="' + key + '"]') : null;
    }

    function setCheckRow(key, state, value) {
        var row = checkRow(key);

        if (!row) {
            return;
        }

        row.setAttribute('data-state', state);

        var mark = row.querySelector('[data-check-mark]');
        if (mark) {
            mark.textContent = state === 'pass' ? '\u2713' : state === 'fail' ? '\u2717' : state === 'warn' ? '!' : '\u2026';
        }

        var text = row.querySelector('[data-check-value]');
        if (text) {
            text.textContent = value;
        }
    }

    function storedAt() {
        try {
            var at = window.localStorage.getItem(STORAGE_KEY + '-at');

            return at ? new Date(at).toLocaleString() : '';
        } catch (error) {
            return '';
        }
    }

    /* The seven checks behind «تحقق من الإشعارات». Each row gets a mark and one factual line,
       so a screenshot of the dialog says exactly which step fails on that device. */
    function runChecks() {
        if (!check) {
            return;
        }

        debug('running the self check');

        var installed = isInstalled();
        if (installed) {
            setCheckRow('installed', 'pass', copy('installed', 'Installed'));
        } else if (isIos()) {
            setCheckRow('installed', 'fail', copy('not_installed', 'Not installed'));
        } else {
            setCheckRow('installed', 'warn', copy('not_required', 'Not required on this browser'));
        }

        var hasNotification = 'Notification' in window;
        var hasPush = !!window.PushManager;
        var hasWorker = 'serviceWorker' in navigator;
        setCheckRow('support', hasNotification && hasPush && hasWorker ? 'pass' : 'fail',
            'Notification: ' + yesNo(hasNotification) + ' | Push: ' + yesNo(hasPush) + ' | Service Worker: ' + yesNo(hasWorker));

        var permission = hasNotification ? window.Notification.permission : 'none';
        var permissionText = permission === 'granted'
            ? copy('granted', 'granted')
            : permission === 'denied'
                ? copy('denied', 'denied')
                : copy('not_asked', 'not asked yet');
        setCheckRow('permission', permission === 'granted' ? 'pass' : 'fail', permissionText);

        if (hasWorker && typeof navigator.serviceWorker.getRegistration === 'function') {
            navigator.serviceWorker.getRegistration().then(function (registration) {
                var worker = registration ? (registration.active || registration.waiting || registration.installing) : null;

                if (!worker || !worker.scriptURL) {
                    setCheckRow('worker', 'fail', copy('no', 'No'));

                    return;
                }

                var isNewWorker = worker.scriptURL.indexOf('/service-worker.js') !== -1;
                var controller = navigator.serviceWorker.controller;
                var controls = !!(controller && controller.scriptURL === worker.scriptURL);

                setCheckRow('worker', isNewWorker && controls ? 'pass' : isNewWorker ? 'warn' : 'fail',
                    worker.scriptURL + ' - ' + (controls
                        ? copy('worker_controls', 'and it controls this page')
                        : copy('worker_not_controls', 'but it does not control this page yet')));
            }).catch(function (error) {
                setCheckRow('worker', 'fail', (error && error.message) || copy('no', 'No'));
            });
        } else {
            setCheckRow('worker', 'fail', copy('no', 'No'));
        }

        var token = storedToken();
        setCheckRow('token', token ? 'pass' : 'fail', token
            ? shortToken(token) + (storedAt() ? ' - ' + storedAt() : '')
            : copy('no_token', 'no token on this device'));

        request(cfg.urls.status, 'GET')
            .then(function (result) {
                var devices = result && typeof result.devices === 'number' ? result.devices : 0;

                setCheckRow('devices', devices > 0 ? 'pass' : 'fail', devices > 0
                    ? String(devices) + (result.registered_at ? ' - ' + result.registered_at : '')
                    : copy('no_devices_registered', 'no device is registered'));
            })
            .catch(function (error) {
                setCheckRow('devices', 'fail', (error && error.message) || '');
            });

        setCheckRow('test', 'pending', copy('not_tried', 'not tried yet'));

        var raw = check.querySelector('[data-crm-push-check-raw]');
        if (raw) {
            raw.hidden = true;
            raw.textContent = '';
        }
    }

    function runCheckTest() {
        if (!check) {
            return;
        }

        var raw = check.querySelector('[data-crm-push-check-raw]');
        setCheckRow('test', 'pending', copy('sending', 'sending...'));

        request(cfg.urls.test, 'POST', {})
            .then(function (result) {
                var devices = result && typeof result.devices === 'number' ? result.devices : 0;
                var sent = result && typeof result.sent === 'number' ? result.sent : 0;
                var failed = result && typeof result.failed === 'number' ? result.failed : 0;
                var state = sent > 0 && failed === 0 ? 'pass' : sent > 0 ? 'warn' : 'fail';
                var line = 'devices: ' + devices + ' | sent: ' + sent + ' | failed: ' + failed;

                if (result && result.errors && result.errors.length) {
                    line += ' | ' + result.errors.map(function (error) {
                        return (error.code || '') + ': ' + (error.message || '');
                    }).join(' ; ');
                }

                setCheckRow('test', state, line);

                if (raw) {
                    raw.hidden = false;
                    raw.textContent = JSON.stringify(result, null, 2);
                }
            })
            .catch(function (error) {
                setCheckRow('test', 'fail', (error && error.message) || '');

                if (raw) {
                    raw.hidden = false;
                    raw.textContent = JSON.stringify(error && error.body ? error.body : { message: error && error.message }, null, 2);
                }
            });
    }

    function openCheck() {
        if (!check) {
            return;
        }

        check.hidden = false;
        runChecks();
    }

    function closeCheck() {
        if (check) {
            check.hidden = true;
        }
    }

    function logEnvironment() {
        if (!DEBUG) {
            return;
        }

        debug('debug trail on. Turn it off with window.crmPushDebug(false)');
        debug('secure context', window.isSecureContext,
            '| Notification supported', 'Notification' in window,
            '| permission', window.Notification ? window.Notification.permission : 'n/a',
            '| PushManager', !!window.PushManager,
            '| serviceWorker', 'serviceWorker' in navigator,
            '| firebase sdk', !!(window.firebase && window.firebase.messaging),
            '| ios', isIos(), '| installed', isInstalled());
        debug('page controller', navigator.serviceWorker && navigator.serviceWorker.controller
            ? navigator.serviceWorker.controller.scriptURL
            : 'none (this page is not controlled by a worker yet)');

        if (!('serviceWorker' in navigator)) {
            return;
        }

        navigator.serviceWorker.ready.then(function (registration) {
            var active = registration.active ? registration.active.scriptURL : null;

            debug('registration scope', registration.scope,
                '| active', active,
                '| waiting', registration.waiting ? registration.waiting.scriptURL : null,
                '| installing', registration.installing ? registration.installing.scriptURL : null);
            debug('active worker is the app-served one', !!(active && active.indexOf('/service-worker.js') !== -1));
        }).catch(function (error) {
            debugFailure('registration lookup failed', error && error.message);
        });
    }

    function initGate() {
        logEnvironment();

        if (!gate) {
            return;
        }

        var mode = gateMode();
        if (!mode) {
            hideGate();

            return;
        }

        showGate(mode);

        var enableButton = gate.querySelector('[data-crm-push-prompt-enable]');
        if (enableButton) {
            enableButton.addEventListener('click', function (event) {
                event.preventDefault();

                var error = gate.querySelector('[data-crm-push-prompt-error]');
                enableButton.disabled = true;

                enable(function (ok) {
                    enableButton.disabled = false;

                    if (ok) {
                        hideGate();

                        return;
                    }

                    var next = gateMode();
                    if (next && next !== 'ask') {
                        showGate(next);

                        return;
                    }

                    if (error) {
                        error.textContent = gateText('failed', 'Could not enable notifications. Try again.');
                        error.hidden = false;
                    }
                });
            });
        }

        var laterButton = gate.querySelector('[data-crm-push-prompt-later]');
        if (laterButton) {
            laterButton.addEventListener('click', function (event) {
                event.preventDefault();
                hideGate();
            });
        }
    }

    document.addEventListener('click', function (event) {
        var target = event.target;

        if (target && target.closest && target.closest('[data-crm-push-check-open]')) {
            event.preventDefault();
            openCheck();
        }
    });

    if (check) {
        check.addEventListener('click', function (event) {
            if (event.target === check) {
                closeCheck();
            }
        });

        var checkClose = check.querySelector('[data-crm-push-check-close]');
        if (checkClose) {
            checkClose.addEventListener('click', closeCheck);
        }

        var checkTest = check.querySelector('[data-crm-push-check-test]');
        if (checkTest) {
            checkTest.addEventListener('click', runCheckTest);
        }

        var checkRerun = check.querySelector('[data-crm-push-check-rerun]');
        if (checkRerun) {
            checkRerun.addEventListener('click', runChecks);
        }
    }

    if (!('serviceWorker' in navigator) || !('Notification' in window)) {
        setState('off');
        initGate();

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

    initGate();
})();
