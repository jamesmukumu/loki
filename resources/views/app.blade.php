<!DOCTYPE html>
@php
    $themePreference = in_array(request()->cookie('loki-theme'), ['light', 'dark', 'system'], true)
        ? request()->cookie('loki-theme') : 'system';
@endphp
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="{{ $themePreference === 'dark' ? 'dark' : '' }}" style="color-scheme: {{ $themePreference === 'dark' ? 'dark' : 'light' }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
        <link rel="alternate icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
        <link rel="apple-touch-icon" href="{{ asset('favicon.svg') }}">

        <script>
            (() => {
                const storedTheme = @json($themePreference);
                const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
                const dark = storedTheme === 'dark' || (storedTheme === 'system' && prefersDark);
                document.documentElement.classList.toggle('dark', dark);
                document.documentElement.style.colorScheme = dark ? 'dark' : 'light';
            })();
        </script>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @routes
        @viteReactRefresh
        @vite(['resources/js/app.jsx', "resources/js/Pages/{$page['component']}.jsx"])
        @inertiaHead
        @unless($__inertiaSsrResponse ?? null)
            @if($page['component'] === 'Welcome')
                @php
                    $seo = $page['props']['seo'];
                    $organization = [
                        '@context' => 'https://schema.org',
                        '@type' => 'Organization',
                        'name' => 'Loki',
                        'url' => $seo['url'],
                        'logo' => $seo['url'].'images/loki-logo-.png',
                        'description' => $seo['description'],
                    ];
                @endphp
                <title inertia>{{ $seo['title'] }} | Loki</title>
                <meta inertia="description" name="description" content="{{ $seo['description'] }}">
                <meta inertia="robots" name="robots" content="index, follow, max-image-preview:large">
                <link inertia="canonical" rel="canonical" href="{{ $seo['url'] }}">
                <meta inertia="og-locale" property="og:locale" content="en_KE">
                <meta inertia="og-type" property="og:type" content="website">
                <meta inertia="og-site-name" property="og:site_name" content="Loki">
                <meta inertia="og-title" property="og:title" content="{{ $seo['title'] }} | Loki">
                <meta inertia="og-description" property="og:description" content="{{ $seo['description'] }}">
                <meta inertia="og-url" property="og:url" content="{{ $seo['url'] }}">
                <meta inertia="og-image" property="og:image" content="{{ $seo['image'] }}">
                <meta inertia="og-image-width" property="og:image:width" content="1600">
                <meta inertia="og-image-height" property="og:image:height" content="1068">
                <meta inertia="og-image-alt" property="og:image:alt" content="{{ $seo['image_alt'] }}">
                <meta inertia="twitter-card" name="twitter:card" content="summary_large_image">
                <meta inertia="twitter-title" name="twitter:title" content="{{ $seo['title'] }} | Loki">
                <meta inertia="twitter-description" name="twitter:description" content="{{ $seo['description'] }}">
                <meta inertia="twitter-image" name="twitter:image" content="{{ $seo['image'] }}">
                <meta inertia="twitter-image-alt" name="twitter:image:alt" content="{{ $seo['image_alt'] }}">
                <script inertia="organization" type="application/ld+json">@json($organization)</script>
            @else
                <title inertia>Loki</title>
                <meta inertia="robots" name="robots" content="noindex, nofollow">
            @endif
        @endunless
    </head>
    <body class="font-sans antialiased">
        @inertia
    </body>
</html>
