@php
    $faviconVersion = @filemtime(public_path('assets/branding/favicon-64.png')) ?: 1;
@endphp
{{-- Browser tab icon and phone home-screen icon come from the official Kings Enterprises logo. --}}
<link rel="icon" type="image/png" sizes="32x32" href="{{ asset('assets/branding/favicon-32.png') }}?v={{ $faviconVersion }}">
<link rel="icon" type="image/png" sizes="64x64" href="{{ asset('assets/branding/favicon-64.png') }}?v={{ $faviconVersion }}">
<link rel="apple-touch-icon" sizes="180x180" href="{{ asset('assets/branding/apple-touch-icon.png') }}?v={{ $faviconVersion }}">
<link rel="shortcut icon" href="{{ asset('favicon.ico') }}?v={{ $faviconVersion }}">
