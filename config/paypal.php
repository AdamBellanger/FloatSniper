<?php

// PayPal API
define('PAYPAL_CLIENT_ID', env('PAYPAL_CLIENT_ID'));
define('PAYPAL_SECRET', env('PAYPAL_SECRET'));
define('PAYPAL_MODE', env('PAYPAL_MODE', 'sandbox'));
define('PAYPAL_BASE_URL', PAYPAL_MODE === 'live'
    ? 'https://api-m.paypal.com'
    : 'https://api-m.sandbox.paypal.com');

// Plan prices in EUR (must match Stripe prices)
define('PAYPAL_PLAN_PRICES', [
    'pro' => 4.99,
    'premium' => 14.99,
]);
