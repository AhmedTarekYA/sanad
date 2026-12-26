<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('page-title', $pageTitle ?? 'Chat Business') · Chat Business by MadaCX</title>
    @include('sanad.layout.inc._meta', ['includeFavicon' => false])
    <link rel="icon" href="{{ asset('brand/chat-icon.png') }}" type="image/png">
    @include('crm.partials.pwa')
    @include('sanad.layout.inc._css', ['includeFavicon' => false])
    {{-- Font Awesome Pro (Light/Solid/Regular/Brands) for the CRM area only --}}
    <link rel="stylesheet" href="{{ asset('admin/assets/css/fontawesome.min.css') }}">
    @include('crm.partials.push-notifications')
    @yield('style')
    @include('crm.partials.theme')
    <link rel="stylesheet" href="{{ asset('brand/madacx.css') }}">
</head>
<body class="crm-app" data-pc-preset="preset-1" data-pc-sidebar-theme="light" data-pc-sidebar-caption="true" data-pc-direction="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}" data-pc-theme="light"><script>(function(){var t=localStorage.getItem('sanad-theme');if(t==='auto')t=matchMedia('(prefers-color-scheme: dark)').matches?'dark':'light';if(t==='color')t='light';if(t==='dark'||t==='light'){document.body.setAttribute('data-pc-theme',t);document.body.setAttribute('data-pc-sidebar-theme',t==='dark'?'dark':'light')}})();</script>
    <div class="loader-bg"><div class="loader-track"><div class="loader-fill"></div></div></div>
    @php($mobilePageTitle = trim($__env->yieldContent('page-title')) ?: ($pageTitle ?? 'Chat Business'))
    @include('crm.partials.sidebar')
    @include('crm.partials.header', ['mobilePageTitle' => $mobilePageTitle])
    <main class="pc-container" id="main-content" tabindex="-1">
        <div class="pc-content">
            @yield('content')
        </div>
    </main>
    @include('crm.partials.footer')
    @include('crm.partials.mobile-nav')
    @include('sanad.layout.inc._js')
    @include('sanad.layout.inc._js_custom')
    @yield('js')
</body>
</html>
