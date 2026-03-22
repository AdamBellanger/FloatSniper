<?php
/**
 * TOTP setup API
 * GET  -> generate secret + QR URI
 * POST -> verify code and enable 2FA
 */
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/TOTP.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['error' => 'Not authenticated']);
    exit;
}

$db = getDB();
$userId = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    // Generate new secret
    $secret = TOTP::generateSecret();

    // Store secret temporarily (not enabled yet)
    $stmt = $db->prepare("UPDATE users SET totp_secret = :secret WHERE id = :id");
    $stmt->execute([':secret' => $secret, ':id' => $userId]);

    $user = currentUser();
    $uri = TOTP::getUri($secret, $user['email']);

    echo json_encode([
        'secret' => $secret,
        'uri' => $uri,
    ]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();

    $code = trim($_POST['code'] ?? '');

    if (strlen($code) !== 6 || !ctype_digit($code)) {
        echo json_encode(['error' => 'invalid_code']);
        exit;
    }

    // Get current secret
    $stmt = $db->prepare("SELECT totp_secret FROM users WHERE id = :id");
    $stmt->execute([':id' => $userId]);
    $secret = $stmt->fetchColumn();

    if (!$secret) {
        echo json_encode(['error' => 'no_secret']);
        exit;
    }

    if (!TOTP::verify($secret, $code)) {
        echo json_encode(['error' => 'wrong_code']);
        exit;
    }

    // Enable 2FA
    $stmt = $db->prepare("UPDATE users SET totp_enabled = 1 WHERE id = :id");
    $stmt->execute([':id' => $userId]);

    echo json_encode(['success' => true]);
    exit;
}
