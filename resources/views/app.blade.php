@php
    $siteSettings = app(\App\Services\SiteSettingCacheService::class)->all();
    $faviconUrl = !empty($siteSettings['site_favicon_url']) ? $siteSettings['site_favicon_url'] : asset('favicon.ico');
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title inertia>{{ $siteSettings['site_name'] ?? config('app.name', 'SITEMO NPP') }}</title>
        <link id="app-favicon" rel="icon" href="{{ $faviconUrl }}">
        <link id="app-apple-icon" rel="apple-touch-icon" href="{{ $faviconUrl }}">

        <!-- Theme Anti-FOUC -->
        <script>
            (function () {
                try {
                    var stored = localStorage.getItem('sitemo_theme');
                    var prefersDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
                    var isDark = stored === 'dark' || (stored !== 'light' && prefersDark);
                    document.documentElement.classList.toggle('dark', isDark);
                } catch (e) {}
            })();
        </script>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700,800&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @routes
        @vite(['resources/js/app.js', "resources/js/Pages/{$page['component']}.vue"])
        @inertiaHead
    </head>
    <body class="font-sans antialiased bg-[#F4F7FB] dark:bg-slate-950 text-slate-900 dark:text-slate-100 transition-colors duration-200">
        @inertia
    </body>
</html>
