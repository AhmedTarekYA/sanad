@php
    $isAr = app()->getLocale() === 'ar';
    $supportedLocales = config('laravellocalization.supportedLocales', []);
    $currentLocale = app()->getLocale();
    $brandName = $settings->website_name ?? 'Sanad';
    $loginLogo = isset($settings) && $settings->logo_header && file_exists(public_path('/storage/' . $settings->logo_header))
        ? showFile($settings->logo_header)
        : asset('brand/logo.svg');
    $panelLogo = isset($settings) && $settings->logo_header && file_exists(public_path('/storage/' . $settings->logo_header))
        ? showFile($settings->logo_header)
        : asset('brand/white-logo.png');
    $favicon = isset($settings) && $settings->favicon
        ? showFile($settings->favicon)
        : asset('brand/logo.svg');
    $arrowIcon = $isAr ? 'fa-arrow-left' : 'fa-arrow-right';
    $localeFlags = [
        'ar' => '<svg viewBox="0 0 24 16" aria-hidden="true"><rect width="24" height="16" rx="2" fill="#12734a"/><path d="M5 9.2h14M7 11.8h10" stroke="#fff" stroke-width="1.4" stroke-linecap="round"/></svg>',
        'en' => '<svg viewBox="0 0 24 16" aria-hidden="true"><rect width="24" height="16" rx="2" fill="#1f3a93"/><path d="M0 0l24 16M24 0L0 16" stroke="#fff" stroke-width="3"/><path d="M0 0l24 16M24 0L0 16" stroke="#d33" stroke-width="1.4"/><path d="M12 0v16M0 8h24" stroke="#fff" stroke-width="4"/><path d="M12 0v16M0 8h24" stroke="#d33" stroke-width="2"/></svg>',
    ];
