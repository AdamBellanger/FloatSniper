<?php
/**
 * Change or set password API
 * POST /api/change_password.php
 * Supports two modes:
 *   - mode=change (default): requires current_password
 *   - mode=set: for OAuth users setting a password for the first time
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

$currentPassword = $_POST['current_password'] ?? '';
$newPassword = $_POST['new_password'] ?? '';
$confirmPassword = $_POST['confirm_password'] ?? '';
$mode = $_POST['mode'] ?? 'change';

if (empty($newPassword) || empty($confirmPassword)) {
    echo json_encode(['error' => 'all_fields_required']);
    exit;
}

if (strlen($newPassword) < 8) {
    echo json_encode(['error' => 'password_min']);
    exit;
}

if ($newPassword !== $confirmPassword) {
    echo json_encode(['error' => 'password_mismatch']);
    exit;
}

$db = getDB();
$userId = $_SESSION['user_id'];

$stmt = $db->prepare("SELECT password_hash, google_id, steam_id, has_password FROM users WHERE id = :id");
$stmt->execute([':id' => $userId]);
$user = $stmt->fetch();

if (!$user) {
    echo json_encode(['error' => 'user_not_found']);
    exit;
}

if ($mode === 'set') {
    // OAuth user setting password for the first time
    if ($user['has_password']) {
        echo json_encode(['error' => 'password_already_set']);
        exit;
    }
    if (!$user['google_id'] && !$user['steam_id']) {
        echo json_encode(['error' => 'not_oauth_user']);
        exit;
    }
} else {
    // Normal password change: require current password
    if (empty($currentPassword)) {
        echo json_encode(['error' => 'all_fields_required']);
        exit;
    }
    if (!password_verify($currentPassword, $user['password_hash'])) {
        echo json_encode(['error' => 'wrong_current_password']);
        exit;
    }
}

$newHash = password_hash($newPassword, PASSWORD_BCRYPT);
$stmt = $db->prepare("UPDATE users SET password_hash = :hash, has_password = 1 WHERE id = :id");
$stmt->execute([':hash' => $newHash, ':id' => $userId]);

echo json_encode(['success' => true]);
