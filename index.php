<?php
require_once __DIR__ . '/config/app.php';

// Rediriger vers la landing page si non connecté
if (!isLoggedIn()) {
    require __DIR__ . '/views/landing.php';
    exit;
}

require_once __DIR__ . '/api/SkinImageHelper.php';
require_once __DIR__ . '/api/RarityHelper.php';

$db = getDB();
$userId = $_SESSION['user_id'];

// Stats dynamiques
$trackedCount = $db->prepare("SELECT COUNT(*) FROM tracked_items WHERE user_id = :uid");
$trackedCount->execute([':uid' => $userId]);
$trackedSkins = (int)$trackedCount->fetchColumn();

$alertsCount = $db->prepare("SELECT COUNT(*) FROM alerts WHERE user_id = :uid AND is_read = 0");
$alertsCount->execute([':uid' => $userId]);
$activeAlerts = (int)$alertsCount->fetchColumn();

$dealsCount = $db->prepare("SELECT COUNT(*) FROM deals");
$dealsCount->execute();
$totalDeals = (int)$dealsCount->fetchColumn();

$savingsQuery = $db->prepare("SELECT COALESCE(SUM(savings), 0) FROM user_deal_history WHERE user_id = :uid");
$savingsQuery->execute([':uid' => $userId]);
$totalSavings = (float)$savingsQuery->fetchColumn();

// Derniers deals
$latestDeals = $db->prepare("SELECT id, listing_id, market_hash_name, price, avg_price, discount, deal_level, float_value, found_at FROM deals ORDER BY found_at DESC LIMIT 5");
$latestDeals->execute();
$deals = $latestDeals->fetchAll();

$pageTitle = __('nav_dashboard');
$pageSubtitle = __('dashboard_subtitle');

// Greeting aléatoire
$user = currentUser();
$name = '<strong>' . htmlspecialchars($user['username'], ENT_QUOTES, 'UTF-8') . '</strong>';

if (getLang() === 'fr') {
    $greetings = [
        "Bon retour parmi nous, $name ! Prêt pour une nouvelle session ?",
        "Bienvenue sur le Dashboard, $name ! Que les meilleurs deals soient avec vous.",
        "Content de vous revoir, $name ! Les marketplaces vous attendent.",
        "Bonjour $name ! De nouvelles opportunités se présentent.",
        "Ravi de vous voir, $name ! Let's go, c'est l'heure du snipe.",
        "Heureux de vous retrouver, $name ! Vos skins favoris ont peut-être bougé.",
    ];
} else {
    $greetings = [
        "Welcome back, $name! Ready for a new session?",
        "Welcome to the Dashboard, $name! May the best deals be with you.",
        "Good to see you again, $name! The marketplaces are waiting.",
        "Hello $name! New opportunities are on the horizon.",
        "Great to have you back, $name! Let's go, it's snipe time.",
        "Glad to see you, $name! Your favorite skins might have moved.",
    ];
}
$greeting = $greetings[array_rand($greetings)];

require_once __DIR__ . '/includes/header.php';
?>

<!-- Greeting -->
<div data-animate class="mb-8 text-center py-4">
    <h2 class="text-3xl md:text-4xl font-extrabold text-gray-900 dark:text-white tracking-tight"><?= $greeting ?></h2>
</div>

