# FloatSniper

**CS2 Skin Deal Sniper & Price Tracker** — A full-featured SaaS platform that monitors multiple CS2 skin marketplaces in real-time, detects below-market deals, and alerts you instantly.

---

## Features

### Deal Sniper
- **Multi-Marketplace Scanning** — CSFloat, Skinport, DMarket, Waxpeer, Steam Market, SkinBaron, BitSkins
- **3-Level Deal Detection** — Good (-10%), Great (-20%), Insane (-30%) with customizable thresholds
- **API Key Rotation** — Multiple CSFloat keys to avoid rate limits
- **20-Minute Global Cache** — Shared across all users for efficiency
- **Adaptive Rate Limiting** — Per-plan scan intervals (15s to 5min)

### Price Tracking & Analytics
- **Historical Price Charts** — Min/max/average over 7, 30, 90 and 180 days (Chart.js)
- **Price Comparison** — Side-by-side marketplace comparison with fee calculations
- **Trending Skins** — Most tracked skins and biggest price movers
- **Price Target Alerts** — Get notified when a skin drops below your target

### Portfolio Tracker (Steam-linked users only)
- **Steam Inventory Sync** — Auto-fetches CS2 inventory via Steam Community API
- **CSFloat Pricing** — Real-time valuation using CSFloat lowest listings
- **Value Over Time** — Historical snapshots for portfolio evolution chart
- **Detailed Stats** — Total value, tradable value, avg/item, most valuable item
- **Searchable Inventory Table** — With images, prices, quantities, and share %

### Watchlist
- **Tracked Skins** — Add skins with optional target prices
- **Smart Autocomplete** — Search across 1,700+ cached skin names with category filters
- **Plan-Based Limits** — 5 (Free), 25 (Pro), unlimited (Premium)

### Alerts & Notifications
- **In-App Alerts** — Deal detected, price drop, target price reached
- **Discord Webhooks** — Real-time deal notifications (Premium)
- **Browser Notifications** — Push alerts directly in your browser
- **Email Alerts** — Configurable per-user

### Admin Dashboard
- **Platform Stats** — Total users, Pro/Premium counts, estimated revenue, deals (24h), scans today
- **User Management** — View recent users, change plans inline via AJAX
- **Admin-Only Access** — Protected by `is_admin` flag

### Data Export
- **CSV Export** — Deals, portfolio, and watchlist exportable to CSV
- **Rate Limited** — 5 exports per 5 minutes

---

## Security

| Feature | Details |
|---|---|
| **Session Security** | HttpOnly + SameSite cookies, 2h timeout, IP/User-Agent validation |
| **CSRF Protection** | Token-based on all forms and API endpoints |
| **Rate Limiting** | IP-based per action (login, search, scan, export) |
| **2FA (TOTP)** | Google Authenticator compatible |
| **OAuth State Validation** | Google & Steam |
| **SQL Injection Prevention** | Prepared statements everywhere |
| **XSS Protection** | `htmlspecialchars()` output escaping |
| **Stripe Webhook** | Signature verification required (rejects if no secret) |
| **Upload Protection** | PHP execution disabled in uploads directory |
| **Directory Listing** | Disabled, sensitive files blocked by `.htaccess` |
| **Environment Variables** | All secrets in `.env` (not committed to git) |
| **HTTPS Ready** | Security headers (X-Frame-Options, CSP, HSTS) pre-configured |

---

## Authentication

- Email/password with bcrypt hashing
- Google OAuth 2.0
- Steam OpenID
- Two-Factor Authentication (TOTP)
- Session regeneration on login (anti-fixation)

---

## Payment Processing

| Provider | Type | Details |
|---|---|---|
| **Stripe** | Recurring subscriptions | Checkout, customer portal, webhooks |
| **PayPal** | One-time & recurring | Sandbox and live modes |
| **Coinbase Commerce** | Cryptocurrency | BTC, ETH, USDC, etc. |

---

## Subscription Plans

| Feature | Free | Pro ($4.99/mo) | Premium ($14.99/mo) |
|---|---|---|---|
| Marketplaces | CSFloat only | All 7 | All 7 |
| Tracked skins | 5 | 25 | Unlimited |
| Scan interval | 5 min | 1 min | 15 sec |
| Float filter | No | Yes | Yes |
| Multi-marketplace | No | Yes | Yes |
| Discord alerts | No | No | Yes |

