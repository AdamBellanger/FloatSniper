<?php

class SkinImageHelper {

    private const STEAM_CDN = 'https://community.akamai.steamstatic.com/economy/image/';
    private const CACHE_FILE = __DIR__ . '/../cache/skin_icons.json';
    private const SKINS_DIR = __DIR__ . '/../assets/skins';
    private const SKINS_INDEX = __DIR__ . '/../assets/skins/index.json';
    private const SKINS_WEB_PATH = '/FloatSniper/assets/skins/';

    private static ?array $cache = null;
    private static ?array $localIndex = null;

    /**
     * Strip condition and StatTrak/Souvenir prefix to get base skin name
     */
    public static function baseName(string $name): string {
        // Remove StatTrak™ or Souvenir prefix
        $base = preg_replace('/^(StatTrak™ |Souvenir )/', '', $name);
        // Remove condition suffix
        $base = preg_replace('/ \((Factory New|Minimal Wear|Field-Tested|Well-Worn|Battle-Scarred)\)$/', '', $base);
        return $base;
    }

    /**
     * Get local image path if it exists on disk
     * Uses FN image for all conditions — visually identical enough
     */
    public static function getLocalUrl(string $marketHashName): ?string {
        self::loadLocalIndex();

        // 1. Direct match in index
        $filename = self::$localIndex[$marketHashName] ?? null;
        if ($filename && file_exists(self::SKINS_DIR . '/' . $filename)) {
            return self::SKINS_WEB_PATH . $filename;
        }

        // 2. Try base name (without condition & prefix) in index
        $base = self::baseName($marketHashName);
        $filename = self::$localIndex[$base] ?? null;
        if ($filename && file_exists(self::SKINS_DIR . '/' . $filename)) {
            return self::SKINS_WEB_PATH . $filename;
        }

        // 3. Try FN version in index
        $fnName = $base . ' (Factory New)';
        $filename = self::$localIndex[$fnName] ?? null;
        if ($filename && file_exists(self::SKINS_DIR . '/' . $filename)) {
            return self::SKINS_WEB_PATH . $filename;
        }

        // 4. Try ★ prefix version (knives/gloves)
        if (!str_starts_with($base, '★')) {
            $starBase = '★ ' . $base;
            $filename = self::$localIndex[$starBase] ?? self::$localIndex[$starBase . ' (Factory New)'] ?? null;
            if ($filename && file_exists(self::SKINS_DIR . '/' . $filename)) {
                return self::SKINS_WEB_PATH . $filename;
            }
        }

        // 5. Try generated filenames on disk directly
        $namesToTry = [$marketHashName, $base, $fnName];
        foreach ($namesToTry as $n) {
            $filename = self::skinFilename($n);
            if (file_exists(self::SKINS_DIR . '/' . $filename)) {
                return self::SKINS_WEB_PATH . $filename;
            }
        }

        // 6. Try base name filename (most common pattern for existing images)
        $baseFilename = self::skinFilename($base);
        if (file_exists(self::SKINS_DIR . '/' . $baseFilename)) {
            return self::SKINS_WEB_PATH . $baseFilename;
        }

        return null;
    }

    /**
     * Get image URL — local first, then Steam CDN cache, then live Steam API
     * FN image is used for all conditions
     */
    public static function getImageUrl(string $marketHashName, string $size = '256x256'): ?string {
        // Try local file first
        $local = self::getLocalUrl($marketHashName);
        if ($local) return $local;

        // Fallback to Steam CDN — try all name variants from cache
        $base = self::baseName($marketHashName);
        $hasCondition = preg_match('/\((Factory New|Minimal Wear|Field-Tested|Well-Worn|Battle-Scarred)\)$/', $marketHashName);
        $variants = [$marketHashName, $base];
        if ($hasCondition) {
            $variants[] = $base . ' (Factory New)';
        }
        if (!str_starts_with($base, '★')) {
            $variants[] = '★ ' . $base;
            if ($hasCondition) {
                $variants[] = '★ ' . $base . ' (Factory New)';
            }
        }
        foreach ($variants as $v) {
            $iconUrl = self::getIconUrl($v);
            if ($iconUrl) return self::STEAM_CDN . $iconUrl . '/' . $size;
        }

        // Last resort: fetch live from Steam Market API and cache it
        $iconUrl = self::fetchIconFromSteam($marketHashName);
        if ($iconUrl) return self::STEAM_CDN . $iconUrl . '/' . $size;

        return null;
    }

