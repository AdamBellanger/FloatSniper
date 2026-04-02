<?php
require_once __DIR__ . '/../config/app.php';
requireAuth();

$db = getDB();
$userId = $_SESSION['user_id'];
$currentUser = currentUser();

// Charger les settings existants
$stmt = $db->prepare("SELECT * FROM user_settings WHERE user_id = :uid");
$stmt->execute([':uid' => $userId]);
$settings = $stmt->fetch();

$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'deal_thresholds') {
        $good = max(1, min(100, (int)($_POST['threshold_good'] ?? 10)));
        $great = max(1, min(100, (int)($_POST['threshold_great'] ?? 20)));
        $insane = max(1, min(100, (int)($_POST['threshold_insane'] ?? 30)));

        if ($settings) {
            $stmt = $db->prepare("UPDATE user_settings SET deal_threshold_good = :g, deal_threshold_great = :gr, deal_threshold_insane = :i WHERE user_id = :uid");
        } else {
            $stmt = $db->prepare("INSERT INTO user_settings (user_id, deal_threshold_good, deal_threshold_great, deal_threshold_insane) VALUES (:uid, :g, :gr, :i)");
        }
        $stmt->execute([':uid' => $userId, ':g' => $good, ':gr' => $great, ':i' => $insane]);
        $success = __('thresholds_saved');
    }

    if ($action === 'float_filter') {
        $floatMin = ($_POST['float_min'] ?? '') !== '' ? (float)$_POST['float_min'] : null;
        $floatMax = ($_POST['float_max'] ?? '') !== '' ? (float)$_POST['float_max'] : null;

        if ($settings) {
            $stmt = $db->prepare("UPDATE user_settings SET float_filter_min = :fmin, float_filter_max = :fmax WHERE user_id = :uid");
        } else {
            $stmt = $db->prepare("INSERT INTO user_settings (user_id, float_filter_min, float_filter_max) VALUES (:uid, :fmin, :fmax)");
        }
        $stmt->execute([':uid' => $userId, ':fmin' => $floatMin, ':fmax' => $floatMax]);
        $success = __('float_filter_saved');
    }

    if ($action === 'notifications') {
        $alertEmail = isset($_POST['alert_email']) ? 1 : 0;
        $discordWebhook = trim($_POST['discord_webhook'] ?? '');

        if ($settings) {
            $stmt = $db->prepare("UPDATE user_settings SET alert_email = :ae, alert_discord_webhook = :dw WHERE user_id = :uid");
        } else {
            $stmt = $db->prepare("INSERT INTO user_settings (user_id, alert_email, alert_discord_webhook) VALUES (:uid, :ae, :dw)");
        }
        $stmt->execute([':uid' => $userId, ':ae' => $alertEmail, ':dw' => $discordWebhook ?: null]);
        $success = __('notif_saved');
    }

    if ($action === 'currency') {
        $currency = $_POST['currency'] ?? 'EUR';
        if (!isset(CURRENCIES[$currency])) $currency = 'EUR';

        if ($settings) {
            $stmt = $db->prepare("UPDATE user_settings SET preferred_currency = :cur WHERE user_id = :uid");
        } else {
            $stmt = $db->prepare("INSERT INTO user_settings (user_id, preferred_currency) VALUES (:uid, :cur)");
        }
        $stmt->execute([':uid' => $userId, ':cur' => $currency]);
        $success = __('currency_saved');
    }

    // Recharger les settings
    $stmt = $db->prepare("SELECT * FROM user_settings WHERE user_id = :uid");
    $stmt->execute([':uid' => $userId]);
    $settings = $stmt->fetch();
}

$limits = getUserLimits();

$pageTitle = __('nav_settings');
$pageSubtitle = __('settings_subtitle');
require_once __DIR__ . '/../includes/header.php';
?>

<?php if ($success): ?>
    <div data-animate class="bg-green-500/10 border border-green-500/20 rounded-xl px-5 py-4 mb-6">
        <p class="text-sm text-green-400 font-medium"><?= htmlspecialchars($success) ?></p>
    </div>