<!-- Stats Cards -->
<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-5 mb-8">
    <!-- Deals trouvés -->
    <div data-animate class="bg-light-800 dark:bg-dark-700 border border-light-500/30 dark:border-dark-500/30 rounded-xl p-5 hover:border-accent/20 transition-all duration-300">
        <div class="flex items-center justify-between mb-3">
            <span class="text-xs font-medium text-gray-400 dark:text-gray-500 uppercase tracking-wider"><?= __('deals_found') ?></span>
            <div class="w-8 h-8 bg-accent/10 rounded-lg flex items-center justify-center">
                <svg class="w-4 h-4 text-accent" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                </svg>
            </div>
        </div>
        <div class="text-2xl font-bold text-gray-900 dark:text-white"><?= $totalDeals ?></div>
        <p class="text-xs text-gray-400 dark:text-gray-500 mt-1"><?= __('deals_found_hint') ?></p>
    </div>

    <!-- Skins suivis -->
    <div data-animate class="bg-light-800 dark:bg-dark-700 border border-light-500/30 dark:border-dark-500/30 rounded-xl p-5 hover:border-accent/20 transition-all duration-300">
        <div class="flex items-center justify-between mb-3">
            <span class="text-xs font-medium text-gray-400 dark:text-gray-500 uppercase tracking-wider"><?= __('tracked_skins') ?></span>
            <div class="w-8 h-8 bg-success/10 rounded-lg flex items-center justify-center">
                <svg class="w-4 h-4 text-success" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                </svg>
            </div>
        </div>
        <div class="text-2xl font-bold text-gray-900 dark:text-white"><?= $trackedSkins ?></div>
        <p class="text-xs text-gray-400 dark:text-gray-500 mt-1">
            <?= $trackedSkins > 0 ? __('tracked_skins_active') : __('add_skins_hint') ?>
        </p>
    </div>

    <!-- Alertes actives -->
    <div data-animate class="bg-light-800 dark:bg-dark-700 border border-light-500/30 dark:border-dark-500/30 rounded-xl p-5 hover:border-accent/20 transition-all duration-300">
        <div class="flex items-center justify-between mb-3">
            <span class="text-xs font-medium text-gray-400 dark:text-gray-500 uppercase tracking-wider"><?= __('active_alerts') ?></span>
            <div class="w-8 h-8 bg-warning/10 rounded-lg flex items-center justify-center">
                <svg class="w-4 h-4 text-warning" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                </svg>
            </div>
        </div>
        <div class="text-2xl font-bold text-gray-900 dark:text-white"><?= $activeAlerts ?></div>
        <p class="text-xs text-gray-400 dark:text-gray-500 mt-1">
            <?= $activeAlerts > 0 ? __('unread_alerts_hint') : __('no_alert_hint') ?>
        </p>
    </div>

    <!-- Économies -->
    <div data-animate class="bg-light-800 dark:bg-dark-700 border border-light-500/30 dark:border-dark-500/30 rounded-xl p-5 hover:border-accent/20 transition-all duration-300">
        <div class="flex items-center justify-between mb-3">
            <span class="text-xs font-medium text-gray-400 dark:text-gray-500 uppercase tracking-wider"><?= __('savings') ?></span>
            <div class="w-8 h-8 bg-danger/10 rounded-lg flex items-center justify-center">
                <svg class="w-4 h-4 text-danger" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
            </div>
        </div>
        <div class="text-2xl font-bold text-gray-900 dark:text-white"><?= formatSkinPrice($totalSavings) ?></div>
        <p class="text-xs text-gray-400 dark:text-gray-500 mt-1"><?= __('total_sniped') ?></p>
    </div>
</div>

<!-- Scan Button -->
<?php if ($trackedSkins > 0): ?>
<div data-animate class="bg-light-800 dark:bg-dark-700 border border-light-500/30 dark:border-dark-500/30 rounded-xl p-5 mb-6">
    <div class="flex items-center justify-between">
        <div>
            <h2 class="text-sm font-semibold text-gray-900 dark:text-white"><?= __('sniper_scanner') ?></h2>
            <p class="text-xs text-gray-400 dark:text-gray-500 mt-0.5"><?= __('scan_desc') ?></p>
        </div>
        <button id="scan-btn" onclick="runScan()" class="btn-shine px-5 py-2.5 bg-accent hover:bg-accent-dark text-white text-sm font-medium rounded-lg transition-colors flex items-center gap-2">
            <svg id="scan-icon" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
            </svg>
            <svg id="scan-spinner" class="w-4 h-4 animate-spin hidden" fill="none" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
            </svg>
            <span id="scan-text"><?= __('launch_scan') ?></span>
        </button>
    </div>
    <div id="scan-result" class="hidden mt-4 p-3 rounded-lg text-sm"></div>
</div>
<?php endif; ?>

