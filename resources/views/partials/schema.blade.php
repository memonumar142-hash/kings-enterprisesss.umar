@php
    $schema = [
        '@context' => 'https://schema.org',
        '@type' => ['LocalBusiness', 'ClothingStore'],
        'name' => $site->name(),
        'description' => $site->aboutIntro(),
        'url' => route('home'),
        'image' => asset('assets/images/hero-atelier.jpg'),
        'telephone' => [$site->phonePrimary(), $site->phoneSecondary()],
        'email' => $site->email(),
        'address' => [
            '@type' => 'PostalAddress',
            'streetAddress' => 'UNITAS Mall, Parge Nagar, Kondhwa Khurd',
            'addressLocality' => 'Pune',
            'addressRegion' => 'Maharashtra',
            'postalCode' => '411048',
            'addressCountry' => 'IN',
        ],
        'areaServed' => 'Pune, Maharashtra',
        'currenciesAccepted' => 'INR',
        'hasMap' => $site->mapUrl(),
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
