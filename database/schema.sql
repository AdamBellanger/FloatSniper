CREATE DATABASE IF NOT EXISTS saas_csfloat CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE saas_csfloat;

-- Utilisateurs
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(255) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    avatar VARCHAR(255) DEFAULT NULL,
    totp_secret VARCHAR(255) DEFAULT NULL,
    totp_enabled TINYINT(1) DEFAULT 0,
    google_id VARCHAR(255) DEFAULT NULL,
    steam_id VARCHAR(20) DEFAULT NULL,
    plan ENUM('free', 'pro', 'premium') DEFAULT 'free',
    is_admin TINYINT(1) DEFAULT 0,
    stripe_customer_id VARCHAR(255) DEFAULT NULL,
    stripe_subscription_id VARCHAR(255) DEFAULT NULL,
    has_password TINYINT(1) DEFAULT 1,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_email (email),
    INDEX idx_google_id (google_id),
    INDEX idx_steam_id (steam_id)
);

-- Items suivis par les utilisateurs
CREATE TABLE IF NOT EXISTS tracked_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    market_hash_name VARCHAR(255) NOT NULL,
    target_price DECIMAL(10,2) DEFAULT NULL,
    alert_enabled TINYINT(1) DEFAULT 1,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY unique_user_item (user_id, market_hash_name)
);

-- Historique des prix
CREATE TABLE IF NOT EXISTS price_history (
    id INT AUTO_INCREMENT PRIMARY KEY,
    market_hash_name VARCHAR(255) NOT NULL,
    avg_price DECIMAL(10,2) NOT NULL,
    min_price DECIMAL(10,2) NOT NULL,
    max_price DECIMAL(10,2) NOT NULL,
    total_listings INT DEFAULT 0,
    tracked_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_name_date (market_hash_name, tracked_at)
);

-- Deals trouvés
CREATE TABLE IF NOT EXISTS deals (
    id INT AUTO_INCREMENT PRIMARY KEY,
    listing_id VARCHAR(100) NOT NULL UNIQUE,
    market_hash_name VARCHAR(255) NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    avg_price DECIMAL(10,2) NOT NULL,
    discount DECIMAL(5,2) NOT NULL,
    deal_level ENUM('good', 'great', 'insane') NOT NULL,
    float_value DECIMAL(20,18) DEFAULT NULL,
    paint_seed INT DEFAULT NULL,
    is_stattrak TINYINT(1) DEFAULT 0,
    is_souvenir TINYINT(1) DEFAULT 0,
    found_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_level (deal_level),
    INDEX idx_found (found_at),
    INDEX idx_market_hash (market_hash_name),
    INDEX idx_market_found (market_hash_name, found_at)
);

-- Alertes envoyées
CREATE TABLE IF NOT EXISTS alerts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    deal_id INT DEFAULT NULL,
    market_hash_name VARCHAR(255) NOT NULL,
    alert_type ENUM('deal', 'price_drop', 'price_target') NOT NULL,
    message TEXT NOT NULL,
    is_read TINYINT(1) DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (deal_id) REFERENCES deals(id) ON DELETE SET NULL,
    INDEX idx_user_read (user_id, is_read)
);

-- Comparaisons de prix multi-marketplace
CREATE TABLE IF NOT EXISTS price_comparisons (
    id INT AUTO_INCREMENT PRIMARY KEY,
    market_hash_name VARCHAR(255) NOT NULL,
    csfloat_price DECIMAL(10,2) DEFAULT NULL,
    skinport_price DECIMAL(10,2) DEFAULT NULL,
    steam_price DECIMAL(10,2) DEFAULT NULL,
    best_source VARCHAR(20) DEFAULT NULL,
    best_price DECIMAL(10,2) DEFAULT NULL,
    compared_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_name_date (market_hash_name, compared_at)
);

