<?php
require_once __DIR__ . '/../config/app.php';
requireAuth();
require_once __DIR__ . '/../api/SkinImageHelper.php';

$db = getDB();
$userId = $_SESSION['user_id'];

$search = trim($_GET['search'] ?? '');
$period = (int)($_GET['period'] ?? 7);
if (!in_array($period, [7, 30, 90, 180])) $period = 7;

$history = [];
$stats = ['avg' => null, 'min' => null, 'max' => null, 'listings' => null, 'trend' => null];
$liveData = null;

if ($search !== '') {
    // 1. Toujours fetcher les prix live depuis CSFloat pour cette recherche
    require_once __DIR__ . '/../config/csfloat.php';
    require_once __DIR__ . '/../api/CsfloatClient.php';
    require_once __DIR__ . '/../api/SkinImageHelper.php';
    $client = new CsfloatClient();
    $listings = $client->searchListings($search, sort: 'lowest_price', limit: 50);

    if ($listings && !empty($listings['data'])) {
        SkinImageHelper::saveFromListings($listings['data']);
        $prices = array_map(fn($l) => $l['price'] / 100, $listings['data']);
        $avgPrice = round(array_sum($prices) / count($prices), 2);
        $minPrice = round(min($prices), 2);
        $maxPrice = round(max($prices), 2);
        $totalListings = count($prices);

        $liveData = [
            'avg_price' => $avgPrice,
            'min_price' => $minPrice,
            'max_price' => $maxPrice,
            'total_listings' => $totalListings,
        ];

        // Sauvegarder le snapshot dans price_history
        $stmtInsert = $db->prepare("
            INSERT INTO price_history (market_hash_name, avg_price, min_price, max_price, total_listings, tracked_at)
            VALUES (:name, :avg, :min, :max, :total, NOW())
        ");
        $stmtInsert->execute([
            ':name' => $search,
            ':avg' => $avgPrice,
            ':min' => $minPrice,
            ':max' => $maxPrice,
            ':total' => $totalListings,
        ]);

        // Stats live
        $stats['avg'] = $avgPrice;
        $stats['min'] = $minPrice;
        $stats['max'] = $maxPrice;
        $stats['listings'] = $totalListings;
    }

    // 2. Charger l'historique depuis la BDD (inclut le snapshot qu'on vient d'insérer)
    $stmt = $db->prepare("
        SELECT avg_price, min_price, max_price, total_listings, tracked_at
        FROM price_history
        WHERE market_hash_name = :name
          AND tracked_at >= DATE_SUB(NOW(), INTERVAL :days DAY)
        ORDER BY tracked_at ASC
    ");
    $stmt->execute([':name' => $search, ':days' => $period]);
    $history = $stmt->fetchAll();

    // 3. Calculer la tendance si on a assez de données
    if (count($history) >= 2) {
        $firstEntry = reset($history);
        $lastEntry = end($history);
        if ($firstEntry['avg_price'] > 0) {
            $stats['trend'] = round((($lastEntry['avg_price'] - $firstEntry['avg_price']) / $firstEntry['avg_price']) * 100, 2);
        }
    }
}

// Données pour Chart.js
$chartLabels = [];
$chartAvg = [];
$chartMin = [];
$chartMax = [];
foreach ($history as $h) {
    $chartLabels[] = date('d/m H:i', strtotime($h['tracked_at']));
    $chartAvg[] = (float)$h['avg_price'];
    $chartMin[] = (float)$h['min_price'];
    $chartMax[] = (float)$h['max_price'];
}

$pageTitle = __('nav_tracker');
$pageSubtitle = __('tracker_subtitle');
require_once __DIR__ . '/../includes/header.php';
?>

<!-- Filtres -->
<div data-animate class="bg-light-800 dark:bg-dark-700 border border-light-500/30 dark:border-dark-500/30 rounded-xl p-5 mb-6 relative z-20">
    <form method="GET" class="flex flex-wrap items-end gap-4">
        <div class="flex-1 min-w-[250px] relative" id="tracker-autocomplete">
            <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 mb-1.5"><?= __('skin_name') ?></label>
            <input type="text" name="search" id="tracker-input" autocomplete="off" value="<?= htmlspecialchars($search) ?>" placeholder="<?= __('skin_placeholder') ?>"
                   class="w-full bg-light-700 dark:bg-dark-600 border border-light-500/50 dark:border-dark-500/50 rounded-lg px-4 py-2.5 text-sm text-gray-700 dark:text-gray-300 placeholder-gray-400 dark:placeholder-gray-500 focus:outline-none focus:border-accent/50 focus:ring-1 focus:ring-accent/25 transition-all">
            <div id="tracker-dropdown" class="hidden absolute z-50 w-full mt-1 bg-light-700 dark:bg-dark-600 border border-light-500/50 dark:border-dark-500/50 rounded-lg shadow-xl max-h-64 overflow-y-auto"></div>
        </div>
        <div>
            <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 mb-1.5"><?= __('period') ?></label>
            <select name="period" class="bg-light-700 dark:bg-dark-600 border border-light-500/50 dark:border-dark-500/50 rounded-lg px-4 py-2.5 text-sm text-gray-600 dark:text-gray-400 focus:outline-none focus:border-accent/50">
                <option value="7" <?= $period === 7 ? 'selected' : '' ?>><?= __('7_days') ?></option>
                <option value="30" <?= $period === 30 ? 'selected' : '' ?>><?= __('30_days') ?></option>
                <option value="90" <?= $period === 90 ? 'selected' : '' ?>><?= __('90_days') ?></option>
                <option value="180" <?= $period === 180 ? 'selected' : '' ?>><?= __('180_days') ?></option>
            </select>
        </div>
        <button type="submit" class="btn-shine px-6 py-2.5 bg-accent hover:bg-accent-dark text-white text-sm font-medium rounded-lg transition-colors">
            <?= __('search') ?>
        </button>
    </form>
</div>

<!-- Graphique principal -->
<div data-animate class="bg-light-800 dark:bg-dark-700 border border-light-500/30 dark:border-dark-500/30 rounded-xl mb-6">
    <div class="flex items-center justify-between p-5 border-b border-light-500/30 dark:border-dark-500/30">
        <div class="flex items-center gap-4">
            <?php if ($search !== ''): ?>
                <?= SkinImageHelper::img($search, '128x128', 'w-12 h-12 rounded-lg object-contain') ?>
            <?php endif; ?>
            <div>
                <h2 class="text-sm font-semibold text-gray-900 dark:text-white"><?= __('price_evolution') ?></h2>
                <p class="text-xs text-gray-400 dark:text-gray-500 mt-0.5">
                    <?= $search ? htmlspecialchars($search) : __('search_to_see') ?>
                </p>
            </div>
        </div>
        <div class="flex items-center gap-6 text-xs">
            <div class="flex items-center gap-2">
                <span class="w-2 h-2 rounded-full bg-accent"></span>
                <span class="text-gray-500 dark:text-gray-400"><?= __('avg_price') ?></span>
            </div>
            <div class="flex items-center gap-2">
                <span class="w-2 h-2 rounded-full bg-success"></span>
                <span class="text-gray-500 dark:text-gray-400"><?= __('min_price') ?></span>
            </div>
            <div class="flex items-center gap-2">
                <span class="w-2 h-2 rounded-full bg-danger"></span>
                <span class="text-gray-500 dark:text-gray-400"><?= __('max_price') ?></span>
            </div>
        </div>
    </div>
    <div class="p-5">
        <canvas id="trackerChart" height="300"></canvas>
    </div>
</div>

<!-- Stats rapides -->
<div class="grid grid-cols-1 md:grid-cols-3 gap-5 mb-6">
    <div data-animate class="bg-light-800 dark:bg-dark-700 border border-light-500/30 dark:border-dark-500/30 rounded-xl p-5">
        <span class="text-xs font-medium text-gray-400 dark:text-gray-500 uppercase tracking-wider"><?= __('current_avg') ?></span>
        <div class="text-2xl font-bold text-gray-900 dark:text-white mt-2">
            <?= $stats['avg'] !== null ? formatSkinPrice($stats['avg']) : '—' ?>
        </div>
        <div class="flex items-center gap-1 mt-1">
            <span class="text-xs text-gray-400"><?= $stats['avg'] !== null ? __('latest_snapshot') : __('no_data') ?></span>
        </div>
    </div>
    <div data-animate class="bg-light-800 dark:bg-dark-700 border border-light-500/30 dark:border-dark-500/30 rounded-xl p-5">
        <span class="text-xs font-medium text-gray-400 dark:text-gray-500 uppercase tracking-wider"><?= __('lowest_price') ?></span>
        <div class="text-2xl font-bold text-success mt-2">
            <?= $stats['min'] !== null ? formatSkinPrice($stats['min']) : '—' ?>
        </div>
        <span class="text-xs text-gray-400"><?= $stats['min'] !== null ? __('latest_snapshot') : __('no_data') ?></span>
    </div>
    <div data-animate class="bg-light-800 dark:bg-dark-700 border border-light-500/30 dark:border-dark-500/30 rounded-xl p-5">
        <span class="text-xs font-medium text-gray-400 dark:text-gray-500 uppercase tracking-wider"><?= __('trend_7d') ?></span>
        <div class="text-2xl font-bold <?= $stats['trend'] !== null ? ($stats['trend'] >= 0 ? 'text-danger' : 'text-success') : 'text-gray-900 dark:text-white' ?> mt-2">
            <?php if ($stats['trend'] !== null): ?>
                <?= $stats['trend'] >= 0 ? '+' : '' ?><?= $stats['trend'] ?>%
            <?php else: ?>
                —
            <?php endif; ?>
        </div>
        <span class="text-xs text-gray-400"><?= $stats['trend'] !== null ? __('over_period') : __('no_data') ?></span>
    </div>
</div>

<!-- Historique table -->
<div data-animate class="bg-light-800 dark:bg-dark-700 border border-light-500/30 dark:border-dark-500/30 rounded-xl">
    <div class="flex items-center justify-between p-5 border-b border-light-500/30 dark:border-dark-500/30">
        <h2 class="text-sm font-semibold text-gray-900 dark:text-white"><?= __('price_history') ?></h2>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead>
                <tr class="border-b border-light-500/30 dark:border-dark-500/30">
                    <th class="text-left px-5 py-3 text-xs font-medium text-gray-400 dark:text-gray-500 uppercase tracking-wider"><?= __('date') ?></th>
                    <th class="text-left px-5 py-3 text-xs font-medium text-gray-400 dark:text-gray-500 uppercase tracking-wider"><?= __('avg_price') ?></th>
                    <th class="text-left px-5 py-3 text-xs font-medium text-gray-400 dark:text-gray-500 uppercase tracking-wider"><?= __('min') ?></th>
                    <th class="text-left px-5 py-3 text-xs font-medium text-gray-400 dark:text-gray-500 uppercase tracking-wider"><?= __('max') ?></th>
                    <th class="text-left px-5 py-3 text-xs font-medium text-gray-400 dark:text-gray-500 uppercase tracking-wider"><?= __('listings') ?></th>
                    <th class="text-left px-5 py-3 text-xs font-medium text-gray-400 dark:text-gray-500 uppercase tracking-wider"><?= __('variation') ?></th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($history)): ?>
                <tr>
                    <td colspan="6" class="px-5 py-12 text-center text-gray-400 dark:text-gray-500 text-xs">
                        <?= $search ? __('no_price_data') : __('search_for_history') ?>
                    </td>
                </tr>
                <?php else: ?>
                <?php
                $prev = null;
                $reversed = array_reverse($history);
                foreach ($reversed as $h):
                    $variation = null;
                    if ($prev && $prev['avg_price'] > 0) {
                        $variation = round((($h['avg_price'] - $prev['avg_price']) / $prev['avg_price']) * 100, 2);
                    }
                ?>
                <tr class="border-b border-light-500/20 dark:border-dark-500/20 hover:bg-light-700/30 dark:hover:bg-dark-600/20 transition-colors">
                    <td class="px-5 py-3 text-gray-700 dark:text-gray-300"><?= date('d/m/Y H:i', strtotime($h['tracked_at'])) ?></td>
                    <td class="px-5 py-3 font-semibold text-gray-900 dark:text-white"><?= formatSkinPrice($h['avg_price']) ?></td>
                    <td class="px-5 py-3 text-success"><?= formatSkinPrice($h['min_price']) ?></td>
                    <td class="px-5 py-3 text-danger"><?= formatSkinPrice($h['max_price']) ?></td>
                    <td class="px-5 py-3 text-gray-500 dark:text-gray-400"><?= $h['total_listings'] ?></td>
                    <td class="px-5 py-3">
                        <?php if ($variation !== null): ?>
                            <span class="text-xs font-medium <?= $variation >= 0 ? 'text-danger' : 'text-success' ?>">
                                <?= $variation >= 0 ? '+' : '' ?><?= $variation ?>%
                            </span>
                        <?php else: ?>
                            <span class="text-xs text-gray-400">—</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php $prev = $h; endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

<script>
const isDark = document.documentElement.classList.contains('dark');
const chartLabels = <?= json_encode($chartLabels) ?>;
<?php
    // Convert chart data from USD to user currency
    $curCode = getCurrency();
    $curInfo = CURRENCIES[$curCode] ?? CURRENCIES['USD'];
    $usdRate = CURRENCIES['USD']['rate'];
    // Conversion factor: USD -> target currency
    $convFactor = ($curCode === 'USD') ? 1 : $curInfo['rate'] / $usdRate;
    $curSymbol = $curInfo['symbol'];
    $curPos = $curInfo['position'];
?>
const convFactor = <?= $convFactor ?>;
const curSymbol = '<?= addslashes($curSymbol) ?>';
const curPos = '<?= $curPos ?>';
const chartAvg = <?= json_encode($chartAvg) ?>.map(v => v !== null ? +(v * convFactor).toFixed(2) : null);
const chartMin = <?= json_encode($chartMin) ?>.map(v => v !== null ? +(v * convFactor).toFixed(2) : null);
const chartMax = <?= json_encode($chartMax) ?>.map(v => v !== null ? +(v * convFactor).toFixed(2) : null);
function fmtPrice(v) { return curPos === 'before' ? curSymbol + v : v + curSymbol; }

const tCtx = document.getElementById('trackerChart').getContext('2d');
new Chart(tCtx, {
    type: 'line',
    data: {
        labels: chartLabels.length ? chartLabels : ['', '', '', '', '', '', ''],
        datasets: [
            {
                label: '<?= __('avg_price') ?>',
                data: chartAvg.length ? chartAvg : [null, null, null, null, null, null, null],
                borderColor: '#6c5ce7',
                backgroundColor: 'rgba(108, 92, 231, 0.05)',
                borderWidth: 2, fill: true, tension: 0.4, pointRadius: chartAvg.length > 20 ? 0 : 3,
            },
            {
                label: '<?= __('min_price') ?>',
                data: chartMin.length ? chartMin : [null, null, null, null, null, null, null],
                borderColor: '#00cec9',
                borderWidth: 1.5, borderDash: [5, 5], fill: false, tension: 0.4, pointRadius: 0,
            },
            {
                label: '<?= __('max_price') ?>',
                data: chartMax.length ? chartMax : [null, null, null, null, null, null, null],
                borderColor: '#ff7675',
                borderWidth: 1.5, borderDash: [5, 5], fill: false, tension: 0.4, pointRadius: 0,
            }
        ]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { display: false } },
        scales: {
            x: { grid: { display: false }, ticks: { color: isDark ? '#555' : '#9ca3af', maxTicksLimit: 10 } },
            y: {
                grid: { color: isDark ? 'rgba(42,42,61,0.5)' : 'rgba(209,213,224,0.5)', drawBorder: false },
                ticks: { color: isDark ? '#555' : '#9ca3af', callback: v => fmtPrice(v) }
            }
        }
    }
});

