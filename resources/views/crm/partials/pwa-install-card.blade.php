{{-- Install card for the CRM dashboard: one explanation per device, driven by public/crm/pwa.js.
     Included by resources/views/crm/dashboard.blade.php only. Hidden until the script picks a state. --}}
@php
    $pwaCardIsArabic = app()->getLocale() === 'ar';

    $pwaCard = $pwaCardIsArabic
        ? [
            'title' => 'تثبيت Chat Business على جهازك',
            'lead' => 'يعمل كتطبيق مستقل، دون شريط المتصفح، ويفتح لوحة التحكم مباشرة.',
            'install_button' => 'تثبيت التطبيق',
            'android_hint' => 'اضغط الزر لتظهر أيقونة Chat Business على شاشتك الرئيسية.',
            'ios_step1' => 'اضغط زر المشاركة في سفاري (المربع الذي يحتوي على سهم إلى الأعلى).',
            'ios_step2' => 'اختر «إضافة إلى الشاشة الرئيسية».',
            'ios_step3' => 'اضغط «إضافة».',
            'ios_note' => 'إضافة التطبيق إلى الشاشة الرئيسية تعمل من سفاري فقط. افتح الصفحة في سفاري ثم أعد المحاولة.',
            'desktop_hint' => 'في كروم أو إيدج: اضغط أيقونة التثبيت في شريط العنوان، أو اختر «تثبيت Chat Business» من القائمة.',
            'generic_hint' => 'من قائمة المتصفح، اختر «تثبيت التطبيق» أو «إضافة إلى الشاشة الرئيسية».',
            'dismiss' => 'إخفاء',
        ]
        : [
            'title' => 'Install Chat Business on your device',
            'lead' => 'It opens like an app, without the browser bar, and goes straight to your dashboard.',
            'install_button' => 'Install app',
            'android_hint' => 'Tap the button and the Chat Business icon appears on your home screen.',
            'ios_step1' => 'Tap the Share button in Safari (the square with the up arrow).',
            'ios_step2' => 'Choose "Add to Home Screen".',
            'ios_step3' => 'Tap "Add".',
            'ios_note' => 'Adding to the home screen only works from Safari. Open this page in Safari and try again.',
            'desktop_hint' => 'In Chrome or Edge: click the install icon in the address bar, or pick "Install Chat Business" from the menu.',
            'generic_hint' => 'From your browser menu choose "Install app" or "Add to Home screen".',
            'dismiss' => 'Dismiss',
        ];