-- Paramètres utilisateur (clés API, préférences)
CREATE TABLE IF NOT EXISTS user_settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL UNIQUE,
    csfloat_api_key VARCHAR(255) DEFAULT NULL,
    skinport_client_id VARCHAR(255) DEFAULT NULL,
    skinport_client_secret VARCHAR(255) DEFAULT NULL,
    deal_threshold_good INT DEFAULT 10,
    deal_threshold_great INT DEFAULT 20,
    deal_threshold_insane INT DEFAULT 30,
    alert_email TINYINT(1) DEFAULT 1,
    alert_discord_webhook VARCHAR(500) DEFAULT NULL,
    float_filter_min DECIMAL(20,18) DEFAULT NULL,
    float_filter_max DECIMAL(20,18) DEFAULT NULL,
    preferred_currency VARCHAR(3) DEFAULT 'USD',
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Cache de scan multi-marketplace (TTL 20 min)
CREATE TABLE IF NOT EXISTS scan_cache (
    id INT AUTO_INCREMENT PRIMARY KEY,
    market_hash_name VARCHAR(255) NOT NULL,
    source VARCHAR(30) NOT NULL,
    listings_data LONGTEXT,
    min_price DECIMAL(10,2),
    avg_price DECIMAL(10,2),
    max_price DECIMAL(10,2),
    total_listings INT DEFAULT 0,
    cached_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_name_source (market_hash_name, source),
    INDEX idx_cached (cached_at)
);

-- Rate limiting
CREATE TABLE IF NOT EXISTS rate_limits (
    id INT AUTO_INCREMENT PRIMARY KEY,
    ip_address VARCHAR(45) NOT NULL,
    action VARCHAR(30) NOT NULL,
    expires_at DATETIME NOT NULL,
    INDEX idx_ip_action (ip_address, action),
    INDEX idx_expires (expires_at)
);

-- Portfolio: inventaire Steam caché localement
CREATE TABLE IF NOT EXISTS user_inventory (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    market_hash_name VARCHAR(255) NOT NULL,
    quantity INT DEFAULT 1,
    asset_id VARCHAR(30) DEFAULT NULL,
    icon_url VARCHAR(500) DEFAULT NULL,
    tradable TINYINT(1) DEFAULT 1,
    unit_price DECIMAL(10,2) DEFAULT NULL,
    price_source VARCHAR(20) DEFAULT NULL,
    total_value DECIMAL(10,2) DEFAULT NULL,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user (user_id),
    UNIQUE KEY unique_user_asset (user_id, asset_id)
);

-- Portfolio: snapshots de valeur totale pour graphique d'évolution
CREATE TABLE IF NOT EXISTS portfolio_snapshots (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    total_value DECIMAL(12,2) NOT NULL,
    item_count INT NOT NULL,
    snapshot_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_date (user_id, snapshot_at)
);

-- Historique personnel (deals achetés/économies)
CREATE TABLE IF NOT EXISTS user_deal_history (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    deal_id INT DEFAULT NULL,
    market_hash_name VARCHAR(255) NOT NULL,
    buy_price DECIMAL(10,2) NOT NULL,
    market_avg_price DECIMAL(10,2) NOT NULL,
    savings DECIMAL(10,2) NOT NULL,
    source VARCHAR(20) NOT NULL,
    bought_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (deal_id) REFERENCES deals(id) ON DELETE SET NULL,
    INDEX idx_user (user_id)
);

-- Admin audit log
CREATE TABLE IF NOT EXISTS admin_audit_log (
    id INT AUTO_INCREMENT PRIMARY KEY,
    admin_user_id INT NOT NULL,
    action VARCHAR(50) NOT NULL,
    target_user_id INT DEFAULT NULL,
    details TEXT DEFAULT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (admin_user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_admin (admin_user_id),
    INDEX idx_created (created_at)
);

-- In-site toast notifications
CREATE TABLE IF NOT EXISTS notifications (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id INT UNSIGNED NOT NULL,
    type ENUM('deal', 'alert', 'info', 'warning', 'success') NOT NULL DEFAULT 'info',
    title VARCHAR(255) NOT NULL,
    message TEXT NOT NULL,
    url VARCHAR(500) DEFAULT NULL,
    is_read TINYINT(1) NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_notifications_user_unread (user_id, is_read, created_at),
    KEY idx_notifications_user_id (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
