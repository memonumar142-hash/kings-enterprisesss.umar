<?php

/*
|--------------------------------------------------------------------------
| Shop orders
|--------------------------------------------------------------------------
| The tailoring "orders" module is separate. These values drive the online
| shop: product orders, payment state and delivery state.
*/

return [

    'statuses' => [
        'placed' => ['label' => 'Placed'],
        'confirmed' => ['label' => 'Confirmed'],
        'processing' => ['label' => 'Processing'],
        'packed' => ['label' => 'Packed'],
        'shipped' => ['label' => 'Shipped'],
        'delivered' => ['label' => 'Delivered'],
        'cancelled' => ['label' => 'Cancelled'],
    ],

    'payment_methods' => [
        'cod' => 'Cash on Delivery',
        'phonepe' => 'PhonePe',
        'gpay' => 'Google Pay',
    ],

    /*
    | Online methods stay hidden until the merchant credentials exist. A method
    | is never shown as ready while its key is empty.
    */
    'online_methods' => [
        'phonepe' => [
            'label' => 'PhonePe',
            'enabled' => filled(env('PHONEPE_CLIENT_ID')) && filled(env('PHONEPE_CLIENT_SECRET')),
        ],
        'gpay' => [
            'label' => 'Google Pay',
            'enabled' => filled(env('RAZORPAY_KEY_ID')) && filled(env('RAZORPAY_KEY_SECRET')),
        ],
    ],

    'payment_statuses' => [
        'pending' => 'Pending',
        'paid' => 'Paid',
        'failed' => 'Failed',
        'refunded' => 'Refunded',
    ],

    // Fixed delivery charge in rupees. Zero means free delivery.
    'delivery_fee' => (float) env('SHOP_DELIVERY_FEE', 0),

    'max_quantity' => 99,
];
