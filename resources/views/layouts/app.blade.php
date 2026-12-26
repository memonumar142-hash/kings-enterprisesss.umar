@php
    $pageTitle = trim($__env->yieldContent('title'));
    $pageDescription = trim($__env->yieldContent('description'));
    $pageRobots = trim($__env->yieldContent('robots'));
@endphp

<!DOCTYPE html>
<html lang="en-IN">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    @include('partials.seo', [
        'title' => $pageTitle ?: null,
        'description' => $pageDescription ?: null,
        'robots' => $pageRobots ?: null,
    ])

    @include('partials.favicons')
    <link rel="preload" href="{{ asset("assets/fonts/cormorant-garamond-latin.woff2") }}" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="{{ asset("assets/fonts/inter-latin.woff2") }}" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="{{ asset("assets/css/fonts.css") }}">
    <link rel="stylesheet" href="{{ asset('assets/css/site.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/premium.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/shop.css') }}">

    @include('partials.schema')

    @stack('head')
</head>
<body>
    <a class="visually-hidden" href="#main">Skip to main content</a>

    @include('partials.header')

    <main id="main">
        @yield('content')
    </main>

    @include('partials.footer')
    @include('partials.assistant')

    <script src="{{ asset('assets/js/site.js') }}" defer></script>
    @stack('scripts')
</body>
</html>
