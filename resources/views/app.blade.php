<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="theme-color" content="#1D2A68">
        <link rel="icon" href="/favicon.ico" sizes="any">
        <link rel="icon" type="image/png" href="/images/icon-192.png" sizes="192x192">
        <link rel="apple-touch-icon" href="/images/apple-touch-icon.png">

        {{-- With SSR on, @inertiaHead prints the page's tags (SeoHead.vue) and the block below is skipped. --}}
        @inertiaHead
        @if (empty($__inertiaSsrResponse))
        @php($seo = $page['props']['seo'] ?? \App\Support\Seo::defaults())
        {{-- Search and sharing tags, rendered here so crawlers see them without running JavaScript.
             The "inertia" attributes let SeoHead.vue replace them on client-side navigation. --}}
        <title inertia>{{ $seo['full_title'] }}</title>
        <meta name="description" content="{{ $seo['description'] }}" inertia="description">
        <meta name="robots" content="{{ $seo['robots'] }}" inertia="robots">
        <link rel="canonical" href="{{ $seo['canonical'] }}" inertia="canonical">
        <meta property="og:site_name" content="{{ $seo['site_name'] }}" inertia="og:site_name">
        <meta property="og:type" content="{{ $seo['type'] }}" inertia="og:type">
        <meta property="og:title" content="{{ $seo['full_title'] }}" inertia="og:title">
        <meta property="og:description" content="{{ $seo['description'] }}" inertia="og:description">
        <meta property="og:url" content="{{ $seo['canonical'] }}" inertia="og:url">
        <meta property="og:image" content="{{ $seo['image'] }}" inertia="og:image">
        <meta property="og:locale" content="en_ZM" inertia="og:locale">
        <meta name="twitter:card" content="summary_large_image" inertia="twitter:card">
        <meta name="twitter:title" content="{{ $seo['full_title'] }}" inertia="twitter:title">
        <meta name="twitter:description" content="{{ $seo['description'] }}" inertia="twitter:description">
        <meta name="twitter:image" content="{{ $seo['image'] }}" inertia="twitter:image">
        @foreach ($seo['json_ld'] ?? [] as $i => $ld)
            <script type="application/ld+json" inertia="ld-{{ $i }}">{!! json_encode($ld, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
        @endforeach
        @endif

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=montserrat:600,700,800|plus-jakarta-sans:400,500,600,700&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @routes
        @vite(['resources/js/app.js', "resources/js/Pages/{$page['component']}.vue"])
    </head>
    <body class="font-sans antialiased">
        @inertia
    </body>
</html>
