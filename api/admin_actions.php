<?php
require_once __DIR__ . '/../config/app.php';

// Require authentication
requireAuth();

// Require admin
$currentUser = currentUser();
if (empty($currentUser['is_admin'])) {
    http_response_code(403);
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'error' => 'Forbidden']);
    exit;
}

// Only POST allowed
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit;
}

// Verify CSRF
verifyCsrf();

header('Content-Type: application/json');

$action = $_POST['action'] ?? '';

switch ($action) {
    case 'change_plan':
        $userId = (int)($_POST['user_id'] ?? 0);
        $plan = $_POST['plan'] ?? '';

        if ($userId <= 0) {
            echo json_encode(['success' => false, 'error' => 'Invalid user ID']);
            exit;
        }

        if (!in_array($plan, ['free', 'pro', 'premium'], true)) {
            echo json_encode(['success' => false, 'error' => 'Invalid plan. Must be free, pro, or premium.']);
            exit;
        }

        $db = getDB();

        // Verify user exists
        $stmt = $db->prepare("SELECT id, username FROM users WHERE id = :id");
        $stmt->execute([':id' => $userId]);
        $targetUser = $stmt->fetch();

        if (!$targetUser) {
            echo json_encode(['success' => false, 'error' => 'User not found']);
            exit;
        }

        // Get old plan for audit
        $stmt = $db->prepare("SELECT plan FROM users WHERE id = :id");
        $stmt->execute([':id' => $userId]);
        $oldPlan = $stmt->fetchColumn();

        // Update plan
        $stmt = $db->prepare("UPDATE users SET plan = :plan WHERE id = :id");
        $stmt->execute([':plan' => $plan, ':id' => $userId]);

        // Audit log
        $stmt = $db->prepare("INSERT INTO admin_audit_log (admin_user_id, action, target_user_id, details) VALUES (:admin, :action, :target, :details)");
        $stmt->execute([
            ':admin' => $currentUser['id'],
            ':action' => 'change_plan',
            ':target' => $userId,
            ':details' => "Plan changed from '{$oldPlan}' to '{$plan}' for {$targetUser['username']}",
        ]);

        echo json_encode([
            'success' => true,
            'message' => "Plan updated to '{$plan}' for user #{$userId} ({$targetUser['username']})"
        ]);
        break;

    default:
        echo json_encode(['success' => false, 'error' => 'Unknown action']);
        break;
}
