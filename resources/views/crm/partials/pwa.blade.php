{{-- Chat Business CRM as an installable app (PWA).
     Included by resources/views/crm/layout.blade.php only, so the marketing website is untouched.
     Files it points at: public/crm/manifest.webmanifest, and the pwa script served by
     route crm.app_pwa_script (resources/crm/pwa.js),
     public/crm/offline.html and public/crm/icons/*. The install card itself is
     resources/views/crm/partials/pwa-install-card.blade.php, included by the dashboard. --}}
<link rel="manifest" href="{{ asset('crm/manifest.webmanifest') }}">
<meta name="theme-color" content="#203df4">
<meta name="application-name" content="Chat Business">
<meta name="apple-mobile-web-app-title" content="Chat Business">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="mobile-web-app-capable" content="yes">
<link rel="apple-touch-icon" sizes="180x180" href="{{ asset('crm/icons/apple-touch-icon-180.png') }}">
<script src="{{ route('crm.app_pwa_script', [], false) }}" defer></script>
