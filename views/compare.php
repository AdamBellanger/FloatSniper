<?php
require_once __DIR__ . '/../config/app.php';
requireAuth();
require_once __DIR__ . '/../api/PriceComparator.php';
require_once __DIR__ . '/../api/SkinImageHelper.php';

$comparison = null;
$search = trim($_GET['search'] ?? '');
$limits = getUserLimits();
$userPlan = currentUser()['plan'] ?? 'free';

// Marketplaces disponibles selon le plan
$premiumMarkets = ['skinbaron', 'bitskins'];
$availableMarkets = array_keys(PriceComparator::getMarketplaceConfig());
if (!($limits['premium_marketplaces'] ?? false)) {
    $availableMarkets = array_diff($availableMarkets, $premiumMarkets);
}

if ($search !== '') {
    $comparator = new PriceComparator();
    $comparison = $comparator->compare($search);
    // Filtrer les résultats selon le plan
    if ($comparison && !($limits['premium_marketplaces'] ?? false)) {
        foreach ($premiumMarkets as $m) {
            unset($comparison['prices'][$m]);
        }
    }
}

$pageTitle = __('nav_compare');
$pageSubtitle = __('compare_subtitle');
require_once __DIR__ . '/../includes/header.php';
?>

<!-- Barre de recherche -->
<div data-animate class="bg-light-800 dark:bg-dark-700 border border-light-500/30 dark:border-dark-500/30 rounded-xl p-5 mb-6 relative z-20 overflow-visible">
    <form method="GET" class="flex items-end gap-4">
        <div class="flex-1 relative" id="compare-autocomplete">
            <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 mb-1.5"><?= __('skin_name') ?></label>
            <input type="text" name="search" id="compare-input" autocomplete="off" value="<?= htmlspecialchars($search) ?>"
                   placeholder="<?= __('skin_placeholder') ?>"
                   class="w-full bg-light-700 dark:bg-dark-600 border border-light-500/50 dark:border-dark-500/50 rounded-lg px-4 py-2.5 text-sm text-gray-700 dark:text-gray-300 placeholder-gray-400 dark:placeholder-gray-500 focus:outline-none focus:border-accent/50 focus:ring-1 focus:ring-accent/25 transition-all">
            <div id="compare-dropdown" class="hidden absolute z-50 w-full mt-1 bg-light-700 dark:bg-dark-600 border border-light-500/50 dark:border-dark-500/50 rounded-lg shadow-xl max-h-64 overflow-y-auto"></div>
        </div>
        <button type="submit" id="compare-btn" class="btn-shine px-6 py-2.5 bg-accent hover:bg-accent-dark text-white text-sm font-medium rounded-lg transition-colors flex items-center gap-2">
            <svg id="compare-spinner" class="hidden w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/></svg>
            <span id="compare-btn-label"><?= __('compare') ?></span>
        </button>
    </form>
</div>
<script>
document.querySelector('form[method="GET"]').addEventListener('submit', function() {
    document.getElementById('compare-spinner').classList.remove('hidden');
    document.getElementById('compare-btn-label').textContent = '<?= getLang() === "fr" ? "Chargement…" : "Loading…" ?>';
    document.getElementById('compare-btn').disabled = true;
});
</script>

<?php if ($comparison && !empty($comparison['prices'])): ?>

<!-- Résultat de comparaison -->
<?php $sourceConfig = PriceComparator::getMarketplaceConfig(); ?>

<?php if (!($limits['premium_marketplaces'] ?? false)): ?>
<div data-animate class="bg-amber-500/5 border border-amber-500/20 rounded-xl px-5 py-3 mb-5 flex items-center gap-3">
    <svg class="w-4 h-4 text-amber-500 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 9l4-5h10l4 5-9 13L3 9z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M3 9h18M8 4l-1 5 5 13M16 4l1 5-5 13"/></svg>
    <p class="text-xs text-amber-400">
        <?= getLang() === 'fr'
            ? 'SkinBaron et BitSkins sont réservés aux abonnés <strong>Premium</strong>.'
            : 'SkinBaron and BitSkins are available for <strong>Premium</strong> subscribers only.' ?>
        <a href="/views/plans.php" class="underline ml-1"><?= getLang() === 'fr' ? 'Voir les plans' : 'View plans' ?></a>
    </p>