<?php endif; ?>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">

    <!-- Photo de profil -->
    <div data-animate class="bg-light-800 dark:bg-dark-700 border border-light-500/30 dark:border-dark-500/30 rounded-xl">
        <div class="p-5 border-b border-light-500/30 dark:border-dark-500/30">
            <h2 class="text-sm font-semibold text-gray-900 dark:text-white"><?= __('profile_picture') ?></h2>
            <p class="text-xs text-gray-400 dark:text-gray-500 mt-1"><?= __('profile_picture_desc') ?></p>
        </div>
        <div class="p-5">
            <div class="flex flex-col items-center gap-4">
                <div id="avatar-preview" class="w-24 h-24 rounded-full overflow-hidden border-2 border-accent/30 flex items-center justify-center bg-accent/10">
                    <?php if ($currentUser['avatar']): ?>
                        <img src="/FloatSniper/public/uploads/avatars/<?= htmlspecialchars($currentUser['avatar']) ?>" alt="Avatar" class="w-full h-full object-cover">
                    <?php else: ?>
                        <span class="text-2xl font-bold text-accent"><?= strtoupper(substr($currentUser['username'], 0, 2)) ?></span>
                    <?php endif; ?>
                </div>
                <div class="w-full space-y-2">
                    <label class="block">
                        <input type="file" id="avatar-input" accept="image/jpeg,image/png,image/webp,image/gif" class="hidden">
                        <div class="btn-shine btn-shine-wide w-full py-2.5 bg-accent hover:bg-accent-dark text-white text-sm font-medium rounded-lg transition-colors text-center cursor-pointer">
                            <?= __('choose_photo') ?>
                        </div>
                    </label>
                    <?php if ($currentUser['avatar']): ?>
                    <button onclick="removeAvatar()" class="w-full py-2 bg-red-500/10 hover:bg-red-500/20 text-red-400 text-sm font-medium rounded-lg transition-colors">
                        <?= __('remove_photo') ?>
                    </button>
                    <?php endif; ?>
                </div>
                <div id="avatar-status" class="hidden w-full">
                    <div class="bg-green-500/10 border border-green-500/20 rounded-lg px-4 py-2">
                        <p class="text-xs text-green-400 text-center" id="avatar-status-text"></p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Mot de passe -->
    <?php $isOAuthOnly = !empty($currentUser['google_id'] ?? $currentUser['steam_id']) && empty($currentUser['has_password']); ?>
    <div data-animate class="bg-light-800 dark:bg-dark-700 border border-light-500/30 dark:border-dark-500/30 rounded-xl">
        <div class="p-5 border-b border-light-500/30 dark:border-dark-500/30">
            <h2 class="text-sm font-semibold text-gray-900 dark:text-white">
                <?= $isOAuthOnly ? (__('set_password') ?? (getLang() === 'fr' ? 'Définir un mot de passe' : 'Set a password')) : __('change_password') ?>
            </h2>
            <p class="text-xs text-gray-400 dark:text-gray-500 mt-1">
                <?php if ($isOAuthOnly): ?>
                    <?= getLang() === 'fr' ? 'Vous êtes connecté via ' . ($currentUser['google_id'] ? 'Google' : 'Steam') . '. Définissez un mot de passe pour pouvoir aussi vous connecter par email.' : 'You\'re logged in via ' . ($currentUser['google_id'] ? 'Google' : 'Steam') . '. Set a password to also log in with your email.' ?>
                <?php else: ?>
                    <?= __('change_password_desc') ?>
                <?php endif; ?>
            </p>
        </div>
        <div class="p-5 space-y-4">
            <?php if (!$isOAuthOnly): ?>
            <div>
                <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 mb-1.5"><?= __('current_password') ?></label>
                <input type="password" id="current-password"
                       class="w-full bg-light-700 dark:bg-dark-600 border border-light-500/50 dark:border-dark-500/50 rounded-lg px-4 py-2.5 text-sm text-gray-700 dark:text-gray-300 placeholder-gray-400 focus:outline-none focus:border-accent/50 focus:ring-1 focus:ring-accent/25 transition-all"
                       placeholder="<?= __('current_password_placeholder') ?>">
            </div>
            <?php endif; ?>
            <div>
                <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 mb-1.5"><?= __('new_password') ?></label>
                <input type="password" id="new-password"
                       class="w-full bg-light-700 dark:bg-dark-600 border border-light-500/50 dark:border-dark-500/50 rounded-lg px-4 py-2.5 text-sm text-gray-700 dark:text-gray-300 placeholder-gray-400 focus:outline-none focus:border-accent/50 focus:ring-1 focus:ring-accent/25 transition-all"
                       placeholder="<?= __('new_password_placeholder') ?>">
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 mb-1.5"><?= __('confirm_new_password') ?></label>
                <input type="password" id="confirm-new-password"
                       class="w-full bg-light-700 dark:bg-dark-600 border border-light-500/50 dark:border-dark-500/50 rounded-lg px-4 py-2.5 text-sm text-gray-700 dark:text-gray-300 placeholder-gray-400 focus:outline-none focus:border-accent/50 focus:ring-1 focus:ring-accent/25 transition-all"
                       placeholder="<?= __('confirm_new_password_placeholder') ?>">
            </div>
            <div id="password-status" class="hidden">
                <div class="rounded-lg px-4 py-2">
                    <p class="text-xs text-center" id="password-status-text"></p>
                </div>
            </div>
            <input type="hidden" id="password-mode" value="<?= $isOAuthOnly ? 'set' : 'change' ?>">
            <button onclick="changePassword()" class="btn-shine btn-shine-wide w-full py-2.5 bg-accent hover:bg-accent-dark text-white text-sm font-medium rounded-lg transition-colors">
                <?= $isOAuthOnly ? (__('set_password') ?? (getLang() === 'fr' ? 'Définir le mot de passe' : 'Set password')) : __('save_password') ?>
            </button>
        </div>
    </div>

    <!-- Authentification à deux facteurs -->
    <div data-animate class="bg-light-800 dark:bg-dark-700 border border-light-500/30 dark:border-dark-500/30 rounded-xl">
        <div class="p-5 border-b border-light-500/30 dark:border-dark-500/30">
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="text-sm font-semibold text-gray-900 dark:text-white"><?= __('two_factor_auth') ?></h2>
                    <p class="text-xs text-gray-400 dark:text-gray-500 mt-1"><?= __('two_factor_desc') ?></p>
                </div>
                <?php if ($currentUser['totp_enabled']): ?>
                    <span class="px-2 py-1 bg-green-500/10 text-green-400 text-[10px] font-semibold rounded-md uppercase"><?= __('enabled') ?></span>
                <?php endif; ?>
            </div>
        </div>
        <div class="p-5">
            <?php if ($currentUser['totp_enabled']): ?>
                <div class="flex items-center gap-3 mb-4">
                    <div class="w-10 h-10 rounded-lg bg-green-500/10 flex items-center justify-center">
                        <svg class="w-5 h-5 text-green-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                        </svg>
                    </div>
                    <div>
                        <p class="text-sm font-medium text-gray-700 dark:text-gray-300"><?= __('2fa_active') ?></p>
                        <p class="text-[10px] text-gray-400"><?= __('2fa_active_desc') ?></p>
                    </div>
                </div>
                <button onclick="disable2FA()" class="btn-shine btn-shine-wide w-full py-2.5 bg-red-500/80 hover:bg-red-600 text-white text-sm font-medium rounded-lg transition-colors">
                    <?= __('disable_2fa') ?>
                </button>
            <?php else: ?>
                <div class="flex items-center gap-3 mb-4">
                    <div class="w-10 h-10 rounded-lg bg-accent/10 flex items-center justify-center">
                        <svg class="w-5 h-5 text-accent" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                        </svg>
                    </div>
                    <div>
                        <p class="text-sm font-medium text-gray-700 dark:text-gray-300"><?= __('2fa_inactive') ?></p>
                        <p class="text-[10px] text-gray-400"><?= __('2fa_inactive_desc') ?></p>
                    </div>
                </div>
                <div id="2fa-setup" class="hidden mb-4">
                    <div class="flex flex-col items-center gap-3">
                        <div id="2fa-qr" class="bg-white p-3 rounded-lg"></div>
                        <p class="text-[11px] text-gray-400 text-center"><?= __('2fa_scan_qr') ?></p>
                        <p class="text-xs font-mono text-accent text-center break-all" id="2fa-secret"></p>
                        <input type="text" id="2fa-code" maxlength="6" placeholder="000000"
                               class="w-full bg-light-700 dark:bg-dark-600 border border-light-500/50 dark:border-dark-500/50 rounded-lg px-4 py-2.5 text-sm text-gray-700 dark:text-gray-300 placeholder-gray-400 font-mono text-center tracking-[0.5em] focus:outline-none focus:border-accent/50 focus:ring-1 focus:ring-accent/25 transition-all">
                    </div>
                    <div id="2fa-error" class="hidden mt-2">
                        <div class="bg-red-500/10 border border-red-500/20 rounded-lg px-4 py-2">
                            <p class="text-xs text-red-400 text-center" id="2fa-error-text"></p>
                        </div>
                    </div>
                    <button onclick="verify2FA()" class="btn-shine btn-shine-wide w-full py-2.5 mt-3 bg-green-500/80 hover:bg-green-600 text-white text-sm font-medium rounded-lg transition-colors">
                        <?= __('verify_and_enable') ?>
                    </button>
                </div>
                <button id="2fa-enable-btn" onclick="setup2FA()" class="btn-shine btn-shine-wide w-full py-2.5 bg-accent hover:bg-accent-dark text-white text-sm font-medium rounded-lg transition-colors">
                    <?= __('enable_2fa') ?>
                </button>
            <?php endif; ?>
        </div>
    </div>

    <!-- Seuils de deal -->
    <div data-animate class="bg-light-800 dark:bg-dark-700 border border-light-500/30 dark:border-dark-500/30 rounded-xl">
        <div class="p-5 border-b border-light-500/30 dark:border-dark-500/30">
            <h2 class="text-sm font-semibold text-gray-900 dark:text-white"><?= __('deal_thresholds') ?></h2>
            <p class="text-xs text-gray-400 dark:text-gray-500 mt-1"><?= __('deal_thresholds_desc') ?></p>
        </div>
        <form method="POST" class="p-5 space-y-4">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="deal_thresholds">
            <div>
                <label class="flex items-center gap-2 text-xs font-medium text-gray-500 dark:text-gray-400 mb-1.5">
                    <span class="w-2 h-2 rounded-full bg-green-400"></span><?= __('good_deal_threshold') ?>
                </label>
                <div class="flex items-center gap-3">
                    <input type="range" name="threshold_good" min="1" max="50" value="<?= $settings['deal_threshold_good'] ?? 10 ?>"
                           class="flex-1 accent-green-400" oninput="this.nextElementSibling.textContent = this.value + '%'">
                    <span class="text-sm font-mono text-gray-600 dark:text-gray-300 w-12 text-right"><?= $settings['deal_threshold_good'] ?? 10 ?>%</span>
                </div>
            </div>
            <div>
                <label class="flex items-center gap-2 text-xs font-medium text-gray-500 dark:text-gray-400 mb-1.5">
                    <span class="w-2 h-2 rounded-full bg-yellow-400"></span><?= __('great_deal_threshold') ?>
                </label>
                <div class="flex items-center gap-3">
                    <input type="range" name="threshold_great" min="1" max="70" value="<?= $settings['deal_threshold_great'] ?? 20 ?>"
                           class="flex-1 accent-yellow-400" oninput="this.nextElementSibling.textContent = this.value + '%'">
                    <span class="text-sm font-mono text-gray-600 dark:text-gray-300 w-12 text-right"><?= $settings['deal_threshold_great'] ?? 20 ?>%</span>
                </div>
            </div>
            <div>
                <label class="flex items-center gap-2 text-xs font-medium text-gray-500 dark:text-gray-400 mb-1.5">
                    <span class="w-2 h-2 rounded-full bg-red-400"></span><?= __('insane_deal_threshold') ?>
                </label>
                <div class="flex items-center gap-3">
                    <input type="range" name="threshold_insane" min="1" max="90" value="<?= $settings['deal_threshold_insane'] ?? 30 ?>"
                           class="flex-1 accent-red-400" oninput="this.nextElementSibling.textContent = this.value + '%'">
                    <span class="text-sm font-mono text-gray-600 dark:text-gray-300 w-12 text-right"><?= $settings['deal_threshold_insane'] ?? 30 ?>%</span>
                </div>
            </div>
            <button type="submit" class="btn-shine btn-shine-wide w-full py-2.5 bg-accent hover:bg-accent-dark text-white text-sm font-medium rounded-lg transition-colors">
                <?= __('save_thresholds') ?>
            </button>
        </form>
    </div>

    <!-- Float Filter -->
    <div data-animate class="bg-light-800 dark:bg-dark-700 border border-light-500/30 dark:border-dark-500/30 rounded-xl">
        <div class="p-5 border-b border-light-500/30 dark:border-dark-500/30">
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="text-sm font-semibold text-gray-900 dark:text-white"><?= __('float_filter') ?></h2>
                    <p class="text-xs text-gray-400 dark:text-gray-500 mt-1"><?= __('float_filter_desc') ?></p>
                </div>
                <?php if (!$limits['float_filter']): ?>
                    <span class="px-2 py-1 bg-accent/10 text-accent text-[10px] font-semibold rounded-md uppercase">Pro</span>
                <?php endif; ?>
            </div>
        </div>
        <form method="POST" class="p-5 space-y-4 <?= !$limits['float_filter'] ? 'opacity-50 pointer-events-none' : '' ?>">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="float_filter">
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 mb-1.5"><?= __('float_minimum') ?></label>
                    <input type="number" name="float_min" step="0.000000001" min="0" max="1"
                           value="<?= $settings['float_filter_min'] ?? '' ?>"
                           class="w-full bg-light-700 dark:bg-dark-600 border border-light-500/50 dark:border-dark-500/50 rounded-lg px-4 py-2.5 text-sm text-gray-700 dark:text-gray-300 font-mono focus:outline-none focus:border-accent/50 focus:ring-1 focus:ring-accent/25 transition-all"
                           placeholder="0.000">
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 mb-1.5"><?= __('float_maximum') ?></label>
                    <input type="number" name="float_max" step="0.000000001" min="0" max="1"
                           value="<?= $settings['float_filter_max'] ?? '' ?>"
                           class="w-full bg-light-700 dark:bg-dark-600 border border-light-500/50 dark:border-dark-500/50 rounded-lg px-4 py-2.5 text-sm text-gray-700 dark:text-gray-300 font-mono focus:outline-none focus:border-accent/50 focus:ring-1 focus:ring-accent/25 transition-all"
                           placeholder="1.000">
                </div>
            </div>
            <div class="bg-light-700/50 dark:bg-dark-600/50 rounded-lg p-3">
                <p class="text-[11px] text-gray-500 dark:text-gray-400">
                    <span class="font-semibold"><?= __('common_ranges') ?></span><br>
                    Factory New: 0.00 - 0.07 &middot; Minimal Wear: 0.07 - 0.15<br>
                    Field-Tested: 0.15 - 0.38 &middot; Well-Worn: 0.38 - 0.45<br>
                    Battle-Scarred: 0.45 - 1.00
                </p>
            </div>
            <button type="submit" class="btn-shine btn-shine-wide w-full py-2.5 bg-accent hover:bg-accent-dark text-white text-sm font-medium rounded-lg transition-colors">
                <?= __('save_filter') ?>
            </button>
        </form>
    </div>

    <!-- Devise -->
    <div data-animate class="bg-light-800 dark:bg-dark-700 border border-light-500/30 dark:border-dark-500/30 rounded-xl">
        <div class="p-5 border-b border-light-500/30 dark:border-dark-500/30">
            <h2 class="text-sm font-semibold text-gray-900 dark:text-white"><?= __('currency') ?></h2>
            <p class="text-xs text-gray-400 dark:text-gray-500 mt-1"><?= __('currency_desc') ?></p>
        </div>
        <form method="POST" class="p-5 space-y-4">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="currency">
            <?php $userCurrency = $settings['preferred_currency'] ?? (getLang() === 'fr' ? 'EUR' : 'USD'); ?>
            <select name="currency" class="w-full bg-light-700 dark:bg-dark-600 border border-light-500/50 dark:border-dark-500/50 rounded-lg px-4 py-2.5 text-sm text-gray-700 dark:text-gray-300 focus:outline-none focus:border-accent/50 focus:ring-1 focus:ring-accent/25 transition-all">
                <?php foreach (CURRENCIES as $code => $cur): ?>
                    <option value="<?= $code ?>" <?= $userCurrency === $code ? 'selected' : '' ?>>
                        <?= $cur['symbol'] ?> — <?= $cur['name'] ?> (<?= $code ?>)
                    </option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="btn-shine btn-shine-wide w-full py-2.5 bg-accent hover:bg-accent-dark text-white text-sm font-medium rounded-lg transition-colors">
                <?= __('save_currency') ?>
            </button>
        </form>
    </div>

    <!-- Notifications -->
    <div data-animate class="bg-light-800 dark:bg-dark-700 border border-light-500/30 dark:border-dark-500/30 rounded-xl">
        <div class="p-5 border-b border-light-500/30 dark:border-dark-500/30">
            <h2 class="text-sm font-semibold text-gray-900 dark:text-white"><?= __('notifications') ?></h2>
            <p class="text-xs text-gray-400 dark:text-gray-500 mt-1"><?= __('notifications_desc') ?></p>
        </div>
        <form method="POST" class="p-5 space-y-4">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="notifications">
            <label class="flex items-center gap-3 cursor-pointer">
                <input type="checkbox" name="alert_email" <?= ($settings['alert_email'] ?? 1) ? 'checked' : '' ?>
                       class="w-4 h-4 rounded border-gray-300 text-accent focus:ring-accent/25">
                <div>
                    <span class="text-sm text-gray-700 dark:text-gray-300"><?= __('email_alerts') ?></span>
                    <p class="text-[10px] text-gray-400"><?= __('email_alerts_desc') ?></p>
                </div>
            </label>
            <!-- Browser push notifications -->
            <div class="flex items-center justify-between py-2 border-t border-light-500/20 dark:border-dark-500/20 pt-3">
                <div class="flex items-center gap-3">
                    <svg class="w-4 h-4 text-accent flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                    </svg>
                    <div>
                        <span class="text-sm text-gray-700 dark:text-gray-300"><?= __('browser_notifications') ?></span>
                        <p class="text-[10px] text-gray-400"><?= __('browser_notifications_desc') ?></p>
                    </div>
                </div>
                <button type="button" id="push-notif-btn" onclick="toggleBrowserNotif()" class="px-3 py-1.5 text-xs font-medium rounded-lg bg-gray-500/10 text-gray-400"></button>
            </div>
            <div>
                <label class="flex items-center gap-2 text-xs font-medium text-gray-500 dark:text-gray-400 mb-1.5">
                    <?= __('discord_webhook') ?>
                    <?php if (!$limits['alert_discord']): ?>
                        <span class="px-1.5 py-0.5 bg-accent/10 text-accent text-[9px] font-semibold rounded uppercase">Premium</span>
                    <?php endif; ?>
                </label>
                <input type="url" name="discord_webhook" value="<?= htmlspecialchars($settings['alert_discord_webhook'] ?? '') ?>"
                       class="w-full bg-light-700 dark:bg-dark-600 border border-light-500/50 dark:border-dark-500/50 rounded-lg px-4 py-2.5 text-sm text-gray-700 dark:text-gray-300 placeholder-gray-400 font-mono focus:outline-none focus:border-accent/50 focus:ring-1 focus:ring-accent/25 transition-all <?= !$limits['alert_discord'] ? 'opacity-50' : '' ?>"
                       placeholder="https://discord.com/api/webhooks/..."
                       <?= !$limits['alert_discord'] ? 'disabled' : '' ?>>
            </div>
            <button type="submit" class="btn-shine btn-shine-wide w-full py-2.5 bg-accent hover:bg-accent-dark text-white text-sm font-medium rounded-lg transition-colors">
                <?= __('save_notifications') ?>
            </button>
        </form>
    </div>