<!-- Main Grid -->
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

    <!-- Derniers deals (2/3) -->
    <div data-animate class="lg:col-span-2 bg-light-800 dark:bg-dark-700 border border-light-500/30 dark:border-dark-500/30 rounded-xl">
        <div class="flex items-center justify-between p-5 border-b border-light-500/30 dark:border-dark-500/30">
            <h2 class="text-sm font-semibold text-gray-900 dark:text-white"><?= __('latest_deals') ?></h2>
            <a href="/FloatSniper/views/deals.php" class="text-xs text-accent hover:text-accent-light transition-colors"><?= __('view_all') ?></a>
        </div>
        <div class="p-5">
            <?php if (empty($deals)): ?>
            <div class="flex flex-col items-center justify-center py-12 text-center">
                <div class="w-16 h-16 bg-light-600 dark:bg-dark-600 rounded-2xl flex items-center justify-center mb-4">
                    <svg class="w-8 h-8 text-gray-300 dark:text-gray-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                    </svg>
                </div>
                <h3 class="text-sm font-medium text-gray-500 dark:text-gray-400 mb-1"><?= __('no_deals_yet') ?></h3>
                <p class="text-xs text-gray-400 dark:text-gray-600 max-w-xs"><?= __('no_deals_desc') ?></p>
                <a href="/FloatSniper/views/watchlist.php" class="mt-4 px-4 py-2 bg-accent hover:bg-accent-dark text-white text-xs font-medium rounded-lg transition-colors">
                    <?= __('add_skin') ?>
                </a>
            </div>
            <?php else: ?>
            <div class="space-y-3">
                <?php foreach ($deals as $deal): ?>
                <div class="flex items-center justify-between p-3 bg-light-700/30 dark:bg-dark-600/30 rounded-lg">
                    <div class="flex items-center gap-3 flex-1 min-w-0">
                        <div class="relative flex-shrink-0">
                            <?= SkinImageHelper::img($deal['market_hash_name'], '96x96', 'w-9 h-9 rounded-lg object-contain') ?>
                            <span class="absolute -bottom-0.5 -right-0.5"><?= RarityHelper::dot($deal['market_hash_name']) ?></span>
                        </div>
                        <div class="min-w-0">
                        <p class="text-sm font-medium text-gray-800 dark:text-gray-200 truncate"><?= htmlspecialchars($deal['market_hash_name']) ?></p>
                        <p class="text-xs text-gray-400 dark:text-gray-500"><?= date('d/m H:i', strtotime($deal['found_at'])) ?></p>
                        </div>
                    </div>
                    <div class="flex items-center gap-2 ml-4">
                        <div class="text-right">
                            <p class="text-sm font-semibold text-gray-900 dark:text-white"><?= formatSkinPrice($deal['price']) ?></p>
                            <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-bold
                                <?php if ($deal['deal_level'] === 'insane'): ?>bg-red-500/10 text-red-400
                                <?php elseif ($deal['deal_level'] === 'great'): ?>bg-yellow-500/10 text-yellow-400
                                <?php else: ?>bg-green-500/10 text-green-400<?php endif; ?>">
                                -<?= number_format($deal['discount'], 1) ?>%
                            </span>
                        </div>
                        <a href="https://csfloat.com/item/<?= htmlspecialchars($deal['listing_id']) ?>" target="_blank" rel="noopener noreferrer"
                           class="flex-shrink-0 w-8 h-8 flex items-center justify-center rounded-lg bg-accent/10 hover:bg-accent/20 text-accent transition-colors"
                           title="<?= __('view_offer') ?>">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/>
                            </svg>
                        </a>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Skins suivis rapide (1/3) -->
    <div data-animate class="bg-light-800 dark:bg-dark-700 border border-light-500/30 dark:border-dark-500/30 rounded-xl">
        <div class="flex items-center justify-between p-5 border-b border-light-500/30 dark:border-dark-500/30">
            <h2 class="text-sm font-semibold text-gray-900 dark:text-white"><?= __('my_tracked') ?></h2>
            <a href="/FloatSniper/views/watchlist.php" class="text-xs text-accent hover:text-accent-light transition-colors"><?= __('view_all') ?></a>
        </div>
        <div class="p-5">
            <?php
            $trackedItems = $db->prepare("SELECT market_hash_name, target_price FROM tracked_items WHERE user_id = :uid ORDER BY created_at DESC LIMIT 5");
            $trackedItems->execute([':uid' => $userId]);
            $myItems = $trackedItems->fetchAll();
            ?>
            <?php if (empty($myItems)): ?>
            <div class="flex flex-col items-center justify-center py-8 text-center">
                <div class="w-12 h-12 bg-light-600 dark:bg-dark-600 rounded-xl flex items-center justify-center mb-3">
                    <svg class="w-6 h-6 text-gray-300 dark:text-gray-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/>
                    </svg>
                </div>
                <p class="text-xs text-gray-400 dark:text-gray-500"><?= __('add_skins_hint') ?></p>
                <a href="/FloatSniper/views/watchlist.php" class="mt-3 px-4 py-2 bg-accent hover:bg-accent-dark text-white text-xs font-medium rounded-lg transition-colors">
                    <?= __('add_skin') ?>
                </a>
            </div>
            <?php else: ?>
            <div class="space-y-2">
                <?php foreach ($myItems as $mi): ?>
                <div class="flex items-center justify-between p-2.5 bg-light-700/30 dark:bg-dark-600/30 rounded-lg">
                    <div class="flex items-center gap-2.5 flex-1 min-w-0">
                        <div class="relative flex-shrink-0">
                            <?= SkinImageHelper::img($mi['market_hash_name'], '64x64', 'w-7 h-7 rounded object-contain') ?>
                            <span class="absolute -bottom-0.5 -right-0.5"><?= RarityHelper::dot($mi['market_hash_name']) ?></span>
                        </div>
                        <p class="text-xs font-medium text-gray-700 dark:text-gray-300 truncate"><?= htmlspecialchars($mi['market_hash_name']) ?></p>
                    </div>
                    <?php if ($mi['target_price']): ?>
                        <span class="text-[10px] text-accent font-semibold ml-2"><?= formatSkinPrice($mi['target_price']) ?></span>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>

