<?php

// Desktop app sends X-Desktop-App: 1 header → session persists 30 days
$isDesktopApp = ($_SERVER['HTTP_X_DESKTOP_APP'] ?? '') === '1';
$sessionLifetime = $isDesktopApp ? (86400 * 30) : 0;

session_set_cookie_params([
    'lifetime' => $sessionLifetime,
    'path' => '/',
    'domain' => '',
    'secure' => ($_SERVER['HTTPS'] ?? '') === 'on',
    'httponly' => true,
    'samesite' => 'Lax',
]);
if ($isDesktopApp) {
    ini_set('session.gc_maxlifetime', 86400 * 30);
}
session_start();

require_once __DIR__ . '/env.php';

define('APP_NAME', 'FloatSniper');
define('APP_URL', env('APP_URL', 'http://localhost/FloatSniper'));

// Plans
define('PLAN_FREE', 'free');
define('PLAN_PRO', 'pro');
define('PLAN_PREMIUM', 'premium');

define('PLAN_LIMITS', [
    'free' => [
        'max_tracked_items' => 5,
        'scan_interval' => 300,      // 5 min
        'float_filter' => false,
        'multi_marketplace' => false,
        'premium_marketplaces' => false,
        'alert_discord' => false,
    ],
    'pro' => [
        'max_tracked_items' => 25,
        'scan_interval' => 60,       // 1 min
        'float_filter' => true,
        'multi_marketplace' => true,
        'premium_marketplaces' => false,
        'alert_discord' => false,
    ],
    'premium' => [
        'max_tracked_items' => -1,   // illimité
        'scan_interval' => 15,       // 15 sec
        'float_filter' => true,
        'multi_marketplace' => true,
        'premium_marketplaces' => true, // SkinBaron, BitSkins
        'alert_discord' => true,
    ],
]);

require_once __DIR__ . '/database.php';
require_once __DIR__ . '/lang.php';
require_once __DIR__ . '/currency.php';

/**
 * Vérifie si l'utilisateur est connecté
 */
function isLoggedIn(): bool {
    return isset($_SESSION['user_id']);
}

/**
 * Récupère l'utilisateur connecté
 */
function currentUser(): ?array {
    if (!isLoggedIn()) return null;
    static $user = null;
    if ($user === null) {
        $stmt = getDB()->prepare("SELECT id, username, email, avatar, totp_enabled, google_id, steam_id, plan, is_admin, stripe_customer_id, stripe_subscription_id, has_password, created_at FROM users WHERE id = :id");
        $stmt->execute([':id' => $_SESSION['user_id']]);
        $user = $stmt->fetch();
    }
    return $user;
}

/**
 * Récupère les limites du plan de l'utilisateur
 */
function getUserLimits(): array {
    $user = currentUser();
    $plan = $user['plan'] ?? PLAN_FREE;
    return PLAN_LIMITS[$plan] ?? PLAN_LIMITS[PLAN_FREE];
}

/**
 * Redirige si non connecté
 */
function requireAuth(): void {
    if (!isLoggedIn()) {
        header('Location: ' . APP_URL . '/views/auth/login.php');
        exit;
    }

    // Session timeout: 2h web, 30 days desktop app
    $maxIdleTime = (($_SERVER['HTTP_X_DESKTOP_APP'] ?? '') === '1') ? (86400 * 30) : 7200;
    if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity']) > $maxIdleTime) {
        session_unset();
        session_destroy();
        header('Location: ' . APP_URL . '/views/auth/login.php?timeout=1');
        exit;
    }
    $_SESSION['last_activity'] = time();

    // Validate User-Agent hasn't changed (session hijack detection)
    // Note: IP validation removed — causes false logouts for mobile/VPN users
    $currentUa = $_SERVER['HTTP_USER_AGENT'] ?? '';
    if (isset($_SESSION['ua']) && $_SESSION['ua'] !== $currentUa) {
        session_unset();
        session_destroy();
        header('Location: ' . APP_URL . '/views/auth/login.php');
        exit;
    }
}