</div>

<!-- Application Desktop -->
<div id="desktop-download-card" data-animate class="mt-6 bg-light-800 dark:bg-dark-700 border border-light-500/30 dark:border-dark-500/30 rounded-xl p-6">
    <div class="flex items-center justify-between">
        <div>
            <h2 class="text-sm font-semibold text-gray-900 dark:text-white flex items-center gap-2">
                <svg class="w-4 h-4 text-accent" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                <?= getLang() === 'fr' ? 'Application Desktop' : 'Desktop App' ?>
            </h2>
            <p class="text-xs text-gray-400 dark:text-gray-500 mt-1"><?= getLang() === 'fr' ? 'Télécharge FloatSniper pour Windows — notifications natives, accès rapide depuis la barre des tâches.' : 'Download FloatSniper for Windows — native notifications, quick access from the taskbar.' ?></p>
        </div>
        <a href="/public/downloads/FloatSniper-Setup.exe" class="btn-shine flex items-center gap-2 px-5 py-2.5 bg-accent hover:bg-accent-dark text-white text-sm font-medium rounded-lg transition-colors flex-shrink-0">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
            <?= getLang() === 'fr' ? 'Télécharger .exe' : 'Download .exe' ?>
        </a>
    </div>
</div>

<!-- Plan actuel -->
<div data-animate class="mt-6 bg-light-800 dark:bg-dark-700 border border-light-500/30 dark:border-dark-500/30 rounded-xl p-6">
    <div class="flex items-center justify-between">
        <div>
            <h2 class="text-sm font-semibold text-gray-900 dark:text-white"><?= __('your_plan') ?> <span class="text-accent uppercase"><?= $currentUser['plan'] ?></span></h2>
            <p class="text-xs text-gray-400 dark:text-gray-500 mt-1">
                <?= $limits['max_tracked_items'] === -1 ? __('unlimited_skins') : $limits['max_tracked_items'] . ' ' . __('skins_max') ?>
                &middot; <?= __('scan_every') ?> <?= $limits['scan_interval'] ?>s
                <?= $limits['float_filter'] ? '&middot; ' . __('float_filter') : '' ?>
                <?= $limits['multi_marketplace'] ? '&middot; ' . __('multi_marketplace') : '' ?>
            </p>
        </div>
        <a href="/FloatSniper/views/plans.php" class="btn-shine px-5 py-2.5 bg-accent hover:bg-accent-dark text-white text-sm font-medium rounded-lg transition-colors">
            <?= __('change_plan') ?>
        </a>
    </div>
