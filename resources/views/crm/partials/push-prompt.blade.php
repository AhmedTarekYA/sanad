{{-- Dashboard notification gate. Included by resources/views/crm/dashboard.blade.php only, and
     only when Firebase is configured. Plain markup on purpose: the copy comes from
     App\Services\CRM\CrmPushPromptCopy and the behaviour from public/crm/push.js. --}}
<style>
    /* The page behind the gate is blurred and out of reach, never hidden, so the dashboard
       is still recognisable underneath. The gate itself is excluded: it is a sibling. */
    body.crm-push-gate .pc-header,
    body.crm-push-gate .pc-sidebar,
    body.crm-push-gate .pc-content > *:not(.crm-push-prompt) {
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
    .crm-push-prompt__check { display: inline-block; margin-top: 10px; border: 0; background: none; padding: 6px 10px; color: #203df4; font-size: .82rem; font-weight: 600; cursor: pointer; text-decoration: none; }
    .crm-push-prompt__check:hover { text-decoration: underline; }
    .crm-push-prompt__later:hover { color: #24305c; text-decoration: underline; }
    .crm-push-prompt__refresh { margin: 12px auto 0; max-width: 340px; font-size: .78rem; line-height: 1.7; color: #7b8794; }
    .crm-push-prompt__error { margin: 12px 0 0; font-size: .82rem; color: #d64545; }
    .crm-push-prompt__error[hidden], .crm-push-prompt__steps[hidden], .crm-push-prompt__later[hidden] { display: none; }
    .crm-push-prompt[data-mode="blocked"] .crm-push-prompt__primary,
    .crm-push-prompt[data-mode="ios"] .crm-push-prompt__primary,
    .crm-push-prompt[data-mode="unsupported"] .crm-push-prompt__primary { display: none; }
    .crm-push-prompt[data-mode="ask"] .crm-push-prompt__steps { display: none; }
    .crm-push-prompt[data-mode="blocked"] .crm-push-prompt__refresh,
    .crm-push-prompt[data-mode="ios"] .crm-push-prompt__refresh,
    .crm-push-prompt[data-mode="unsupported"] .crm-push-prompt__refresh { display: none; }
    body.crm-app[data-pc-theme="dark"] .crm-push-prompt__card { background: #151824; }
    body.crm-app[data-pc-theme="dark"] .crm-push-prompt__title { color: #f3f5ff; }
    body.crm-app[data-pc-theme="dark"] .crm-push-prompt__body { color: #a8b3c4; }
    body.crm-app[data-pc-theme="dark"] .crm-push-prompt__steps { background: #1d2233; color: #d8e0ff; }
    body.crm-app[data-pc-theme="dark"] .crm-push-prompt__hint { color: #a8b3c4; }
</style>

<div class="crm-push-prompt"
     data-crm-push-prompt
     data-mode="ask"
     data-copy-body="{{ $copy['body'] }}"
     data-copy-blocked-title="{{ $copy['blocked_title'] }}"
     data-copy-blocked-body="{{ $copy['blocked_body'] }}"
     data-copy-steps-title="{{ $copy['steps_title'] }}"
     data-copy-blocked-steps="{{ $copy['blocked_steps'] }}"
     data-copy-blocked-hint="{{ $copy['blocked_hint'] }}"
     data-copy-ios-title="{{ $copy['ios_title'] }}"
     data-copy-ios-body="{{ $copy['ios_body'] }}"
     data-copy-unsupported-title="{{ $copy['unsupported_title'] }}"
     data-copy-unsupported-body="{{ $copy['unsupported_body'] }}"
     data-copy-failed="{{ $copy['failed'] }}"
     data-copy-refresh-hint="{{ $copy['refresh_hint'] }}"
     hidden>
    <div class="crm-push-prompt__card" role="dialog" aria-modal="true" aria-labelledby="crm-push-prompt-title">
        <svg class="crm-push-prompt__art" viewBox="0 0 260 150" role="img" aria-label="{{ $copy['art_alt'] }}">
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
            <text x="204" y="118" text-anchor="middle" font-family="Segoe UI, Tahoma, sans-serif" font-size="17" font-weight="700" fill="#fff">1</text>
        </svg>

        <h2 class="crm-push-prompt__title" id="crm-push-prompt-title" data-crm-push-prompt-title>{{ $copy['title'] }}</h2>
        <p class="crm-push-prompt__body" data-crm-push-prompt-body>{{ $copy['body'] }}</p>

        <div class="crm-push-prompt__steps" data-crm-push-prompt-steps hidden>
            <strong data-crm-push-prompt-steps-title>{{ $copy['steps_title'] }}</strong>
            <span data-crm-push-prompt-steps-body>{{ $copy['blocked_steps'] }}</span>
            <span class="crm-push-prompt__hint" data-crm-push-prompt-steps-hint>{{ $copy['blocked_hint'] }}</span>
        </div>

        <button type="button" class="crm-push-prompt__primary" data-crm-push-prompt-enable>
            <i class="far fa-bell" aria-hidden="true"></i>
            <span>{{ $copy['enable'] }}</span>
        </button>

        <p class="crm-push-prompt__refresh" data-crm-push-prompt-refresh>{{ $copy['refresh_hint'] }}</p>

        <p class="crm-push-prompt__error" data-crm-push-prompt-error hidden></p>

        <a href="#crm-push-check" class="crm-push-prompt__check" data-crm-push-check-open>{{ __('Verify notifications') }}</a>

        <button type="button" class="crm-push-prompt__later" data-crm-push-prompt-later>{{ $copy['later'] }}</button>
    </div>
</div>
