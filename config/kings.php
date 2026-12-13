<?php

return [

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
        'Hotel Uniforms',
        'Hospital Uniforms',
        'Tailored Suits',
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
];
