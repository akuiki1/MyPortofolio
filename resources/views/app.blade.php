<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="theme-color" content="#111827">

        <title inertia>{{ config('app.name', 'Laravel') }}</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

        {{-- Plausible: public pages only. Guests never see admin, and the owner's own
             visits are not worth counting. Set PLAUSIBLE_DOMAIN to switch it on. --}}
        @php($plausible = config('portfolio.analytics.domain'))
        @if ($plausible && auth()->guest() && ! request()->is('admin*'))
            <link rel="dns-prefetch" href="https://plausible.io">
            <script defer data-domain="{{ $plausible }}" src="{{ config('portfolio.analytics.script') }}"></script>
            <script>
                window.plausible = window.plausible || function () {
                    (window.plausible.q = window.plausible.q || []).push(arguments);
                };
            </script>
        @endif

        <!-- Scripts -->
        @routes
        @vite(['resources/js/app.js', "resources/js/Pages/{$page['component']}.vue"])
        @inertiaHead
    </head>
    <body class="font-sans antialiased">
        @inertia
    </body>
</html>