---

## Tech Stack

- **Backend:** PHP 8+, PDO MySQL
- **Database:** MySQL 8 (utf8mb4_unicode_ci)
- **Frontend:** TailwindCSS (CDN), Vanilla JavaScript, Chart.js
- **Server:** Apache with mod_rewrite (XAMPP compatible)
- **3D:** GLB model (AWP weapon for promo video)

---

## Installation

### Prerequisites
- PHP 8.0+ with cURL and mbstring extensions
- MySQL 8.0+
- Apache with `mod_rewrite` enabled

### Setup

1. **Clone the repository**
```bash
git clone https://github.com/AdamBellanger/FloatSniper.git
cd FloatSniper
```

2. **Configure environment**
```bash
cp .env.example .env
# Edit .env with your credentials
```

3. **Create database and apply schema**
```bash
mysql -u root < database/schema.sql
```

4. **Apply migrations**
```bash
mysql -u root saas_csfloat < database/migrations/001_add_indexes.sql
mysql -u root saas_csfloat < database/migrations/002_add_admin_column.sql
mysql -u root saas_csfloat < database/migrations/003_add_stripe_columns_and_indexes.sql
```

5. **Configure Apache**

Point your vhost or place the project in your web root (e.g., `htdocs/FloatSniper`). The `.htaccess` handles URL routing, security headers, compression, and browser caching.

6. **Download skin images** (optional)
```bash
php scripts/download_skins_v2.php     # From Steam CDN (fast, 1,700+ skins)
php scripts/refresh_skin_cache.php    # Refresh skin name autocomplete cache
```

7. **Set up background tasks** (optional)

**Linux (cron):**
```bash
# Auto-scan deals every 2 minutes
*/2 * * * * php /path/to/FloatSniper/scripts/auto_scan.php

# Refresh skin cache weekly
0 3 * * 0 php /path/to/FloatSniper/scripts/refresh_skin_cache.php

# Collect price snapshots every 6 hours
0 */6 * * * php /path/to/FloatSniper/cron/collect_prices.php
```

**Windows (Task Scheduler):**
```bash
scripts/install_task.bat    # Installs auto-scan task (every 2 min, silent)
```

---

## Environment Variables

| Variable | Description |
|---|---|
| `APP_URL` | Application base URL |
| `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS` | MySQL credentials |
| `STRIPE_PUBLIC_KEY`, `STRIPE_SECRET_KEY` | Stripe API keys |
| `STRIPE_PRICE_PRO`, `STRIPE_PRICE_PREMIUM` | Stripe Price IDs |
| `STRIPE_WEBHOOK_SECRET` | Stripe webhook signing secret |
| `PAYPAL_CLIENT_ID`, `PAYPAL_SECRET` | PayPal API credentials |
| `PAYPAL_MODE` | `sandbox` or `live` |
| `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET` | Google OAuth credentials |
| `GOOGLE_REDIRECT_URI` | Google OAuth callback URL |
| `STEAM_API_KEY` | Steam Web API key |
| `CSFLOAT_API_KEY` | CSFloat API key |
| `COINBASE_API_KEY` | Coinbase Commerce API key |

---

## Project Structure

