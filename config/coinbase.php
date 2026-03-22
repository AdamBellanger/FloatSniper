<?php

// Coinbase Commerce API
define('COINBASE_API_KEY', env('COINBASE_API_KEY'));
define('COINBASE_API_URL', 'https://api.commerce.coinbase.com');

// Plan prices in USD (crypto payments are in USD)
define('COINBASE_PLAN_PRICES', [
    'pro' => 5.49,
    'premium' => 16.49,
]);
