<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ __('crm_subscription.page_title') }} · Chat Business</title>
    <link rel="icon" href="{{ asset('brand/chat-icon.png') }}" type="image/png">
    <link rel="stylesheet" href="{{ asset('admin/assets/css/fontawesome.min.css') }}">
    <script>
        (function(){try{var theme=localStorage.getItem('sanad-theme');if(theme==='auto')theme=matchMedia('(prefers-color-scheme: dark)').matches?'dark':'light';document.documentElement.dataset.theme=theme==='dark'?'dark':'light'}catch(error){}})();
    </script>
    <style>
        @font-face{font-family:Thmanya;src:url('{{ asset('brand/fonts/thmanya.woff2') }}') format('woff2');font-display:swap}
        :root{color-scheme:light;--renew-bg:#f6f7fb;--renew-card:#fff;--renew-ink:#1f2a3d;--renew-muted:#637087;--renew-border:#e7ebf2;--renew-blue:#203df4;--renew-soft:#edf1ff;--renew-field:#f8f9fc}
        [data-theme="dark"]{color-scheme:dark;--renew-bg:#14151c;--renew-card:#1b1d26;--renew-ink:#f3f4f7;--renew-muted:#a5aec0;--renew-border:#303443;--renew-blue:#8c9cff;--renew-soft:#242d4e;--renew-field:#20232f}
        *{box-sizing:border-box}
        body{margin:0;min-height:100dvh;background:var(--renew-bg);color:var(--renew-ink);font-family:Thmanya,sans-serif}
        button,a{font:inherit}
        a{color:var(--renew-blue)}
        a:focus-visible,button:focus-visible{outline:3px solid var(--renew-blue);outline-offset:5px}
        .renew-shell{display:flex;min-height:100dvh;flex-direction:column;width:min(1160px,100%);margin:auto;padding:30px 28px}
        .renew-header{display:flex;align-items:center;justify-content:space-between;gap:20px;padding-bottom:32px}
        .renew-brand{display:flex;align-items:center;gap:12px;direction:ltr}
        .renew-brand img{width:42px;height:42px;object-fit:contain}
        .renew-brand span{display:grid;gap:3px;font-size:17px;font-weight:700}
        .renew-brand small{color:var(--renew-muted);font-size:10px;font-weight:500}
        .renew-languages{display:flex;align-items:center;gap:10px}
        .renew-languages a{padding:8px 12px;border-radius:10px;color:var(--renew-muted);font-size:13px;text-decoration:none}
        .renew-languages a[aria-current="true"]{background:var(--renew-soft);color:var(--renew-blue)}
        .renew-card{display:grid;grid-template-columns:1.1fr .9fr;overflow:hidden;margin-block:auto;border:1px solid var(--renew-border);border-radius:28px;background:var(--renew-card)}
        .renew-copy{padding:clamp(28px,4vw,54px)}
        .renew-eyebrow{display:inline-flex;align-items:center;gap:8px;margin:0 0 22px;padding:8px 12px;border-radius:9px;background:var(--renew-soft);color:var(--renew-blue);font-size:12px;font-weight:700}
        h1{margin:0;max-width:480px;font-size:clamp(28px,3vw,39px);font-weight:700;line-height:1.45;text-wrap:balance}
        .renew-description{margin:18px 0 24px;color:var(--renew-muted);font-size:14px;line-height:1.95;text-wrap:pretty}
        .renew-details{display:grid;gap:12px;margin:0 0 26px;padding:17px 19px;border:1px solid var(--renew-border);border-radius:14px;background:var(--renew-field)}
        .renew-detail{display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:6px 16px;font-size:12px}
        .renew-detail dt{display:flex;align-items:center;gap:8px;color:var(--renew-muted)}
        .renew-detail dd{margin:0;font-variant-numeric:tabular-nums;overflow-wrap:anywhere}
        .renew-detail time{direction:ltr;unicode-bidi:isolate}
        .renew-actions{display:grid;gap:12px}
        .renew-primary,.renew-secondary{display:flex;min-height:50px;align-items:center;justify-content:center;gap:10px;padding:12px 16px;border:1px solid var(--renew-border);border-radius:12px;font-size:14px;font-weight:700;text-align:center;text-decoration:none}
        .renew-primary{border-color:#203df4;background:#203df4;color:#fff}
        .renew-primary:hover{background:#1932d2;color:#fff}
        .renew-secondary{background:var(--renew-card);color:var(--renew-ink)}
        .renew-secondary:hover{background:var(--renew-field)}
        .renew-hint{margin:12px 0 0;color:var(--renew-muted);font-size:11px;line-height:1.8}
        .renew-support-email{margin:22px 0 0;color:var(--renew-muted);font-size:12px;line-height:1.8}
        .renew-support-email a{display:inline-block;text-underline-offset:4px}
        .renew-pending{margin:0 0 18px;padding:12px 14px;border-inline-start:3px solid var(--renew-blue);border-radius:8px;background:var(--renew-soft);color:var(--renew-ink);font-size:13px;line-height:1.8}
        .renew-visual{display:flex;min-width:0;flex-direction:column;align-items:center;justify-content:center;gap:22px;overflow:hidden;padding:38px 28px;background:var(--renew-soft);text-align:center}
        .renew-illustration{position:relative;width:340px;max-width:100%;height:310px;direction:ltr}
        .renew-orbit{position:absolute;inset:24px;border:1px solid var(--renew-border);border-radius:50%}
        .renew-orbit::after{position:absolute;inset:24px;content:'';border:1px dashed var(--renew-border);border-radius:50%}
        .renew-window{position:absolute;top:67px;left:50%;width:230px;overflow:hidden;border:1px solid var(--renew-border);border-radius:17px;background:var(--renew-card);transform:translateX(-50%) rotate(-5deg)}
        .renew-window-head{display:flex;align-items:center;gap:4px;height:32px;padding:0 13px;border-bottom:1px solid var(--renew-border)}
        .renew-window-head span{width:5px;height:5px;border-radius:50%;background:var(--renew-border)}
        .renew-window-body{display:flex;gap:14px;padding:20px}
        .renew-window-logo{width:40px;height:40px;padding:7px;border-radius:12px;background:var(--renew-soft)}
        .renew-window-lines{display:grid;flex:1;gap:9px;align-content:center}
        .renew-window-lines span{height:7px;border-radius:8px;background:var(--renew-border)}
        .renew-window-lines span:last-child{width:66%}
        .renew-message{display:flex;align-items:center;gap:10px;margin:0 18px 13px;padding:11px;border-radius:10px;background:var(--renew-field)}
        .renew-message i{display:grid;width:25px;height:25px;place-items:center;border-radius:50%;background:var(--renew-soft);color:var(--renew-blue);font-size:10px}
        .renew-message span{height:6px;width:75%;border-radius:8px;background:var(--renew-border)}
        .renew-clock{position:absolute;top:29px;right:11px;display:grid;width:83px;height:83px;place-items:center;border:6px solid var(--renew-card);border-radius:50%;background:#203df4;color:#fff;animation:renew-float 4s ease-in-out infinite}
        .renew-clock svg{width:42px;height:42px}
        .renew-bubble{position:absolute;bottom:15px;left:9px;display:flex;align-items:center;gap:10px;padding:13px 15px;border:1px solid var(--renew-border);border-radius:15px;background:var(--renew-card);color:var(--renew-blue);font-size:12px;animation:renew-float 4s ease-in-out -2s infinite}
        .renew-bubble i{display:grid;width:32px;height:32px;place-items:center;border-radius:10px;background:var(--renew-soft);font-size:17px}
        .renew-spark{position:absolute;top:39px;left:29px;display:grid;width:31px;height:31px;place-items:center;border:1px solid var(--renew-border);border-radius:50%;background:var(--renew-card);color:var(--renew-blue);font-size:12px}
        .renew-visual h2{margin:0;font-size:24px;font-weight:700;line-height:1.6;text-wrap:balance}
        .renew-visual p{max-width:300px;margin:10px 0 0;color:var(--renew-muted);font-size:13px;line-height:1.9;text-wrap:pretty}
        .renew-benefits{display:flex;flex-wrap:wrap;justify-content:center;gap:16px;list-style:none;margin:6px 0 0;padding:0;color:var(--renew-muted);font-size:11px}
        .renew-benefits li{display:flex;align-items:center;gap:6px}
        .renew-benefits i{color:var(--renew-blue)}
        .renew-footer{display:flex;align-items:center;justify-content:space-between;gap:20px;padding-top:25px;color:var(--renew-muted);font-size:12px;line-height:1.8}
        .renew-footer p{margin:0;text-wrap:pretty}
        .renew-logout{display:inline-flex;align-items:center;gap:7px;border:0;padding:8px 0;background:transparent;color:var(--renew-muted);font-size:12px;white-space:nowrap;cursor:pointer;text-decoration:underline;text-underline-offset:4px}
        .renew-illustration.is-paused *{animation-play-state:paused}
        @keyframes renew-float{0%,100%{transform:translateY(0)}50%{transform:translateY(-8px)}}
        @media(max-width:850px){.renew-card{grid-template-columns:1fr}.renew-visual{order:-1;padding:24px;gap:12px}.renew-illustration{height:220px;width:280px}.renew-window{top:25px;width:205px}.renew-window-body{padding:12px}.renew-window-logo{width:32px;height:32px;padding:6px}.renew-window-head{height:25px}.renew-message{padding:8px;margin:0 14px 8px}.renew-message i{width:20px;height:20px}.renew-clock{width:65px;height:65px;top:9px;right:12px}.renew-clock svg{width:32px;height:32px}.renew-bubble{bottom:0;padding:9px 12px;font-size:11px}.renew-orbit{inset:0 30px}.renew-visual h2{font-size:20px}.renew-visual p,.renew-benefits{display:none}.renew-copy{padding:28px}.renew-eyebrow{margin-bottom:16px}.renew-header{padding-bottom:22px}}
        @media(max-width:480px){.renew-shell{padding:20px 16px}.renew-header{gap:12px}.renew-brand{gap:8px}.renew-brand span{font-size:14px}.renew-brand img{width:34px;height:34px}.renew-languages{gap:0}.renew-languages a{padding:7px 9px;font-size:11px}.renew-card{border-radius:20px}.renew-copy{padding:24px 20px}.renew-visual{padding:18px}.renew-visual h2{font-size:18px}.renew-footer{align-items:flex-start;flex-direction:column;gap:8px}.renew-primary,.renew-secondary{font-size:13px}.renew-detail{align-items:flex-start;flex-direction:column}}
        @media(prefers-reduced-motion:reduce){.renew-clock,.renew-bubble{animation:none}}
    </style>
</head>
<body>
    <div class="renew-shell">
        <header class="renew-header">
            <div class="renew-brand">
                <img src="{{ asset('brand/chat-icon.png') }}" alt="">
                <span>Chat Business<small>by MadaCX</small></span>
            </div>
            <nav class="renew-languages" aria-label="{{ __('auth.change language') }}">
                @foreach(config('laravellocalization.supportedLocales', []) as $localeCode => $localeData)
                    <a href="{{ route('crm.lang', $localeCode) }}" lang="{{ $localeCode }}"
                        @if(app()->getLocale() === $localeCode) aria-current="true" @endif>{{ $localeData['native'] ?? strtoupper($localeCode) }}</a>
                @endforeach
            </nav>
        </header>
        <main class="renew-card">
            <section class="renew-copy" aria-labelledby="renew-title">
                <p class="renew-eyebrow"><i class="fal fa-pause-circle" aria-hidden="true"></i>{{ __('crm_subscription.badge') }}</p>
                <h1 id="renew-title">{{ __('crm_subscription.expired_title') }}</h1>
                <p class="renew-description">{{ __('crm_subscription.description') }}</p>
                @if($renewalPending)
                    <p class="renew-pending" role="status">{{ __('crm_subscription.renewal_pending') }}</p>
                @endif
                <dl class="renew-details">
                    <div class="renew-detail">
                        <dt><i class="fal fa-calendar-alt" aria-hidden="true"></i>{{ __('crm_subscription.expired_on') }}</dt>
                        <dd><time datetime="{{ $subscription['ends_at'] }}">{{ $subscription['expires_label'] }}</time></dd>
                    </div>
                    <div class="renew-detail">
                        <dt><i class="fal fa-user-circle" aria-hidden="true"></i>{{ __('crm_subscription.account') }}</dt>
                        <dd dir="ltr">{{ $accountEmail }}</dd>
                    </div>
                </dl>
                <div class="renew-actions">
                    <a class="renew-primary" href="{{ $support['url'] }}">
                        <i class="{{ $support['via_whatsapp'] ? 'fab fa-whatsapp' : 'fal fa-envelope' }}" aria-hidden="true"></i>
                        {{ __('crm_subscription.contact_support') }}
                    </a>
                    <a class="renew-secondary" href="{{ route('crm.subscription.expired', ['check' => 1]) }}" aria-describedby="renew-hint">
                        <i class="fal fa-sync-alt" aria-hidden="true"></i>{{ __('crm_subscription.check_renewal') }}
                    </a>
                </div>
                <p class="renew-hint" id="renew-hint">{{ __('crm_subscription.renewal_hint') }}</p>
                @if($support['via_whatsapp'])
                    <p class="renew-support-email">{{ __('crm_subscription.support_email') }}<br><a href="mailto:{{ $support['email'] }}">{{ $support['email'] }}</a></p>
                @endif
            </section>
            <section class="renew-visual" aria-labelledby="renew-visual-title">
                <div class="renew-illustration" aria-hidden="true">
                    <div class="renew-orbit"></div>
                    <div class="renew-window">
                        <div class="renew-window-head"><span></span><span></span><span></span></div>
                        <div class="renew-window-body">
                            <img class="renew-window-logo" src="{{ asset('brand/chat-icon.png') }}" alt="">
                            <div class="renew-window-lines"><span></span><span></span></div>
                        </div>
                        <div class="renew-message"><i class="fal fa-user"></i><span></span></div>
                        <div class="renew-message"><i class="fal fa-comment-dots"></i><span></span></div>
                    </div>
                    <div class="renew-clock">
                        <svg viewBox="0 0 48 48" fill="none"><circle cx="24" cy="24" r="19" stroke="currentColor" stroke-width="2.5"/><path d="M24 12v12l8 5" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    </div>
                    <div class="renew-spark"><i class="fal fa-sparkles"></i></div>
                    <div class="renew-bubble"><i class="fal fa-comments"></i>{{ __('crm_subscription.visual_conversations') }}</div>
                </div>
                <div>
                    <h2 id="renew-visual-title">{{ __('crm_subscription.visual_title') }}</h2>
                    <p>{{ __('crm_subscription.visual_subtitle') }}</p>
                </div>
                <ul class="renew-benefits">
                    <li><i class="fal fa-users" aria-hidden="true"></i>{{ __('crm_subscription.visual_customers') }}</li>
                    <li><i class="fal fa-comments" aria-hidden="true"></i>{{ __('crm_subscription.visual_conversations') }}</li>
                    <li><i class="fal fa-chart-line" aria-hidden="true"></i>{{ __('crm_subscription.visual_growth') }}</li>
                </ul>
            </section>
        </main>
        <footer class="renew-footer">
            <p>{{ __('crm_subscription.encouragement') }}</p>
            <form method="POST" action="{{ route('crm.logout') }}">
                @csrf
                <button class="renew-logout" type="submit"><i class="fal fa-sign-out-alt" aria-hidden="true"></i>{{ __('auth.logout') }}</button>
            </form>
        </footer>
    </div>
    <script>
        (function(){
            var art=document.querySelector('.renew-illustration');
            if(!art)return;
            var inView=true;
            function updateMotion(){art.classList.toggle('is-paused',document.hidden||!inView)}
            if('IntersectionObserver' in window){new IntersectionObserver(function(entries){inView=entries[0].isIntersecting;updateMotion()}).observe(art)}
            document.addEventListener('visibilitychange',updateMotion);
            updateMotion();
        })();
    </script>
</body>
</html>
