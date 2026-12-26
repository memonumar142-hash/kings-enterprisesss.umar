@php
    $business = $site->name();
    $social = config('kings.social_preview');
    $isHome = request()->routeIs('home');

    $fullTitle = $isHome
        ? $social['title']
        : ($title ? $title.' | '.$business : $business.' — Custom Tailoring & Uniform Solutions in Pune');
    $metaDescription = $isHome
        ? $social['description']
        : ($description ?: 'Kings Enterprises provides custom tailoring, school uniforms, corporate, hotel and hospital staff uniforms, and bespoke suits at Shop No. 234, 1st Floor, UNITAS Fashion Center, Kondhwa, Pune.');

    $canonical = $isHome ? $social['url'] : url()->current();
    $ogTitle = $fullTitle;
    $ogDescription = $isHome ? $social['og_description'] : $metaDescription;
    $twitterDescription = $isHome ? $social['twitter_description'] : $metaDescription;
    $ogImage = $social['image'];
@endphp

<title>{{ $fullTitle }}</title>
<meta name="description" content="{{ $metaDescription }}">
<meta name="robots" content="{{ $robots ?: 'index, follow' }}">
<link rel="canonical" href="{{ $canonical }}">

<meta property="og:type" content="website">
<meta property="og:site_name" content="{{ $business }}">
<meta property="og:title" content="{{ $ogTitle }}">
<meta property="og:description" content="{{ $ogDescription }}">
<meta property="og:url" content="{{ $canonical }}">
<meta property="og:image" content="{{ $ogImage }}">
<meta property="og:image:secure_url" content="{{ $ogImage }}">
<meta property="og:image:type" content="{{ $social['type'] }}">
<meta property="og:image:width" content="{{ $social['width'] }}">
<meta property="og:image:height" content="{{ $social['height'] }}">
<meta property="og:image:alt" content="{{ $social['alt'] }}">
<meta property="og:locale" content="en_IN">

<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="{{ $ogTitle }}">
<meta name="twitter:description" content="{{ $twitterDescription }}">
<meta name="twitter:image" content="{{ $ogImage }}">
<meta name="twitter:image:alt" content="{{ $social['alt'] }}">

<meta name="theme-color" content="#101C32">
<meta name="geo.region" content="IN-MH">
<meta name="geo.placename" content="UNITAS Fashion Center, Kondhwa, Pune">
<meta name="geo.position" content="{{ $site->latitude() }};{{ $site->longitude() }}">
<meta name="ICBM" content="{{ $site->latitude() }}, {{ $site->longitude() }}">
