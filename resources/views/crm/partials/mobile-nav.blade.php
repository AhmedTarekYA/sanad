@php
    $crmUser = auth('crm')->user();
    $currentRoute = Route::currentRouteName();

    /* Primary destinations: they live in the bottom bar. */
    $mobileTabs = [
        [
            'label' => __('auth.home'),
            'url' => route('crm.dashboard'),
            'icon' => 'fal fa-house',
            'active' => $currentRoute === 'crm.dashboard',
        ],
    ];

    if ($crmUser && $crmUser->canAccess('whatsapp_chat')) {
        $mobileTabs[] = [
            'label' => __('whatsapp_chat'),
            'url' => route('crm.whatsapp_chat'),
            'icon' => 'fal fa-comments',
            'active' => $currentRoute === 'crm.whatsapp_chat',
        ];
    }

    if ($crmUser && $crmUser->canAccess('crm_sales')) {
        $mobileTabs[] = [
            'label' => __('crm_sales'),
            'url' => route('crm.crm_sales.index'),
            'icon' => 'fal fa-cart-shopping',
            'active' => $currentRoute === 'crm.crm_sales.index',
        ];
    }

    /* Everything else goes into the "more" sheet, same order and same rules as the sidebar. */
    $mobileMore = [];

    if ($crmUser && $crmUser->canAccess('whatsapp_broadcasts')) {
        $mobileMore[] = [
            'label' => __('whatsapp_broadcasts'),
            'url' => route('crm.whatsapp_broadcasts'),
            'icon' => 'fal fa-bullhorn',
            'active' => $currentRoute === 'crm.whatsapp_broadcasts',
        ];
    }

    if ($crmUser && $crmUser->canAccess('whatsapp_chat')) {
        $mobileMore[] = [
            'label' => __('whatsapp_window.manage_title'),
            'url' => route('crm.whatsapp_chat.templates.manage'),
            'icon' => 'fal fa-file-lines',
            'active' => str_starts_with($currentRoute ?? '', 'crm.whatsapp_chat.templates.manage'),
        ];
    }

    if ($crmUser && $crmUser->canAccess('whatsapp_contacts')) {
        $mobileMore[] = [
            'label' => __('whatsapp_contacts'),
            'url' => route('crm.whatsapp_contacts'),
            'icon' => 'fal fa-address-book',
            'active' => $currentRoute === 'crm.whatsapp_contacts',
        ];
    }

    if ($crmUser && $crmUser->canAccess('whatsapp_labels')) {
        $mobileMore[] = [
            'label' => __('whatsapp_labels'),
            'url' => route('crm.whatsapp_labels'),
            'icon' => 'fal fa-tag',
            'active' => $currentRoute === 'crm.whatsapp_labels',
        ];
    }

    if ($crmUser && $crmUser->canAccess('whatsapp_quick_replies')) {
        $mobileMore[] = [
            'label' => __('whatsapp_quick_replies'),
            'url' => route('crm.whatsapp_quick_replies'),
            'icon' => 'fal fa-bolt',
            'active' => $currentRoute === 'crm.whatsapp_quick_replies',
        ];
    }

    if ($crmUser && $crmUser->canAccess('whatsapp_business_hours')) {
        $mobileMore[] = [
            'label' => __('whatsapp_business_hours'),
            'url' => route('crm.whatsapp_business_hours'),
            'icon' => 'fal fa-clock',
            'active' => $currentRoute === 'crm.whatsapp_business_hours',
        ];
    }

    if ($crmUser && $crmUser->canAccess('whatsapp_analytics')) {
        $mobileMore[] = [
            'label' => __('whatsapp_analytics'),
            'url' => route('crm.whatsapp_analytics'),
            'icon' => 'fal fa-chart-bar',
            'active' => $currentRoute === 'crm.whatsapp_analytics',
        ];
    }

    if ($crmUser && $crmUser->canAccess('ai_assistant')) {
        $mobileMore[] = [
            'label' => __('crm_ai.title'),
            'url' => route('crm.ai_assistant.index'),
            'img' => asset('brand/ai-icon.png'),
            'active' => str_starts_with($currentRoute ?? '', 'crm.ai_assistant.'),
        ];
    }

    if ($crmUser && $crmUser->canAccess('team')) {
        $mobileMore[] = [
            'label' => __('crm_team'),
            'url' => route('crm.team.index'),
            'icon' => 'fal fa-user-friends',
            'active' => str_starts_with($currentRoute ?? '', 'crm.team'),
        ];
    }

    if ($crmUser && $crmUser->canAccess('crm_offers')) {
        $mobileMore[] = [
            'label' => __('crm_offers.title'),
            'url' => route('crm.crm_offers.index'),
            'icon' => 'fal fa-gift',
            'active' => str_starts_with($currentRoute ?? '', 'crm.crm_offers.'),
        ];
    }

    if ($crmUser && $crmUser->canAccess('whatsapp_setup')) {
        $mobileMore[] = [
            'label' => __('whatsapp_setup'),
            'url' => route('crm.whatsapp_setup'),
            'icon' => 'fal fa-plug',
            'active' => $currentRoute === 'crm.whatsapp_setup',
        ];
    }

    if ($crmUser && $crmUser->role === 'admin') {
        $mobileMore[] = [
            'label' => __('users'),
            'url' => route('crm.users.index'),
            'icon' => 'fal fa-users',
            'active' => $currentRoute === 'crm.users.index',
        ];
    }

    $moreActive = false;
    foreach ($mobileMore as $moreItem) {
        if ($moreItem['active']) {
            $moreActive = true;
        }
    }
