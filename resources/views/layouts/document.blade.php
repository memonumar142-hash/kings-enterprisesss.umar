@php
    $pageTitle = trim($__env->yieldContent('title'));
@endphp

<!DOCTYPE html>
<html lang="en-IN">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $pageTitle ?: 'Document' }} | Kings Enterprises</title>
    @include('partials.favicons')
    <link rel="preload" href="{{ asset("assets/fonts/cormorant-garamond-latin.woff2") }}" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="{{ asset("assets/fonts/inter-latin.woff2") }}" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="{{ asset("assets/css/fonts.css") }}">
    <link rel="stylesheet" href="{{ asset('assets/css/site.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/account.css') }}">
</head>
<body class="document-page">
    <div class="document-actions">
        @yield('actions')
        <a class="btn btn--outline btn--sm" href="{{ route('home') }}">Kings Enterprises</a>
    </div>

    <main class="document-sheet">
        @yield('content')
    </main>

    <p class="small" style="text-align:center;margin-top:18px;color:#7b8494">
        This secure link shows only this document. It does not give access to any other customer information.
    </p>
</body>
</html>
