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
        .pc-header .crm-push-item { position: relative; }
        .pc-header .crm-push-item .pc-head-link { position: relative; }
        .pc-header .crm-push-dot { position: absolute; top: 6px; inset-inline-end: 7px; width: 8px; height: 8px; border-radius: 50%; background: #22c55e; box-shadow: 0 0 0 2px rgba(11, 12, 16, .9); }
        body.crm-app[data-pc-theme="light"] .pc-header .crm-push-dot { box-shadow: 0 0 0 2px #203df4; }
        /* The header stylesheet already anchors .pc-h-dropdown (and makes it full width
           on small screens), so only the contents are styled here. */
        .pc-header .crm-push-menu { padding: 8px 0; }
        .pc-header .crm-push-menu .crm-push-status { margin: 0; padding: 4px 16px 8px; font-size: 12px; line-height: 1.5; color: var(--bs-secondary-color); }
        .pc-header .crm-push-menu .dropdown-item { display: flex; align-items: center; justify-content: flex-start; gap: 8px; padding: 8px 16px; text-align: start; }
        .pc-header .crm-push-menu .dropdown-item[hidden] { display: none; }
    </style>
    <script>
        window.CRM_PUSH = {
            vapidKey: @json((string) config('firebase.vapid_key')),
            web: @json(array_filter((array) config('firebase.web'), fn ($value) => is_string($value) && $value !== '')),
            urls: {
                store: @json(route('crm.push_tokens.store')),
                destroy: @json(route('crm.push_tokens.destroy')),
                test: @json(route('crm.push_tokens.test'))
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
                no_devices: @json(__('No device is registered for notifications yet.'))
            }
        };
    </script>
    <script src="https://www.gstatic.com/firebasejs/10.12.2/firebase-app-compat.js" defer></script>
    <script src="https://www.gstatic.com/firebasejs/10.12.2/firebase-messaging-compat.js" defer></script>
    <script src="{{ route('crm.app_push_script', [], false) }}" defer></script>
@endif