</div>

<script>
// Update all avatars on the page (preview + sidebar)
function updateAllAvatars(url) {
    // Update preview
    const preview = document.getElementById('avatar-preview');
    if (url) {
        preview.innerHTML = '<img src="' + url + '" alt="Avatar" class="w-full h-full object-cover">';
    } else {
        preview.innerHTML = '<span class="text-2xl font-bold text-accent"><?= strtoupper(substr($currentUser['username'], 0, 2)) ?></span>';
    }
    // Update sidebar avatar
    const sidebarAvatar = document.querySelector('.flex.items-center.gap-3.px-4.py-2\\.5 > div:first-child');
    if (sidebarAvatar) {
        if (url) {
            sidebarAvatar.className = 'w-8 h-8 rounded-full flex items-center justify-center overflow-hidden';
            sidebarAvatar.innerHTML = '<img src="' + url + '" alt="Avatar" class="w-full h-full object-cover">';
        } else {
            sidebarAvatar.className = 'w-8 h-8 rounded-full flex items-center justify-center overflow-hidden bg-accent/20';
            sidebarAvatar.innerHTML = '<span class="text-xs font-semibold text-accent"><?= strtoupper(substr($currentUser['username'], 0, 2)) ?></span>';
        }
    }
}

function showAvatarStatus(message, success) {
    const status = document.getElementById('avatar-status');
    const statusText = document.getElementById('avatar-status-text');
    status.classList.remove('hidden');
    statusText.textContent = message;
    if (success) {
        status.querySelector('div').className = 'bg-green-500/10 border border-green-500/20 rounded-lg px-4 py-2';
        statusText.className = 'text-xs text-green-400 text-center';
    } else {
        status.querySelector('div').className = 'bg-red-500/10 border border-red-500/20 rounded-lg px-4 py-2';
        statusText.className = 'text-xs text-red-400 text-center';
    }
    setTimeout(() => status.classList.add('hidden'), 3000);
}

