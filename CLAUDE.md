# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Stack

- **Backend**: PHP 8.0+, MySQL 8.0, Apache (XAMPP)
- **Frontend**: TailwindCSS (CDN), Vanilla JS, Chart.js
- **Payments**: Stripe, PayPal, Coinbase Commerce
- **Auth**: Email/password + Google OAuth + Steam OpenID + TOTP 2FA
- **Marketplaces**: CSFloat, Skinport, DMarket, Waxpeer, Steam Market, SkinBaron, BitSkins

## Local Development

No build step. Run via XAMPP Apache + MySQL.

```bash
# Database setup
mysql -u root < database/schema.sql
mysql -u root saas_csfloat < database/migrations/001_add_indexes.sql
mysql -u root saas_csfloat < database/migrations/002_add_admin_column.sql
mysql -u root saas_csfloat < database/migrations/003_add_stripe_columns_and_indexes.sql

# PHP binary path on this machine
/c/xampp/php/php.exe

# MySQL binary path on this machine
/c/xampp/mysql/bin/mysql.exe

# Rebuild skin autocomplete cache
/c/xampp/php/php.exe scripts/refresh_skin_cache.php

# Background scanner (normally runs via Windows Task Scheduler every 2 min)
/c/xampp/php/php.exe scripts/auto_scan.php
```

## Architecture

**Request flow**: `.htaccess` → `index.php` or `views/*.php` or `api/*.php` → `config/app.php` (session/auth/CSRF) → `config/database.php` (PDO singleton) → business logic → JSON or HTML response.

**Entry points**:
- `index.php` — Dashboard (requires auth)
- `views/landing.php` — Public homepage
- `api/*.php` — JSON API endpoints

**Key subsystems**:

| Subsystem | Key Files |
|-----------|-----------|
| Multi-marketplace scanning | `api/MultiScanner.php`, `api/DealSniper.php`, `api/*Client.php` (7 clients) |
| Price tracking & history | `api/PriceTracker.php`, `cron/collect_prices.php` |
| Steam portfolio sync | `api/SteamInventory.php`, `views/portfolio.php` |
| Alerts & Discord webhooks | `api/DiscordNotifier.php`, `views/alerts.php` |
| Currency conversion | `config/currency.php` — live EUR/USD via ECB API with 6h file cache in `cache/usd_rate.json` |
| Plan-based feature gating | `PLAN_LIMITS` constant + `getUserLimits()` in `config/app.php` |
| Skin images & autocomplete | `api/SkinImageHelper.php`, `api/skin_image.php`, `cache/skin_icons.json`, `assets/skins/` |
| i18n (EN + FR) | `config/lang.php`, `lang/en.php`, `lang/fr.php` |

## Database (13 tables)

`users`, `tracked_items`, `price_history`, `deals`, `alerts`, `price_comparisons`, `user_settings`, `scan_cache`, `rate_limits`, `user_inventory`, `portfolio_snapshots`, `user_deal_history`, `admin_audit_log`.

Scan results are cached globally for 20 min in `scan_cache` — all users share the same cache for a given skin+marketplace.

## Security Patterns

- **CSRF**: `csrfField()` in all forms, `verifyCsrf()` in all POST endpoints
- **SQL**: Always PDO prepared statements — never string interpolation
- **Output**: Always `htmlspecialchars()` on user data
- **Auth check**: `requireAuth()` at top of every protected page
- **Rate limiting**: `checkRateLimit($action, $ip)` — DB-backed per IP
- **Session**: No IP validation (causes false logouts for mobile/VPN); User-Agent check only
- **Stripe webhooks**: Signature verified via `stripe_webhook.php`
- **Admin actions**: Logged to `admin_audit_log` with old/new values

## Plan Tiers

Free / Pro ($4.99/mo) / Premium ($14.99/mo). Limits defined in `PLAN_LIMITS` in `config/app.php`. OAuth users have `has_password=0`; they can set a password later via Settings without providing a current password (`api/change_password.php` mode=set).

## Important Conventions

- All marketplace URL encoding uses `rawurlencode()` (not `urlencode()`) for URL path segments
- Image CDN for skins: `https://community.akamai.steamstatic.com/economy/image/` — must be in CSP `img-src`
- Migrations go in `database/migrations/` and must also be reflected in `database/schema.sql`
- The `.env` file (not committed) holds all secrets; `config/env.php` loads it
