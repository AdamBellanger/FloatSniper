<?php

/**
 * Système i18n simple : FR / EN
 * La langue est stockée dans $_SESSION['lang'] (synchronisée depuis localStorage via JS)
 */

// Déterminer la langue active
function getLang(): string {
    // Priorité : paramètre GET > session > défaut
    if (isset($_GET['lang']) && in_array($_GET['lang'], ['fr', 'en'])) {
        $_SESSION['lang'] = $_GET['lang'];
    }
    return $_SESSION['lang'] ?? 'fr';
}

// Charger les traductions
function getTranslations(): array {
    static $translations = null;
    if ($translations === null) {
        $lang = getLang();
        $file = __DIR__ . '/../lang/' . $lang . '.php';
        $translations = file_exists($file) ? require $file : require __DIR__ . '/../lang/fr.php';
    }
    return $translations;
}

/**
 * Traduit une clé. Accepte des arguments pour sprintf.
 * Usage : __('tracked_skins_count', 5) => "5 skins suivis"
 */
function __( string $key, ...$args ): string {
    $translations = getTranslations();
    $text = $translations[$key] ?? $key;
    if (!empty($args)) {
        $text = sprintf($text, ...$args);
    }
    return $text;
}
