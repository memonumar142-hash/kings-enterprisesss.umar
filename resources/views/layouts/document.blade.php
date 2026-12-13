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
    <link rel="icon" href="{{ asset('assets/images/favicon.svg') }}" type="image/svg+xml">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;500;600&family=Inter:wght@300;400;500;600&display=swap" rel="stylesheet">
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
