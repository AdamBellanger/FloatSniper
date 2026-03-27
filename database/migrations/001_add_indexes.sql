-- Migration 001: Add missing indexes for performance
-- Run: mysql -u root saas_csfloat < database/migrations/001_add_indexes.sql

-- Users table: frequently queried by email, google_id, steam_id
CREATE INDEX IF NOT EXISTS idx_email ON users(email);
CREATE INDEX IF NOT EXISTS idx_google_id ON users(google_id);
CREATE INDEX IF NOT EXISTS idx_steam_id ON users(steam_id);

-- Deals: queried by market_hash_name and sorted by found_at
CREATE INDEX IF NOT EXISTS idx_deals_market ON deals(market_hash_name);
CREATE INDEX IF NOT EXISTS idx_deals_market_found ON deals(market_hash_name, found_at);

-- scan_cache: queried by market_hash_name alone
CREATE INDEX IF NOT EXISTS idx_sc_market ON scan_cache(market_hash_name);

-- price_history: queried by market_hash_name alone
CREATE INDEX IF NOT EXISTS idx_ph_market ON price_history(market_hash_name);

-- alerts: queried by market_hash_name
CREATE INDEX IF NOT EXISTS idx_alerts_market ON alerts(market_hash_name);

-- user_inventory: composite for refresh queries
CREATE INDEX IF NOT EXISTS idx_inv_user_updated ON user_inventory(user_id, updated_at);
