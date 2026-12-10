<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('page-title', $pageTitle ?? 'Chat Business') · Chat Business by MadaCX</title>
    @include('sanad.layout.inc._meta', ['includeFavicon' => false])
    <link rel="icon" href="{{ asset('brand/chat-icon.png') }}" type="image/png">
    @include('sanad.layout.inc._css', ['includeFavicon' => false])
    {{-- Font Awesome Pro (Light/Solid/Regular/Brands) for the CRM area only --}}
    <link rel="stylesheet" href="{{ asset('admin/assets/css/fontawesome.min.css') }}">
    @yield('style')
    @include('crm.partials.theme')
    <link rel="stylesheet" href="{{ asset('brand/madacx.css') }}">
</head>
<body class="crm-app" data-pc-preset="preset-1" data-pc-sidebar-theme="light" data-pc-sidebar-caption="true" data-pc-direction="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}" data-pc-theme="light"><script>(function(){var t=localStorage.getItem('sanad-theme');if(t==='auto')t=matchMedia('(prefers-color-scheme: dark)').matches?'dark':'light';if(t==='color')t='light';if(t==='dark'||t==='light'){document.body.setAttribute('data-pc-theme',t);document.body.setAttribute('data-pc-sidebar-theme',t==='dark'?'dark':'light')}})();</script>
    <div class="loader-bg"><div class="loader-track"><div class="loader-fill"></div></div></div>
    @include('crm.partials.sidebar')
    @include('crm.partials.header')
    <main class="pc-container" id="main-content" tabindex="-1">
        <div class="pc-content">
            @yield('content')
            <div class="crm-footer__content d-flex flex-column align-items-start gap-2 mt-4">
                <h6 class="mb-0">{{ __('auth.Contact Us') }}</h6>
                <div>{{ __('auth.Email Address') }}: <a href="mailto:info@madacx.com" dir="ltr">info@madacx.com</a></div>
                <div>{{ __('auth.Phone Number') }}: <a href="tel:+201034857003" dir="ltr">01034857003</a></div>
                <hr class="w-100 my-2">
                <div class="w-100 text-center">{{ __('auth.by madaCX') }}</div>
            </div>
        </div>
    </main>
    @include('crm.partials.footer')
    @include('sanad.layout.inc._js')
    @include('sanad.layout.inc._js_custom')
    @yield('js')
</body>
</html>
