<?php

/*
|--------------------------------------------------------------------------
| Online payments
|--------------------------------------------------------------------------
| PhonePe uses the official Payment Gateway v2 API. Google Pay is offered
| through Razorpay UPI checkout, because Google Pay has no merchant API of
| its own. Keys live only in environment variables. A method is disabled
| while its keys are empty, so no fake payment form is ever shown.
*/

return [

    'sandbox' => filter_var(env('PAYMENT_SANDBOX', true), FILTER_VALIDATE_BOOL),

    'methods' => [
        'cod' => [
            'label' => 'Cash on Delivery',
            'gateway' => null,
            'description' => 'Pay in cash when the order arrives. The payment stays pending until delivery.',
        ],
        'phonepe' => [
            'label' => 'PhonePe',
            'gateway' => 'phonepe',
            'description' => 'Pay with PhonePe or any UPI app on the secure PhonePe page.',
        ],
        'gpay' => [
            'label' => 'Google Pay',
            'gateway' => 'razorpay',
            'description' => 'Pay with Google Pay or any UPI app through Razorpay secure checkout.',
        ],
    ],

    'phonepe' => [
        'client_id' => env('PHONEPE_CLIENT_ID'),
        'client_secret' => env('PHONEPE_CLIENT_SECRET'),
        'client_version' => env('PHONEPE_CLIENT_VERSION', 1),
        'webhook_username' => env('PHONEPE_WEBHOOK_USERNAME'),
        'webhook_password' => env('PHONEPE_WEBHOOK_PASSWORD'),
        'sandbox' => filter_var(env('PAYMENT_SANDBOX', true), FILTER_VALIDATE_BOOL),
        'sandbox_base' => 'https://api-preprod.phonepe.com/apis/pg-sandbox',
        'production_base' => 'https://api.phonepe.com/apis/pg',
        'sandbox_token_url' => 'https://api-preprod.phonepe.com/apis/pg-sandbox/v1/oauth/token',
        'production_token_url' => 'https://api.phonepe.com/apis/identity-manager/v1/oauth/token',
    ],

    'razorpay' => [
        'key_id' => env('RAZORPAY_KEY_ID'),
        'key_secret' => env('RAZORPAY_KEY_SECRET'),
        'webhook_secret' => env('RAZORPAY_WEBHOOK_SECRET'),
        'base_url' => 'https://api.razorpay.com/v1',
        'checkout_url' => 'https://checkout.razorpay.com/v1/checkout.js',
    ],

];