// Avatar upload
document.getElementById('avatar-input').addEventListener('change', async function() {
    const file = this.files[0];
    if (!file) return;

    // Preview immediately
    const reader = new FileReader();
    reader.onload = (e) => updateAllAvatars(e.target.result);
    reader.readAsDataURL(file);

    const formData = new FormData();
    formData.append('avatar', file);

    try {
        const res = await fetch('/FloatSniper/api/upload_avatar.php', { method: 'POST', body: formData });
        const data = await res.json();

        if (data.success) {
            updateAllAvatars(data.url);
            showAvatarStatus(<?= json_encode(__('avatar_saved')) ?>, true);
        } else {
            showAvatarStatus(data.error || <?= json_encode(__('avatar_error')) ?>, false);
        }
    } catch (err) {
        console.error(err);
    }
});

// Remove avatar
async function removeAvatar() {
    try {
        const res = await fetch('/FloatSniper/api/remove_avatar.php', { method: 'POST' });
        const data = await res.json();

        if (data.success) {
            updateAllAvatars(null);
            showAvatarStatus(<?= json_encode(__('avatar_removed')) ?>, true);
        }
    } catch (err) {
        console.error(err);
    }
}

// Change or set password
async function changePassword() {
    const mode = document.getElementById('password-mode').value;
    const currentEl = document.getElementById('current-password');
    const current = currentEl ? currentEl.value : '';
    const newPwd = document.getElementById('new-password').value;
    const confirm = document.getElementById('confirm-new-password').value;

    const formData = new FormData();
    formData.append('mode', mode);
    if (mode === 'change') formData.append('current_password', current);
    formData.append('new_password', newPwd);
    formData.append('confirm_password', confirm);

    try {
        const res = await fetch('/FloatSniper/api/change_password.php', { method: 'POST', body: formData });
        const data = await res.json();
        const status = document.getElementById('password-status');
        const statusText = document.getElementById('password-status-text');
        status.classList.remove('hidden');

        if (data.success) {
            const msg = mode === 'set'
                ? <?= json_encode(getLang() === 'fr' ? 'Mot de passe défini ! Vous pouvez maintenant vous connecter par email.' : 'Password set! You can now log in with your email.') ?>
                : <?= json_encode(__('password_changed')) ?>;
            statusText.textContent = msg;
            status.querySelector('div').className = 'bg-green-500/10 border border-green-500/20 rounded-lg px-4 py-2';
            statusText.className = 'text-xs text-green-400 text-center';
            if (currentEl) currentEl.value = '';
            document.getElementById('new-password').value = '';
            document.getElementById('confirm-new-password').value = '';
            if (mode === 'set') setTimeout(() => location.reload(), 1500);
        } else {
            const errors = {
                'all_fields_required': <?= json_encode(__('all_fields_required')) ?>,
                'password_min': <?= json_encode(__('password_min')) ?>,
                'password_mismatch': <?= json_encode(__('password_mismatch')) ?>,
                'wrong_current_password': <?= json_encode(__('wrong_current_password')) ?>,
                'password_already_set': <?= json_encode(getLang() === 'fr' ? 'Mot de passe déjà défini. Rechargez la page.' : 'Password already set. Reload the page.') ?>
            };
            statusText.textContent = errors[data.error] || data.error;
            status.querySelector('div').className = 'bg-red-500/10 border border-red-500/20 rounded-lg px-4 py-2';
            statusText.className = 'text-xs text-red-400 text-center';
        }
    } catch (err) {
        console.error(err);
    }
}