</div>
<?php endif; ?>

<?php
$marketCount = count($availableMarkets);
?>
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
    <?php
    $marketKeys = array_values($availableMarkets);
    foreach ($marketKeys as $i => $source):
        $data = $comparison['prices'][$source] ?? null;
        $config = $sourceConfig[$source];
        $isBest = ($comparison['best_source'] === $source);
    ?>
    <div data-animate class="bg-light-800 dark:bg-dark-700 border <?= $isBest ? 'border-accent' : 'border-light-500/30 dark:border-dark-500/30' ?> rounded-xl p-5 relative flex flex-col min-h-[170px]">
        <?php if ($isBest): ?>
            <div class="absolute -top-2.5 left-4 px-2 py-0.5 bg-accent text-white text-[10px] font-bold rounded uppercase"><?= __('best_price') ?></div>
        <?php endif; ?>

        <!-- Header -->
        <div class="flex items-center gap-2 mb-4">
            <span class="w-2.5 h-2.5 rounded-full bg-<?= $config['color'] ?> flex-shrink-0"></span>
            <h3 class="text-sm font-semibold text-gray-900 dark:text-white truncate"><?= $config['name'] ?></h3>
            <span class="ml-auto text-[10px] text-gray-400 bg-light-600 dark:bg-dark-500 px-1.5 py-0.5 rounded flex-shrink-0"><?= __('fee') ?> <?= $config['fee'] ?></span>
        </div>

        <?php if ($data): ?>
            <!-- Prix -->
            <div class="flex-1 flex flex-col justify-between">
                <div class="space-y-3">
                    <div>
                        <span class="text-xs text-gray-400 dark:text-gray-500"><?= __('min_price_label') ?></span>
                        <p class="text-2xl font-bold <?= $isBest ? 'text-accent' : 'text-gray-900 dark:text-white' ?> leading-tight">
                            <?= formatSkinPrice($data['min_price'] ?? 0) ?>
                        </p>
                    </div>
                    <?php $realCost = $data['min_price'] ? round($data['min_price'] * (1 + $data['fee'] / 100), 2) : null; ?>
                    <div>
                        <span class="text-[10px] text-gray-400 dark:text-gray-500"><?= getLang() === 'fr' ? 'Prix après taxe' : 'After fee' ?></span>
                        <p class="text-sm font-medium text-warning"><?= $realCost ? formatSkinPrice($realCost) : '—' ?></p>
                    </div>
                    <div class="flex justify-between items-end">
                        <div>
                            <span class="text-[10px] text-gray-400 dark:text-gray-500"><?= __('avg_price_label') ?></span>
                            <p class="text-sm font-medium text-gray-600 dark:text-gray-300"><?= formatSkinPrice($data['avg_price'] ?? 0) ?></p>
                        </div>
                        <div class="text-right">
                            <span class="text-[10px] text-gray-400 dark:text-gray-500"><?= __('listings') ?></span>
                            <p class="text-sm font-medium text-gray-600 dark:text-gray-300"><?= $data['listings'] ?></p>
                        </div>
                    </div>
                </div>
                <a href="<?= $data['url'] ?>" target="_blank"
                   class="mt-4 block w-full text-center py-2 bg-<?= $config['color'] ?>/10 hover:bg-<?= $config['color'] ?>/20 text-<?= $config['color'] ?> text-xs font-medium rounded-lg transition-colors">
                    <?= __('view_on') ?> <?= $config['name'] ?>
                </a>
            </div>
        <?php else: ?>
            <!-- Pas de données -->
            <div class="flex-1 flex flex-col items-center justify-center text-center gap-2">
                <?php if (in_array($source, ['skinbaron', 'bitskins'])): ?>
                    <svg class="w-6 h-6 text-gray-300 dark:text-gray-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"/></svg>
                    <p class="text-xs text-gray-400 dark:text-gray-500"><?= getLang() === 'fr' ? 'Clé API requise' : 'API key required' ?></p>
                    <?php if ($search !== ''): ?>
                    <a href="<?= ($config['url'])($search) ?>" target="_blank" class="text-[10px] text-<?= $config['color'] ?> hover:underline">
                        <?= getLang() === 'fr' ? 'Voir sur ' : 'View on ' ?><?= $config['name'] ?> →
                    </a>
                    <?php endif; ?>
                <?php else: ?>
                    <svg class="w-6 h-6 text-gray-300 dark:text-gray-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"/></svg>
                    <p class="text-xs text-gray-400 dark:text-gray-500"><?= __('no_data_available') ?></p>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
    <?php endforeach; ?>

    <!-- Carte graphique Chart.js — 8ème carte, même taille que les autres -->
    <?php
    $chartLabels = [];
    $chartPrices = [];
    $chartColors = [];
    $colorMap = [
        'accent' => '#6c5ce7', 'orange-400' => '#fb923c', 'green-400' => '#4ade80',
        'cyan-400' => '#22d3ee', 'blue-400' => '#60a5fa', 'emerald-400' => '#34d399',
        'violet-400' => '#a78bfa', 'yellow-400' => '#facc15',
    ];
    foreach ($availableMarkets as $source) {
        $d = $comparison['prices'][$source] ?? null;
        if (!$d || !$d['min_price']) continue;
        $cfg = $sourceConfig[$source];
        $chartLabels[] = $cfg['name'];
        $chartPrices[] = $d['min_price'];
        $chartColors[] = $colorMap[$cfg['color']] ?? '#6c5ce7';
    }
    ?>
    <div data-animate class="bg-light-800 dark:bg-dark-700 border border-light-500/30 dark:border-dark-500/30 rounded-xl p-5 flex flex-col">
        <h3 class="text-sm font-semibold text-gray-900 dark:text-white mb-3">
            <?= getLang() === 'fr' ? 'Vue d\'ensemble' : 'Price overview' ?>
        </h3>
        <div class="flex-1 min-h-0">
            <canvas id="compareChart"></canvas>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4/dist/chart.umd.min.js"></script>
