{{-- Push notifications for the CRM and the installed app (PWA), through Firebase
     Cloud Messaging. Included by resources/views/crm/layout.blade.php only, and it
     renders nothing unless Firebase is configured in .env, so the CRM behaves exactly
     as before until then. The bell button itself is in crm/partials/header.blade.php
     and the browser logic is public/crm/push.js. --}}
@php
    $crmPush = app(\App\Services\CRM\CrmPushNotificationService::class);
@endphp
@if($crmPush->available())
    <style>
        /* No position on .crm-push-item itself: the header stylesheet switches .pc-h-item to
           static on narrow screens so the menu can span the viewport, and a relative item here
           would trap the menu inside the 40px bell slot. */
        .pc-header .crm-push-item .pc-head-link { position: relative; }
        @media (max-width: 575.98px) {
            /* Keep the menu inside the viewport whatever the item is anchored to. */
            .pc-header .crm-push-item .crm-push-menu { max-height: calc(100vh - 80px); overflow-y: auto; }
            .pc-header .crm-push-menu .dropdown-item { white-space: normal; }
            .pc-header .crm-push-menu .crm-push-status { white-space: normal; }
        }
        .pc-header .crm-push-dot { position: absolute; top: 6px; inset-inline-end: 7px; width: 8px; height: 8px; border-radius: 50%; background: #22c55e; box-shadow: 0 0 0 2px rgba(11, 12, 16, .9); }
        body.crm-app[data-pc-theme="light"] .pc-header .crm-push-dot { box-shadow: 0 0 0 2px #203df4; }
        /* The header stylesheet already anchors .pc-h-dropdown (and makes it full width
           on small screens), so only the contents are styled here. */
        .pc-header .crm-push-menu { padding: 8px 0; text-align: start; }
        .pc-header .crm-push-menu .crm-push-status { margin: 0; padding: 4px 16px 8px; font-size: 12px; line-height: 1.5; color: var(--bs-secondary-color); text-align: start; }
        .pc-header .crm-push-menu .dropdown-item { display: flex; align-items: center; justify-content: flex-start; gap: 8px; padding: 8px 16px; text-align: start; }
        .pc-header .crm-push-menu .dropdown-item[hidden] { display: none; }

        /* Self-check dialog: one row per check, opened from the bell menu or the card. */
        .crm-push-check {
            position: fixed;
            inset: 0;
            z-index: 2100;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 18px;
            background: rgba(11, 12, 16, .48);
            -webkit-backdrop-filter: blur(2px);
            backdrop-filter: blur(2px);
        }
        .crm-push-check[hidden] { display: none; }
        /* Plain-link fallback: #crm-push-check opens the dialog even with no script at all. */
        .crm-push-check:target { display: flex; }
        .crm-push-check__card {
            width: 100%;
            max-width: 470px;
            max-height: calc(100vh - 36px);
            overflow-y: auto;
            padding: 22px 22px 18px;
            border-radius: 24px;
            background: #fff;
            box-shadow: 0 30px 70px rgba(11, 12, 16, .34);
            text-align: start;
        }
        .crm-push-check__title { margin: 0 0 6px; font-size: 1.12rem; font-weight: 800; color: #0f172a; }
        .crm-push-check__lead { margin: 0 0 14px; font-size: .82rem; line-height: 1.7; color: #5b6b79; }
        .crm-push-check__rows { list-style: none; margin: 0 0 14px; padding: 0; display: grid; gap: 8px; }
        .crm-push-check__row { display: flex; align-items: flex-start; gap: 10px; padding: 10px 12px; border-radius: 14px; background: #f7f8fc; }
        .crm-push-check__mark { flex: 0 0 auto; width: 22px; height: 22px; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; font-size: 13px; font-weight: 800; color: #fff; background: #94a3b8; }
        .crm-push-check__row[data-state="pass"] .crm-push-check__mark { background: #16a34a; }
        .crm-push-check__row[data-state="fail"] .crm-push-check__mark { background: #dc2626; }
        .crm-push-check__row[data-state="warn"] .crm-push-check__mark { background: #d97706; }
        .crm-push-check__body { min-width: 0; display: grid; gap: 2px; }
        .crm-push-check__body strong { font-size: .86rem; font-weight: 700; color: #1f2937; }
        .crm-push-check__hint { font-size: .74rem; line-height: 1.6; color: #7b8794; }
        .crm-push-check__value { font-size: .78rem; line-height: 1.6; color: #24305c; word-break: break-word; }
        .crm-push-check__actions { display: flex; flex-wrap: wrap; gap: 8px; }
        .crm-push-check__primary { flex: 1 1 200px; min-height: 44px; border: 0; border-radius: 12px; background: linear-gradient(135deg, #2f57ff, #203df4 60%, #1a30c9); color: #fff; font-size: .9rem; font-weight: 700; cursor: pointer; }
        .crm-push-check__ghost { flex: 1 1 140px; min-height: 44px; border: 1px solid #d7dced; border-radius: 12px; background: #fff; color: #24305c; font-size: .86rem; font-weight: 600; cursor: pointer; }
        .crm-push-check__raw { margin: 12px 0 0; padding: 10px 12px; border-radius: 12px; background: #0f172a; color: #cbd5e1; font-size: .72rem; line-height: 1.6; white-space: pre-wrap; word-break: break-word; direction: ltr; text-align: left; }
        .crm-push-check__raw[hidden] { display: none; }
        .crm-push-check__close { display: block; width: 100%; margin-top: 10px; border: 0; background: none; padding: 8px; color: #7b8794; font-size: .84rem; cursor: pointer; }
        .crm-push-check__close:hover { color: #24305c; text-decoration: underline; }
        body.crm-app[data-pc-theme="dark"] .crm-push-check__card { background: #151824; }
        body.crm-app[data-pc-theme="dark"] .crm-push-check__title { color: #f3f5ff; }
        body.crm-app[data-pc-theme="dark"] .crm-push-check__lead { color: #a8b3c4; }
        body.crm-app[data-pc-theme="dark"] .crm-push-check__row { background: #1d2233; }
        body.crm-app[data-pc-theme="dark"] .crm-push-check__body strong { color: #e6ebff; }
        body.crm-app[data-pc-theme="dark"] .crm-push-check__hint { color: #a8b3c4; }
        body.crm-app[data-pc-theme="dark"] .crm-push-check__value { color: #cbd5f5; }
        body.crm-app[data-pc-theme="dark"] .crm-push-check__ghost { background: #1d2233; border-color: #2a3147; color: #dbe3ff; }
    </style>
    <script>
        window.CRM_PUSH = {
            vapidKey: @json((string) config('firebase.vapid_key')),
            web: @json(array_filter((array) config('firebase.web'), fn ($value) => is_string($value) && $value !== '')),
            urls: {
                store: @json(route('crm.push_tokens.store')),
                destroy: @json(route('crm.push_tokens.destroy')),
                test: @json(route('crm.push_tokens.test')),
                status: @json(route('crm.push_tokens.status'))
            },
            copy: {
                enable: @json(__('Enable notifications')),
                off: @json(__('Notifications are off')),
                on: @json(__('Notifications are on')),
                blocked: @json(__('Notifications are blocked. Allow them from your browser settings for this site.')),
                ios: @json(__('To get notifications on iPhone, add the app to your home screen first.')),
                unsupported: @json(__('This browser does not support notifications.')),
                failed: @json(__('Could not enable notifications. Try again.')),
                sending: @json(__('Sending...')),
                sent: @json(__('Test notification sent.')),
                no_devices: @json(__('No device is registered for notifications yet.')),
                yes: @json(__('yes')),
                no: @json(__('no')),
                not_required: @json(__('not required on this browser')),
                granted: @json(__('granted')),
                denied: @json(__('denied')),
                not_asked: @json(__('not asked yet')),
                installed: @json(__('installed')),
                not_installed: @json(__('not installed')),
                no_token: @json(__('no token on this device')),
                no_devices_registered: @json(__('no device is registered')),
                checking: @json(__('checking...')),
                not_checked: @json(__('not checked yet')),
                sending: @json(__('sending...')),
                not_tried: @json(__('not tried yet')),
                sent_ok: @json(__('sent')),
                send_failed: @json(__('failed')),
                worker_controls: @json(__('and it controls this page')),
                worker_not_controls: @json(__('but it does not control this page yet'))
            }
        };
    </script>
    <script src="https://www.gstatic.com/firebasejs/10.12.2/firebase-app-compat.js" defer></script>
    <script src="https://www.gstatic.com/firebasejs/10.12.2/firebase-messaging-compat.js" defer></script>
    <script src="{{ route('crm.app_push_script', [], false) }}" defer></script>

    <div class="crm-push-check" id="crm-push-check" data-crm-push-check hidden>
        <div class="crm-push-check__card" role="dialog" aria-modal="true" aria-labelledby="crm-push-check-title">
            <h2 class="crm-push-check__title" id="crm-push-check-title">{{ __('Verify notifications') }}</h2>
            <p class="crm-push-check__lead">{{ __('These checks show what may stop a notification from reaching this device.') }}</p>

            <ul class="crm-push-check__rows">
                <li class="crm-push-check__row" data-check-row="installed">
                    <span class="crm-push-check__mark" data-check-mark>1</span>
                    <div class="crm-push-check__body">
                        <strong>{{ __('App installed on the home screen') }}</strong>
                        <span class="crm-push-check__hint">{{ __('On iPhone a notification only arrives in the app installed from the home screen.') }}</span>
                        <span class="crm-push-check__value" data-check-value>{{ __('checking...') }}</span>
                    </div>
                </li>
                <li class="crm-push-check__row" data-check-row="support">
                    <span class="crm-push-check__mark" data-check-mark>2</span>
                    <div class="crm-push-check__body">
                        <strong>{{ __('Browser support') }}</strong>
                        <span class="crm-push-check__hint">{{ __('The browser must support notifications, push and service workers.') }}</span>
                        <span class="crm-push-check__value" data-check-value>{{ __('checking...') }}</span>
                    </div>
                </li>
                <li class="crm-push-check__row" data-check-row="permission">
                    <span class="crm-push-check__mark" data-check-mark>3</span>
                    <div class="crm-push-check__body">
                        <strong>{{ __('Notification permission') }}</strong>
                        <span class="crm-push-check__hint">{{ __('The permission must be set to allow.') }}</span>
                        <span class="crm-push-check__value" data-check-value>{{ __('checking...') }}</span>
                    </div>
                </li>
                <li class="crm-push-check__row" data-check-row="worker">
                    <span class="crm-push-check__mark" data-check-mark>4</span>
                    <div class="crm-push-check__body">
                        <strong>{{ __('Service worker') }}</strong>
                        <span class="crm-push-check__hint">{{ __('The active worker is what receives a notification and shows it.') }}</span>
                        <span class="crm-push-check__value" data-check-value>{{ __('checking...') }}</span>
                    </div>
                </li>
                <li class="crm-push-check__row" data-check-row="token">
                    <span class="crm-push-check__mark" data-check-mark>5</span>
                    <div class="crm-push-check__body">
                        <strong>{{ __('Device token') }}</strong>
                        <span class="crm-push-check__hint">{{ __('The token is the address the server uses to send a notification to this device.') }}</span>
                        <span class="crm-push-check__value" data-check-value>{{ __('checking...') }}</span>
                    </div>
                </li>
                <li class="crm-push-check__row" data-check-row="devices">
                    <span class="crm-push-check__mark" data-check-mark>6</span>
                    <div class="crm-push-check__body">
                        <strong>{{ __('Devices on the server') }}</strong>
                        <span class="crm-push-check__hint">{{ __('How many devices the server will send to for this account.') }}</span>
                        <span class="crm-push-check__value" data-check-value>{{ __('checking...') }}</span>
                    </div>
                </li>
                <li class="crm-push-check__row" data-check-row="test">
                    <span class="crm-push-check__mark" data-check-mark>7</span>
                    <div class="crm-push-check__body">
                        <strong>{{ __('Real test send') }}</strong>
                        <span class="crm-push-check__hint">{{ __('The result of an actual send from Firebase to your devices.') }}</span>
                        <span class="crm-push-check__value" data-check-value>{{ __('not tried yet') }}</span>
                    </div>
                </li>
            </ul>

            <div class="crm-push-check__actions">
                <button type="button" class="crm-push-check__primary" data-crm-push-check-test>{{ __('Send test notification') }}</button>
                <button type="button" class="crm-push-check__ghost" data-crm-push-check-rerun>{{ __('Run the checks again') }}</button>
            </div>

            <pre class="crm-push-check__raw" data-crm-push-check-raw hidden></pre>

            <a href="#" class="crm-push-check__close" data-crm-push-check-close>{{ __('Close') }}</a>
        </div>
    </div>

    <script>
        /* The self-check dialog is opened here, not in push.js, and the click listener runs in
           the capture phase. Two reasons: the bell menu stops click propagation, so a listener on
           the document in the bubbling phase never sees the item; and the page has to open the
           dialog even when the notification script itself did not run. */
        (function () {
            var dialog = document.querySelector('[data-crm-push-check]');
            if (!dialog) {
                return;
            }

            var fallback = @json(__('The automatic checks did not load on this page. Reload the app and try again.'));

            function isOpen() {
                return !dialog.hasAttribute('hidden');
            }

            function open(event) {
                if (event) {
                    event.preventDefault();
                }

                document.querySelectorAll('.pc-header .pc-h-dropdown').forEach(function (menu) {
                    menu.classList.remove('show');
                });

                if (window.crmPushCheck && typeof window.crmPushCheck.open === 'function') {
                    window.crmPushCheck.open();
                }

                if (!isOpen()) {
                    dialog.hidden = false;
                    dialog.removeAttribute('hidden');

                    var raw = dialog.querySelector('[data-crm-push-check-raw]');
                    if (raw) {
                        raw.hidden = false;
                        raw.textContent = fallback;
                    }
                }

                /* Start at the top of the list: focusing the close button at the bottom would
                   scroll the card straight past the first checks. */
                var card = dialog.querySelector('.crm-push-check__card');
                if (card) {
                    card.scrollTop = 0;
                }

                var close = dialog.querySelector('[data-crm-push-check-close]');
                if (close && typeof close.focus === 'function') {
                    try {
                        close.focus({ preventScroll: true });
                    } catch (error) {
                        close.focus();
                    }
                }
            }

            function close(event) {
                if (event) {
                    event.preventDefault();
                }

                if (window.crmPushCheck && typeof window.crmPushCheck.close === 'function') {
                    window.crmPushCheck.close();
                }

                dialog.hidden = true;
                dialog.setAttribute('hidden', 'hidden');

                if (window.location.hash === '#crm-push-check') {
                    window.history.replaceState(null, '', window.location.pathname + window.location.search);
                }
            }

            document.addEventListener('click', function (event) {
                var target = event.target;
                if (!target || !target.closest) {
                    return;
                }

                if (target.closest('[data-crm-push-check-open]')) {
                    open(event);
                }
            }, true);

            dialog.addEventListener('click', function (event) {
                var target = event.target;
                if (!target || !target.closest) {
                    return;
                }

                if (target === dialog || target.closest('[data-crm-push-check-close]')) {
                    close(event);
                }
            });

            document.addEventListener('keydown', function (event) {
                if (event.key === 'Escape' && isOpen()) {
                    close(event);
                }
            });
        })();
    </script>
@endif