// Autocomplete pour le tracker
(function() {
    const input = document.getElementById('tracker-input');
    const dropdown = document.getElementById('tracker-dropdown');
    let debounceTimer = null;
    let currentIndex = -1;

    function showResults(results, query) {
        if (!results.length) { dropdown.classList.add('hidden'); return; }
        currentIndex = -1;
        const words = query.toLowerCase().split(/\s+/);
        dropdown.innerHTML = results.map((name, i) => {
            let html = name;
            words.forEach(w => {
                if (!w) return;
                const re = new RegExp('(' + w.replace(/[.*+?^${}()|[\]\\]/g, '\\$&') + ')', 'gi');
                html = html.replace(re, '<mark class="bg-accent/30 text-inherit rounded px-0.5">$1</mark>');
            });
            return `<div class="autocomplete-item px-4 py-2.5 text-sm text-gray-700 dark:text-gray-300 hover:bg-accent/10 cursor-pointer transition-colors" data-index="${i}" data-value="${name.replace(/"/g, '&quot;')}">${html}</div>`;
        }).join('');
        dropdown.classList.remove('hidden');
    }

    input.addEventListener('input', function() {
        const q = this.value.trim();
        clearTimeout(debounceTimer);
        if (q.length < 2) { dropdown.classList.add('hidden'); return; }
        debounceTimer = setTimeout(() => {
            fetch('/FloatSniper/api/search_skins.php?q=' + encodeURIComponent(q))
                .then(r => r.json())
                .then(data => showResults(data, q))
                .catch(() => dropdown.classList.add('hidden'));
        }, 200);
    });

    dropdown.addEventListener('click', function(e) {
        const item = e.target.closest('.autocomplete-item');
        if (item) { input.value = item.dataset.value; dropdown.classList.add('hidden'); }
    });

    input.addEventListener('keydown', function(e) {
        const items = dropdown.querySelectorAll('.autocomplete-item');
        if (!items.length || dropdown.classList.contains('hidden')) return;
        if (e.key === 'ArrowDown') { e.preventDefault(); currentIndex = Math.min(currentIndex + 1, items.length - 1); items.forEach((el, i) => el.classList.toggle('bg-accent/10', i === currentIndex)); items[currentIndex].scrollIntoView({ block: 'nearest' }); }
        else if (e.key === 'ArrowUp') { e.preventDefault(); currentIndex = Math.max(currentIndex - 1, 0); items.forEach((el, i) => el.classList.toggle('bg-accent/10', i === currentIndex)); items[currentIndex].scrollIntoView({ block: 'nearest' }); }
        else if (e.key === 'Enter' && currentIndex >= 0) { e.preventDefault(); input.value = items[currentIndex].dataset.value; dropdown.classList.add('hidden'); }
        else if (e.key === 'Escape') { dropdown.classList.add('hidden'); }
    });

    document.addEventListener('click', function(e) {
        if (!e.target.closest('#tracker-autocomplete')) dropdown.classList.add('hidden');
    });
})();
</script>
