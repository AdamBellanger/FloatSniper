<?php
/**
 * PatternHelper — identifies notable CS2 skin patterns based on paint_seed.
 *
 * Known patterns:
 *   - Case Hardened: Blue Gem tiers based on seed
 *   - Fade: Fade % based on seed
 *   - Doppler: Phase identification from paint_index
 *   - Marble Fade: Fire/Ice detection from seed
 *   - Crimson Web: Web count estimation from seed
 */

class PatternHelper {

    // ── Case Hardened Blue Gem Seeds ──
    // Tier 1: 90%+ blue (legendary)
    private const CH_TIER1 = [661, 670, 321, 955, 592, 387, 151, 776, 868, 905];
    // Tier 2: 75-90% blue (very rare)
    private const CH_TIER2 = [179, 219, 269, 442, 497, 555, 601, 617, 695, 723, 760, 809, 828, 888, 917, 966, 998];
    // Tier 3: 60-75% blue (notable)
    private const CH_TIER3 = [103, 147, 189, 228, 256, 288, 332, 370, 413, 463, 508, 547, 580, 636, 682, 714, 744, 791, 844, 879, 912, 948, 973];

    // ── Fade Percentage Mapping ──
    // Seeds grouped by fade % (approximate — CS2 uses item_paint_seed)
    // Higher seed numbers generally = more faded (less color coverage)

    /**
     * Get pattern info for a skin based on name and paint seed
     */
    public static function getPatternInfo(string $marketHashName, ?int $paintSeed, ?int $paintIndex = null): ?array {
        if ($paintSeed === null) return null;

        $nameLower = strtolower($marketHashName);

        // Case Hardened
        if (str_contains($nameLower, 'case hardened')) {
            return self::getCaseHardenedInfo($paintSeed);
        }

        // Fade
        if (str_contains($nameLower, 'fade') && !str_contains($nameLower, 'marble')) {
            return self::getFadeInfo($paintSeed);
        }

        // Marble Fade
        if (str_contains($nameLower, 'marble fade')) {
            return self::getMarbleFadeInfo($paintSeed);
        }

        // Doppler / Gamma Doppler
        if (str_contains($nameLower, 'doppler')) {
            return self::getDopplerInfo($paintIndex);
        }

        // Crimson Web
        if (str_contains($nameLower, 'crimson web')) {
            return self::getCrimsonWebInfo($paintSeed);
        }

        return null;
    }

    /**
     * Case Hardened blue gem tier
     */
    private static function getCaseHardenedInfo(int $seed): array {
        if (in_array($seed, self::CH_TIER1)) {
            return [
                'type' => 'case_hardened',
                'tier' => 1,
                'label' => 'Blue Gem T1',
                'description' => '90%+ blue pattern',
                'color' => '#3b82f6',
                'bg' => 'bg-blue-500/15 text-blue-400',
                'rarity' => 'legendary',
            ];
        }
        if (in_array($seed, self::CH_TIER2)) {
            return [
                'type' => 'case_hardened',
                'tier' => 2,
                'label' => 'Blue Gem T2',
                'description' => '75-90% blue pattern',
                'color' => '#60a5fa',
                'bg' => 'bg-blue-400/15 text-blue-300',
                'rarity' => 'very_rare',
            ];
        }
        if (in_array($seed, self::CH_TIER3)) {
            return [
                'type' => 'case_hardened',
                'tier' => 3,
                'label' => 'Blue Gem T3',
                'description' => '60-75% blue pattern',
                'color' => '#93c5fd',
                'bg' => 'bg-blue-300/15 text-blue-200',
                'rarity' => 'rare',
            ];
        }
        return [
            'type' => 'case_hardened',
            'tier' => null,
            'label' => 'Seed #' . $seed,
            'description' => 'Standard pattern',
            'color' => '#9ca3af',
            'bg' => '',
            'rarity' => 'common',
        ];
    }

