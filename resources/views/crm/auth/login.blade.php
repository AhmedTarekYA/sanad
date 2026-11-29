@php
    $isAr = app()->getLocale() === 'ar';
    $supportedLocales = config('laravellocalization.supportedLocales', []);
    $currentLocale = app()->getLocale();
    $loginLogo = asset('brand/chat-icon.png');
@endphp
<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ $isAr ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Chat Business | {{ __('auth.login') }}</title>
    <link rel="icon" href="{{ asset('brand/chat-icon.png') }}" type="image/png" sizes="any">
    <link rel="stylesheet" href="{{ asset('admin/login/css/fontawesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('admin/login/css/sanad-login.css') }}">
    <link rel="stylesheet" href="{{ asset('admin/assets/cssbundle/sweetalert2.min.css') }}">
    <link rel="stylesheet" href="{{ asset('admin/assets/vendor/toster/css/jquery.toast.css') }}">
    <link rel="stylesheet" href="{{ asset('admin/assets/vendor/jquery_validator/form_validator/theme-default.min.css') }}">
    <style>
        :root{--crm-brand:#1c42f2;--crm-brand-dark:#1738d2;--crm-ink:#14213a;--crm-muted:#73809a;--crm-border:#dce4f1}
        *{box-sizing:border-box}
        html,body{min-height:100%;margin:0}
        body,body button,body input,body select,body textarea,body h1,body h2,body h3,body h4,body h5,body h6,body p,body span,body a,body label,body small{font-family:'Thmanya','IBM Plex Sans Arabic',sans-serif!important}
        body{color:var(--crm-ink);background:#f5f7fb;overflow-x:hidden}
        button,input{font:inherit}
        .crm-login{display:grid;grid-template-columns:minmax(420px,.78fr) minmax(0,1.22fr);min-height:100vh;min-height:100svh}
        .crm-login__panel{position:relative;z-index:0;isolation:isolate;display:flex;flex-direction:column;min-width:0;padding:clamp(28px,5vw,72px);background:#fff;animation:crm-panel-in .55s ease-out both}
        .crm-login__panel::before,.crm-login__panel::after{position:absolute;z-index:0;content:"";border:1px solid rgba(28,66,242,.07);border-radius:50%;pointer-events:none}
        .crm-login__panel::before{width:300px;height:300px;top:14%;inset-inline-end:-186px;animation:crm-form-orbit 18s ease-in-out infinite alternate}
        .crm-login__panel::after{width:190px;height:190px;bottom:10%;inset-inline-start:-118px;border-color:rgba(28,66,242,.055);animation:crm-form-orbit 14s ease-in-out infinite alternate-reverse}
        .crm-login__panel-header,.crm-login__content,.crm-login__footer{position:relative;z-index:1}
        .crm-login__panel-header{display:flex;align-items:center;justify-content:space-between;gap:20px;width:100%;max-width:560px;margin-inline:auto}
        .crm-login__brand{display:inline-flex;align-items:center;gap:12px;color:var(--crm-ink);text-decoration:none}
        .crm-login__brand img{display:block;width:46px;height:46px;padding:2px;border-radius:50%;background:#fff;object-fit:contain;box-shadow:0 3px 12px rgba(22,45,90,.12)}
        .crm-login__brand-copy{display:grid;gap:2px;font-size:16px;font-weight:750;line-height:1.2}
        .crm-login__brand-copy small{color:var(--crm-muted);font-size:11px;font-weight:600}
        .crm-login__lang{position:relative;z-index:5}
        .crm-login__lang-toggle{display:inline-flex;align-items:center;gap:8px;min-height:40px;padding:0 13px;border:1px solid var(--crm-border);border-radius:999px;color:#34425b;background:#fff;font-size:13px;font-weight:650;cursor:pointer;transition:border-color .2s,background .2s,transform .2s}
        .crm-login__lang-toggle:hover{border-color:#aabcf9;background:#f7f9ff;transform:translateY(-1px)}
        .crm-login__lang-toggle i:last-child{font-size:10px}
        .crm-login__lang-menu{position:absolute;top:calc(100% + 8px);inset-inline-end:0;display:none;min-width:170px;padding:6px;border:1px solid var(--crm-border);border-radius:14px;background:#fff;box-shadow:0 14px 35px rgba(18,35,73,.15)}
        .crm-login__lang-menu.is-open{display:block}
        .crm-login__lang-menu a{display:flex;align-items:center;justify-content:space-between;gap:14px;padding:10px 11px;border-radius:9px;color:var(--crm-ink);font-size:14px;text-decoration:none}
        .crm-login__lang-menu a:hover,.crm-login__lang-menu a.is-active{color:var(--crm-brand);background:#eef2ff}
        .crm-login__lang-menu small{color:#94a0b2;font-size:11px;font-weight:700}
        .crm-login__content{width:100%;max-width:440px;margin:auto;padding-block:48px 34px}
        .crm-login h1{margin:0;color:#15223c;font-size:clamp(30px,3vw,38px);font-weight:760;line-height:1.3}
        .crm-login__subtitle{margin:9px 0 0;color:var(--crm-muted);font-size:15px;line-height:1.8}
        .crm-login__alert{margin:22px 0 0;padding:12px 14px;border:1px solid #f4c6ce;border-radius:12px;color:#9d2639;background:#fff5f6;font-size:14px;line-height:1.6}
        .crm-login__fields{display:grid;gap:16px;margin-top:30px}
        .crm-login__field label{display:block;margin-bottom:8px;color:#25334c;font-size:13px;font-weight:700}
        .crm-login__control{position:relative;min-height:82px}
        .crm-login__control>i{position:absolute;inset-inline-start:17px;top:28px;transform:translateY(-50%);color:#74819b;font-size:16px;line-height:1;pointer-events:none;transition:color .2s}
        .crm-login__control input{display:block;width:100%;height:56px;padding:0 46px;border:1px solid var(--crm-border);border-radius:13px;outline:0;color:#17243c;background:#f9faff;font-size:15px;transition:border-color .2s,box-shadow .2s,background .2s}
        .crm-login__control input::placeholder{color:#98a3b7}
        .crm-login__control:focus-within>i{color:var(--crm-brand)}
        .crm-login__control input:focus{border-color:#8ea5ff;background:#fff;box-shadow:0 0 0 4px rgba(28,66,242,.10)}
        .crm-login__control input.error{border-color:#dc6676!important;background-image:none!important;box-shadow:0 0 0 3px rgba(220,102,118,.10)}
        .crm-login__control .help-block.form-error{display:block;min-height:16px;margin:5px 0 0;padding:0;color:#b9364b;font-size:12px;line-height:16px;text-align:start}
        #loginSubmit{display:flex;align-items:center;justify-content:center;gap:11px;width:100%;min-height:56px;margin-top:18px;border:0;border-radius:13px;color:#fff;background:var(--crm-brand);font-size:15px;font-weight:700;cursor:pointer;box-shadow:0 10px 20px rgba(28,66,242,.20);transition:transform .2s,background .2s,box-shadow .2s}
        #loginSubmit:hover:not(:disabled){transform:translateY(-2px);background:var(--crm-brand-dark);box-shadow:0 14px 24px rgba(28,66,242,.26)}
        #loginSubmit:disabled{opacity:.72;cursor:wait;transform:none}
        .crm-login__footer{width:100%;max-width:560px;margin:0 auto;color:#8b96a9;font-size:12px;text-align:center}
        .crm-login__footer-brand{color:#586780;font-weight:700}
        .crm-login__visual{position:relative;z-index:2;display:flex;flex-direction:column;justify-content:space-between;min-width:0;min-height:100vh;min-height:100svh;padding:clamp(28px,5vw,64px);overflow:visible;color:#fff;background:#122752;isolation:isolate}
        .crm-login__visual::before{position:absolute;z-index:-1;top:-10%;inset-inline-start:-20px;width:clamp(160px,14vw,220px);height:120%;content:"";border-radius:50%;background:#fff;box-shadow:0 0 0 10px rgba(196,216,255,.82);pointer-events:none}
        .crm-login__visual-photo{position:absolute;z-index:-3;inset:0;width:100%;height:100%;object-fit:cover;object-position:72% center;animation:crm-photo-drift 24s ease-in-out infinite alternate}
        .crm-login__visual-shade{position:absolute;z-index:-2;inset:0;background:rgba(8,25,62,.42)}
        .crm-login__visual-copy{width:min(100%,440px);margin-block:auto;margin-inline-start:auto;padding-block:72px 34px;text-shadow:0 2px 14px rgba(7,22,53,.55)}
        .crm-login__visual h2{max-width:440px;margin:0;font-size:clamp(30px,4vw,48px);font-weight:750;line-height:1.28;text-wrap:balance}
        .crm-login__visual-description{max-width:420px;margin:18px 0 0;color:rgba(255,255,255,.95);font-size:16px;line-height:1.9;text-wrap:pretty}
        @keyframes crm-panel-in{from{opacity:0;transform:translateY(12px)}to{opacity:1;transform:translateY(0)}}
        @keyframes crm-photo-drift{from{transform:scale(.96)}to{transform:scale(.99) translateX(-.3%)}}
        @keyframes crm-form-orbit{from{transform:translate3d(0,0,0) rotate(0deg)}to{transform:translate3d(-9px,14px,0) rotate(8deg)}}
        @media (max-width:1000px){.crm-login{grid-template-columns:minmax(360px,.95fr) minmax(0,1.05fr)}.crm-login__panel{padding:34px}.crm-login__visual{padding:38px}}
        @media (max-width:760px){
            .crm-login{display:flex;flex-direction:column;min-height:100vh;min-height:100svh}
            .crm-login__panel{order:1;min-height:72svh;padding:24px clamp(22px,7vw,54px) 25px}
            .crm-login__panel-header{max-width:480px}
            .crm-login__content{padding-block:40px 30px}
            .crm-login__visual{order:2;z-index:0;min-height:300px;padding:24px clamp(22px,7vw,54px);overflow:hidden}
            .crm-login__visual::before{display:none}
            .crm-login__visual-copy{margin-inline-start:0}
            .crm-login__visual-copy{padding-block:32px 22px}
            .crm-login__visual h2{font-size:30px}
            .crm-login__visual-description{margin-top:10px;font-size:14px}
        }
        @media (max-width:420px){
            .crm-login__brand img{width:40px;height:40px}
            .crm-login__panel-header{gap:10px}
            .crm-login__lang-toggle{min-height:38px;padding-inline:10px}
            .crm-login__content{padding-block:34px 26px}
        }
        @media (prefers-reduced-motion:reduce){*,*::before,*::after{animation-duration:.01ms!important;animation-iteration-count:1!important;scroll-behavior:auto!important;transition-duration:.01ms!important}}
    </style>
</head>
<body>
    <main class="crm-login">
        <section class="crm-login__panel">
            <header class="crm-login__panel-header">
                <a class="crm-login__brand" href="{{ route('crm.login') }}" aria-label="Chat Business by MadaCX">
                    <img src="{{ $loginLogo }}" alt="">
                    <span class="crm-login__brand-copy">Chat Business<small>by MadaCX</small></span>
                </a>
                @if(!empty($supportedLocales))
                    <div class="crm-login__lang">
                        <button type="button" class="crm-login__lang-toggle" aria-expanded="false" aria-controls="crmLanguageMenu">
                            <i class="fal fa-globe" aria-hidden="true"></i>
                            <span>{{ $supportedLocales[$currentLocale]['native'] ?? strtoupper($currentLocale) }}</span>
                            <i class="fal fa-chevron-down" aria-hidden="true"></i>
                        </button>
                        <div class="crm-login__lang-menu" id="crmLanguageMenu">
                            @foreach($supportedLocales as $localeCode => $localeData)
                                <a href="{{ route('crm.lang', $localeCode) }}" class="{{ $currentLocale === $localeCode ? 'is-active' : '' }}">
                                    <span>{{ $localeData['native'] ?? strtoupper($localeCode) }}</span>
                                    <small>{{ strtoupper($localeCode) }}</small>
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endif
            </header>

            <div class="crm-login__content">
                <h1>{{ __('auth.welcomeback') }}</h1>
                <p class="crm-login__subtitle">{{ $isAr ? 'سجّل الدخول إلى حسابك.' : 'Sign in to your account.' }}</p>

                @if(session('error'))
                    <div class="crm-login__alert" role="alert">{{ session('error') }}</div>
                @endif
                @if($errors->any())
                    <div class="crm-login__alert" role="alert">{{ $errors->first() }}</div>
                @endif

                <form id="loginForm" action="{{ route('crm.login.attempt') }}" method="POST">
                    @csrf
                    <div class="crm-login__fields">
                        <div class="crm-login__field">
                            <label for="email">{{ __('auth.email') }}</label>
                            <div class="crm-login__control">
                                <i class="fal fa-envelope" aria-hidden="true"></i>
                                <input type="text" id="email" name="email" value="{{ old('email') }}"
                                       placeholder="{{ __('auth.placeholderEmail') }}"
                                       autocomplete="username" data-validation="required">
                            </div>
                        </div>
                        <div class="crm-login__field">
                            <label for="password">{{ __('auth.password') }}</label>
                            <div class="crm-login__control">
                                <i class="fal fa-lock" aria-hidden="true"></i>
                                <input type="password" id="password" name="password"
                                       placeholder="••••••••••••••••"
                                       autocomplete="current-password" data-validation="required">
                            </div>
                        </div>
                    </div>
                    <button type="submit" id="loginSubmit">
                        <span>{{ __('auth.sign in') }}</span>
                        <i class="fal fa-arrow-left" aria-hidden="true"></i>
                    </button>
                </form>
            </div>

            <footer class="crm-login__footer">
                <span>{{ $main_setting->copyright_text ?? __('auth.All Rights Reserved.') }}</span>
                <span> · © {{ date('Y') }} · </span>
                <span class="crm-login__footer-brand">MadaCX</span>
            </footer>
        </section>

        <section class="crm-login__visual" aria-label="{{ $isAr ? 'خلفية صفحة تسجيل الدخول' : 'Login page background' }}">
            <img class="crm-login__visual-photo" src="{{ asset('brand/crm-login.png') }}" alt="" aria-hidden="true">
            <div class="crm-login__visual-shade" aria-hidden="true"></div>
            <div class="crm-login__visual-copy">
                <h2>{{ $isAr ? 'تواصل أفضل مع عملائك.' : 'Better conversations with your customers.' }}</h2>
                <p class="crm-login__visual-description">{{ $isAr ? 'كل محادثاتك في مساحة واحدة.' : 'Every conversation, in one place.' }}</p>
            </div>
        </section>
    </main>

    <script src="{{ asset('admin/assets/js/plugins.js') }}"></script>
    <script src="{{ asset('admin/assets/js/bundle/sweetalert2.bundle.js') }}"></script>
    <script src="{{ asset('admin/assets/vendor/toster/js/jquery.toast.js') }}"></script>
    <script src="{{ asset('admin/assets/js/custom.js') }}"></script>
    <script src="{{ asset('admin/assets/vendor/jquery_validator/form_validator/jquery.form-validator.min.js') }}"></script>
    <script>
        $(function () {
            $.validate({ ignore: 'input[type=hidden]', modules: 'date, security', lang: @json(app()->getLocale()), validateOnEvent: true });

            $('.crm-login__lang-toggle').on('click', function (event) {
                event.stopPropagation();
                const menu = $('#crmLanguageMenu'), open = menu.toggleClass('is-open').hasClass('is-open');
                $(this).attr('aria-expanded', open ? 'true' : 'false');
            });

            $(document).on('click', function (event) {
                if (!$(event.target).closest('.crm-login__lang').length) {
                    $('#crmLanguageMenu').removeClass('is-open');
                    $('.crm-login__lang-toggle').attr('aria-expanded', 'false');
                }
            });

            function firstError(xhr) {
                if (xhr.responseJSON && xhr.responseJSON.errors) {
                    return Object.values(xhr.responseJSON.errors)[0][0];
                }
                return @json(__('auth.generic validation error'));
            }

            $(document).on('submit', '#loginForm', function (event) {
                event.preventDefault();
                const form = $(this), button = $('#loginSubmit');
                button.prop('disabled', true).html('<span>' + @json(__('auth.wait')) + '</span><i class="fal fa-spinner fa-spin" aria-hidden="true"></i>');
                $.ajax({ url: form.attr('action'), data: form.serialize(), type: 'POST', dataType: 'json' })
                    .done(function (result) {
                        if (result.code === 200 && result.data && result.data.url) {
                            window.location.href = result.data.url;
                        } else {
                            warningToster(@json(__('auth.an error occurred')), result.message || @json(__('auth.generic validation error')));
                        }
                    })
                    .fail(function (xhr) {
                        warningToster(@json(__('auth.an error occurred')), firstError(xhr));
                    })
                    .always(function () {
                        button.prop('disabled', false).html('<span>' + @json(__('auth.sign in')) + '</span><i class="fal fa-arrow-left" aria-hidden="true"></i>');
                    });
            });

        });
    </script>
</body>
</html>