</div>

<!-- Quick Setup Banner (only if no tracked items) -->
<?php if ($trackedSkins === 0): ?>
<div data-animate class="mt-6 bg-gradient-to-r from-accent/10 to-light-700 dark:to-dark-700 border border-accent/20 rounded-xl p-6">
    <div class="flex items-center gap-4">
        <div class="w-12 h-12 bg-accent/20 rounded-xl flex items-center justify-center flex-shrink-0">
            <svg class="w-6 h-6 text-accent" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
            </svg>
        </div>
        <div class="flex-1">
            <h3 class="text-sm font-semibold text-gray-900 dark:text-white"><?= __('getting_started_title') ?></h3>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-1"><?= __('getting_started_desc') ?></p>
        </div>
        <a href="/FloatSniper/views/watchlist.php" class="px-5 py-2.5 bg-accent hover:bg-accent-dark text-white text-sm font-medium rounded-lg transition-colors flex-shrink-0">
            <?= __('add_skin') ?>
        </a>
    </div>
</div>
<?php endif; ?>

<script>
function runScan() {
    const btn = document.getElementById('scan-btn');
    const icon = document.getElementById('scan-icon');
    const spinner = document.getElementById('scan-spinner');
    const text = document.getElementById('scan-text');
    const result = document.getElementById('scan-result');

    btn.disabled = true;
    btn.classList.add('opacity-70');
    icon.classList.add('hidden');
    spinner.classList.remove('hidden');
    text.textContent = '<?= __('scanning') ?>...';

    fetch('/FloatSniper/api/scan.php', { method: 'POST', credentials: 'same-origin' })
        .then(r => r.json())
        .then(data => {
            result.classList.remove('hidden', 'bg-red-500/10', 'text-red-400');

            if (data.status === 'rate_limited') {
                result.classList.add('bg-yellow-500/10', 'text-yellow-400');
                result.innerHTML = '⏳ ' + data.message;
            } else if (data.status === 'empty') {
                result.classList.add('bg-yellow-500/10', 'text-yellow-400');
                result.innerHTML = data.message;
            } else {
                result.classList.remove('bg-yellow-500/10', 'text-yellow-400');
                result.classList.add('bg-green-500/10', 'text-green-400');
                result.innerHTML = `<?= __('scan_complete') ?>: ${data.scanned} skins, ${data.deals_found} deals, ${data.alerts_created} alertes`;
                // Browser push notifications for deals found
                if (data.deals_found > 0 && typeof FloatNotif !== 'undefined' && FloatNotif.enabled) {
                    (data.items || []).forEach(item => {
                        if (item.deals > 0) {
                            FloatNotif.sendDeal(item.name, '', data.deals_found + ' deal(s)', 'good');
                        }
                    });
                }
                if (data.deals_found > 0) {
                    setTimeout(() => window.location.reload(), 2000);
                }
            }
        })
        .catch(() => {
            result.classList.remove('hidden', 'bg-green-500/10', 'text-green-400', 'bg-yellow-500/10', 'text-yellow-400');
            result.classList.add('bg-red-500/10', 'text-red-400');
            result.innerHTML = '<?= __('scan_error') ?>';
        })
        .finally(() => {
            btn.disabled = false;
            btn.classList.remove('opacity-70');
            icon.classList.remove('hidden');
            spinner.classList.add('hidden');
            text.textContent = '<?= __('launch_scan') ?>';
        });
}
</script>

<!-- Tagline -->
<div data-animate class="text-center mt-6 mb-4">
    <p class="text-2xl md:text-3xl tracking-tight" style="font-family: 'Playfair Display', serif; font-style: italic;">
        <span class="text-accent font-bold">Strike First.</span> <span class="text-gray-600 dark:text-gray-300 font-bold">Save More.</span>
    </p>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
