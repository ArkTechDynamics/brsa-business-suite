<!DOCTYPE html>
<html lang="fr" class="no-js">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="{{ config('website.meta.theme_color', '#0F2C4C') }}">

    <title>@hasSection('title')@yield('title'){{ config('website.meta.title_suffix', ' · BRSAFRICA') }}@else{{ 'BRSAFRICA · Business Suite' }}@endif</title>
    <meta name="description" content="@yield('description', config('website.meta.default_description'))">

    <meta property="og:type" content="website">
    <meta property="og:site_name" content="BRSAFRICA">
    <meta property="og:title" content="@hasSection('title')@yield('title')@else{{ 'BRSAFRICA · Business Suite' }}@endif">
    <meta property="og:description" content="@yield('description', config('website.meta.default_description'))">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:image" content="{{ asset('logo/brsa-og-image.jpg') }}">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="@hasSection('title')@yield('title')@else{{ 'BRSAFRICA · Business Suite' }}@endif">
    <meta name="twitter:description" content="@yield('description', config('website.meta.default_description'))">
    <meta name="twitter:image" content="{{ asset('logo/brsa-og-image.jpg') }}">

    <link rel="icon" type="image/png" href="{{ asset(config('website.brand.favicon', 'logo/brsa-official-favicon.png')) }}">
    <link rel="apple-touch-icon" href="{{ asset('logo/brsa-official-favicon.png') }}">
    <link rel="canonical" href="{{ url()->current() }}">

    <link rel="stylesheet" href="{{ asset(config('website.assets.css', 'brsa-site/css/site.css')) }}">

    <script>
        document.documentElement.classList.remove('no-js');
    </script>

    @stack('head')
</head>
<body class="site-body @yield('body_class')">
    <a class="skip-link" href="#main">Aller au contenu principal</a>

    @include('website::partials.navbar')

    <main id="main" tabindex="-1">
        @yield('content')
    </main>

    @include('website::partials.footer')

    <button class="back-to-top" type="button" data-back-to-top aria-label="Revenir en haut de la page" hidden>
        @include('website::partials.icon', ['name' => 'arrow-up'])
    </button>

    <script src="{{ asset(config('website.assets.js', 'brsa-site/js/site.js')) }}" defer></script>
    @stack('scripts')
</body>
</html>
