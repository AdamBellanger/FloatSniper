<?php
/**
 * Google OAuth callback
 * Handles login/register via Google
 */
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/google.php';

if (!isset($_GET['code'])) {
    header('Location: ' . APP_URL . '/views/auth/login.php');
    exit;
}

// Validate state parameter to prevent CSRF
$state = $_GET['state'] ?? '';
if (empty($state) || !isset($_SESSION['oauth_state']) || !hash_equals($_SESSION['oauth_state'], $state)) {
    unset($_SESSION['oauth_state']);
    header('Location: ' . APP_URL . '/views/auth/login.php?error=oauth_state_invalid');
    exit;
}
unset($_SESSION['oauth_state']);

$code = $_GET['code'];

// Exchange code for access token
$tokenData = [
    'code' => $code,
    'client_id' => GOOGLE_CLIENT_ID,
    'client_secret' => GOOGLE_CLIENT_SECRET,
    'redirect_uri' => GOOGLE_REDIRECT_URI,
    'grant_type' => 'authorization_code',
];

$ch = curl_init('https://oauth2.googleapis.com/token');
curl_setopt_array($ch, [
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => http_build_query($tokenData),
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER => ['Content-Type: application/x-www-form-urlencoded'],
]);
$response = curl_exec($ch);
curl_close($ch);

$token = json_decode($response, true);

if (!isset($token['access_token'])) {
    header('Location: ' . APP_URL . '/views/auth/login.php?error=google_auth_failed');
    exit;
}

// Get user info from Google
$ch = curl_init('https://www.googleapis.com/oauth2/v2/userinfo');
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $token['access_token']],
]);
$userInfo = json_decode(curl_exec($ch), true);
curl_close($ch);

if (!isset($userInfo['id']) || !isset($userInfo['email'])) {
    header('Location: ' . APP_URL . '/views/auth/login.php?error=google_auth_failed');
    exit;
}

$googleId = $userInfo['id'];
$email = $userInfo['email'];
$name = $userInfo['name'] ?? explode('@', $email)[0];

$db = getDB();

// Check if user exists by google_id
$stmt = $db->prepare("SELECT * FROM users WHERE google_id = :gid");
$stmt->execute([':gid' => $googleId]);
$user = $stmt->fetch();

if (!$user) {
    // Check if user exists by email
    $stmt = $db->prepare("SELECT * FROM users WHERE email = :email");
    $stmt->execute([':email' => $email]);
    $user = $stmt->fetch();

    if ($user) {
        // Link Google account to existing user
        $stmt = $db->prepare("UPDATE users SET google_id = :gid WHERE id = :id");
        $stmt->execute([':gid' => $googleId, ':id' => $user['id']]);
    } else {
        // Create new user
        // Generate a unique username from Google name
        $baseUsername = preg_replace('/[^a-zA-Z0-9_]/', '', $name);
        if (strlen($baseUsername) < 3) {
            $baseUsername = 'user' . substr($googleId, 0, 6);
        }
        $username = $baseUsername;
        $counter = 1;

        // Ensure username is unique
        while (true) {
            $stmt = $db->prepare("SELECT id FROM users WHERE username = :username");
            $stmt->execute([':username' => $username]);
            if (!$stmt->fetch()) break;
            $username = $baseUsername . $counter;
            $counter++;
        }

        // Random password hash (user logs in via Google, won't use password)
        $randomHash = password_hash(bin2hex(random_bytes(32)), PASSWORD_BCRYPT);

        $stmt = $db->prepare("
            INSERT INTO users (username, email, password_hash, google_id, has_password, plan, created_at)
            VALUES (:username, :email, :password, :gid, 0, 'free', NOW())
        ");
        $stmt->execute([
            ':username' => $username,
            ':email' => $email,
            ':password' => $randomHash,
            ':gid' => $googleId,
        ]);

        $user = ['id' => $db->lastInsertId()];
    }
}

// Log the user in
secureLogin($user['id']);

// If opened as popup, close it and redirect parent
if (!empty($_SESSION['oauth_popup'])) {
    unset($_SESSION['oauth_popup']);
    echo '<script>if (window.opener) { window.opener.location.href = "' . APP_URL . '/"; window.close(); } else { window.location.href = "' . APP_URL . '/"; }</script>';
    exit;
}
header('Location: ' . APP_URL . '/');
exit;
