@php
    $business = $site->name();
    $fullTitle = $title ? $title.' | '.$business : $business.' — Custom Tailoring & Uniform Solutions in Pune';
    $metaDescription = $description ?: 'Kings Enterprises provides custom tailoring, school uniforms, corporate, hotel and hospital staff uniforms, and bespoke suits in Kondhwa Khurd, Pune.';
    $ogImage = $ogImage ?? asset('assets/images/hero-atelier.jpg');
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
<meta property="og:locale" content="en_IN">

<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="{{ $fullTitle }}">
<meta name="twitter:description" content="{{ $metaDescription }}">
<meta name="twitter:image" content="{{ $ogImage }}">

<meta name="theme-color" content="#101C32">
<meta name="geo.region" content="IN-MH">
<meta name="geo.placename" content="Kondhwa Khurd, Pune">
