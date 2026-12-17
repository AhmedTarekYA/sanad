{{-- First-run gate for push notifications, dashboard only.
     Pushed into the layout's 'overlays' stack by resources/views/crm/dashboard.blade.php, so it sits
     outside the blurred content. Renders nothing unless Firebase is configured; the browser logic
     lives in public/crm/push.js and the button it drives is the bell in the CRM header. --}}
@php($crmPush = app(\App\Services\CRM\CrmPushNotificationService::class))
@if($crmPush->available())
    @php
        $crmPushPromptIsArabic = app()->getLocale() === 'ar';

        $crmPushPromptCopy = $crmPushPromptIsArabic
            ? [
                'title' => 'فعّل الإشعارات حتى لا تفوتك رسالة',
                'body' => 'عند وصول رسالة واتساب جديدة سيصلك إشعار على هذا الجهاز، حتى لو كان التطبيق مغلقًا أو في الخلفية.',
                'enable' => 'تفعيل الإشعارات',
                'later' => 'لاحقًا',
                'blocked_title' => 'الإشعارات محظورة في المتصفح',
                'blocked_body' => 'المتصفح يمنع إشعارات هذا الموقع، لذا لن يصلك إشعار عند وصول رسالة جديدة حتى تفتح المحادثة.',
                'steps_title' => 'كيف تسمح بها',
                'blocked_steps' => 'اضغط أيقونة القفل أو الإعدادات بجوار عنوان الموقع، ثم اختر «الإشعارات» واضغط «السماح»، ثم أعد تحميل الصفحة.',
                'blocked_hint' => 'على الآيفون: الإعدادات ← الإشعارات ← Chat Business ← السماح.',
                'ios_title' => 'أضف التطبيق إلى الشاشة الرئيسية أولًا',
                'ios_body' => 'الإشعارات على الآيفون تعمل من التطبيق المثبَّت فقط. من سفاري: زر المشاركة ← «إضافة إلى الشاشة الرئيسية»، ثم افتح التطبيق وفعّل الإشعارات من هنا.',
                'unsupported_title' => 'هذا المتصفح لا يدعم الإشعارات',
                'unsupported_body' => 'افتح الـ CRM من كروم أو سفاري على جهاز آخر، أو من التطبيق المثبَّت على الهاتف.',
                'failed' => 'حدثت مشكلة ولم يتم تفعيل الإشعارات. حاول مرة أخرى.',
                'working' => 'جارٍ تفعيل الإشعارات...',
                'art_alt' => 'إشعار واتساب جديد في Chat Business',
            ]
            : [
                'title' => 'Turn on notifications so you do not miss a message',
                'body' => 'When a new WhatsApp message arrives you get a notification on this device, even with the chat closed or the app in the background.',
                'enable' => 'Turn on notifications',
                'later' => 'Later',
                'blocked_title' => 'Notifications are blocked in this browser',
                'blocked_body' => 'This browser is blocking notifications for this site, so new WhatsApp messages will not reach you until you open the chat.',
                'steps_title' => 'How to allow them',
                'blocked_steps' => 'Click the lock or settings icon next to the site address above, set Notifications to "Allow", then reload this page.',
                'blocked_hint' => 'On iPhone: Settings, Notifications, Chat Business, Allow.',
                'ios_title' => 'Add the app to your home screen first',
                'ios_body' => 'On iPhone notifications only work from the installed app. In Safari: Share, "Add to Home Screen", then open the app and turn notifications on here.',
                'unsupported_title' => 'This browser does not support notifications',
                'unsupported_body' => 'Open the CRM in Chrome or Safari on another device, or from the installed app on your phone.',
                'failed' => 'Something went wrong and notifications stayed off. Try again.',
                'working' => 'Turning notifications on...',
                'art_alt' => 'A new WhatsApp notification in Chat Business',
            ];
    @endphp

    <style>
        /* The page behind the gate: blurred and out of reach, never hidden, so the
           dashboard is still recognisable underneath. */
        body.crm-push-gate .pc-container,
        body.crm-push-gate .pc-header,
        body.crm-push-gate .pc-sidebar {
            filter: blur(6px) saturate(.9);
            pointer-events: none;
            user-select: none;
        }
        body.crm-push-gate { overflow: hidden; }

        .crm-push-prompt {
            position: fixed;
            inset: 0;
            z-index: 2000;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            background: rgba(11, 12, 16, .42);
            -webkit-backdrop-filter: blur(2px);
            backdrop-filter: blur(2px);
        }
        .crm-push-prompt[hidden] { display: none; }
        .crm-push-prompt__card {
            position: relative;
            width: 100%;
            max-width: 430px;
            max-height: calc(100vh - 40px);
            overflow-y: auto;
            padding: 26px 26px 22px;
            border-radius: 26px;
            background: #fff;
            box-shadow: 0 30px 70px rgba(11, 12, 16, .34), 0 2px 0 rgba(255, 255, 255, .6) inset;
            text-align: center;
            animation: crm-push-prompt-in .32s cubic-bezier(.2, .9, .3, 1.2);
        }
        @keyframes crm-push-prompt-in {
            from { opacity: 0; transform: translateY(14px) scale(.96); }
            to { opacity: 1; transform: none; }
        }
        @media (prefers-reduced-motion: reduce) {
            .crm-push-prompt__card { animation: none; }
        }
        .crm-push-prompt__art { display: block; width: 100%; height: auto; margin: 0 auto 6px; }
        .crm-push-prompt__title { margin: 6px 0 8px; font-size: 1.16rem; font-weight: 800; line-height: 1.45; color: #0f172a; letter-spacing: -.01em; }
        .crm-push-prompt__body { margin: 0 auto 18px; max-width: 340px; font-size: .9rem; line-height: 1.75; color: #5b6b79; }
        .crm-push-prompt__primary {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            width: 100%;
            min-height: 50px;
            padding: 12px 20px;
            border: 0;
            border-radius: 14px;
            background: linear-gradient(135deg, #2f57ff, #203df4 55%, #1a30c9);
            color: #fff;
            font-size: 1rem;
            font-weight: 700;
            box-shadow: 0 12px 26px rgba(32, 61, 244, .34);
            cursor: pointer;
            transition: transform .16s ease, box-shadow .16s ease, opacity .16s ease;
        }
        .crm-push-prompt__primary:hover { transform: translateY(-1px); box-shadow: 0 16px 30px rgba(32, 61, 244, .4); }
        .crm-push-prompt__primary:active { transform: translateY(0); }
        .crm-push-prompt__primary[disabled] { opacity: .72; cursor: progress; transform: none; }
        .crm-push-prompt__steps {
            margin: 0 0 16px;
            padding: 14px 16px;
            border-radius: 16px;
            background: #f4f6ff;
            color: #24305c;
            font-size: .85rem;
            line-height: 1.8;
            text-align: start;
        }
        .crm-push-prompt__steps strong { display: block; margin-bottom: 4px; font-size: .92rem; }
        .crm-push-prompt__hint { display: block; margin-top: 8px; color: #5b6b79; font-size: .8rem; }
        .crm-push-prompt__later {
            margin-top: 12px;
            border: 0;
            background: none;
            padding: 8px 12px;
            color: #7b8794;
            font-size: .84rem;
            cursor: pointer;
        }
        .crm-push-prompt__later:hover { color: #24305c; text-decoration: underline; }
        .crm-push-prompt__error { margin: 12px 0 0; font-size: .82rem; color: #d64545; }
        .crm-push-prompt__error[hidden], .crm-push-prompt__steps[hidden], .crm-push-prompt__later[hidden] { display: none; }
        .crm-push-prompt[data-mode="blocked"] .crm-push-prompt__primary,
        .crm-push-prompt[data-mode="ios"] .crm-push-prompt__primary,
        .crm-push-prompt[data-mode="unsupported"] .crm-push-prompt__primary { display: none; }
        .crm-push-prompt[data-mode="ask"] .crm-push-prompt__steps { display: none; }
        body.crm-app[data-pc-theme="dark"] .crm-push-prompt__card { background: #151824; }
        body.crm-app[data-pc-theme="dark"] .crm-push-prompt__title { color: #f3f5ff; }
        body.crm-app[data-pc-theme="dark"] .crm-push-prompt__body { color: #a8b3c4; }
        body.crm-app[data-pc-theme="dark"] .crm-push-prompt__steps { background: #1d2233; color: #d8e0ff; }
        body.crm-app[data-pc-theme="dark"] .crm-push-prompt__hint { color: #a8b3c4; }
    </style>

    <div class="crm-push-prompt" data-crm-push-prompt data-mode="ask" hidden>
        <div class="crm-push-prompt__card" role="dialog" aria-modal="true" aria-labelledby="crm-push-prompt-title">
            {{-- The illustration: a tilted notification card, so it reads as a designed graphic
                 rather than a system icon. Drawn inline so it needs no extra file. --}}
            <svg class="crm-push-prompt__art" viewBox="0 0 260 150" role="img" aria-label="{{ $crmPushPromptCopy['art_alt'] }}">
                <defs>
                    <linearGradient id="crmPushCardGrad" x1="0" y1="0" x2="1" y2="1">
                        <stop offset="0" stop-color="#3a63ff"/>
                        <stop offset="1" stop-color="#1c33c7"/>
                    </linearGradient>
                    <filter id="crmPushCardShadow" x="-30%" y="-30%" width="160%" height="180%">
                        <feDropShadow dx="0" dy="8" stdDeviation="9" flood-color="#0b0c10" flood-opacity=".22"/>
                    </filter>
                </defs>
                <rect x="34" y="30" width="192" height="86" rx="20" fill="#dfe6ff" transform="rotate(7 130 73)"/>
                <rect x="26" y="26" width="206" height="92" rx="22" fill="#fff" filter="url(#crmPushCardShadow)" transform="rotate(-7 129 72)"/>
                <g transform="rotate(-7 129 72)">
                    <rect x="44" y="48" width="46" height="46" rx="14" fill="url(#crmPushCardGrad)"/>
                    <path d="M67 60c-5.6 0-10.2 4.6-10.2 10.2v6.6l-2.6 3.7c-.5.7 0 1.7.9 1.7h23.8c.9 0 1.4-1 .9-1.7l-2.6-3.7v-6.6c0-5.6-4.6-10.2-10.2-10.2z" fill="#fff"/>
                    <circle cx="67" cy="86.5" r="3.4" fill="#fff"/>
                    <circle cx="94" cy="44" r="7" fill="#25d366"/>
                    <rect x="102" y="54" width="104" height="11" rx="5.5" fill="#22304f" opacity=".86"/>
                    <rect x="102" y="72" width="84" height="9" rx="4.5" fill="#b9c2d6"/>
                    <rect x="102" y="88" width="58" height="9" rx="4.5" fill="#d7dded"/>
                </g>
                <circle cx="204" cy="112" r="18" fill="#25d366" filter="url(#crmPushCardShadow)"/>
                <text x="204" y="118" text-anchor="middle" font-family="-apple-system, Segoe UI, Tahoma, sans-serif" font-size="17" font-weight="700" fill="#fff">1</text>
            </svg>

            <h2 class="crm-push-prompt__title" id="crm-push-prompt-title" data-crm-push-prompt-title>{{ $crmPushPromptCopy['title'] }}</h2>
            <p class="crm-push-prompt__body" data-crm-push-prompt-body>{{ $crmPushPromptCopy['body'] }}</p>

            <div class="crm-push-prompt__steps" data-crm-push-prompt-steps hidden>
                <strong data-crm-push-prompt-steps-title>{{ $crmPushPromptCopy['steps_title'] }}</strong>
                <span data-crm-push-prompt-steps-body>{{ $crmPushPromptCopy['blocked_steps'] }}</span>
                <span class="crm-push-prompt__hint" data-crm-push-prompt-steps-hint>{{ $crmPushPromptCopy['blocked_hint'] }}</span>
            </div>

            <button type="button" class="crm-push-prompt__primary" data-crm-push-prompt-enable>
                <i class="far fa-bell" aria-hidden="true"></i>
                <span>{{ $crmPushPromptCopy['enable'] }}</span>
            </button>

            <p class="crm-push-prompt__error" data-crm-push-prompt-error hidden></p>

            <button type="button" class="crm-push-prompt__later" data-crm-push-prompt-later>{{ $crmPushPromptCopy['later'] }}</button>
        </div>
    </div>

    <script>
        window.CRM_PUSH_PROMPT_COPY = @json($crmPushPromptCopy);
    </script>
@endif
