<?php
require_once __DIR__ . '/../config/app.php';
requireAuth();
require_once __DIR__ . '/../api/SkinImageHelper.php';

$user = currentUser();

// Redirect if no Steam account linked
if (empty($user['steam_id'])) {
    header('Location: ' . APP_URL . '/views/settings.php?steam_required=1');
    exit;
}

$db = getDB();
$userId = $user['id'];

// Get cached inventory
$stmt = $db->prepare("
    SELECT market_hash_name, quantity, icon_url, tradable, unit_price, price_source, total_value, updated_at
    FROM user_inventory WHERE user_id = :uid
    ORDER BY total_value DESC
");
$stmt->execute([':uid' => $userId]);
$items = $stmt->fetchAll();

// Calculate stats
$totalValue = 0;
$totalItems = 0;
$tradableValue = 0;
$topItem = null;
foreach ($items as $item) {
    $val = (float)($item['total_value'] ?? 0);
    $totalValue += $val;
    $totalItems += (int)$item['quantity'];
    if ($item['tradable']) {
        $tradableValue += $val;
    }
    if (!$topItem || $val > (float)($topItem['total_value'] ?? 0)) {
        $topItem = $item;
    }
}

// Get currency
$stmt = $db->prepare("SELECT preferred_currency FROM user_settings WHERE user_id = :uid");
$stmt->execute([':uid' => $userId]);
$settings = $stmt->fetch();
$currency = $settings['preferred_currency'] ?? 'USD';
$currencySymbol = ['USD' => '$', 'EUR' => '€', 'GBP' => '£', 'CNY' => '¥'][$currency] ?? '$';

// Value snapshots for chart
$stmt = $db->prepare("
    SELECT total_value, item_count, DATE_FORMAT(snapshot_at, '%Y-%m-%d %H:%i') as snapshot_at
    FROM portfolio_snapshots
    WHERE user_id = :uid
    ORDER BY snapshot_at ASC
    LIMIT 90
");
$stmt->execute([':uid' => $userId]);
$snapshots = $stmt->fetchAll();

// Last update time
$lastUpdate = !empty($items) ? $items[0]['updated_at'] : null;
$canRefresh = true;
if ($lastUpdate) {
    $elapsed = time() - strtotime($lastUpdate);
    $canRefresh = $elapsed >= 300;
}

$pageTitle = __('nav_portfolio');
$pageSubtitle = __('portfolio_subtitle');
require_once __DIR__ . '/../includes/header.php';
?>

<!-- Stats Cards -->
<div class="grid grid-cols-2 lg:grid-cols-5 gap-4 mb-6">
    <div data-animate class="bg-light-800 dark:bg-dark-700 border border-light-500/30 dark:border-dark-500/30 rounded-xl p-5">
        <span class="text-[10px] font-medium text-gray-400 uppercase tracking-wider"><?= __('portfolio_total_value') ?></span>
        <div class="text-2xl font-bold text-accent mt-2" id="stat-total"><?= $currencySymbol . number_format($totalValue, 2) ?></div>
    </div>
    <div data-animate class="bg-light-800 dark:bg-dark-700 border border-light-500/30 dark:border-dark-500/30 rounded-xl p-5">
        <span class="text-[10px] font-medium text-gray-400 uppercase tracking-wider"><?= __('portfolio_items') ?></span>
        <div class="text-2xl font-bold text-gray-900 dark:text-white mt-2" id="stat-items"><?= $totalItems ?></div>
        <p class="text-[10px] text-gray-400 mt-1"><?= count($items) ?> <?= __('portfolio_unique') ?></p>
    </div>
    <div data-animate class="bg-light-800 dark:bg-dark-700 border border-light-500/30 dark:border-dark-500/30 rounded-xl p-5">
        <span class="text-[10px] font-medium text-gray-400 uppercase tracking-wider"><?= __('portfolio_tradable_value') ?></span>
        <div class="text-2xl font-bold text-success mt-2"><?= $currencySymbol . number_format($tradableValue, 2) ?></div>
    </div>
    <div data-animate class="bg-light-800 dark:bg-dark-700 border border-light-500/30 dark:border-dark-500/30 rounded-xl p-5">
        <span class="text-[10px] font-medium text-gray-400 uppercase tracking-wider"><?= __('portfolio_avg_item') ?></span>
        <div class="text-2xl font-bold text-warning mt-2"><?= $totalItems > 0 ? $currencySymbol . number_format($totalValue / $totalItems, 2) : '-' ?></div>
    </div>
    <div data-animate class="bg-light-800 dark:bg-dark-700 border border-light-500/30 dark:border-dark-500/30 rounded-xl p-5">
        <span class="text-[10px] font-medium text-gray-400 uppercase tracking-wider"><?= __('portfolio_top_item') ?></span>
        <div class="text-lg font-bold text-gray-900 dark:text-white mt-2 truncate"><?= $topItem ? $currencySymbol . number_format($topItem['total_value'], 2) : '-' ?></div>
        <?php if ($topItem): ?>
            <p class="text-[10px] text-gray-400 mt-1 truncate"><?= htmlspecialchars($topItem['market_hash_name']) ?></p>
        <?php endif; ?>
    </div>
</div>

<!-- Refresh button + last update -->
<div data-animate class="flex items-center justify-between mb-6">
    <div class="flex items-center gap-3">
        <form method="POST" action="<?= APP_URL ?>/api/portfolio.php" id="refresh-form">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="refresh">
            <button type="submit" id="refresh-btn"
                    class="btn-shine px-5 py-2 bg-accent hover:bg-accent-dark text-white text-sm font-medium rounded-lg transition-colors flex items-center gap-2 <?= !$canRefresh ? 'opacity-50 cursor-not-allowed' : '' ?>"
                    <?= !$canRefresh ? 'disabled' : '' ?>>
                <svg class="w-4 h-4" id="refresh-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                </svg>
                <span id="refresh-text"><?= __('portfolio_refresh') ?></span>
            </button>
        </form>
        <?php if ($lastUpdate): ?>
            <span class="text-xs text-gray-400"><?= __('portfolio_last_update') ?>: <time id="last-sync-time" datetime="<?= date('c', strtotime($lastUpdate)) ?>"></time></span>
        <?php endif; ?>
    </div>
    <div class="flex items-center gap-2">
        <span class="text-xs text-gray-400">Steam ID:</span>
        <span class="text-xs font-mono text-gray-500 dark:text-gray-400"><?= htmlspecialchars($user['steam_id']) ?></span>
    </div>
</div>

<?php if (empty($items)): ?>
<!-- Empty state -->
<div data-animate class="bg-light-800 dark:bg-dark-700 border border-light-500/30 dark:border-dark-500/30 rounded-xl p-12 text-center">
    <svg class="w-16 h-16 text-gray-300 dark:text-gray-600 mx-auto mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
    </svg>
    <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-2"><?= __('portfolio_empty_title') ?></h3>
    <p class="text-sm text-gray-400 mb-6"><?= __('portfolio_empty_desc') ?></p>
    <p class="text-xs text-gray-400"><?= __('portfolio_privacy_note') ?></p>
</div>

<?php else: ?>

<?php if (count($snapshots) >= 1): ?>
<!-- Value Over Time Chart -->
<div data-animate class="bg-light-800 dark:bg-dark-700 border border-light-500/30 dark:border-dark-500/30 rounded-xl mb-6">
    <div class="flex items-center justify-between p-5 border-b border-light-500/30 dark:border-dark-500/30">
        <div class="flex items-center gap-2">
            <svg class="w-4 h-4 text-accent" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/>
            </svg>
            <h2 class="text-sm font-semibold text-gray-900 dark:text-white"><?= __('portfolio_value_history') ?></h2>
        </div>
        <?php
            $firstVal = (float)$snapshots[0]['total_value'];
            $lastVal = (float)end($snapshots)['total_value'];
            $change = ($firstVal > 0 && count($snapshots) >= 2) ? round((($lastVal - $firstVal) / $firstVal) * 100, 1) : 0;
        ?>
        <?php if (count($snapshots) >= 2): ?>
        <span class="text-xs font-semibold <?= $change >= 0 ? 'text-success' : 'text-danger' ?>">
            <?= $change >= 0 ? '+' : '' ?><?= $change ?>%
        </span>
        <?php endif; ?>
    </div>
    <div class="p-5">
        <canvas id="valueChart" height="180"></canvas>
    </div>
</div>
<?php endif; ?>

<!-- Inventory Table -->
<div data-animate class="bg-light-800 dark:bg-dark-700 border border-light-500/30 dark:border-dark-500/30 rounded-xl overflow-hidden">
    <div class="flex items-center justify-between p-5 border-b border-light-500/30 dark:border-dark-500/30">
        <h2 class="text-sm font-semibold text-gray-900 dark:text-white"><?= __('portfolio_inventory') ?></h2>
        <input type="text" id="inventory-search" placeholder="<?= __('portfolio_search') ?>"
               class="w-64 bg-light-700 dark:bg-dark-600 border border-light-500/50 dark:border-dark-500/50 rounded-lg px-3 py-1.5 text-xs text-gray-700 dark:text-gray-300 placeholder-gray-400 focus:outline-none focus:border-accent/50 transition-all">
    </div>
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead>
                <tr class="text-[10px] text-gray-400 uppercase tracking-wider">
                    <th class="text-left px-5 py-3"><?= __('portfolio_col_item') ?></th>
                    <th class="text-center px-3 py-3"><?= __('portfolio_col_qty') ?></th>
                    <th class="text-right px-3 py-3"><?= __('portfolio_col_unit_price') ?></th>
                    <th class="text-right px-3 py-3"><?= __('portfolio_col_total') ?></th>
                    <th class="text-center px-3 py-3"><?= __('portfolio_col_tradable') ?></th>
                    <th class="text-right px-5 py-3"><?= __('portfolio_col_share') ?></th>
                </tr>
            </thead>
            <tbody id="inventory-body">
                <?php foreach ($items as $item): ?>
                <tr class="inventory-row border-t border-light-500/10 dark:border-dark-500/20 hover:bg-light-700/50 dark:hover:bg-dark-600/50 transition-colors"
                    data-name="<?= htmlspecialchars(strtolower($item['market_hash_name'])) ?>">
                    <td class="px-5 py-3">
                        <div class="flex items-center gap-3">
                            <?php if ($item['icon_url']): ?>
                                <img src="<?= htmlspecialchars($item['icon_url']) ?>" alt=""
                                     class="w-10 h-10 rounded-lg object-contain bg-light-600 dark:bg-dark-600 flex-shrink-0"
                                     loading="lazy" onerror="this.style.display='none'">
                            <?php else: ?>
                                <div class="w-10 h-10 rounded-lg bg-light-600 dark:bg-dark-600 flex-shrink-0"></div>
                            <?php endif; ?>
                            <span class="text-sm font-medium text-gray-900 dark:text-gray-200 truncate max-w-[300px]">
                                <?= htmlspecialchars($item['market_hash_name']) ?>
                            </span>
                        </div>
                    </td>
                    <td class="px-3 py-3 text-center">
                        <span class="text-sm text-gray-600 dark:text-gray-400"><?= $item['quantity'] ?></span>
                    </td>
                    <td class="px-3 py-3 text-right">
                        <?php if ($item['unit_price']): ?>
                            <span class="text-sm font-medium text-gray-900 dark:text-gray-200"><?= $currencySymbol . number_format($item['unit_price'], 2) ?></span>
                        <?php else: ?>
                            <span class="text-xs text-gray-400">-</span>
                        <?php endif; ?>
                    </td>
                    <td class="px-3 py-3 text-right">
                        <?php if ($item['total_value']): ?>
                            <span class="text-sm font-bold text-accent"><?= $currencySymbol . number_format($item['total_value'], 2) ?></span>
                        <?php else: ?>
                            <span class="text-xs text-gray-400">-</span>
                        <?php endif; ?>
                    </td>
                    <td class="px-3 py-3 text-center">
                        <?php if ($item['tradable']): ?>
                            <span class="inline-block w-2 h-2 rounded-full bg-success"></span>
                        <?php else: ?>
                            <span class="inline-block w-2 h-2 rounded-full bg-gray-400"></span>
                        <?php endif; ?>
                    </td>
                    <td class="px-5 py-3 text-right">
                        <?php
                            $share = $totalValue > 0 && $item['total_value'] ? round(($item['total_value'] / $totalValue) * 100, 1) : 0;
                        ?>
                        <div class="flex items-center justify-end gap-2">
                            <div class="w-16 h-1.5 bg-light-600 dark:bg-dark-500 rounded-full overflow-hidden">
                                <div class="h-full bg-accent rounded-full" style="width: <?= min($share, 100) ?>%"></div>
                            </div>
                            <span class="text-[11px] text-gray-400 w-10 text-right"><?= $share ?>%</span>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

<script>
// Afficher l'heure de sync en timezone locale
const syncEl = document.getElementById('last-sync-time');
if (syncEl) {
    const d = new Date(syncEl.getAttribute('datetime'));
    syncEl.textContent = d.toLocaleTimeString([], {hour:'2-digit', minute:'2-digit'}) + ' ' + d.toLocaleDateString([], {day:'2-digit', month:'2-digit'});
}

// Refresh via AJAX
document.getElementById('refresh-form')?.addEventListener('submit', function(e) {
    e.preventDefault();
    const btn = document.getElementById('refresh-btn');
    const icon = document.getElementById('refresh-icon');
    const text = document.getElementById('refresh-text');
    if (btn.disabled) return;
    btn.disabled = true;
    icon.classList.add('animate-spin');
    text.textContent = '<?= __("portfolio_loading") ?>';

    fetch('<?= APP_URL ?>/api/portfolio.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'action=refresh&csrf_token=' + encodeURIComponent(document.querySelector('[name=csrf_token]').value),
    })
    .then(r => r.json())
    .then(data => {
        if (data.error) {
            alert(data.error);
            btn.disabled = false;
            icon.classList.remove('animate-spin');
            text.textContent = '<?= __("portfolio_refresh") ?>';
        } else if (data.pricing === 'background') {
            // Inventaire synced, prix en cours en arrière-plan
            // Afficher un message et recharger après 30s quand les prix sont prêts
            text.textContent = '<?= getLang() === "fr" ? "Calcul des prix..." : "Pricing..." ?>';
            icon.classList.remove('animate-spin');
            let remaining = 30;
            const interval = setInterval(() => {
                remaining--;
                text.textContent = (remaining > 0)
                    ? '<?= getLang() === "fr" ? "Mise à jour dans" : "Updating in" ?> ' + remaining + 's'
                    : '<?= getLang() === "fr" ? "Chargement..." : "Loading..." ?>';
                if (remaining <= 0) {
                    clearInterval(interval);
                    window.location.reload();
                }
            }, 1000);
        } else {
            window.location.reload();
        }
    })
    .catch(() => {
        alert('Error fetching inventory');
        btn.disabled = false;
        icon.classList.remove('animate-spin');
        text.textContent = '<?= __("portfolio_refresh") ?>';
    });
});

// Search filter
document.getElementById('inventory-search')?.addEventListener('input', function() {
    const q = this.value.toLowerCase();
    document.querySelectorAll('.inventory-row').forEach(row => {
        row.style.display = row.dataset.name.includes(q) ? '' : 'none';
    });
});

<?php if (count($snapshots) >= 1): ?>
// Value history chart
const ctx = document.getElementById('valueChart')?.getContext('2d');
if (ctx) {
    const isDark = document.documentElement.classList.contains('dark');
    new Chart(ctx, {
        type: 'line',
        data: {
            labels: <?= json_encode(array_column($snapshots, 'snapshot_at')) ?>,
            datasets: [{
                label: '<?= __("portfolio_total_value") ?>',
                data: <?= json_encode(array_map('floatval', array_column($snapshots, 'total_value'))) ?>,
                borderColor: '#6c5ce7',
                backgroundColor: 'rgba(108, 92, 231, 0.1)',
                fill: true,
                tension: 0.3,
                pointRadius: 3,
                pointHoverRadius: 6,
                borderWidth: 2,
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: {
                    backgroundColor: isDark ? '#1e1e2a' : '#fff',
                    titleColor: isDark ? '#fff' : '#111',
                    bodyColor: isDark ? '#aaa' : '#555',
                    borderColor: isDark ? '#333' : '#ddd',
                    borderWidth: 1,
                    callbacks: {
                        label: function(ctx) { return '<?= $currencySymbol ?>' + ctx.parsed.y.toFixed(2); }
                    }
                }
            },
            scales: {
                x: {
                    grid: { color: isDark ? '#ffffff08' : '#00000008' },
                    ticks: { color: isDark ? '#666' : '#999', font: { size: 10 }, maxTicksLimit: 8 },
                },
                y: {
                    grid: { color: isDark ? '#ffffff08' : '#00000008' },
                    ticks: {
                        color: isDark ? '#666' : '#999', font: { size: 10 },
                        callback: function(v) { return '<?= $currencySymbol ?>' + v.toFixed(0); }
                    },
                }
            }
        }
    });
}
<?php endif; ?>
</script>