    /**
     * Fade percentage estimation
     * CS2 fade % is roughly inversely related to seed number
     * Seeds 1-100: ~95-100% fade
     * Seeds 100-300: ~85-95%
     * Seeds 300-600: ~75-85%
     * Seeds 600-999: ~60-75%
     */
    private static function getFadeInfo(int $seed): array {
        // Approximate fade % based on seed
        if ($seed <= 50) {
            $fadePercent = 100 - ($seed * 0.1);
        } elseif ($seed <= 200) {
            $fadePercent = 95 - (($seed - 50) * 0.067);
        } elseif ($seed <= 500) {
            $fadePercent = 85 - (($seed - 200) * 0.033);
        } else {
            $fadePercent = 75 - (($seed - 500) * 0.03);
        }
        $fadePercent = max(60, min(100, round($fadePercent)));

        $tier = 'common';
        $color = '#9ca3af';
        $bg = '';
        if ($fadePercent >= 98) {
            $tier = 'legendary';
            $color = '#f59e0b';
            $bg = 'bg-amber-500/15 text-amber-400';
        } elseif ($fadePercent >= 95) {
            $tier = 'very_rare';
            $color = '#f97316';
            $bg = 'bg-orange-500/15 text-orange-400';
        } elseif ($fadePercent >= 90) {
            $tier = 'rare';
            $color = '#fb923c';
            $bg = 'bg-orange-400/15 text-orange-300';
        }

        return [
            'type' => 'fade',
            'fade_percent' => $fadePercent,
            'label' => $fadePercent . '% Fade',
            'description' => $fadePercent >= 98 ? 'Full Fade' : ($fadePercent >= 95 ? 'High Fade' : ($fadePercent >= 85 ? 'Good Fade' : 'Low Fade')),
            'color' => $color,
            'bg' => $bg,
            'rarity' => $tier,
        ];
    }

    /**
     * Marble Fade Fire & Ice detection
     * True Fire & Ice: seeds roughly in specific ranges
     */
    private static function getMarbleFadeInfo(int $seed): array {
        // Known Fire & Ice seed ranges (approximate)
        $fireIceSeeds = [412, 146, 413, 152, 414, 189, 219, 334, 335, 336, 337, 338, 339, 340,
                         406, 407, 408, 409, 410, 411, 415, 416, 417, 418, 419, 420,
                         601, 602, 603, 604, 605, 606, 607, 608, 609, 610,
                         696, 697, 698, 699, 700, 701, 702, 703, 704, 705,
                         806, 807, 808, 809, 810, 811, 812, 813, 814, 815];

        $fakeFireIce = [255, 258, 262, 278, 293, 305, 387, 421, 422, 423, 460, 489, 522, 540, 569, 611, 648, 706, 816];

        if (in_array($seed, $fireIceSeeds)) {
            return [
                'type' => 'marble_fade',
                'pattern' => 'fire_ice',
                'label' => 'Fire & Ice',
                'description' => 'True Fire & Ice pattern',
                'color' => '#ef4444',
                'bg' => 'bg-red-500/15 text-red-400',
                'rarity' => 'legendary',
            ];
        }

        if (in_array($seed, $fakeFireIce)) {
            return [
                'type' => 'marble_fade',
                'pattern' => 'fake_fire_ice',
                'label' => 'Fake F&I',
                'description' => 'Fake Fire & Ice (slight yellow)',
                'color' => '#f97316',
                'bg' => 'bg-orange-500/15 text-orange-300',
                'rarity' => 'rare',
            ];
        }

        return [
            'type' => 'marble_fade',
            'pattern' => 'standard',
            'label' => 'Seed #' . $seed,
            'description' => 'Standard marble pattern',
            'color' => '#9ca3af',
            'bg' => '',
            'rarity' => 'common',
        ];
    }