    /**
     * Fetch icon_url from Steam Market search API and cache it
     */
    public static function fetchIconFromSteam(string $marketHashName): ?string {
        $base = self::baseName($marketHashName);
        $hasCondition = preg_match('/\((Factory New|Minimal Wear|Field-Tested|Well-Worn|Battle-Scarred)\)$/', $marketHashName);

        // For items without wear conditions (patches, stickers, cases, music kits, etc.)
        // try exact name first — don't append Factory New
        if (!$hasCondition) {
            $namesToTry = [$marketHashName, $base];
        } else {
            $fnName = $base . ' (Factory New)';
            $namesToTry = [$fnName, $marketHashName];
            if (!str_starts_with($base, '★')) {
                $namesToTry[] = '★ ' . $fnName;
            }
        }

        foreach ($namesToTry as $name) {
            $url = 'https://steamcommunity.com/market/search/render/?query='
                 . urlencode($name)
                 . '&start=0&count=1&search_descriptions=0&sort_column=default&sort_dir=desc&appid=730&norender=1';

            $ctx = stream_context_create(['http' => [
                'timeout' => 5,
                'header' => "Accept: application/json\r\n",
                'ignore_errors' => true,
            ]]);
            $json = @file_get_contents($url, false, $ctx);
            if (!$json) continue;

            $data = json_decode($json, true);
            $results = $data['results'] ?? [];
            if (empty($results)) continue;

            $iconUrl = $results[0]['asset_description']['icon_url'] ?? null;
            if ($iconUrl) {
                // Cache it for future use
                self::saveIconUrl($name, $iconUrl);
                // Also cache under base name for other conditions
                self::loadCache();
                if (!isset(self::$cache[$base])) {
                    self::$cache[$base] = $iconUrl;
                    self::writeCache();
                }
                return $iconUrl;
            }
        }

        return null;
    }

    /**
     * Get raw icon_url from cache
     */
    public static function getIconUrl(string $marketHashName): ?string {
        self::loadCache();
        return self::$cache[$marketHashName] ?? null;
    }

    /**
     * Save an icon_url to cache
     */
    public static function saveIconUrl(string $marketHashName, string $iconUrl): void {
        self::loadCache();
        if (isset(self::$cache[$marketHashName])) return;
        self::$cache[$marketHashName] = $iconUrl;
        self::writeCache();
    }

    /**
     * Save multiple icon_urls from CSFloat listings
     */
    public static function saveFromListings(array $listings): void {
        self::loadCache();
        $changed = false;
        foreach ($listings as $listing) {
            $name = $listing['item']['market_hash_name'] ?? null;
            $icon = $listing['item']['icon_url'] ?? null;
            if ($name && $icon && !isset(self::$cache[$name])) {
                self::$cache[$name] = $icon;
                $changed = true;
            }
        }
        if ($changed) {
            self::writeCache();
        }
    }

    /**
     * Generate an <img> tag — uses local image if available, Steam CDN otherwise, SVG fallback
     */
    public static function img(string $marketHashName, string $size = '128x128', string $class = ''): string {
        $url = self::getImageUrl($marketHashName, $size);
        $alt = htmlspecialchars($marketHashName);
        if ($url) {
            return '<img src="' . htmlspecialchars($url) . '" alt="' . $alt . '" class="' . $class . '" loading="lazy" onerror="this.style.display=\'none\';this.nextElementSibling.style.display=\'flex\'">'
                 . '<div style="display:none" class="' . $class . ' items-center justify-center bg-light-600 dark:bg-dark-600 rounded">'
                 . '<svg class="w-5 h-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>'
                 . '</div>';
        }
        return '<div class="' . $class . ' flex items-center justify-center bg-light-600 dark:bg-dark-600 rounded">'
             . '<svg class="w-5 h-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>'
             . '</div>';
    }

    /**
     * Generate safe filename from market_hash_name
     */
    public static function skinFilename(string $name): string {
        $safe = preg_replace('/[^a-zA-Z0-9_\-.]/', '_', $name);
        $safe = preg_replace('/_+/', '_', $safe);
        $safe = trim($safe, '_');
        return $safe . '.png';
    }

    private static function loadCache(): void {
        if (self::$cache !== null) return;
        if (file_exists(self::CACHE_FILE)) {
            self::$cache = json_decode(file_get_contents(self::CACHE_FILE), true) ?: [];
        } else {
            self::$cache = [];
        }
    }

    private static function loadLocalIndex(): void {
        if (self::$localIndex !== null) return;
        if (file_exists(self::SKINS_INDEX)) {
            self::$localIndex = json_decode(file_get_contents(self::SKINS_INDEX), true) ?: [];
        } else {
            self::$localIndex = [];
        }
    }

    private static function writeCache(): void {
        $dir = dirname(self::CACHE_FILE);
        if (!is_dir($dir)) mkdir($dir, 0755, true);
        file_put_contents(self::CACHE_FILE, json_encode(self::$cache, JSON_UNESCAPED_SLASHES));
    }
}
