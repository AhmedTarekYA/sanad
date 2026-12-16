{{-- Chat Business CRM as an installable app (PWA).
     Included by resources/views/crm/layout.blade.php only, so the marketing website is untouched.
     Files it points at: public/crm/manifest.webmanifest, public/crm/pwa.js, public/sw.js,
     public/crm/offline.html and public/crm/icons/*. --}}
@php($crmPwaIsArabic = app()->getLocale() === 'ar')
<link rel="manifest" href="{{ asset('crm/manifest.webmanifest') }}">
<meta name="theme-color" content="#203df4">
<meta name="application-name" content="Chat Business">
<meta name="apple-mobile-web-app-title" content="Chat Business">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="mobile-web-app-capable" content="yes">
<link rel="apple-touch-icon" sizes="180x180" href="{{ asset('crm/icons/apple-touch-icon-180.png') }}">
<style>
    .crm-pwa-install {
        position: fixed;
        inset-block-end: 16px;
        inset-inline-end: 16px;
        z-index: 1055;
        display: flex;
        align-items: center;
        gap: 2px;
        padding: 4px;
        border-radius: 999px;
        background: var(--crm-card, #fff);
        border: 1px solid var(--crm-border, #e7e8ee);
        box-shadow: 0 16px 34px -20px rgba(11, 12, 16, .45);
    }
    .crm-pwa-install[hidden] { display: none; }
    .crm-pwa-install__button {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 9px 16px;
        border: 0;
        border-radius: 999px;
        background: var(--crm-brand, #203df4);
        color: #fff;
        font: inherit;
        font-size: .9rem;
        font-weight: 700;
        cursor: pointer;
    }
    .crm-pwa-install__button:hover { filter: brightness(1.06); }
    .crm-pwa-install__close {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 30px;
        height: 30px;
        border: 0;
        border-radius: 999px;
        background: transparent;
        color: var(--crm-muted, #6b7080);
        font: inherit;
        font-size: 1.1rem;
        line-height: 1;
        cursor: pointer;
    }
    .crm-pwa-install__close:hover { background: var(--crm-chip, #f1f2f5); color: var(--crm-ink, #0b0c10); }
    .crm-pwa-sheet {
        position: fixed;
        inset: 0;
        z-index: 1090;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 20px;
        background: rgba(11, 12, 16, .45);
    }
    .crm-pwa-sheet[hidden] { display: none; }
    .crm-pwa-sheet__card {
        width: 100%;
        max-width: 360px;
        padding: 24px 22px;
        border-radius: 20px;
        background: var(--crm-card, #fff);
        border: 1px solid var(--crm-border, #e7e8ee);
        color: var(--crm-ink, #0b0c10);
        text-align: center;
        box-shadow: 0 30px 60px -30px rgba(11, 12, 16, .55);
    }
    .crm-pwa-sheet__title { margin: 0 0 10px; font-size: 1.05rem; font-weight: 800; }
    .crm-pwa-sheet__body { margin: 0 0 18px; font-size: .95rem; line-height: 1.75; color: var(--crm-muted, #6b7080); }
    .crm-pwa-sheet__ok {
        padding: 10px 22px;
        border: 0;
        border-radius: 14px;
        background: var(--crm-brand, #203df4);
        color: #fff;
        font: inherit;
        font-weight: 700;
        cursor: pointer;
    }
</style>
@php
    $crmPwaStrings = [
        'install' => $crmPwaIsArabic ? 'تثبيت التطبيق' : 'Install app',
        'dismiss' => $crmPwaIsArabic ? 'إخفاء' : 'Dismiss',
        'iosTitle' => $crmPwaIsArabic ? 'أضف Chat Business للشاشة الرئيسية' : 'Add Chat Business to your home screen',
        'iosBody' => $crmPwaIsArabic
            ? 'من سفاري: دوس زر المشاركة (المربع اللي فيه سهم لفوق)، بعدين «إضافة إلى الشاشة الرئيسية»، بعدين «إضافة».'
            : 'In Safari: tap Share (the square with the up arrow), choose "Add to Home Screen", then tap "Add".',
        'gotIt' => $crmPwaIsArabic ? 'تمام' : 'Got it',
    ];
@endphp
<script>
    window.crmPwaStrings = {!! json_encode($crmPwaStrings, JSON_UNESCAPED_UNICODE) !!};
</script>
<script src="{{ asset('crm/pwa.js') }}" defer></script>
