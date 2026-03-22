<?php
/**
 * Disable 2FA
 * POST /api/totp_disable.php
 */
require_once __DIR__ . '/../config/app.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['error' => 'Not authenticated']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

verifyCsrf();

$password = $_POST['password'] ?? '';

$db = getDB();
$userId = $_SESSION['user_id'];

// Verify password before disabling
$stmt = $db->prepare("SELECT password_hash FROM users WHERE id = :id");
$stmt->execute([':id' => $userId]);
$user = $stmt->fetch();

if (!$user || !password_verify($password, $user['password_hash'])) {
    echo json_encode(['error' => 'wrong_password']);
    exit;
}

$stmt = $db->prepare("UPDATE users SET totp_enabled = 0, totp_secret = NULL WHERE id = :id");
$stmt->execute([':id' => $userId]);

echo json_encode(['success' => true]);
