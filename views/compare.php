<?php
require_once __DIR__ . '/../config/app.php';
requireAuth();
require_once __DIR__ . '/../api/PriceComparator.php';
require_once __DIR__ . '/../api/SkinImageHelper.php';

$comparison = null;
$search = trim($_GET['search'] ?? '');

if ($search !== '') {
    $comparator = new PriceComparator();
    $comparison = $comparator->compare($search);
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
        <button type="submit" class="btn-shine px-6 py-2.5 bg-accent hover:bg-accent-dark text-white text-sm font-medium rounded-lg transition-colors">
            <?= __('compare') ?>
        </button>
    </form>
</div>

<?php if ($comparison && !empty($comparison['prices'])): ?>

<!-- Résultat de comparaison -->
<?php $sourceConfig = PriceComparator::getMarketplaceConfig(); ?>
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4 mb-6">
    <?php
    foreach (array_keys($sourceConfig) as $source):
        $data = $comparison['prices'][$source] ?? null;
        $config = $sourceConfig[$source];
        $isBest = ($comparison['best_source'] === $source);
    ?>
    <div data-animate class="bg-light-800 dark:bg-dark-700 border <?= $isBest ? 'border-accent' : 'border-light-500/30 dark:border-dark-500/30' ?> rounded-xl p-5 relative">
        <?php if ($isBest): ?>
            <div class="absolute -top-2.5 left-4 px-2 py-0.5 bg-accent text-white text-[10px] font-bold rounded uppercase"><?= __('best_price') ?></div>
        <?php endif; ?>

        <div class="flex items-center gap-2 mb-4">
            <span class="w-2.5 h-2.5 rounded-full bg-<?= $config['color'] ?>"></span>
            <h3 class="text-sm font-semibold text-gray-900 dark:text-white"><?= $config['name'] ?></h3>
            <span class="ml-auto text-[10px] text-gray-400 bg-light-600 dark:bg-dark-500 px-1.5 py-0.5 rounded"><?= __('fee') ?> <?= $config['fee'] ?></span>
        </div>

        <?php if ($data): ?>
            <div class="space-y-3">
                <div>
                    <span class="text-xs text-gray-400 dark:text-gray-500"><?= __('min_price_label') ?></span>
                    <p class="text-2xl font-bold <?= $isBest ? 'text-accent' : 'text-gray-900 dark:text-white' ?>">
                        <?= formatSkinPrice($data['min_price']) ?>
                    </p>
                </div>
                <div class="flex justify-between">
                    <div>
                        <span class="text-[10px] text-gray-400 dark:text-gray-500"><?= __('avg_price_label') ?></span>
                        <p class="text-sm font-medium text-gray-600 dark:text-gray-300"><?= formatSkinPrice($data['avg_price'] ?? 0) ?></p>
                    </div>
                    <div class="text-right">
                        <span class="text-[10px] text-gray-400 dark:text-gray-500"><?= __('listings') ?></span>
                        <p class="text-sm font-medium text-gray-600 dark:text-gray-300"><?= $data['listings'] ?></p>
                    </div>
                </div>
                <a href="<?= $data['url'] ?>" target="_blank"
                   class="block w-full text-center py-2 bg-<?= $config['color'] ?>/10 hover:bg-<?= $config['color'] ?>/20 text-<?= $config['color'] ?> text-xs font-medium rounded-lg transition-colors">
                    <?= __('view_on') ?> <?= $config['name'] ?>
                </a>
            </div>
        <?php else: ?>
            <div class="py-8 text-center">
                <p class="text-xs text-gray-400 dark:text-gray-500"><?= __('no_data_available') ?></p>
            </div>
        <?php endif; ?>
    </div>
    <?php endforeach; ?>
</div>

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
(function() {
    const input = document.getElementById('compare-input');
    const dropdown = document.getElementById('compare-dropdown');
    if (!input || !dropdown) return;
    let debounceTimer = null;
    let currentIndex = -1;

    function highlight(text, query) {
        const words = query.toLowerCase().split(/\s+/);
        let result = text;
        words.forEach(w => {
            if (!w) return;
            const re = new RegExp('(' + w.replace(/[.*+?^${}()|[\]\\]/g, '\\$&') + ')', 'gi');
            result = result.replace(re, '<mark class="bg-accent/30 text-inherit rounded px-0.5">$1</mark>');
        });
        return result;
    }

    function showResults(results, query) {
        if (!results.length) { dropdown.classList.add('hidden'); return; }
        currentIndex = -1;
        dropdown.innerHTML = results.map((name, i) =>
            `<div class="autocomplete-item px-4 py-2.5 text-sm text-gray-700 dark:text-gray-300 hover:bg-accent/10 cursor-pointer transition-colors" data-index="${i}" data-value="${name.replace(/"/g, '&quot;')}">${highlight(name, query)}</div>`
        ).join('');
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
        if (!e.target.closest('#compare-autocomplete')) dropdown.classList.add('hidden');
    });
})();
</script>