    /**
     * Doppler phase detection (requires paint_index from CSFloat API)
     */
    private static function getDopplerInfo(?int $paintIndex): ?array {
        if ($paintIndex === null) return null;

        $phases = [
            415 => ['Phase 1', '#ec4899', 'bg-pink-500/15 text-pink-400'],
            416 => ['Phase 2', '#a855f7', 'bg-purple-500/15 text-purple-400'],
            417 => ['Phase 3', '#22c55e', 'bg-green-500/15 text-green-400'],
            418 => ['Phase 4', '#3b82f6', 'bg-blue-500/15 text-blue-400'],
            568 => ['Ruby', '#ef4444', 'bg-red-600/20 text-red-400'],
            569 => ['Sapphire', '#2563eb', 'bg-blue-600/20 text-blue-400'],
            570 => ['Black Pearl', '#1f2937', 'bg-gray-800/30 text-gray-300'],
            571 => ['Emerald', '#059669', 'bg-emerald-600/20 text-emerald-400'],
            // Gamma phases
            568 => ['Ruby', '#ef4444', 'bg-red-600/20 text-red-400'],
            617 => ['Gamma P1', '#84cc16', 'bg-lime-500/15 text-lime-400'],
            618 => ['Gamma P2', '#22c55e', 'bg-green-500/15 text-green-400'],
            619 => ['Gamma P3', '#06b6d4', 'bg-cyan-500/15 text-cyan-400'],
            620 => ['Gamma P4', '#14b8a6', 'bg-teal-500/15 text-teal-400'],
        ];

        if (isset($phases[$paintIndex])) {
            $info = $phases[$paintIndex];
            $isSpecial = in_array($paintIndex, [568, 569, 570, 571]);
            return [
                'type' => 'doppler',
                'phase' => $info[0],
                'label' => $info[0],
                'description' => 'Doppler ' . $info[0],
                'color' => $info[1],
                'bg' => $info[2],
                'rarity' => $isSpecial ? 'legendary' : 'common',
            ];
        }

        return null;
    }

    /**
     * Crimson Web — certain seeds have more webs
     * This is a simplified approximation
     */
    private static function getCrimsonWebInfo(int $seed): array {
        // Seeds known for centered web patterns
        $tripleWeb = [137, 152, 194, 217, 256, 303, 385, 402, 470, 512, 551, 614, 682, 737, 810, 862, 908, 960];
        $doubleWeb = [115, 133, 168, 188, 209, 237, 267, 289, 315, 340, 358, 397, 420, 445, 488, 518, 546, 573, 600, 632, 660, 700, 738, 775, 812, 848, 882, 920, 955, 990];

        if (in_array($seed, $tripleWeb)) {
            return [
                'type' => 'crimson_web',
                'webs' => 3,
                'label' => '3 Webs',
                'description' => 'Triple centered web',
                'color' => '#ef4444',
                'bg' => 'bg-red-500/15 text-red-400',
                'rarity' => 'very_rare',
            ];
        }

        if (in_array($seed, $doubleWeb)) {
            return [
                'type' => 'crimson_web',
                'webs' => 2,
                'label' => '2 Webs',
                'description' => 'Double web pattern',
                'color' => '#f87171',
                'bg' => 'bg-red-400/15 text-red-300',
                'rarity' => 'rare',
            ];
        }

        return [
            'type' => 'crimson_web',
            'webs' => null,
            'label' => 'Seed #' . $seed,
            'description' => 'Standard pattern',
            'color' => '#9ca3af',
            'bg' => '',
            'rarity' => 'common',
        ];
    }

    /**
     * Get a short badge HTML for a pattern
     */
    public static function badge(string $marketHashName, ?int $paintSeed, ?int $paintIndex = null): string {
        $info = self::getPatternInfo($marketHashName, $paintSeed, $paintIndex);
        if (!$info || $info['rarity'] === 'common') return '';

        return '<span class="inline-block px-1.5 py-0.5 ' . $info['bg'] . ' text-[9px] font-bold rounded ml-1" title="' . htmlspecialchars($info['description']) . '">' . htmlspecialchars($info['label']) . '</span>';
    }
}
