<?php
/**
 * RarityHelper — determines CS2 skin rarity from market hash name
 * and provides colored badges matching the CS2 rarity color scheme.
 *
 * CS2 Rarity Colors:
 *   - Consumer Grade (White)     — #b0c3d9
 *   - Industrial Grade (Light Blue) — #5e98d9
 *   - Mil-Spec (Blue)            — #4b69ff
 *   - Restricted (Purple)        — #8847ff
 *   - Classified (Pink)          — #d32ce6
 *   - Covert (Red)               — #eb4b4b
 *   - Contraband (Gold/Orange)   — #e4ae39 (only Howl, M4A4)
 *   - Knife/Glove (Gold)         — #e4ae39
 */

class RarityHelper {

    // Contraband items
    private const CONTRABAND = [
        'M4A4 | Howl',
    ];

    // Knife weapon types
    private const KNIFE_TYPES = [
        'Bayonet', 'Bowie Knife', 'Butterfly Knife', 'Classic Knife', 'Falchion Knife',
        'Flip Knife', 'Gut Knife', 'Huntsman Knife', 'Karambit', 'Kukri Knife',
        'M9 Bayonet', 'Navaja Knife', 'Nomad Knife', 'Paracord Knife', 'Skeleton Knife',
        'Stiletto Knife', 'Survival Knife', 'Talon Knife', 'Ursus Knife', 'Shadow Daggers',
    ];

    // Glove types
    private const GLOVE_TYPES = [
        'Sport Gloves', 'Specialist Gloves', 'Driver Gloves', 'Hand Wraps',
        'Moto Gloves', 'Hydra Gloves', 'Broken Fang Gloves', 'Bloodhound Gloves',
    ];

    // Covert skins (most popular ones)
    private const COVERT_SKINS = [
        'AWP | Dragon Lore', 'AWP | Gungnir', 'AWP | The Prince', 'AWP | Fade',
        'AK-47 | Fire Serpent', 'AK-47 | Wild Lotus', 'AK-47 | Gold Arabesque',
        'AK-47 | Hydroponic', 'AK-47 | X-Ray',
        'M4A4 | Poseidon', 'M4A4 | The Emperor',
        'M4A1-S | Knight', 'M4A1-S | Welcome to the Jungle',
        'Desert Eagle | Blaze', 'Desert Eagle | Printstream',
        'Glock-18 | Fade',
        'USP-S | Kill Confirmed',
    ];

    // Classified skins (popular ones)
    private const CLASSIFIED_SKINS = [
        'AWP | Asiimov', 'AWP | Lightning Strike', 'AWP | Hyper Beast', 'AWP | Printstream',
        'AK-47 | Vulcan', 'AK-47 | Neon Rider', 'AK-47 | The Empress', 'AK-47 | Asiimov',
        'AK-47 | Bloodsport', 'AK-47 | Neon Revolution',
        'M4A4 | Asiimov', 'M4A4 | Neo-Noir', 'M4A4 | Buzz Kill',
        'M4A1-S | Printstream', 'M4A1-S | Hyper Beast', 'M4A1-S | Chantico\'s Fire',
        'M4A1-S | Golden Coil', 'M4A1-S | Hot Rod',
        'Desert Eagle | Kumicho Dragon', 'Desert Eagle | Mecha Industries',
        'USP-S | Neo-Noir', 'USP-S | Printstream',
        'Glock-18 | Bullet Queen',
        'AK-47 | Phantom Disruptor',
    ];

    /**
     * Determine rarity from market hash name
     */
    public static function getRarity(string $marketHashName): array {
        // Remove StatTrak / Souvenir prefix for matching
        $cleanName = preg_replace('/^(StatTrak™?\s+|Souvenir\s+)/i', '', $marketHashName);
        // Remove wear condition
        $baseName = preg_replace('/\s*\(.*?\)\s*$/', '', $cleanName);

        // Contraband
        foreach (self::CONTRABAND as $item) {
            if (stripos($baseName, $item) !== false) {
                return [
                    'name' => 'Contraband',
                    'color' => '#e4ae39',
                    'bg' => 'bg-amber-500/15',
                    'text' => 'text-amber-400',
                    'border' => 'border-amber-500/30',
                    'tier' => 7,
                ];
            }
        }

        // Knives
        foreach (self::KNIFE_TYPES as $knife) {
            if (str_starts_with($baseName, $knife . ' |') || str_starts_with($baseName, '★ ' . $knife)) {
                return [
                    'name' => 'Covert',
                    'color' => '#e4ae39',
                    'bg' => 'bg-amber-500/15',
                    'text' => 'text-amber-400',
                    'border' => 'border-amber-500/30',
                    'tier' => 6,
                    'is_knife' => true,
                ];
            }
        }

        // Gloves
        foreach (self::GLOVE_TYPES as $glove) {
            if (str_starts_with($baseName, $glove . ' |') || str_starts_with($baseName, '★ ' . $glove)) {
                return [
                    'name' => 'Covert',
                    'color' => '#e4ae39',
                    'bg' => 'bg-amber-500/15',
                    'text' => 'text-amber-400',
                    'border' => 'border-amber-500/30',
                    'tier' => 6,
                    'is_glove' => true,
                ];
            }
        }

        // Covert
        foreach (self::COVERT_SKINS as $skin) {
            if (stripos($baseName, $skin) !== false) {
                return [
                    'name' => 'Covert',
                    'color' => '#eb4b4b',
                    'bg' => 'bg-red-500/15',
                    'text' => 'text-red-400',
                    'border' => 'border-red-500/30',
                    'tier' => 6,
                ];
            }
        }

        // Classified
        foreach (self::CLASSIFIED_SKINS as $skin) {
            if (stripos($baseName, $skin) !== false) {
                return [
                    'name' => 'Classified',
                    'color' => '#d32ce6',
                    'bg' => 'bg-fuchsia-500/15',
                    'text' => 'text-fuchsia-400',
                    'border' => 'border-fuchsia-500/30',
                    'tier' => 5,
                ];
            }
        }

        // Default: Restricted (most tracked skins are at least Restricted)
        return [
            'name' => 'Restricted',
            'color' => '#8847ff',
            'bg' => 'bg-violet-500/15',
            'text' => 'text-violet-400',
            'border' => 'border-violet-500/30',
            'tier' => 4,
        ];
    }

    /**
     * Get a small rarity dot/badge for a skin
     */
    public static function dot(string $marketHashName): string {
        $rarity = self::getRarity($marketHashName);
        return '<span class="inline-block w-2 h-2 rounded-full flex-shrink-0" style="background-color: ' . $rarity['color'] . '" title="' . htmlspecialchars($rarity['name']) . '"></span>';
    }

    /**
     * Get a full rarity badge
     */
    public static function badge(string $marketHashName): string {
        $rarity = self::getRarity($marketHashName);
        $label = $rarity['name'];
        if (!empty($rarity['is_knife'])) $label = 'Knife';
        if (!empty($rarity['is_glove'])) $label = 'Glove';
        return '<span class="inline-flex items-center px-1.5 py-0.5 rounded text-[9px] font-bold ' . $rarity['bg'] . ' ' . $rarity['text'] . '">' . $label . '</span>';
    }
}
