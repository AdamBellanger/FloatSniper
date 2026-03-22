<?php

// Stripe API Keys
define('STRIPE_PUBLIC_KEY', env('STRIPE_PUBLIC_KEY'));
define('STRIPE_SECRET_KEY', env('STRIPE_SECRET_KEY'));

// Price IDs (recurring monthly)
define('STRIPE_PRICE_PRO', env('STRIPE_PRICE_PRO'));
define('STRIPE_PRICE_PREMIUM', env('STRIPE_PRICE_PREMIUM'));

// Webhook signing secret
define('STRIPE_WEBHOOK_SECRET', env('STRIPE_WEBHOOK_SECRET'));

// Base URL for redirects
define('STRIPE_BASE_URL', env('STRIPE_BASE_URL', env('APP_URL', 'http://localhost/FloatSniper')));

// Map price IDs to plan names
define('STRIPE_PRICE_TO_PLAN', [
    STRIPE_PRICE_PRO => 'pro',
    STRIPE_PRICE_PREMIUM => 'premium',
]);

// Map plan names to price IDs
define('STRIPE_PLAN_TO_PRICE', [
    'pro' => STRIPE_PRICE_PRO,
    'premium' => STRIPE_PRICE_PREMIUM,
]);