// 2FA Setup
async function setup2FA() {
    try {
        const res = await fetch('/FloatSniper/api/totp_setup.php');
        const data = await res.json();
        if (data.secret) {
            document.getElementById('2fa-secret').textContent = data.secret;
            // Generate QR code using Google Charts API
            const qrUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=180x180&data=' + encodeURIComponent(data.uri);
            document.getElementById('2fa-qr').innerHTML = '<img src="' + qrUrl + '" alt="QR Code" class="rounded">';
            document.getElementById('2fa-setup').classList.remove('hidden');
            document.getElementById('2fa-enable-btn').classList.add('hidden');
        }
    } catch (err) {
        console.error(err);
    }
}

async function verify2FA() {
    const code = document.getElementById('2fa-code').value;
    if (code.length !== 6) return;

    const formData = new FormData();
    formData.append('code', code);

    try {
        const res = await fetch('/FloatSniper/api/totp_setup.php', { method: 'POST', body: formData });
        const data = await res.json();

        if (data.success) {
            location.reload();
        } else {
            const errDiv = document.getElementById('2fa-error');
            const errText = document.getElementById('2fa-error-text');
            errDiv.classList.remove('hidden');
            errText.textContent = <?= json_encode(__('wrong_2fa_code')) ?>;
        }
    } catch (err) {
        console.error(err);
    }
}

