<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Shop location
    |--------------------------------------------------------------------------
    | Exact shop address and the verified Google Maps business listing for
    | KINGS ENTERPRISES inside UNITAS Fashion Center. The listing is the shop
    | itself, not the shopping mall. Coordinates come from that listing.
    */
    'location' => [
        'name' => 'KINGS ENTERPRISES',
        'shop_no' => 'Shop No. 234',
        'floor' => '1st Floor',
        'building' => 'UNITAS Fashion Center',
        'road' => 'NIBM–Kondhwa Link Road',
        'landmark' => 'Near Parge Lawns',
        'locality' => 'Pargenagar, Kondhwa',
        'city' => 'Pune',
        'state' => 'Maharashtra',
        'pincode' => '411048',
        'country' => 'India',
        'address' => 'Shop No. 234, 1st Floor, UNITAS Fashion Center, NIBM–Kondhwa Link Road, Near Parge Lawns, Pargenagar, Kondhwa, Pune – 411048.',
        'lines' => [
            'Shop No. 234, 1st Floor',
            'UNITAS Fashion Center',
            'NIBM–Kondhwa Link Road',
            'Near Parge Lawns, Pargenagar',
            'Kondhwa, Pune – 411048',
        ],
        /* Google Maps place ID of the KINGS ENTERPRISES business listing. */
        'place_id' => 'ChIJ19iUk0jrwjsRSU7RgAqF4B4',
        'latitude' => '18.4646293',
        'longitude' => '73.8930732',
    ],

    /*
    |--------------------------------------------------------------------------
    | Official social sharing preview
    |--------------------------------------------------------------------------
    | The blue-and-gold Kings Enterprises banner is used as the homepage hero
    | visual and as the link preview image on WhatsApp, Facebook, Telegram
    | and X/Twitter. The file lives in public/images/branding/ so the URL is
    | stable across deployments.
    */
    'social_preview' => [
        'title' => 'Kings Enterprises | Specialist Customized Tailoring',
        'description' => 'Kings Enterprises – Professional uniform manufacturing and customized tailoring since 2010. Specializing in petrol pump uniforms, hotel uniforms, school uniforms, corporate uniforms and customized ethnic wear.',
        'og_description' => 'Professional uniform manufacturing and customized tailoring since 2010.',
        'twitter_description' => 'Professional uniform manufacturing and customized tailoring.',
        'url' => 'https://kings-enterprisesss.vercel.app/',
        'image_path' => 'images/branding/kings-enterprises-social-preview.webp',
        'image' => 'https://kings-enterprisesss.vercel.app/images/branding/kings-enterprises-social-preview.webp',
        'width' => 1344,
        'height' => 756,
        'type' => 'image/webp',
        'alt' => 'Official Kings Enterprises blue and gold promotional banner.',
    ],

    /*
    |--------------------------------------------------------------------------
    | Appointment services
    |--------------------------------------------------------------------------
    | Customers choose one of these when they book a measurement appointment.
    */
    'appointment_services' => [
        [
            'slug' => 'school-uniform-measurement',
            'label' => 'School Uniform Measurement',
            'detail' => 'Shirts, trousers, skirts, blazers and ties for students.',
        ],
        [
            'slug' => 'corporate-uniform-consultation',
            'label' => 'Corporate Uniform Consultation',
            'detail' => 'Office shirts, formal trousers and staff uniform planning.',
        ],
        [
            'slug' => 'hotel-uniform-consultation',
            'label' => 'Hotel Uniform Consultation',
            'detail' => 'Reception, management, chef and housekeeping uniforms.',
        ],
        [
            'slug' => 'hospital-uniform-consultation',
            'label' => 'Hospital Uniform Consultation',
            'detail' => 'Doctor, nurse and medical staff uniforms.',
        ],
        [
            'slug' => 'custom-suit-measurement',
            'label' => 'Custom Suit Measurement',
            'detail' => 'Formal, business and wedding suits with personal fitting.',
        ],
        [
            'slug' => 'general-tailoring-consultation',
            'label' => 'General Tailoring Consultation',
            'detail' => 'Discuss any other tailoring requirement with our team.',
        ],
    ],

    'appointment_types' => [
        'shop' => 'Visit the shop',
        'outside' => 'Request a measurement arrangement outside the shop',
    ],

    'enquiry_categories' => [
        'school' => 'School',
        'hospital' => 'Hospital',
        'hotel' => 'Hotel',
        'corporate' => 'Corporate',
        'other' => 'Other',
    ],

    'uniform_categories' => [
        'school' => 'School Uniforms',
        'corporate' => 'Corporate Staff Uniforms',
        'hotel' => 'Hotel Staff Uniforms',
        'hospital' => 'Hospital Staff Uniforms',
        'suits' => 'Custom Tailored Suits',
        'other' => 'Other Uniform Requirement',
    ],

    /* Product collections a customer can select in a quotation request. */
    'enquiry_collections' => [
        'hpcl' => 'HPCL Uniforms',
        'bpcl' => 'BPCL Uniforms',
        'iocl' => 'IOCL Uniforms',
        'mngl' => 'MNGL Uniforms',
        'winter' => 'Winter Collections',
        'corporate' => 'Corporate Uniforms',
        'bulk' => 'Bulk Orders',
        'custom_tailoring' => 'Custom Tailoring',
    ],

    'uniform_to_category' => [
        'school' => 'school',
        'corporate' => 'corporate',
        'hotel' => 'hotel',
        'hospital' => 'hospital',
        'suits' => 'corporate',
        'other' => 'other',
    ],

    'gallery_categories' => [
        'School Uniforms',
        'Corporate Uniforms',
        'Petrol Pump Uniforms',
        'Hotel Uniforms',
        'Hospital Uniforms',
        'Custom Suits & Ethnic Wear',
        'Tailoring Work',
    ],

    /*
    |--------------------------------------------------------------------------
    | Kings Assistant
    |--------------------------------------------------------------------------
    | The assistant is rule based today. Bind another driver that implements
    | App\Contracts\KingsAssistant to add a real AI model later.
    */
    'assistant_driver' => env('KINGS_ASSISTANT_DRIVER', 'rules'),

    'uploads' => [
        'max_kilobytes' => 4096,
        'mimes' => ['jpg', 'jpeg', 'png', 'webp'],
    ],

    /*
    |--------------------------------------------------------------------------
    | Business platform
    |--------------------------------------------------------------------------
    */

    'institution_categories' => [
        'school' => 'School',
        'hospital' => 'Hospital',
        'hotel' => 'Hotel',
        'corporate' => 'Corporate',
        'other' => 'Other',
    ],

    'order_categories' => [
        'school' => 'School Uniforms',
        'corporate' => 'Corporate Uniforms',
        'hotel' => 'Hotel Uniforms',
        'hospital' => 'Hospital Uniforms',
        'suits' => 'Custom Suits',
        'other' => 'Other',
    ],

    'order_statuses' => [
        'enquiry_received' => ['label' => 'Enquiry Received', 'description' => 'The order request has been recorded.', 'tone' => 'new'],
        'requirement_discussion' => ['label' => 'Requirement Discussion', 'description' => 'The team is discussing the requirement with the customer.', 'tone' => 'reviewing'],
        'quotation_prepared' => ['label' => 'Quotation Prepared', 'description' => 'A quotation has been prepared for the customer.', 'tone' => 'quoted'],
        'quotation_approved' => ['label' => 'Quotation Approved', 'description' => 'The customer has approved the quotation.', 'tone' => 'confirmed'],
        'measurement_pending' => ['label' => 'Measurement Pending', 'description' => 'Measurements are still to be taken.', 'tone' => 'pending'],
        'measurement_completed' => ['label' => 'Measurement Completed', 'description' => 'Measurements have been recorded.', 'tone' => 'confirmed'],
        'production_started' => ['label' => 'Production Started', 'description' => 'Stitching and production are in progress.', 'tone' => 'reviewing'],
        'quality_check' => ['label' => 'Quality Check', 'description' => 'The finished items are being checked.', 'tone' => 'reviewing'],
        'ready_for_collection' => ['label' => 'Ready for Collection', 'description' => 'The order is ready for collection.', 'tone' => 'confirmed'],
        'delivered' => ['label' => 'Delivered', 'description' => 'The order has been delivered.', 'tone' => 'completed'],
    ],

    'measurement_statuses' => [
        'pending' => 'Pending',
        'completed' => 'Completed',
        'not_required' => 'Not required',
    ],

    'garment_types' => [
        'shirt' => 'Shirt',
        'trouser' => 'Trouser',
        'skirt' => 'Skirt',
        'blazer' => 'Blazer',
        'tie' => 'Tie',
        'suit_jacket' => 'Suit jacket',
        'suit_trouser' => 'Suit trouser',
        'waistcoat' => 'Waistcoat',
        'coat' => 'Coat',
        'scrubs' => 'Scrubs',
        'dress' => 'Dress',
        'chef_coat' => 'Chef coat',
        'other' => 'Other',
    ],

    'measurement_fields' => [
        'shirt' => ['length' => 'Shirt length', 'shoulder' => 'Shoulder', 'chest' => 'Chest', 'waist' => 'Waist', 'sleeve' => 'Sleeve length', 'collar' => 'Collar', 'hip' => 'Hip'],
        'trouser' => ['waist' => 'Waist', 'hip' => 'Hip', 'inseam' => 'Inseam', 'length' => 'Trouser length', 'thigh' => 'Thigh', 'bottom' => 'Bottom opening'],
        'skirt' => ['waist' => 'Waist', 'hip' => 'Hip', 'length' => 'Skirt length'],
        'blazer' => ['shoulder' => 'Shoulder', 'chest' => 'Chest', 'waist' => 'Waist', 'hip' => 'Hip', 'sleeve' => 'Sleeve length', 'jacket_length' => 'Jacket length'],
        'tie' => ['length' => 'Tie length', 'width' => 'Tie width'],
        'suit_jacket' => ['shoulder' => 'Shoulder', 'chest' => 'Chest', 'waist' => 'Waist', 'hip' => 'Hip', 'sleeve' => 'Sleeve length', 'jacket_length' => 'Jacket length', 'neck' => 'Neck'],
        'suit_trouser' => ['waist' => 'Waist', 'hip' => 'Hip', 'inseam' => 'Inseam', 'length' => 'Trouser length', 'thigh' => 'Thigh', 'bottom' => 'Bottom opening'],
        'waistcoat' => ['chest' => 'Chest', 'waist' => 'Waist', 'length' => 'Waistcoat length'],
        'coat' => ['shoulder' => 'Shoulder', 'chest' => 'Chest', 'sleeve' => 'Sleeve length', 'length' => 'Coat length'],
        'scrubs' => ['chest' => 'Chest', 'waist' => 'Waist', 'hip' => 'Hip', 'length' => 'Top length', 'inseam' => 'Inseam'],
        'dress' => ['bust' => 'Bust', 'waist' => 'Waist', 'hip' => 'Hip', 'length' => 'Dress length', 'shoulder' => 'Shoulder'],
        'chef_coat' => ['chest' => 'Chest', 'waist' => 'Waist', 'sleeve' => 'Sleeve length', 'length' => 'Coat length'],
        'other' => ['notes' => 'Measurement notes'],
    ],

    'quotation_statuses' => [
        'draft' => 'Draft',
        'sent' => 'Sent',
        'accepted' => 'Accepted',
        'rejected' => 'Rejected',
        'expired' => 'Expired',
    ],

    'payment_statuses' => [
        'unpaid' => 'Unpaid',
        'partial' => 'Partially paid',
        'paid' => 'Paid',
    ],

    /* Payment methods recorded on an invoice. No tax or registration number
       is stored here; tax is printed only when the administrator sets a rate. */
    'invoice_payment_methods' => [
        'cash' => 'Cash',
        'upi' => 'UPI',
        'bank_transfer' => 'Bank transfer',
        'cheque' => 'Cheque',
        'card' => 'Card',
        'other' => 'Other',
    ],

    'feedback_statuses' => [
        'pending' => 'Pending review',
        'approved' => 'Approved',
        'rejected' => 'Rejected',
    ],

    'fabric_movement_types' => [
        'in' => 'Stock in',
        'out' => 'Consumption',
        'adjust' => 'Adjustment',
    ],

    'notifications' => [
        'email_enabled' => env('KINGS_EMAIL_NOTIFICATIONS', false),
    ],

    /*
    |--------------------------------------------------------------------------
    | Tailoring service lines
    |--------------------------------------------------------------------------
    | The three main services shown in the Our Services section. Each service
    | has its own detail page. Petrol pump uniform collections stay separate
    | and are not listed here.
    */

    'enquiry_service_categories' => [
        'school' => 'School Uniform Tailoring',
        'hotel' => 'Hotel Staff Uniform Tailoring',
        'hospital' => 'Hospital Staff Uniform Tailoring',
        'corporate' => 'Corporate / Bulk Uniforms',
        'other' => 'Other Tailoring Requirement',
    ],

    'working_process' => [
        [
            'title' => 'You contact Kings Enterprises',
            'detail' => 'Call, WhatsApp, email us or send the enquiry form with the service you need.',
        ],
        [
            'title' => 'You explain your uniform requirements',
            'detail' => 'Share the organisation, staff roles or classes, quantity, fabric and any design references.',
        ],
        [
            'title' => 'We discuss designs, quantities and specifications',
            'detail' => 'Our team reviews the styling, colours, quantities and finishing details with you.',
        ],
        [
            'title' => 'We coordinate individual measurements',
            'detail' => 'We record measurements for each student, staff member or employee at the shop or as arranged.',
        ],
        [
            'title' => 'We undertake professional stitching and tailoring',
            'detail' => 'Every garment is cut, stitched and finished to the agreed specification.',
        ],
        [
            'title' => 'We coordinate fitting, collection and delivery',
            'detail' => 'The fit is checked and we agree collection or delivery arrangements with you.',
        ],
    ],

    'service_lines' => [
        'school' => [
            'slug' => 'school-uniform-tailoring',
            'key' => 'school',
            'name' => 'School Uniform Tailoring',
            'short_name' => 'School Uniforms',
            'icon' => 'school',
            'category_label' => 'Education',
            'tagline' => 'A complete school uniform programme, tailored to your institution.',
            'summary' => 'Boys\' and girls\' school uniforms, shirts, trousers, skirts, blazers and ties, tailored to your school\'s colours and size requirements.',
            'banner_image' => 'assets/images/school-uniform.jpg',
            'banner_alt' => 'Tailored school uniforms prepared by Kings Enterprises, Pune',
            'description' => [
                'School uniforms must look consistent across every class and stay comfortable through the school day. Kings Enterprises stitches each item to your institution\'s colours, fabric preference and size requirements.',
                'From a single student to a full academic year order, our team records individual measurements and prepares the uniform set around your requirement. Tell us the classes, quantity and fabric you prefer and we will prepare a quotation.',
            ],
            'uniform_categories' => [
                ['name' => 'Boys\' uniforms', 'detail' => 'Tailored shirts, trousers, blazers and ties for boys in every class.'],
                ['name' => 'Girls\' uniforms', 'detail' => 'Tailored shirts, skirts, pinafores and blazers for girls in every class.'],
                ['name' => 'Shirts', 'detail' => 'School shirts in the approved colour, collar and fabric.'],
                ['name' => 'Trousers', 'detail' => 'Formal school trousers cut for comfort through the school day.'],
                ['name' => 'Skirts', 'detail' => 'School skirts in the approved length, pleat and fabric.'],
                ['name' => 'Blazers, ties and other requirements', 'detail' => 'Blazers, ties, belts, PE kit and complete school uniform sets.'],
            ],
            'tailoring' => [
                'title' => 'Tailoring and stitching',
                'intro' => 'Each uniform is cut and stitched in our workroom after the fabric, colour and finishing are confirmed with the school.',
                'points' => [
                    'Measurement-based cutting for every student',
                    'Consistent colour, collar and finishing across the order',
                    'Reinforced seams for daily school wear',
                    'Name or house colour options where the school requires them',
                    'Repeat stitching when new students join',
                ],
            ],
            'measurement' => [
                'title' => 'Individual measurement',
                'intro' => 'Every student\'s measurements are recorded separately so the uniform fits the person who wears it, not a standard size.',
                'points' => [
                    'Measurements taken at the shop or coordinated at the school by arrangement',
                    'Class-wise and student-wise size record kept for repeat orders',
                    'Growing students can be re-measured when the next set is needed',
                ],
            ],
            'fitting' => [
                'title' => 'Custom fitting',
                'intro' => 'We check sleeve length, collar, trouser length and skirt fit before the uniform is handed over.',
                'points' => [
                    'Fit checked around the student before collection',
                    'Small alterations completed after the first try-on',
                    'Collection or delivery schedule agreed with the school',
                ],
            ],
            'gallery' => [
                ['image' => 'assets/images/school-uniform.jpg', 'title' => 'School uniform essentials', 'caption' => 'Tailored school shirts, trousers and skirts.'],
                ['image' => 'assets/images/school-setup.jpg', 'title' => 'Complete school uniform set', 'caption' => 'A coordinated uniform set prepared for a school order.'],
                ['image' => 'assets/images/blazer-detail.jpg', 'title' => 'School blazer detail', 'caption' => 'Blazer finishing and lapel detail.'],
            ],
        ],

        'hotel' => [
            'slug' => 'hotel-staff-uniform-tailoring',
            'key' => 'hotel',
            'name' => 'Hotel Staff Uniform Tailoring',
            'short_name' => 'Hotel Staff Uniforms',
            'icon' => 'hotel',
            'category_label' => 'Hospitality',
            'tagline' => 'Hospitality uniforms that stay composed through a full shift.',
            'summary' => 'Reception, housekeeping, kitchen and restaurant staff uniforms tailored for hotels, resorts and restaurants.',
            'banner_image' => 'assets/images/hotel-uniform.jpg',
            'banner_alt' => 'Tailored hotel staff uniforms prepared by Kings Enterprises, Pune',
            'description' => [
                'Front-of-house and back-of-house teams need uniforms that look right and work comfortably. Kings Enterprises tailors reception and management uniforms, chef whites, housekeeping uniforms and restaurant staff clothing to your property\'s style.',
                'Tell us the roles, the number of staff in each department and your preferred fabric, and our team will prepare a quotation after discussing the specification with you.',
            ],
            'uniform_categories' => [
                ['name' => 'Reception staff', 'detail' => 'Tailored blazers, shirts, trousers and saris for the front desk team.'],
                ['name' => 'Housekeeping', 'detail' => 'Comfortable tunics, trousers and aprons for housekeeping staff.'],
                ['name' => 'Kitchen staff', 'detail' => 'Chef coats, kitchen trousers, aprons and caps for the kitchen brigade.'],
                ['name' => 'Restaurant employees', 'detail' => 'Service shirts, waistcoats, trousers and ties for restaurant teams.'],
                ['name' => 'Front office and management', 'detail' => 'Formal uniforms for managers and front office staff.'],
                ['name' => 'Banquet and other departments', 'detail' => 'Uniforms for banquet, security, maintenance and other hotel departments.'],
            ],
            'tailoring' => [
                'title' => 'Tailoring and stitching',
                'intro' => 'Hotel uniforms are stitched for long shifts, with clean finishes that hold their shape through service hours.',
                'points' => [
                    'Department-wise fabric and colour coordination',
                    'Collar, cuff and pocket finishing matched to the property\'s style',
                    'Reinforced stitching for daily washing and shift wear',
                    'Chef coats and kitchen wear in breathable fabrics',
                    'Repeat orders when new staff join',
                ],
            ],
            'measurement' => [
                'title' => 'Individual measurement',
                'intro' => 'Each staff member is measured individually, so the uniform fits correctly across departments with different body types.',
                'points' => [
                    'Measurements taken at the shop or coordinated at the hotel by arrangement',
                    'Staff-wise size record kept for future orders',
                    'Measurements updated when staff change or new team members join',
                ],
            ],
            'fitting' => [
                'title' => 'Custom fitting',
                'intro' => 'We check the fit of each uniform with the staff member before the order is handed over.',
                'points' => [
                    'Fit checked around the staff member before collection',
                    'Alterations completed after the first try-on',
                    'Collection or delivery schedule agreed with the hotel',
                ],
            ],
            'gallery' => [
                ['image' => 'assets/images/hotel-uniform.jpg', 'title' => 'Hotel concierge detail', 'caption' => 'Tailored hotel front-office uniform with clean finishing.'],
                ['image' => 'assets/images/chef-uniform.jpg', 'title' => 'Kitchen uniform', 'caption' => 'Chef whites and kitchen wear stitched for long shifts.'],
            ],
        ],

        'hospital' => [
            'slug' => 'hospital-staff-uniform-tailoring',
            'key' => 'hospital',
            'name' => 'Hospital Staff Uniform Tailoring',
            'short_name' => 'Hospital Staff Uniforms',
            'icon' => 'hospital',
            'category_label' => 'Healthcare',
            'tagline' => 'Practical, neat uniforms for healthcare teams.',
            'summary' => 'Doctor coats, nurse uniforms, attendant and receptionist uniforms tailored for hospitals and clinics.',
            'banner_image' => 'assets/images/hospital-uniform.jpg',
            'banner_alt' => 'Tailored hospital staff uniforms prepared by Kings Enterprises, Pune',
            'description' => [
                'Healthcare uniforms must support long shifts and a clean, professional appearance. Kings Enterprises tailors doctor coats, nurse uniforms, attendant uniforms and hospital staff clothing to your institution\'s requirements.',
                'Share the roles, the number of staff in each department and the fabric you prefer, and our team will prepare a quotation after reviewing the specification.',
            ],
            'uniform_categories' => [
                ['name' => 'Doctors', 'detail' => 'White doctor coats, shirts and formal trousers for consultants and medical officers.'],
                ['name' => 'Nurses', 'detail' => 'Nurse uniforms, tunic sets and caps in the approved colour and fabric.'],
                ['name' => 'Hospital attendants', 'detail' => 'Durable uniforms for ward attendants and support staff.'],
                ['name' => 'Receptionists', 'detail' => 'Professional front-desk uniforms for hospital reception staff.'],
                ['name' => 'Laboratory and technical staff', 'detail' => 'Neat uniforms for lab technicians and diagnostic teams.'],
                ['name' => 'Other healthcare employees', 'detail' => 'Uniforms for pharmacy, housekeeping and other hospital departments.'],
            ],
            'tailoring' => [
                'title' => 'Tailoring and stitching',
                'intro' => 'Hospital uniforms are stitched for hygiene, comfort and long shift wear, with clean and practical finishing.',
                'points' => [
                    'Breathable, easy-to-wash fabrics suited to long shifts',
                    'Coat collars, buttons and pockets finished for daily use',
                    'Department-wise colour and trim coordination',
                    'Reinforced seams for frequent washing',
                    'Repeat orders when new staff join',
                ],
            ],
            'measurement' => [
                'title' => 'Individual measurement',
                'intro' => 'Every doctor, nurse and staff member is measured individually so the uniform fits properly and stays comfortable through the shift.',
                'points' => [
                    'Measurements taken at the shop or coordinated at the hospital by arrangement',
                    'Staff-wise size record kept for future orders',
                    'Re-measurement when staff change or new team members join',
                ],
            ],
            'fitting' => [
                'title' => 'Custom fitting',
                'intro' => 'We check the fit of each uniform with the staff member before the order is handed over.',
                'points' => [
                    'Fit checked around the staff member before collection',
                    'Alterations completed after the first try-on',
                    'Collection or delivery schedule agreed with the hospital',
                ],
            ],
            'gallery' => [
                ['image' => 'assets/images/hospital-uniform.jpg', 'title' => 'Hospital uniform set', 'caption' => 'Tailored hospital staff uniform with neat finishing.'],
                ['image' => 'assets/images/nurse-uniform.jpg', 'title' => 'Nursing uniform', 'caption' => 'Nurse uniform stitched for comfort through long shifts.'],
            ],
        ],
    ],
];
