<?php
/**
 * Redirect to Google OAuth
 */
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/google.php';

// Generate state parameter to prevent CSRF on OAuth flow
$_SESSION['oauth_state'] = bin2hex(random_bytes(16));

// Track if this is a popup flow
if (!empty($_GET['popup'])) {
    $_SESSION['oauth_popup'] = true;
}

$params = http_build_query([
    'client_id' => GOOGLE_CLIENT_ID,
    'redirect_uri' => GOOGLE_REDIRECT_URI,
    'response_type' => 'code',
    'scope' => 'openid email profile',
    'access_type' => 'online',
    'prompt' => 'select_account',
    'state' => $_SESSION['oauth_state'],
]);

header('Location: https://accounts.google.com/o/oauth2/v2/auth?' . $params);
exit;
