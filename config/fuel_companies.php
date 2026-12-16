<?php

/*
|--------------------------------------------------------------------------
| Petrol pump uniform companies
|--------------------------------------------------------------------------
| Each company keeps its own independent clothing collection. Products are
| stored in the company_products table with the company slug below, so an
| upload for one company can never appear under another company.
|
| IndianOil and IOCL are two names for the same company. Only IndianOil is
| shown on the website. The old "iocl" address redirects to the IndianOil
| collection so no link breaks.
*/

return [

    'product_categories' => [
        'shirt' => 'Shirts',
        'trouser' => 'Trousers',
        'tshirt' => 'T-shirts',
        'jacket' => 'Jackets',
        'uniform_set' => 'Uniform sets',
        'accessory' => 'Accessories',
        'other' => 'Other clothing',
    ],

    'size_options' => ['XS', 'S', 'M', 'L', 'XL', 'XXL', 'XXXL'],

    /*
    |--------------------------------------------------------------------------
    | Collections
    |--------------------------------------------------------------------------
    | Every company keeps a regular range and a winter range. The key is saved
    | in company_products.collection and names the Supabase Storage folder.
    */
    'product_collections' => [
        'regular' => 'Regular Products',
        'winter' => 'Winter Collection',
    ],

    /*
    |--------------------------------------------------------------------------
    | Cards and menu labels
    |--------------------------------------------------------------------------
    | Four collections: HPCL, BPCL, IndianOil and MNGL.
    */
    'display_order' => [
        ['company' => 'hpcl', 'label' => 'HPCL'],
        ['company' => 'bpcl', 'label' => 'BPCL'],
        ['company' => 'indianoil', 'label' => 'IndianOil'],
        ['company' => 'mngl', 'label' => 'MNGL'],
    ],

    'companies' => [

        'hpcl' => [
            'slug' => 'hpcl',
            'name' => 'HPCL',
            'legal_name' => 'Hindustan Petroleum Corporation Limited',
            'tagline' => 'Petrol pump uniforms for HPCL outlets',
            'description' => 'Clothing for HPCL petrol pump teams. The collection is ready for the first uniforms to be uploaded.',
            'intro' => 'Explore the HPCL Corporate Uniform Collection by Kings Enterprises. We offer professionally designed uniform solutions for HPCL personnel, combining a smart corporate appearance with comfort and practical everyday wear. Discover our uniform collection and contact us for product details, available sizes and enquiries.',
            'logo' => 'assets/logos/hpcl.svg',
            'brand_colour' => '#003b71',
            'accent_colour' => '#f58220',
            'storage_folder' => 'hpcl',
            'aliases' => [],
        ],

        'bpcl' => [
            'slug' => 'bpcl',
            'name' => 'BPCL',
            'legal_name' => 'Bharat Petroleum Corporation Limited',
            'tagline' => 'Petrol pump uniforms for BPCL outlets',
            'description' => 'Clothing for BPCL petrol pump teams. The collection is ready for the first uniforms to be uploaded.',
            'logo' => 'assets/logos/bpcl.svg',
            'brand_colour' => '#0072bc',
            'accent_colour' => '#ffd200',
            'storage_folder' => 'bpcl',
            'aliases' => [],
        ],

        'indianoil' => [
            'slug' => 'indianoil',
            'name' => 'IndianOil',
            'legal_name' => 'Indian Oil Corporation Limited',
            'tagline' => 'Petrol pump uniforms for IndianOil outlets',
            'description' => 'Clothing for IndianOil petrol pump teams. The collection is ready for the first uniforms to be uploaded.',
            'logo' => 'assets/logos/indianoil.svg',
            'brand_colour' => '#f26522',
            'accent_colour' => '#1a4f9c',
            'storage_folder' => 'indian-oil',
            'aliases' => ['iocl'],
        ],

        'mngl' => [
            'slug' => 'mngl',
            'name' => 'MNGL',
            'legal_name' => 'Maharashtra Natural Gas Limited',
            'tagline' => 'Uniform clothing for MNGL city gas teams',
            'description' => 'Clothing for Maharashtra Natural Gas Limited teams. The collection is ready for the first uniforms to be uploaded.',
            'intro' => 'Explore the MNGL uniform collection by Kings Enterprises for Maharashtra Natural Gas Limited personnel. We offer uniform solutions that combine a smart corporate appearance with comfort and practical everyday wear. Discover our uniform collection and contact us for product details, available sizes and enquiries.',
            'logo' => 'assets/logos/mngl.png',
            'brand_colour' => '#00539b',
            'accent_colour' => '#78be20',
            'storage_folder' => 'mngl',
            'aliases' => [],
        ],

    ],

];