@endphp

{{-- Phone navigation: bottom tab bar + "more" sheet. Hidden from 1025px up; the desktop keeps the sidebar rail. --}}
<nav class="crm-tabbar mobile-bottom-nav" aria-label="{{ __('auth.sidebar') }}">
    @foreach($mobileTabs as $tab)
        <a href="{{ $tab['url'] }}" class="crm-tab{{ $tab['active'] ? ' is-active' : '' }}"@if($tab['active']) aria-current="page"@endif>
            <i class="{{ $tab['icon'] }}" aria-hidden="true"></i>
            <span>{{ $tab['label'] }}</span>
        </a>
    @endforeach
    <button type="button" class="crm-tab crm-tab-more{{ $moreActive ? ' is-active' : '' }}" id="crm-more-toggle"
            aria-expanded="false" aria-controls="crm-more-sheet">
        <i class="fal fa-ellipsis" aria-hidden="true"></i>
        <span>{{ __('whatsapp_more') }}</span>
    </button>
</nav>

<div class="crm-sheet-overlay" id="crm-more-overlay" hidden></div>

<div class="crm-sheet" id="crm-more-sheet" role="dialog" aria-modal="true" aria-labelledby="crm-more-title" hidden>
    <span class="crm-sheet-handle" aria-hidden="true"></span>
    <h4 class="crm-sheet-title" id="crm-more-title">{{ __('whatsapp_more') }}</h4>
    <div class="crm-sheet-grid">
        @foreach($mobileMore as $moreItem)
            <a href="{{ $moreItem['url'] }}" class="crm-sheet-item{{ $moreItem['active'] ? ' is-active' : '' }}">
                <span class="crm-sheet-icon">
                    @if(!empty($moreItem['img']))
                        <img src="{{ $moreItem['img'] }}" alt="" class="crm-sheet-img">
                    @else
                        <i class="{{ $moreItem['icon'] }}" aria-hidden="true"></i>
                    @endif
                </span>
                <span class="crm-sheet-label">{{ $moreItem['label'] }}</span>
            </a>
        @endforeach
    </div>
</div>