```
FloatSniper/
├── api/                          # API endpoints & marketplace clients
│   ├── CsfloatClient.php         # CSFloat API client
│   ├── SkinportClient.php        # Skinport API client
│   ├── SteamMarketClient.php     # Steam Market client
│   ├── DMarketClient.php         # DMarket API client
│   ├── WaxpeerClient.php         # Waxpeer API client
│   ├── BitSkinsClient.php        # BitSkins API client
│   ├── SkinBaronClient.php       # SkinBaron API client
│   ├── MultiScanner.php          # Multi-marketplace scanner with caching
│   ├── DealSniper.php            # Deal detection logic
│   ├── PriceTracker.php          # Historical price tracking
│   ├── PriceComparator.php       # Cross-marketplace comparison
│   ├── SteamInventory.php        # Steam inventory fetcher + CSFloat pricing
│   ├── SkinImageHelper.php       # Skin image caching & retrieval
│   ├── PatternHelper.php         # CS2 pattern identification
│   ├── RarityHelper.php          # Skin rarity determination
│   ├── DiscordNotifier.php       # Discord webhook notifications
│   ├── TOTP.php                  # 2FA implementation
│   ├── StripeClient.php          # Stripe API client
│   ├── PayPalClient.php          # PayPal API client
│   ├── scan.php                  # POST: Execute sniper scan
│   ├── search_skins.php          # GET: Skin search autocomplete
│   ├── skin_image.php            # GET: Skin image URL
│   ├── trending.php              # GET: Trending skins data
│   ├── portfolio.php             # GET/POST: Steam inventory management
│   ├── export.php                # GET: CSV export (deals/portfolio/watchlist)
│   ├── admin_actions.php         # POST: Admin actions (change plan)
│   ├── stripe_checkout.php       # POST: Initiate Stripe payment
│   ├── stripe_portal.php         # POST: Stripe customer portal
│   ├── stripe_webhook.php        # POST: Stripe webhook handler
│   ├── paypal_checkout.php       # POST: Initiate PayPal payment
│   ├── paypal_capture.php        # GET: Complete PayPal payment
│   ├── coinbase_checkout.php     # POST: Initiate crypto payment
│   ├── coinbase_callback.php     # GET: Coinbase callback
│   ├── upload_avatar.php         # POST: Upload profile picture
│   ├── remove_avatar.php         # POST: Remove profile picture
│   ├── change_password.php       # POST: Change password
│   ├── totp_setup.php            # GET/POST: 2FA setup
│   └── totp_disable.php          # POST: Disable 2FA
│
├── assets/skins/                 # 1,717 cached skin PNG images
│
├── cache/                        # Runtime cache (skin names, icons)
│
├── config/                       # Configuration files
│   ├── app.php                   # Core app, auth, CSRF, rate limiting, sessions
│   ├── database.php              # MySQL PDO connection
│   ├── env.php                   # .env file loader
│   ├── lang.php                  # Language detection & i18n
│   ├── currency.php              # 20+ currencies with conversion
│   ├── stripe.php                # Stripe configuration
│   ├── paypal.php                # PayPal configuration
│   ├── coinbase.php              # Coinbase Commerce configuration
│   ├── google.php                # Google OAuth configuration
│   ├── steam.php                 # Steam OpenID configuration
│   ├── csfloat.php               # CSFloat API config & deal thresholds
│   └── csfloat_keys.php          # Additional API keys for rotation
│
├── cron/
│   └── collect_prices.php        # Hourly price snapshot collection
│
├── database/
│   ├── schema.sql                # Complete database schema (13 tables)
│   └── migrations/
│       ├── 001_add_indexes.sql   # Performance indexes
│       ├── 002_add_admin_column.sql  # Admin flag + set admin user
│       └── 003_add_stripe_columns_and_indexes.sql  # Stripe IDs + audit log
│
├── includes/
│   ├── header.php                # Sidebar nav, top bar, search, notifications
│   └── footer.php                # JS utilities, autocomplete engine, CSRF helpers
│
├── lang/
│   ├── en.php                    # English translations (480+ keys)
│   └── fr.php                    # French translations (480+ keys)
│
├── public/
│   ├── css/waves.css             # Wave animation styling
│   ├── uploads/avatars/          # User profile pictures
│   │   └── .htaccess             # Blocks PHP execution in uploads
│   └── awp.glb                   # 3D AWP model (promo video)
│
├── scripts/
│   ├── auto_scan.php             # Background scanner for all users
│   ├── auto_scan_silent.vbs      # Windows silent task wrapper
│   ├── install_task.bat          # Windows Task Scheduler installer
│   ├── download_skins_v2.php     # Bulk skin image downloader
│   ├── refresh_skin_cache.php    # Refresh autocomplete cache
│   ├── rebuild_index.php         # Database index rebuilder
│   └── collect_prices.php        # Legacy price collection
│
├── views/
│   ├── landing.php               # Public homepage
│   ├── tracker.php               # Price tracking & charts
│   ├── deals.php                 # Deal search & filtering
│   ├── watchlist.php             # Tracked skins management
│   ├── alerts.php                # Notification center
│   ├── compare.php               # Multi-marketplace comparison
│   ├── trending.php              # Popular skins & price movers
│   ├── portfolio.php             # Steam inventory valuation
│   ├── history.php               # Deal history & savings
│   ├── plans.php                 # Subscription plan selection
│   ├── settings.php              # User preferences, API keys, 2FA
│   ├── admin.php                 # Admin dashboard (stats & user mgmt)
│   ├── auth/
│   │   ├── login.php
│   │   ├── register.php
│   │   ├── logout.php
│   │   ├── google.php            # Google OAuth initiation
│   │   ├── google_callback.php
│   │   ├── steam.php             # Steam OpenID initiation
│   │   └── steam_callback.php
│   ├── errors/
│   │   ├── 403.php, 404.php, 500.php, 503.php
│   │   └── template.php
│   └── legal/
│       ├── privacy.php
│       └── terms.php
│
├── index.php                     # Main dashboard
├── .htaccess                     # Security headers, routing, compression, caching
├── .env.example
└── .gitignore
```