async function disable2FA() {
    const password = prompt(<?= json_encode(__('enter_password_to_disable')) ?>);
    if (!password) return;

    const formData = new FormData();
    formData.append('password', password);

    try {
        const res = await fetch('/FloatSniper/api/totp_disable.php', { method: 'POST', body: formData });
        const data = await res.json();

        if (data.success) {
            location.reload();
        } else {
            alert(<?= json_encode(__('wrong_current_password')) ?>);
        }
    } catch (err) {
        console.error(err);
    }
}

// Browser notification toggle
function updatePushBtn() {
    const btn = document.getElementById('push-notif-btn');
    if (!FloatNotif.supported) {
        btn.textContent = <?= json_encode(__('not_supported')) ?>;
        btn.className = 'px-3 py-1.5 text-xs font-medium rounded-lg bg-gray-500/10 text-gray-400 cursor-not-allowed';
        btn.disabled = true;
    } else if (FloatNotif.enabled) {
        btn.textContent = <?= json_encode(__('enabled')) ?>;
        btn.className = 'px-3 py-1.5 text-xs font-medium rounded-lg bg-green-500/15 text-green-400';
        btn.disabled = true;
    } else if (FloatNotif.canAsk) {
        btn.textContent = <?= json_encode(__('enable')) ?>;
        btn.className = 'px-3 py-1.5 text-xs font-medium rounded-lg bg-accent/15 text-accent hover:bg-accent/25 cursor-pointer';
        btn.disabled = false;
    } else {
        btn.textContent = <?= json_encode(__('blocked')) ?>;
        btn.className = 'px-3 py-1.5 text-xs font-medium rounded-lg bg-red-500/10 text-red-400 cursor-not-allowed';
        btn.disabled = true;
    }
}
async function toggleBrowserNotif() {
    const granted = await FloatNotif.requestPermission();
    updatePushBtn();
    if (granted) {
        FloatNotif.send('FloatSniper', <?= json_encode(__('notif_enabled_msg')) ?>);
    }
}
document.addEventListener('DOMContentLoaded', updatePushBtn);
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