<script>
(function() {
    const labels = <?= json_encode($chartLabels) ?>;
    const prices = <?= json_encode($chartPrices) ?>;
    const colors = <?= json_encode($chartColors) ?>;
    const ctx = document.getElementById('compareChart').getContext('2d');
    new Chart(ctx, {
        type: 'line',
        data: {
            labels: labels,
            datasets: [{
                label: '<?= getLang() === 'fr' ? 'Prix min' : 'Min price' ?>',
                data: prices,
                borderColor: '#6c5ce7',
                backgroundColor: 'rgba(108,92,231,0.08)',
                pointBackgroundColor: colors,
                pointBorderColor: colors,
                pointRadius: 5,
                pointHoverRadius: 7,
                borderWidth: 2,
                fill: true,
                tension: 0.4,
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: true,
            plugins: {
                legend: { display: false },
                tooltip: {
                    callbacks: {
                        label: c => '$' + c.parsed.y.toFixed(2)
                    }
                }
            },
            scales: {
                x: { grid: { color: 'rgba(255,255,255,0.04)' }, ticks: { color: '#6b7280', font: { size: 9 } } },
                y: { grid: { color: 'rgba(255,255,255,0.04)' }, ticks: { color: '#6b7280', font: { size: 9 }, callback: v => '$' + v } }
            }
        }
    });
})();
</script>

<!-- Tableau comparatif détaillé -->
<div data-animate class="bg-light-800 dark:bg-dark-700 border border-light-500/30 dark:border-dark-500/30 rounded-xl">
    <div class="p-5 border-b border-light-500/30 dark:border-dark-500/30 flex items-center gap-4">
        <?= SkinImageHelper::img($search, '128x128', 'w-10 h-10 rounded-lg object-contain') ?>
        <h2 class="text-sm font-semibold text-gray-900 dark:text-white"><?= __('detailed_comparison') ?> <?= htmlspecialchars($search) ?></h2>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead>
                <tr class="border-b border-light-500/30 dark:border-dark-500/30">
                    <th class="text-left px-5 py-3 text-xs font-medium text-gray-400 dark:text-gray-500 uppercase"><?= __('marketplace') ?></th>
                    <th class="text-left px-5 py-3 text-xs font-medium text-gray-400 dark:text-gray-500 uppercase"><?= __('min_price') ?></th>
                    <th class="text-left px-5 py-3 text-xs font-medium text-gray-400 dark:text-gray-500 uppercase"><?= __('avg_price_label') ?></th>
                    <th class="text-left px-5 py-3 text-xs font-medium text-gray-400 dark:text-gray-500 uppercase"><?= __('platform_fee') ?></th>
                    <th class="text-left px-5 py-3 text-xs font-medium text-gray-400 dark:text-gray-500 uppercase"><?= __('real_cost') ?></th>
                    <th class="text-left px-5 py-3 text-xs font-medium text-gray-400 dark:text-gray-500 uppercase"><?= __('listings') ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($comparison['prices'] as $source => $data):
                    $config = $sourceConfig[$source] ?? ['name' => ucfirst($source), 'color' => 'gray-400', 'fee' => '?%'];
                    $realCost = $data['min_price'] ? round($data['min_price'] * (1 + $data['fee'] / 100), 2) : null;
                    $isBest = ($comparison['best_source'] === $source);
                ?>
                <tr class="border-b border-light-500/20 dark:border-dark-500/20 <?= $isBest ? 'bg-accent/5' : '' ?>">
                    <td class="px-5 py-3 font-medium text-gray-800 dark:text-gray-200">
                        <span class="inline-block w-2 h-2 rounded-full bg-<?= $config['color'] ?> mr-2"></span><?= $config['name'] ?>
                    </td>
                    <td class="px-5 py-3 font-semibold <?= $isBest ? 'text-accent' : 'text-gray-900 dark:text-white' ?>">
                        <?= $data['min_price'] ? formatSkinPrice($data['min_price']) : '—' ?>
                    </td>
                    <td class="px-5 py-3 text-gray-500 dark:text-gray-400">
                        <?= $data['avg_price'] ? formatSkinPrice($data['avg_price']) : '—' ?>
                    </td>
                    <td class="px-5 py-3 text-gray-500 dark:text-gray-400"><?= $data['fee'] ?>%</td>
                    <td class="px-5 py-3 text-gray-600 dark:text-gray-300"><?= $realCost ? formatSkinPrice($realCost) : '—' ?></td>
                    <td class="px-5 py-3 text-gray-500 dark:text-gray-400"><?= $data['listings'] ?? '—' ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php elseif ($search !== ''): ?>
    <div data-animate class="bg-light-800 dark:bg-dark-700 border border-light-500/30 dark:border-dark-500/30 rounded-xl p-12 text-center">
        <div class="w-16 h-16 bg-light-600 dark:bg-dark-600 rounded-2xl flex items-center justify-center mx-auto mb-4">
            <svg class="w-8 h-8 text-gray-300 dark:text-gray-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
            </svg>
        </div>
        <h3 class="text-sm font-medium text-gray-500 dark:text-gray-400 mb-1"><?= __('no_results') ?></h3>
        <p class="text-xs text-gray-400 dark:text-gray-600"><?= __('check_name') ?></p>
    </div>
<?php else: ?>
    <div data-animate class="bg-light-800 dark:bg-dark-700 border border-light-500/30 dark:border-dark-500/30 rounded-xl p-12 text-center">
        <div class="w-16 h-16 bg-light-600 dark:bg-dark-600 rounded-2xl flex items-center justify-center mx-auto mb-4">
            <svg class="w-8 h-8 text-gray-300 dark:text-gray-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M3 6l3 1m0 0l-3 9a5.002 5.002 0 006.001 0M6 7l3 9M6 7l6-2m6 2l3-1m-3 1l-3 9a5.002 5.002 0 006.001 0M18 7l3 9m-3-9l-6-2m0-2v2m0 16V5m0 16H9m3 0h3"/>
            </svg>
        </div>
        <h3 class="text-sm font-medium text-gray-500 dark:text-gray-400 mb-1"><?= __('compare_prices') ?></h3>
        <p class="text-xs text-gray-400 dark:text-gray-600 max-w-md mx-auto"><?= __('compare_desc') ?></p>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

<script>
SkinAutocomplete({
    inputId: 'compare-input',
    dropdownId: 'compare-dropdown',
    containerId: 'compare-autocomplete',
    onSelect: function(name) {
        document.getElementById('compare-input').value = name;
    }
});
</script>
