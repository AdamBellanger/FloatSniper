<?php
/**
 * Steam OpenID callback
 * Handles login/register via Steam
 */
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/steam.php';

// PHP replaces dots with underscores in $_GET keys,
// so we need to parse the raw query string to get the original OpenID params
$rawParams = [];
foreach (explode('&', $_SERVER['QUERY_STRING'] ?? '') as $pair) {
    if (strpos($pair, '=') !== false) {
        list($key, $value) = explode('=', $pair, 2);
        $rawParams[urldecode($key)] = urldecode($value);
    }
}

// Validate nonce to prevent CSRF
$nonce = $_GET['nonce'] ?? '';
if (empty($nonce) || !isset($_SESSION['steam_nonce']) || !hash_equals($_SESSION['steam_nonce'], $nonce)) {
    unset($_SESSION['steam_nonce']);
    header('Location: ' . APP_URL . '/views/auth/login.php?error=steam_state_invalid');
    exit;
}
unset($_SESSION['steam_nonce']);

// Verify the OpenID response
if (!isset($rawParams['openid.claimed_id']) || !isset($rawParams['openid.sig'])) {
    header('Location: ' . APP_URL . '/views/auth/login.php?error=steam_auth_failed');
    exit;
}

// Build verification request - change mode to check_authentication
$verifyParams = $rawParams;
$verifyParams['openid.mode'] = 'check_authentication';

$ch = curl_init('https://steamcommunity.com/openid/login');
curl_setopt_array($ch, [
    CURLOPT_POST           => true,
    CURLOPT_POSTFIELDS     => http_build_query($verifyParams),
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER     => ['Content-Type: application/x-www-form-urlencoded'],
]);
$response = curl_exec($ch);
curl_close($ch);

// Check if Steam validated the login
if (strpos($response, 'is_valid:true') === false) {
    header('Location: ' . APP_URL . '/views/auth/login.php?error=steam_verify_failed');
    exit;
}

// Extract SteamID64 from claimed_id
// Format: https://steamcommunity.com/openid/id/76561198XXXXXXXXX
$claimedId = $rawParams['openid.claimed_id'];
if (!preg_match('/^https:\/\/steamcommunity\.com\/openid\/id\/(\d+)$/', $claimedId, $matches)) {
    header('Location: ' . APP_URL . '/views/auth/login.php?error=steam_id_failed');
    exit;
}

$steamId = $matches[1];

// Fetch Steam profile info via Web API (if API key is set)
$steamName = 'steam_' . substr($steamId, -6);

if (!empty(STEAM_API_KEY)) {
    $apiUrl = 'https://api.steampowered.com/ISteamUser/GetPlayerSummaries/v0002/?key=' . STEAM_API_KEY . '&steamids=' . $steamId;
    $ch = curl_init($apiUrl);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
    ]);
    $profileData = json_decode(curl_exec($ch), true);
    curl_close($ch);

    if (isset($profileData['response']['players'][0])) {
        $player = $profileData['response']['players'][0];
        $steamName = $player['personaname'] ?? $steamName;
    }
}

$db = getDB();

// Check if user exists by steam_id
$stmt = $db->prepare("SELECT * FROM users WHERE steam_id = :sid");
$stmt->execute([':sid' => $steamId]);
$user = $stmt->fetch();

if ($user) {
    // Update username from Steam profile if it was a placeholder
    if (!empty(STEAM_API_KEY) && strpos($user['username'], 'steam_') === 0) {
        $newUsername = mb_substr(trim($steamName), 0, 30);
        if (mb_strlen($newUsername) >= 2 && $newUsername !== $user['username']) {
            // Check if new username is available
            $stmt = $db->prepare("SELECT id FROM users WHERE username = :username AND id != :id");
            $stmt->execute([':username' => $newUsername, ':id' => $user['id']]);
            if (!$stmt->fetch()) {
                $stmt = $db->prepare("UPDATE users SET username = :username WHERE id = :id");
                $stmt->execute([':username' => $newUsername, ':id' => $user['id']]);
            }
        }
    }
} elseif (!$user) {
    // Create new user - keep Steam name as-is (supports unicode)
    $username = mb_substr(trim($steamName), 0, 30);
    if (mb_strlen($username) < 2) {
        $username = 'steam' . substr($steamId, -6);
    }
    $counter = 1;

    // Ensure username is unique
    while (true) {
        $stmt = $db->prepare("SELECT id FROM users WHERE username = :username");
        $stmt->execute([':username' => $username]);
        if (!$stmt->fetch()) break;
        $username = mb_substr($username, 0, 26) . $counter;
        $counter++;
    }

    // Generate a random email placeholder (Steam doesn't provide email)
    $email = 'steam_' . $steamId . '@floatsniper.local';

    // Random password hash (user logs in via Steam, won't use password)
    $randomHash = password_hash(bin2hex(random_bytes(32)), PASSWORD_BCRYPT);

    $stmt = $db->prepare("
        INSERT INTO users (username, email, password_hash, steam_id, has_password, plan, created_at)
        VALUES (:username, :email, :password, :sid, 0, 'free', NOW())
    ");
    $stmt->execute([
        ':username' => $username,
        ':email'    => $email,
        ':password' => $randomHash,
        ':sid'      => $steamId,
    ]);

    $user = ['id' => $db->lastInsertId()];
}

// Log the user in
secureLogin($user['id']);

// If opened as popup, close it and redirect parent
if (!empty($_SESSION['steam_popup'])) {
    unset($_SESSION['steam_popup']);
    echo '<script>if (window.opener) { window.opener.location.href = "' . APP_URL . '/"; window.close(); } else { window.location.href = "' . APP_URL . '/"; }</script>';
    exit;
}

header('Location: ' . APP_URL . '/');
exit;
