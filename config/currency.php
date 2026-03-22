<?php
/**
 * Currency system
 * Base prices are in EUR. Rates are approximate and static.
 */

define('BASE_CURRENCY', 'EUR');

define('PLAN_PRICES', [
    'pro' => 4.99,
    'premium' => 14.99,
]);

define('CURRENCIES', [
    'EUR' => ['symbol' => "\u{20AC}", 'name' => 'Euro', 'rate' => 1.00, 'position' => 'after'],
    'USD' => ['symbol' => '$', 'name' => 'US Dollar', 'rate' => 1.08, 'position' => 'before'],
    'GBP' => ['symbol' => "\u{00A3}", 'name' => 'British Pound', 'rate' => 0.86, 'position' => 'before'],
    'CHF' => ['symbol' => 'CHF', 'name' => 'Swiss Franc', 'rate' => 0.94, 'position' => 'before'],
    'CAD' => ['symbol' => 'CA$', 'name' => 'Canadian Dollar', 'rate' => 1.47, 'position' => 'before'],
    'AUD' => ['symbol' => 'A$', 'name' => 'Australian Dollar', 'rate' => 1.65, 'position' => 'before'],
    'JPY' => ['symbol' => "\u{00A5}", 'name' => 'Japanese Yen', 'rate' => 162.50, 'position' => 'before', 'decimals' => 0],
    'CNY' => ['symbol' => "\u{00A5}", 'name' => 'Chinese Yuan', 'rate' => 7.85, 'position' => 'before'],
    'KRW' => ['symbol' => "\u{20A9}", 'name' => 'Korean Won', 'rate' => 1450, 'position' => 'before', 'decimals' => 0],
    'BRL' => ['symbol' => 'R$', 'name' => 'Brazilian Real', 'rate' => 5.40, 'position' => 'before'],
    'TRY' => ['symbol' => "\u{20BA}", 'name' => 'Turkish Lira', 'rate' => 34.50, 'position' => 'before'],
    'PLN' => ['symbol' => "\u{007A}\u{0142}", 'name' => 'Polish Zloty', 'rate' => 4.32, 'position' => 'after'],
    'SEK' => ['symbol' => 'kr', 'name' => 'Swedish Krona', 'rate' => 11.20, 'position' => 'after'],
    'NOK' => ['symbol' => 'kr', 'name' => 'Norwegian Krone', 'rate' => 11.50, 'position' => 'after'],
    'DKK' => ['symbol' => 'kr', 'name' => 'Danish Krone', 'rate' => 7.46, 'position' => 'after'],
    'INR' => ['symbol' => "\u{20B9}", 'name' => 'Indian Rupee', 'rate' => 90.50, 'position' => 'before', 'decimals' => 0],
    'RUB' => ['symbol' => "\u{20BD}", 'name' => 'Russian Ruble', 'rate' => 98.00, 'position' => 'after', 'decimals' => 0],
    'UAH' => ['symbol' => "\u{20B4}", 'name' => 'Ukrainian Hryvnia', 'rate' => 44.50, 'position' => 'after'],
    'MXN' => ['symbol' => 'MX$', 'name' => 'Mexican Peso', 'rate' => 18.50, 'position' => 'before'],
    'ARS' => ['symbol' => 'ARS', 'name' => 'Argentine Peso', 'rate' => 950, 'position' => 'before', 'decimals' => 0],
]);

/**
 * Get active currency code
 */
function getCurrency(): string {
    // Logged in user: use their preference
    if (isset($_SESSION['user_id'])) {
        static $userCurrency = null;
        if ($userCurrency === null) {
            $stmt = getDB()->prepare("SELECT preferred_currency FROM user_settings WHERE user_id = :uid");
            $stmt->execute([':uid' => $_SESSION['user_id']]);
            $userCurrency = $stmt->fetchColumn() ?: null;
        }
        if ($userCurrency && isset(CURRENCIES[$userCurrency])) {
            return $userCurrency;
        }
    }

    // Not logged in: use session or lang-based default
    if (isset($_SESSION['currency']) && isset(CURRENCIES[$_SESSION['currency']])) {
        return $_SESSION['currency'];
    }

    // Default: EUR for FR, USD for EN
    return getLang() === 'fr' ? 'EUR' : 'USD';
}

/**
 * Format a price from EUR to the user's currency
 */
function formatPrice(float $eurPrice, ?string $currencyCode = null): string {
    $code = $currencyCode ?? getCurrency();
    $currency = CURRENCIES[$code] ?? CURRENCIES['EUR'];

    $converted = $eurPrice * $currency['rate'];
    $decimals = $currency['decimals'] ?? 2;
    $formatted = number_format($converted, $decimals, '.', $converted >= 10000 ? ',' : '');

    if ($currency['position'] === 'before') {
        return $currency['symbol'] . $formatted;
    }
    return $formatted . $currency['symbol'];
}

/**
 * Format a skin price from USD to the user's currency
 * All skin prices from CSFloat/marketplaces are in USD
 */
function formatSkinPrice(float $usdPrice, ?string $currencyCode = null): string {
    $code = $currencyCode ?? getCurrency();
    if ($code === 'USD') {
        $currency = CURRENCIES['USD'];
        $decimals = $currency['decimals'] ?? 2;
        $formatted = number_format($usdPrice, $decimals, '.', $usdPrice >= 10000 ? ',' : '');
        return $currency['symbol'] . $formatted;
    }
    // Convert USD -> EUR -> target currency
    $usdRate = CURRENCIES['USD']['rate']; // EUR -> USD rate
    $eurPrice = $usdPrice / $usdRate;     // USD -> EUR
    return formatPrice($eurPrice, $code);
}

/**
 * Get plan price formatted
 */
function planPrice(string $plan, ?string $currencyCode = null): string {
    $basePrice = PLAN_PRICES[$plan] ?? 0;
    if ($basePrice === 0) return formatPrice(0, $currencyCode);
    return formatPrice($basePrice, $currencyCode);
}