@endphp
<style>
    body.crm-app .crm-install-card {
        position: relative;
        display: flex;
        flex-direction: row;
        align-items: flex-start;
        gap: 16px;
        padding-block: 20px;
        padding-inline: 20px 56px;
        margin-bottom: 20px;
        border-radius: 20px;
    }
    body.crm-app .crm-install-card[hidden] { display: none; }
    body.crm-app .crm-install-card__icon {
        flex: 0 0 auto;
        width: 56px;
        height: 56px;
        border-radius: 16px;
    }
    body.crm-app .crm-install-card__body { min-width: 0; }
    body.crm-app .crm-install-card__title {
        margin: 0 0 6px;
        font-size: 1.05rem;
        font-weight: 800;
        letter-spacing: -.01em;
        color: var(--crm-ink);
    }
    body.crm-app .crm-install-card__lead {
        margin: 0 0 14px;
        font-size: .95rem;
        line-height: 1.7;
        color: var(--crm-muted);
    }
    body.crm-app .crm-install-card__hint {
        margin: 0 0 12px;
        font-size: .92rem;
        line-height: 1.7;
        color: var(--crm-ink);
    }
    body.crm-app .crm-install-card__button {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 10px 18px;
        border: 0;
        border-radius: 14px;
        background: var(--crm-brand);
        color: #fff;
        font: inherit;
        font-weight: 700;
        cursor: pointer;
    }
    body.crm-app .crm-install-card__button:hover { filter: brightness(1.06); }
    body.crm-app .crm-install-card__steps {
        margin: 0 0 12px;
        padding-inline-start: 20px;
        font-size: .92rem;
        line-height: 1.9;
        color: var(--crm-ink);
    }
    body.crm-app .crm-install-card__note {
        margin: 0;
        font-size: .85rem;
        line-height: 1.7;
        color: var(--crm-muted);
    }
    body.crm-app .crm-install-card__note[hidden] { display: none; }
    body.crm-app .crm-install-card__close {
        position: absolute;
        inset-block-start: 12px;
        inset-inline-end: 12px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 30px;
        height: 30px;
        border: 0;
        border-radius: 999px;
        background: transparent;
        color: var(--crm-muted);
        font: inherit;
        font-size: 1.15rem;
        line-height: 1;
        cursor: pointer;
    }
    body.crm-app .crm-install-card__close:hover {
        background: var(--crm-chip);
        color: var(--crm-ink);
    }
    body.crm-app .crm-install-card__block { display: none; }
    body.crm-app .crm-install-card[data-state="android"] .crm-install-card__block[data-for="android"],
    body.crm-app .crm-install-card[data-state="desktop"] .crm-install-card__block[data-for="desktop"],
    body.crm-app .crm-install-card[data-state="ios"] .crm-install-card__block[data-for="ios"],
    body.crm-app .crm-install-card[data-state="generic"] .crm-install-card__block[data-for="generic"] {
        display: block;
    }
    @media (max-width: 575.98px) {
        body.crm-app .crm-install-card {
            gap: 12px;
            padding-block: 18px;
            padding-inline: 16px 48px;
        }
        body.crm-app .crm-install-card__icon {
            width: 44px;
            height: 44px;
            border-radius: 14px;
        }
    }
</style>
<section class="card crm-install-card" data-crm-pwa-card hidden aria-labelledby="crm-install-card-title">
    <img class="crm-install-card__icon" src="{{ asset('crm/icons/icon-192.png') }}" alt="" width="56" height="56">
    <div class="crm-install-card__body">
        <h2 class="crm-install-card__title" id="crm-install-card-title">{{ $pwaCard['title'] }}</h2>
        <p class="crm-install-card__lead">{{ $pwaCard['lead'] }}</p>

        <div class="crm-install-card__block" data-for="android">
            <p class="crm-install-card__hint">{{ $pwaCard['android_hint'] }}</p>
            <button type="button" class="crm-install-card__button" data-crm-pwa-install>
                <i class="fal fa-arrow-down-to-line" aria-hidden="true"></i>{{ $pwaCard['install_button'] }}
            </button>
        </div>

        <div class="crm-install-card__block" data-for="desktop">
            <p class="crm-install-card__hint">{{ $pwaCard['desktop_hint'] }}</p>
            <button type="button" class="crm-install-card__button" data-crm-pwa-install>
                <i class="fal fa-arrow-down-to-line" aria-hidden="true"></i>{{ $pwaCard['install_button'] }}
            </button>
        </div>

        <div class="crm-install-card__block" data-for="ios">
            <ol class="crm-install-card__steps">
                <li>{{ $pwaCard['ios_step1'] }}</li>
                <li>{{ $pwaCard['ios_step2'] }}</li>
                <li>{{ $pwaCard['ios_step3'] }}</li>
            </ol>
            <p class="crm-install-card__note" data-crm-pwa-safari-note hidden>{{ $pwaCard['ios_note'] }}</p>
        </div>

        <div class="crm-install-card__block" data-for="generic">
            <p class="crm-install-card__hint">{{ $pwaCard['generic_hint'] }}</p>
        </div>
    </div>
    <button type="button" class="crm-install-card__close" data-crm-pwa-dismiss aria-label="{{ $pwaCard['dismiss'] }}">&times;</button>
</section>