<style>
    /* Desktop and tablet keep the sidebar; nothing here is displayed above 1024px. */
    .crm-tabbar,
    .crm-sheet,
    .crm-sheet-overlay {
        display: none;
    }
    .pc-header .crm-mob-page-item {
        display: none;
    }

    @media (max-width: 1024px) {
        /* The drawer is gone on phones: the tab bar is the navigation. */
        .pc-sidebar.wb-crm-compact {
            display: none !important;
        }
        .pc-header .pc-h-item.pc-sidebar-popup {
            display: none !important;
        }
        .pc-header {
            min-height: 56px;
        }
        .pc-header .header-wrapper {
            min-height: 56px;
            padding-inline: 10px;
            gap: 4px;
        }
        .pc-header .pc-h-item {
            min-height: 50px;
        }
        .pc-header .pc-head-link {
            min-width: 30px;
            padding-inline: 3px;
        }
        .pc-header .user-avtar {
            width: 32px;
            height: 32px;
        }
        .pc-header .crm-subscription {
            padding: 5px 8px;
            gap: 6px;
        }
        .pc-header .crm-subscription > i {
            font-size: 15px;
        }
        .pc-header .crm-subscription-text > span {
            display: none;
        }
        .pc-header .crm-hide-mobile {
            display: none !important;
        }
        .pc-header .crm-mob-page-item {
            display: flex;
            align-items: center;
            min-width: 0;
            margin-inline-end: 6px;
        }
        .crm-mob-page {
            display: block;
            max-width: 34vw;
            font-size: 16px;
            font-weight: 800;
            color: inherit;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .pc-container {
            top: 56px;
            padding-bottom: calc(96px + env(safe-area-inset-bottom, 0px));
        }

        /* --- Phone typography ---
           The app bar carries the page title, so the page's own title heading is
           dropped (the subtitle under it stays), and headings inside the content
           drop from desktop sizes to phone sizes. */
        body.crm-app .pc-content > .row:first-child > [class*="col"]:first-child > h4:first-child,
        body.crm-app .pc-content > .row:first-child > [class*="col"]:first-child > h5:first-child,
        body.crm-app .pc-content .wa-rp-head .wa-rp-title {
            display: none;
        }
        body.crm-app .pc-content h4 {
            font-size: 1.15rem;
            line-height: 1.4;
        }
        body.crm-app .pc-content h5,
        body.crm-app .pc-content > .row > .col-12:first-child h5,
        body.crm-app .pc-content [id$="-root"] > .row > .col-12:first-child h5 {
            font-size: 1rem;
            line-height: 1.4;
        }
        .pc-footer {
            padding-bottom: calc(96px + env(safe-area-inset-bottom, 0px));
        }
        /* The chat screen measures the bottom nav itself (.mobile-bottom-nav) and
           sizes its inbox to fit above it, so it must not get the extra padding. */
        body.crm-app:has(#whats-chat-root) .pc-container {
            padding-bottom: 0;
        }

        /* Keep the tab targets clear of the iPhone home-indicator gesture area. */
        .crm-tabbar {
            position: fixed;
            inset-inline: 0;
            bottom: 0;
            z-index: 1030;
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            background: var(--crm-card, #fff);
            border-top: 1px solid var(--crm-border, #eef0f5);
            padding: 6px 4px calc(22px + env(safe-area-inset-bottom, 0px));
        }
        .crm-tab {
            position: relative;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 3px;
            min-height: 46px;
            padding: 4px 2px;
            border: 0;
            background: transparent;
            color: var(--crm-muted, #8a90a2) !important;
            font-family: inherit;
            font-size: 10.5px;
            font-weight: 600;
            line-height: 1.2;
            text-align: center;
            text-decoration: none;
            border-radius: 12px;
            -webkit-tap-highlight-color: transparent;
        }
        .crm-tab i {
            font-size: 19px;
        }
        .crm-tab span {
            max-width: 100%;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }
        .crm-tab.is-active {
            color: var(--crm-brand, #203df4) !important;
        }
        .crm-tab.is-active::before {
            content: '';
            position: absolute;
            top: -6px;
            width: 20px;
            height: 3px;
            border-radius: 0 0 4px 4px;
            background: currentColor;
        }
        .crm-tab:focus-visible {
            outline: 2px solid var(--crm-brand, #203df4);
            outline-offset: -2px;
        }

        .crm-sheet-overlay {
            display: block;
            position: fixed;
            inset: 0;
            z-index: 1040;
            background: rgba(9, 12, 26, .42);
            opacity: 0;
            transition: opacity .2s ease;
        }
        .crm-sheet-overlay.is-open {
            opacity: 1;
        }
        .crm-sheet-overlay[hidden] {
            display: none;
        }
        .crm-sheet {
            display: block;
            position: fixed;
            inset-inline: 0;
            bottom: 0;
            z-index: 1041;
            max-height: 82dvh;
            overflow-y: auto;
            padding: 10px 16px calc(18px + env(safe-area-inset-bottom));
            background: var(--crm-card, #fff);
            color: var(--crm-ink, #0b0c10);
            border-radius: 24px 24px 0 0;
            box-shadow: 0 -22px 60px -24px rgba(9, 12, 26, .55);
            transform: translateY(100%);
            transition: transform .24s ease;
        }
        .crm-sheet.is-open {
            transform: translateY(0);
        }
        .crm-sheet[hidden] {
            display: none;
        }
        .crm-sheet-handle {
            display: block;
            width: 44px;
            height: 5px;
            margin: 0 auto 14px;
            border-radius: 999px;
            background: var(--crm-track, #e4e7ef);
        }
        .crm-sheet-title {
            margin: 0 0 12px;
            font-size: 14px;
            font-weight: 800;
        }
        .crm-sheet-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 9px;
        }
        .crm-sheet-item {
            display: flex;
            align-items: center;
            gap: 10px;
            min-width: 0;
            padding: 11px;
            border-radius: 15px;
            background: var(--crm-chip, #f7f8fc);
            color: var(--crm-ink, #0b0c10) !important;
            font-size: 12px;
            font-weight: 700;
            text-decoration: none;
        }
        .crm-sheet-item.is-active {
            outline: 2px solid var(--crm-brand, #203df4);
            outline-offset: -2px;
        }
        .crm-sheet-icon {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 36px;
            height: 36px;
            flex: 0 0 36px;
            border-radius: 11px;
            background: rgba(32, 61, 244, .1);
            color: var(--crm-brand, #203df4);
            font-size: 15px;
        }
        .crm-sheet-img {
            width: 20px;
            height: 20px;
            object-fit: contain;
        }
        .crm-sheet-label {
            min-width: 0;
            overflow: hidden;
            line-height: 1.25;
            /* long names wrap to a second line on narrow phones instead of being cut */
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
        }
        body.crm-sheet-open {
            overflow: hidden;
        }
    }
</style>

<script>
    (function () {
        var toggle = document.getElementById('crm-more-toggle');
        var sheet = document.getElementById('crm-more-sheet');
        var overlay = document.getElementById('crm-more-overlay');

        if (!toggle || !sheet || !overlay) {
            return;
        }

        var closeTimer = null;

        function openSheet() {
            window.clearTimeout(closeTimer);
            sheet.hidden = false;
            overlay.hidden = false;
            document.body.classList.add('crm-sheet-open');
            toggle.setAttribute('aria-expanded', 'true');
            window.requestAnimationFrame(function () {
                sheet.classList.add('is-open');
                overlay.classList.add('is-open');
            });
            var firstItem = sheet.querySelector('a, button');
            if (firstItem) {
                firstItem.focus({ preventScroll: true });
            }
        }

        function closeSheet() {
            sheet.classList.remove('is-open');
            overlay.classList.remove('is-open');
            document.body.classList.remove('crm-sheet-open');
            toggle.setAttribute('aria-expanded', 'false');
            closeTimer = window.setTimeout(function () {
                sheet.hidden = true;
                overlay.hidden = true;
            }, 240);
        }

        toggle.addEventListener('click', function (event) {
            event.preventDefault();
            if (sheet.hidden) {
                openSheet();
            } else {
                closeSheet();
            }
        });

        overlay.addEventListener('click', closeSheet);

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && !sheet.hidden) {
                closeSheet();
                toggle.focus({ preventScroll: true });
            }
        });
    })();
</script>
