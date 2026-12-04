@php
    $errorType = $statusCode === 422 ? 'validation' : 'server';
@endphp
<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="description" content="{{ __('crm_errors.'.$errorType.'.description') }}">
    <title>{{ $statusCode }} · {{ __('crm_errors.'.$errorType.'.title') }} · Chat Business</title>
    <link rel="icon" href="{{ asset('brand/chat-icon.png') }}" type="image/png">
    <script>
        (function () {
            try {
                var theme = localStorage.getItem('sanad-theme');
                if (theme === 'auto') {
                    theme = matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
                }
                document.documentElement.dataset.theme = theme === 'dark' ? 'dark' : 'light';
            } catch (error) {}
        })();
    </script>
    <style>
        @font-face{font-family:Thmanya;src:url('{{ asset('brand/fonts/thmanya.woff2') }}') format('woff2');font-display:swap}
        :root{color-scheme:light;--error-bg:#f6f7fb;--error-card:#fff;--error-ink:#1f2a3d;--error-muted:#637087;--error-border:#e7ebf2;--error-soft:#edf1ff}
        [data-theme="dark"]{color-scheme:dark;--error-bg:#14151c;--error-card:#1b1d26;--error-ink:#f3f4f7;--error-muted:#a5aec0;--error-border:#303443;--error-soft:#242d4e}
        *{box-sizing:border-box}
        body{margin:0;min-height:100dvh;background:var(--error-bg);color:var(--error-ink);font-family:Thmanya,Arial,sans-serif}
        a,button{font:inherit}
        a:focus-visible,button:focus-visible{outline:3px solid #8293ff;outline-offset:5px}
        .error-shell{display:flex;flex-direction:column;min-height:100dvh;width:min(1080px,100%);margin:auto;padding:28px 24px;gap:32px}
        .error-brand{display:inline-flex;align-items:center;gap:12px;width:fit-content;color:var(--error-ink);text-decoration:none;direction:ltr}
        .error-brand img{width:48px;height:48px;object-fit:contain}
        .error-brand span{display:grid;gap:4px;font-size:17px;font-weight:700}
        .error-brand small{font-size:10px;font-weight:400;color:var(--error-muted)}
        .error-card{display:grid;grid-template-columns:1.2fr .8fr;margin-block:auto;overflow:hidden;border:1px solid var(--error-border);border-radius:24px;background:var(--error-card)}
        .error-copy{padding:clamp(28px,5vw,56px)}
        .error-eyebrow{display:inline-block;margin:0 0 24px;padding:8px 12px;border-radius:8px;background:var(--error-soft);font-size:12px;font-weight:700}
        h1{margin:0;font-size:clamp(27px,3.2vw,38px);line-height:1.5;text-wrap:balance}
        .error-description{margin:18px 0 28px;color:var(--error-muted);font-size:15px;line-height:1.95}
        .error-actions{display:flex;flex-wrap:wrap;gap:12px}
        .error-action{display:inline-flex;align-items:center;justify-content:center;min-height:48px;padding:12px 18px;border:1px solid var(--error-border);border-radius:10px;color:var(--error-ink);text-align:center;text-decoration:none;font-size:13px;font-weight:700}
        .error-action:hover{background:var(--error-soft)}
        .error-primary{background:#203df4;border-color:#203df4;color:#fff}
        .error-primary:hover{background:#1932d2}
        .error-hint{margin:24px 0 0;color:var(--error-muted);font-size:12px;line-height:1.9}
        .error-retry{display:inline-block;margin-top:16px;color:var(--error-ink);font-size:13px;text-underline-offset:4px}
        .error-visual{display:flex;flex-direction:column;align-items:center;justify-content:center;gap:12px;min-width:0;padding:40px 20px;background:#203df4;color:#fff}
        .error-visual img{width:58px;height:58px;object-fit:contain;margin-bottom:12px}
        .error-code{font-size:clamp(90px,11vw,144px);line-height:1;font-weight:700;letter-spacing:-.04em;font-variant-numeric:tabular-nums}
        .error-code-label{font-size:13px}
        footer{color:var(--error-muted);font-size:12px;text-align:center;line-height:1.8}
        @media(max-width:640px){.error-shell{padding:20px 16px;gap:24px}.error-card{grid-template-columns:1fr}.error-visual{grid-row:1;padding:26px 20px;gap:8px}.error-visual img{display:none}.error-code{font-size:80px}.error-copy{padding:28px 22px}.error-eyebrow{margin-bottom:16px}.error-action{flex:1 1 160px}}
    </style>
</head>
<body>
    <div class="error-shell">
        <header>
            <a class="error-brand" href="{{ route('crm.dashboard') }}">
                <img src="{{ asset('brand/blue-logo.png') }}" alt="">
                <span>Chat Business<small>by MadaCX</small></span>
            </a>
        </header>
        <main class="error-card" aria-labelledby="error-title">
            <div class="error-copy">
                <p class="error-eyebrow">{{ __('crm_errors.eyebrow') }}</p>
                <h1 id="error-title">{{ __('crm_errors.'.$errorType.'.title') }}</h1>
                <p class="error-description">{{ __('crm_errors.'.$errorType.'.description') }}</p>
                <div class="error-actions">
                    <a class="error-action error-primary" href="{{ route('crm.dashboard') }}">{{ __('crm_errors.home') }}</a>
                    <a class="error-action" id="error-back" href="{{ route('crm.dashboard') }}">{{ __('crm_errors.back') }}</a>
                </div>
                @if($statusCode === 500 && request()->isMethod('GET'))
                    <a class="error-retry" href="{{ request()->fullUrl() }}">{{ __('crm_errors.retry') }}</a>
                @endif
                <p class="error-hint">{{ __('crm_errors.'.$errorType.'.hint') }}</p>
            </div>
            <div class="error-visual">
                <img src="{{ asset('brand/chat-icon.png') }}" alt="">
                <span class="error-code-label">{{ __('crm_errors.code') }}</span>
                <span class="error-code" dir="ltr">{{ $statusCode }}</span>
            </div>
        </main>
        <footer>{{ __('crm_errors.footer') }}</footer>
    </div>
    <script>
        document.getElementById('error-back').addEventListener('click', function (event) {
            if (document.referrer && window.history.length > 1) {
                var previousUrl = new URL(document.referrer);
                if (previousUrl.origin === window.location.origin) {
                    event.preventDefault();
                    window.history.back();
                }
            }
        });
    </script>
</body>
</html>
