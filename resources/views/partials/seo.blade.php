@php
    $business = $site->name();
    $fullTitle = $title ? $title.' | '.$business : $business.' — Custom Tailoring & Uniform Solutions in Pune';
    $metaDescription = $description ?: 'Kings Enterprises provides custom tailoring, school uniforms, corporate, hotel and hospital staff uniforms, and bespoke suits at Shop No. 234, 1st Floor, UNITAS Fashion Center, Kondhwa, Pune.';
    $brandLogo = \App\Support\CollectionMedia::logo();
    $ogImage = $ogImage ?? ($brandLogo['url'] ?? asset('assets/images/hero-atelier.jpg'));
    $ogImageIsLogo = $brandLogo && $ogImage === $brandLogo['url'];
    $canonical = url()->current();
@endphp

<title>{{ $fullTitle }}</title>
<meta name="description" content="{{ $metaDescription }}">
<meta name="robots" content="{{ $robots ?: 'index, follow' }}">
<link rel="canonical" href="{{ $canonical }}">

<meta property="og:type" content="website">
<meta property="og:site_name" content="{{ $business }}">
<meta property="og:title" content="{{ $fullTitle }}">
<meta property="og:description" content="{{ $metaDescription }}">
<meta property="og:url" content="{{ $canonical }}">
<meta property="og:image" content="{{ $ogImage }}">
@if ($brandLogo)
    <meta property="og:image:type" content="image/png">
    <meta property="og:image:width" content="{{ $brandLogo['width'] ?: 420 }}">
    <meta property="og:image:height" content="{{ $brandLogo['height'] ?: 420 }}">
    <meta property="og:image:alt" content="{{ $business }} official logo">
@endif
<meta property="og:locale" content="en_IN">

<meta name="twitter:card" content="{{ $ogImageIsLogo ? 'summary' : 'summary_large_image' }}">
<meta name="twitter:title" content="{{ $fullTitle }}">
<meta name="twitter:description" content="{{ $metaDescription }}">
<meta name="twitter:image" content="{{ $ogImage }}">
@if ($brandLogo)
    <meta name="twitter:image:alt" content="{{ $business }} official logo">
@endif

<meta name="theme-color" content="#101C32">
<meta name="geo.region" content="IN-MH">
<meta name="geo.placename" content="UNITAS Fashion Center, Kondhwa, Pune">
<meta name="geo.position" content="{{ $site->latitude() }};{{ $site->longitude() }}">
<meta name="ICBM" content="{{ $site->latitude() }}, {{ $site->longitude() }}">