/**
 * Redirige si déjà connecté
 */
function redirectIfAuth(): void {
    if (isLoggedIn()) {
        header('Location: ' . APP_URL . '/index.php');
        exit;
    }
}

// ── CSRF Protection ──

/**
 * Generate or retrieve CSRF token for the current session
 */
function csrfToken(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Output a hidden CSRF input field for HTML forms
 */
function csrfField(): string {
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(csrfToken()) . '">';
}

/**
 * Validate CSRF token from POST data or header.
 * Call at the top of any POST handler.
 * Returns true if valid, sends 403 JSON and exits if not.
 */
function verifyCsrf(): bool {
    $token = $_POST['csrf_token']
        ?? $_SERVER['HTTP_X_CSRF_TOKEN']
        ?? '';

    if (!hash_equals(csrfToken(), $token)) {
        http_response_code(403);
        if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) || str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json')) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'error' => 'Invalid CSRF token']);
        } else {
            echo 'Invalid security token. Please refresh the page and try again.';
        }
        exit;
    }
    return true;
}

/**
 * Get meta tag for CSRF token (used by JavaScript fetch calls)
 */
function csrfMeta(): string {
    return '<meta name="csrf-token" content="' . htmlspecialchars(csrfToken()) . '">';
}

// ── Rate Limiting ──

/**
 * Simple IP-based rate limiter using database.
 * Returns true if request is allowed, false if rate limited.
 */
function checkRateLimit(string $action, int $maxAttempts = 5, int $windowSeconds = 300): bool {
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    $db = getDB();

    // Clean old entries
    $db->prepare("DELETE FROM rate_limits WHERE expires_at < NOW()")->execute();

    // Count recent attempts
    $stmt = $db->prepare("SELECT COUNT(*) FROM rate_limits WHERE ip_address = :ip AND action = :action AND expires_at > NOW()");
    $stmt->execute([':ip' => $ip, ':action' => $action]);
    $count = (int)$stmt->fetchColumn();

    if ($count >= $maxAttempts) {
        return false;
    }

    // Record this attempt
    $stmt = $db->prepare("INSERT INTO rate_limits (ip_address, action, expires_at) VALUES (:ip, :action, DATE_ADD(NOW(), INTERVAL :sec SECOND))");
    $stmt->execute([':ip' => $ip, ':action' => $action, ':sec' => $windowSeconds]);

    return true;
}

// ── Session Security ──

/**
 * Regenerate session ID after login to prevent session fixation.
 */
function secureLogin(int $userId): void {
    session_regenerate_id(true);
    $_SESSION['user_id'] = $userId;
    $_SESSION['ip'] = $_SERVER['REMOTE_ADDR'] ?? '';
    $_SESSION['ua'] = $_SERVER['HTTP_USER_AGENT'] ?? '';
    $_SESSION['last_activity'] = time();
}

// ── In-site Notifications ──

/**
 * Push a toast notification to a user's notification queue.
 * Types: 'deal', 'alert', 'info', 'warning', 'success'
 */
function pushNotification(int $userId, string $type, string $title, string $message, ?string $url = null): void {
    try {
        $db = Database::getInstance();
        // Keep at most 50 unread per user — delete oldest if exceeded
        $db->prepare(
            "DELETE FROM notifications WHERE user_id = ? AND is_read = 0
             AND id NOT IN (SELECT id FROM (SELECT id FROM notifications WHERE user_id = ? AND is_read = 0 ORDER BY created_at DESC LIMIT 49) t)"
        )->execute([$userId, $userId]);

        $stmt = $db->prepare(
            "INSERT INTO notifications (user_id, type, title, message, url) VALUES (?, ?, ?, ?, ?)"
        );
        $stmt->execute([$userId, $type, $title, $message, $url]);
    } catch (Exception $e) {
        // Non-fatal — don't break the calling flow
    }
}
