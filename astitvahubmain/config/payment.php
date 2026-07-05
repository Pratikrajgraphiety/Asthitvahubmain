<?php

return [
    'gateway' => getenv('PAYMENT_GATEWAY') ?: 'razorpay',
    'razorpay' => [
        'key_id' => getenv('RAZORPAY_KEY_ID') ?: (getenv('PAYMENT_KEY_ID') ?: ''),
        'key_secret' => getenv('RAZORPAY_KEY_SECRET') ?: (getenv('PAYMENT_KEY_SECRET') ?: ''),
        'checkout_url' => 'https://checkout.razorpay.com/v1/checkout.js',
        'api_url' => 'https://api.razorpay.com/v1',
    ],
];