---

## Database Schema (13 tables)

| Table | Purpose |
|---|---|
| `users` | User accounts, auth, OAuth IDs, plan, admin flag, Stripe IDs |
| `tracked_items` | Watchlist (user + skin + target price) |
| `price_history` | Historical price snapshots (min/max/avg) |
| `deals` | Detected deals with float, pattern, discount % |
| `alerts` | Notifications (deal, price_drop, price_target) |
| `price_comparisons` | Cross-marketplace price snapshots |
| `user_settings` | API keys, thresholds, notification prefs |
| `scan_cache` | 20-min TTL multi-marketplace cache |
| `rate_limits` | IP-based rate limiting with expiry |
| `user_inventory` | Cached Steam inventory with CSFloat prices |
| `portfolio_snapshots` | Historical portfolio valuations |
| `user_deal_history` | Personal purchase history & savings |
| `admin_audit_log` | Admin actions audit trail |

---

## Performance Optimizations

- **Batch SQL queries** — `WHERE IN` instead of N+1 loops for price cache lookups
- **Explicit column SELECTs** — No `SELECT *` anywhere in the codebase
- **12 database indexes** — On frequently queried columns (email, steam_id, market_hash_name, found_at, etc.)
- **20-minute scan cache** — Global, shared across all users
- **Gzip compression** — Enabled via `.htaccess` for HTML, CSS, JS, JSON
- **Browser caching** — Static assets cached up to 1 month
- **Lazy image loading** — Skin images loaded on-demand in autocomplete
- **API key rotation** — Multiple CSFloat keys to maximize throughput

---

## API Endpoints Summary

### Public
| Method | Endpoint | Description |
|---|---|---|
| GET | `/api/search_skins.php?q=` | Skin name autocomplete (rate limited: 30/min) |
| GET | `/api/skin_image.php?name=` | Skin image URL (rate limited: 60/min) |

### Authenticated
| Method | Endpoint | Description |
|---|---|---|
| POST | `/api/scan.php` | Execute sniper scan (per-plan rate limit) |
| GET | `/api/trending.php` | Trending skins data |
| GET/POST | `/api/portfolio.php` | Steam inventory management |
| GET | `/api/export.php?type=` | CSV export (deals/portfolio/watchlist) |

### Admin
| Method | Endpoint | Description |
|---|---|---|
| POST | `/api/admin_actions.php` | Change user plan (admin only) |

### Payments
| Method | Endpoint | Description |
|---|---|---|
| POST | `/api/stripe_checkout.php` | Create Stripe checkout session |
| POST | `/api/stripe_portal.php` | Open billing portal |
| POST | `/api/stripe_webhook.php` | Stripe event handler |
| POST | `/api/paypal_checkout.php` | Create PayPal order |
| GET | `/api/paypal_capture.php` | Complete PayPal payment |
| POST | `/api/coinbase_checkout.php` | Create crypto payment |

---

## Screenshots

*Coming soon*

---

## License

All rights reserved. This project is proprietary software.

## Author

**Adam Bellanger** — [GitHub](https://github.com/AdamBellanger)
