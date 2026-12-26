@php
    $brandLogo = \App\Support\CollectionMedia::logo();
    $schema = [
        '@context' => 'https://schema.org',
        '@type' => ['LocalBusiness', 'ClothingStore'],
        'name' => $site->name(),
        'description' => $site->aboutIntro(),
        'url' => route('home'),
        'image' => $brandLogo['url'] ?? asset('assets/images/hero-atelier.jpg'),
        'logo' => $brandLogo['url'] ?? asset('assets/images/favicon.svg'),
        'telephone' => [$site->phonePrimary(), $site->phoneSecondary()],
        'email' => $site->email(),
        'address' => [
            '@type' => 'PostalAddress',
            'streetAddress' => 'Shop No. 234, 1st Floor, UNITAS Fashion Center, NIBM–Kondhwa Link Road, Near Parge Lawns, Pargenagar, Kondhwa',
            'addressLocality' => 'Pune',
            'addressRegion' => 'Maharashtra',
            'postalCode' => '411048',
            'addressCountry' => 'IN',
        ],
        'geo' => [
            '@type' => 'GeoCoordinates',
            'latitude' => $site->latitude(),
            'longitude' => $site->longitude(),
        ],
        'areaServed' => 'Pune, Maharashtra',
        'currenciesAccepted' => 'INR',
        'hasMap' => $site->mapsListingUrl(),
        'sameAs' => [$site->mapsListingUrl()],
        'makesOffer' => [
            ['@type' => 'Offer', 'itemOffered' => ['@type' => 'Service', 'name' => 'School Uniforms']],
            ['@type' => 'Offer', 'itemOffered' => ['@type' => 'Service', 'name' => 'Corporate Staff Uniforms']],
            ['@type' => 'Offer', 'itemOffered' => ['@type' => 'Service', 'name' => 'Hotel Staff Uniforms']],
            ['@type' => 'Offer', 'itemOffered' => ['@type' => 'Service', 'name' => 'Hospital Staff Uniforms']],
            ['@type' => 'Offer', 'itemOffered' => ['@type' => 'Service', 'name' => 'Custom Tailored Suits']],
        ],
    ];
@endphp
<script type="application/ld+json">{!! json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