@endphp
<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ $isAr ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $brandName }} | {{ __('auth.login') }}</title>
    <link rel="icon" href="{{ $favicon }}" type="image/svg+xml">
    <link rel="stylesheet" href="{{ asset('admin/login/css/fontawesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('admin/login/css/sanad-login.css') }}">
    <link rel="stylesheet" href="{{ asset('admin/assets/cssbundle/sweetalert2.min.css') }}">
    <link rel="stylesheet" href="{{ asset('admin/assets/vendor/toster/css/jquery.toast.css') }}">
    <link rel="stylesheet" href="{{ asset('admin/assets/vendor/jquery_validator/form_validator/theme-default.min.css') }}">
    <style>
        :root{--crm-blue:#2f6fed;--crm-blue-dark:#1f56d3;--crm-ink:#0f1f3d;--crm-muted:#7c879c;--crm-field:#eef3fb;--crm-border:#dce6f6;--crm-canvas:#fbfcff}
        *{box-sizing:border-box}
        html,body{min-height:100%;margin:0}
        body,body button,body input,body select,body textarea,body h1,body h2,body h3,body h4,body h5,body h6,body p,body span,body a,body label,body small{font-family:'Thmanya','IBM Plex Sans Arabic',sans-serif!important}
        body{color:var(--crm-ink);background:var(--crm-canvas);overflow-x:hidden}
        button,input{font:inherit}
        .crm-login{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1fr);min-height:100vh;min-height:100svh;background:var(--crm-canvas)}

        /* ---------- Form side ---------- */
        .crm-login__form{position:relative;z-index:2;display:flex;flex-direction:column;min-width:0;min-height:100vh;min-height:100svh;padding:clamp(18px,2.6vw,32px) clamp(20px,3.4vw,44px) clamp(18px,2.6vw,30px);background:var(--crm-canvas)}
        .crm-login__topbar{display:flex;align-items:center;justify-content:flex-end;gap:16px}
        .crm-login__lang{position:relative;z-index:6;flex:none}
        .crm-login__lang-toggle{display:inline-flex;align-items:center;gap:8px;min-height:38px;padding:0 12px;border:1px solid var(--crm-border);border-radius:999px;color:#3a4763;background:#fff;font-size:13px;font-weight:650;cursor:pointer;box-shadow:0 2px 10px rgba(22,45,90,.05);transition:border-color .2s,background .2s,transform .2s}
        .crm-login__lang-toggle:hover{border-color:#aabcf9;background:#f7f9ff;transform:translateY(-1px)}
        .crm-login__lang-toggle .flag{display:inline-flex;width:21px;height:14px;border-radius:3px;overflow:hidden;box-shadow:0 0 0 1px rgba(15,31,61,.08)}
        .crm-login__lang-toggle .flag svg{display:block;width:100%;height:100%}
        .crm-login__lang-toggle i.fa-chevron-down{font-size:9px;color:#8b97ac}
        .crm-login__lang-menu{position:absolute;top:calc(100% + 8px);inset-inline-end:0;display:none;min-width:172px;padding:6px;border:1px solid var(--crm-border);border-radius:14px;background:#fff;box-shadow:0 16px 36px rgba(18,35,73,.16)}
        .crm-login__lang-menu.is-open{display:block}
        .crm-login__lang-menu a{display:flex;align-items:center;gap:10px;padding:9px 10px;border-radius:9px;color:var(--crm-ink);font-size:14px;text-decoration:none}
        .crm-login__lang-menu a:hover,.crm-login__lang-menu a.is-active{color:var(--crm-blue);background:#eef2ff}
        .crm-login__lang-menu a .flag{display:inline-flex;width:22px;height:15px;border-radius:3px;overflow:hidden;box-shadow:0 0 0 1px rgba(15,31,61,.08)}
        .crm-login__lang-menu a .flag svg{display:block;width:100%;height:100%}
        .crm-login__lang-menu small{margin-inline-start:auto;color:#9aa5b8;font-size:11px;font-weight:700}

        .crm-login__body{display:flex;flex:1;align-items:center;justify-content:center;padding-block:clamp(22px,4vh,52px)}
        .crm-login__inner{width:100%;max-width:500px;animation:crm-rise .5s ease-out both}
        .crm-login__title{margin:0;color:var(--crm-ink);font-size:clamp(28px,2.8vw,36px);font-weight:800;line-height:1.3}
        .crm-login__subtitle{margin:10px 0 0;color:var(--crm-muted);font-size:15px;line-height:1.8}
        .crm-login__alert{margin:20px 0 0;padding:12px 14px;border:1px solid #f4c6ce;border-radius:12px;color:#9d2639;background:#fff5f6;font-size:14px;line-height:1.6}
        .crm-login__fields{display:grid;gap:16px;margin-top:28px}
        .crm-login__field label{display:block;margin-bottom:8px;color:#25334c;font-size:13px;font-weight:700}
        .crm-login__control{position:relative}
        .crm-login__control>i.crm-login__lead{position:absolute;inset-inline-start:18px;top:30px;transform:translateY(-50%);color:#7d89a1;font-size:17px;line-height:1;pointer-events:none;transition:color .2s}
        .crm-login__control input{display:block;width:100%;height:60px;padding-inline:48px;border:1px solid var(--crm-border);border-radius:12px;outline:0;color:#17243c;background:var(--crm-field);font-size:15px;text-align:start;transition:border-color .2s,box-shadow .2s,background .2s}
        .crm-login__control input::placeholder{color:#98a3b7}
        .crm-login__control input[type="password"]{letter-spacing:.12em}
        .crm-login__control:focus-within>i.crm-login__lead{color:var(--crm-blue)}
        .crm-login__control input:focus{border-color:#8ea5ff;background:#fff;box-shadow:0 0 0 4px rgba(47,111,237,.10)}
        .crm-login__control input.error{border-color:#dc6676!important;background-image:none!important;box-shadow:0 0 0 3px rgba(220,102,118,.10)}
        .crm-login__control .help-block.form-error{display:block;min-height:16px;margin:5px 0 0;padding:0;color:#b9364b;font-size:12px;line-height:16px;text-align:start}
        .crm-login__eye{position:absolute;inset-inline-end:10px;top:30px;transform:translateY(-50%);display:inline-flex;align-items:center;justify-content:center;width:40px;height:40px;border:0;border-radius:10px;color:#7d89a1;background:transparent;font-size:16px;cursor:pointer;transition:color .2s,background .2s}
        .crm-login__eye:hover{color:var(--crm-blue);background:#e4ecfb}

        .crm-login__row{display:flex;align-items:center;justify-content:space-between;gap:14px;margin-top:6px}
        .crm-login__remember{display:inline-flex;align-items:center;gap:9px;color:#44516a;font-size:14px;font-weight:600;cursor:pointer;user-select:none}
        .crm-login__remember input{width:18px;height:18px;margin:0;border-radius:5px;accent-color:var(--crm-blue);cursor:pointer}

        #loginSubmit{display:flex;align-items:center;justify-content:center;gap:11px;width:100%;min-height:60px;margin-top:22px;border:0;border-radius:12px;color:#fff;background:var(--crm-blue);font-size:16px;font-weight:700;cursor:pointer;box-shadow:0 12px 24px rgba(47,111,237,.26);transition:transform .2s,background .2s,box-shadow .2s}
        #loginSubmit:hover:not(:disabled){transform:translateY(-2px);background:var(--crm-blue-dark);box-shadow:0 16px 28px rgba(47,111,237,.32)}
        #loginSubmit:disabled{opacity:.72;cursor:wait;transform:none}
        #loginSubmit i{font-size:14px}

        .crm-login__footer{margin-top:auto;padding-top:22px;color:#8b96a9;font-size:12px;line-height:1.6;text-align:center}
        .crm-login__footer a{color:#586780;font-weight:700;text-decoration:none}
        .crm-login__footer a:hover{color:var(--crm-blue)}

        /* ---------- Blue panel ---------- */
        .crm-login__visual{position:relative;z-index:1;display:flex;flex-direction:column;justify-content:space-between;min-width:0;min-height:100vh;min-height:100svh;overflow:hidden;padding:clamp(30px,3.4vw,52px);padding-inline-start:clamp(64px,9vw,170px);color:#fff;background:linear-gradient(155deg,#0d2a83 0%,#1a49cf 52%,#2f6fed 100%)}
        .crm-login__visual::before,.crm-login__visual::after{position:absolute;z-index:1;top:50%;inset-inline-start:calc(-1 * var(--curve-w) / 2);width:var(--curve-w);height:150vh;content:"";transform:translateY(-50%);border-radius:50%;pointer-events:none}
        .crm-login__visual::before{--curve-w:276px;background:#8fb4ff}
        .crm-login__visual::after{--curve-w:270px;background:var(--crm-canvas)}
        .crm-login__visual-brand{position:relative;z-index:2;display:inline-flex;align-items:center;gap:12px;align-self:flex-start;min-width:0;font-size:19px;font-weight:750;letter-spacing:.2px}
        .crm-login__visual-logo{display:inline-flex;align-items:center;justify-content:center;flex:none;width:46px;height:46px;border-radius:14px;background:#fff;box-shadow:0 8px 22px rgba(5,20,60,.28)}
        .crm-login__visual-logo img{display:block;width:32px;height:32px;object-fit:contain}
        .crm-login__visual-copy{position:relative;z-index:2;max-width:460px;margin-block:auto;padding-block:clamp(28px,5vh,60px)}
        .crm-login__visual h2{margin:0;font-size:clamp(30px,3.2vw,46px);font-weight:800;line-height:1.28;text-wrap:balance;text-shadow:0 2px 16px rgba(7,22,53,.22)}
        .crm-login__visual h2 span{display:block;color:#a8c9ff}
        .crm-login__visual-description{max-width:420px;margin:18px 0 0;color:rgba(255,255,255,.9);font-size:16px;line-height:1.9}
        .crm-login__art{position:relative;z-index:2;align-self:center;width:100%;max-width:430px;border-radius:26px;overflow:hidden;box-shadow:0 26px 50px rgba(5,20,60,.34)}
        .crm-login__art img{display:block;width:100%;height:auto}
        .crm-login__art::after{position:absolute;inset:0;content:"";background:linear-gradient(180deg,rgba(20,60,170,.18) 0%,rgba(20,60,170,.02) 45%,rgba(13,42,131,.28) 100%)}
        .crm-login__deco{position:absolute;z-index:1;inset:0;overflow:hidden;pointer-events:none}
        .crm-login__deco i{position:absolute;display:block;border-radius:50%;background:rgba(255,255,255,.28)}
        .crm-login__deco i:nth-child(1){width:8px;height:8px;top:22%;inset-inline-end:16%}
        .crm-login__deco i:nth-child(2){width:5px;height:5px;top:31%;inset-inline-end:26%;background:rgba(168,201,255,.75)}
        .crm-login__deco i:nth-child(3){width:12px;height:12px;top:15%;inset-inline-end:34%;background:rgba(255,255,255,.14)}
        .crm-login__deco i:nth-child(4){width:6px;height:6px;bottom:34%;inset-inline-end:12%;background:rgba(168,201,255,.6)}
        .crm-login__deco i:nth-child(5){width:9px;height:9px;bottom:42%;inset-inline-end:30%;background:rgba(255,255,255,.2)}

        @keyframes crm-rise{from{opacity:0;transform:translateY(12px)}to{opacity:1;transform:translateY(0)}}

        @media (max-width:1180px){
            .crm-login__visual{padding-inline-start:clamp(54px,8vw,120px)}
            .crm-login__visual::before{--curve-w:236px}
            .crm-login__visual::after{--curve-w:230px}
        }
        @media (max-width:980px){
            .crm-login{grid-template-columns:minmax(0,1fr) minmax(0,.92fr)}
            .crm-login__visual{padding-inline-start:clamp(44px,7vw,90px)}
            .crm-login__visual::before{--curve-w:196px}
            .crm-login__visual::after{--curve-w:190px}
        }
        @media (max-width:820px){
            .crm-login{display:flex;flex-direction:column;min-height:100vh;min-height:100svh}
            .crm-login__visual{display:none}
            .crm-login__form{flex:1;min-height:100vh;min-height:100svh;padding:22px clamp(20px,6vw,44px) 24px}
        }
        @media (max-width:560px){
            .crm-login__title{font-size:27px}
            .crm-login__body{padding-block:26px}
            .crm-login__control input{height:56px}
            .crm-login__control>i.crm-login__lead,.crm-login__eye{top:28px}
            #loginSubmit{min-height:56px}
        }
        @media (prefers-reduced-motion:reduce){*,*::before,*::after{animation-duration:.01ms!important;animation-iteration-count:1!important;transition-duration:.01ms!important}}
    </style>
</head>
<body>
    <main class="crm-login">
        <section class="crm-login__form">
            <header class="crm-login__topbar">
                @if(!empty($supportedLocales))
                    <div class="crm-login__lang">
                        <button type="button" class="crm-login__lang-toggle" aria-expanded="false" aria-controls="crmLanguageMenu" aria-label="{{ __('auth.change language') }}">
                            <span class="flag">{!! $localeFlags[$currentLocale] ?? '<i class="fal fa-globe" aria-hidden="true"></i>' !!}</span>
                            <span>{{ $supportedLocales[$currentLocale]['native'] ?? strtoupper($currentLocale) }}</span>
                            <i class="fal fa-chevron-down" aria-hidden="true"></i>
                        </button>
                        <div class="crm-login__lang-menu" id="crmLanguageMenu">
                            @foreach($supportedLocales as $localeCode => $localeData)
                                <a href="{{ route('crm.lang', $localeCode) }}" class="{{ $currentLocale === $localeCode ? 'is-active' : '' }}">
                                    <span class="flag">{!! $localeFlags[$localeCode] ?? '<i class="fal fa-globe" aria-hidden="true"></i>' !!}</span>
                                    <span>{{ $localeData['native'] ?? strtoupper($localeCode) }}</span>
                                    <small>{{ strtoupper($localeCode) }}</small>
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endif
            </header>

            <div class="crm-login__body">
                <div class="crm-login__inner">
                    <h1 class="crm-login__title">{{ __('auth.welcomeback') }}</h1>
                    <p class="crm-login__subtitle">{{ __('auth.login_subtitle') }}</p>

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
                                    <i class="fal fa-envelope crm-login__lead" aria-hidden="true"></i>
                                    <input type="text" id="email" name="email" value="{{ old('email') }}"
                                           placeholder="{{ __('auth.placeholderEmail') }}"
                                           autocomplete="username" data-validation="required" autofocus>
                                </div>
                            </div>
                            <div class="crm-login__field">
                                <label for="password">{{ __('auth.password') }}</label>
                                <div class="crm-login__control">
                                    <i class="fal fa-lock crm-login__lead" aria-hidden="true"></i>
                                    <input type="password" id="password" name="password"
                                           placeholder="••••••••••••••••"
                                           autocomplete="current-password" data-validation="required">
                                    <button type="button" class="crm-login__eye" aria-pressed="false"
                                            aria-label="{{ __('auth.show_password') }}"
                                            data-show="{{ __('auth.show_password') }}"
                                            data-hide="{{ __('auth.hide_password') }}">
                                        <i class="fal fa-eye" aria-hidden="true"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                        <div class="crm-login__row">
                            <label class="crm-login__remember" for="remember">
                                <input type="checkbox" id="remember" name="remember" value="1" {{ old('remember') ? 'checked' : '' }}>
                                <span>{{ __('auth.rememberme') }}</span>
                            </label>
                        </div>
                        <button type="submit" id="loginSubmit">
                            <span>{{ __('auth.sign in') }}</span>
                            <i class="fal {{ $arrowIcon }}" aria-hidden="true"></i>
                        </button>
                    </form>
                </div>
            </div>

            <footer class="crm-login__footer">
                <span>© {{ date('Y') }} <a href="https://sanadcx.com" target="_blank" rel="noopener">{{ $brandName }}</a> — {{ $main_setting?->copyright_text ?? __('auth.All Rights Reserved.') }}</span>
            </footer>
        </section>

        <section class="crm-login__visual" aria-label="{{ $brandName }}">
            <div class="crm-login__deco" aria-hidden="true"><i></i><i></i><i></i><i></i><i></i></div>

            <div class="crm-login__visual-brand">
                <span class="crm-login__visual-logo">
                    <img src="{{ $panelLogo }}" alt="" onerror="this.onerror=null;this.src='{{ asset('brand/white-logo.png') }}';">
                </span>
                <span>{{ $brandName }}</span>
            </div>

            <div class="crm-login__visual-copy">
                <h2>{{ __('auth.login_hero_line1') }}<span>{{ __('auth.login_hero_line2') }}</span></h2>
                <p class="crm-login__visual-description">{{ __('auth.login_hero_description') }}</p>
            </div>

            <div class="crm-login__art">
                <img src="{{ asset('brand/crm-login.png') }}" alt="" aria-hidden="true">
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

            $('.crm-login__eye').on('click', function () {
                const button = $(this), input = $('#password'), show = input.attr('type') === 'password';
                input.attr('type', show ? 'text' : 'password');
                button.attr('aria-pressed', show ? 'true' : 'false')
                    .attr('aria-label', show ? button.data('hide') : button.data('show'));
                button.find('i').toggleClass('fa-eye', !show).toggleClass('fa-eye-slash', show);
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
                        button.prop('disabled', false).html('<span>' + @json(__('auth.sign in')) + '</span><i class="fal {{ $arrowIcon }}" aria-hidden="true"></i>');
                    });
            });
        });
    </script>
</body>
</html>
