<?php
/**
 * Redirect to Steam OpenID login
 */
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/steam.php';

// Generate nonce to prevent CSRF on Steam OpenID flow
$_SESSION['steam_nonce'] = bin2hex(random_bytes(16));

// Mark as popup if requested (desktop app or web popup)
if (!empty($_GET['popup'])) {
    $_SESSION['steam_popup'] = true;
}

$returnUrl = STEAM_RETURN_URL . '?nonce=' . $_SESSION['steam_nonce'];

$params = http_build_query([
    'openid.ns'         => 'http://specs.openid.net/auth/2.0',
    'openid.mode'       => 'checkid_setup',
    'openid.return_to'  => $returnUrl,
    'openid.realm'      => APP_URL,
    'openid.identity'   => 'http://specs.openid.net/auth/2.0/identifier_select',
    'openid.claimed_id' => 'http://specs.openid.net/auth/2.0/identifier_select',
]);

header('Location: https://steamcommunity.com/openid/login?' . $params);
exit;
