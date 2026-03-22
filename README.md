# FloatSniper

**CS2 Skin Deal Sniper & Price Tracker** - A full-featured SaaS platform that monitors multiple CS2 skin marketplaces in real-time, detects deals below market value, and alerts you instantly.

## Features

### Core
- **Multi-Marketplace Scanning** - CSFloat, Skinport, DMarket, Waxpeer, Steam Market, SkinBaron, BitSkins
- **Deal Detection** - Automatically finds skins priced below market average with 3 tiers (Good -10%, Great -20%, Insane -30%)
- **Price Tracker** - Historical price charts with min/max/avg over 7/30/90/180 days
- **Price Comparator** - Side-by-side comparison across all marketplaces with fee calculation
- **Watchlist** - Track specific skins with optional target price alerts
- **Smart Alerts** - Email + Discord webhook notifications when deals are found

### Security
- CSRF protection on all forms and API endpoints
- OAuth state validation (Google, Steam)
- Rate limiting on login/register (IP-based)
- Session regeneration after login (anti-fixation)
- TOTP 2FA with Google Authenticator
- Prepared statements throughout (SQL injection proof)
- XSS protection with `htmlspecialchars()` output escaping
- Environment variables for all secrets (`.env`)

### Authentication
- Email/password with bcrypt hashing
- Google OAuth 2.0
- Steam OpenID
- Two-Factor Authentication (TOTP)

### Payments
- Stripe (subscriptions)
- PayPal
- Coinbase Commerce (crypto: BTC, ETH, USDC, etc.)

### Plans
| Feature | Free | Pro (4.99/mo) | Premium (14.99/mo) |
|---|---|---|---|
| Marketplaces | CSFloat only | All 7 | All 7 |
| Tracked skins | 5 | 25 | Unlimited |
| Scan interval | 5 min | 1 min | 15 sec |
| Float filter | No | Yes | Yes |
| Discord alerts | No | No | Yes |

### Other
- Dark/Light theme with smooth transitions
- Multi-language (EN/FR)
- 20+ currencies with conversion
- Local skin images (1400+ skins cached from Steam CDN)
- Responsive mobile design
- Skin search autocomplete

## Tech Stack

- **Backend:** PHP 8+ with PDO
- **Database:** MySQL 8 (utf8mb4)
- **Frontend:** TailwindCSS (CDN), vanilla JavaScript, Chart.js
- **Server:** Apache (XAMPP compatible)

## Installation

### Requirements
- PHP 8.0+
- MySQL 8.0+
- Apache with `mod_rewrite`
- cURL PHP extension
- mbstring PHP extension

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

3. **Create the database**
```bash
mysql -u root < database/schema.sql
```

4. **Configure Apache**

Point your Apache vhost or place the project in your web root (e.g., `htdocs/FloatSniper`).

The `.htaccess` file handles URL routing.

5. **Download skin images** (optional, for local caching)
```bash
php scripts/download_cached_skins.php     # From icon cache (fast, no API)
php scripts/download_via_steam_v2.php     # From Steam Market (slower, comprehensive)
php scripts/download_all_skins.php --resume  # From CSFloat API (needs API key)
```

6. **Set up cron jobs** (optional)
```bash
# Auto-scan for deals every minute
* * * * * php /path/to/FloatSniper/scripts/auto_scan.php

# Refresh skin name cache weekly
0 3 * * 0 php /path/to/FloatSniper/scripts/refresh_skin_cache.php

# Collect price snapshots every 6 hours
0 */6 * * * php /path/to/FloatSniper/scripts/collect_prices.php
```

## Environment Variables

| Variable | Description |
|---|---|
| `APP_URL` | Base URL of the application |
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

## Project Structure

```
FloatSniper/
├── api/                  # API endpoints & marketplace clients
│   ├── CsfloatClient.php
│   ├── SkinportClient.php
│   ├── SteamMarketClient.php
│   ├── DMarketClient.php
│   ├── WaxpeerClient.php
│   ├── BitSkinsClient.php
│   ├── SkinBaronClient.php
│   ├── PriceComparator.php
│   ├── MultiScanner.php
│   ├── DealSniper.php
│   ├── SkinImageHelper.php
│   ├── DiscordNotifier.php
│   └── ... (payment & auth endpoints)
├── assets/skins/         # Locally cached skin images
├── cache/                # Runtime caches (skin names, icons)
├── config/               # Configuration files
│   ├── env.php           # .env loader
│   ├── app.php           # Core config, auth, CSRF, rate limiting
│   ├── database.php
│   ├── stripe.php
│   ├── paypal.php
│   ├── coinbase.php
│   ├── google.php
│   ├── steam.php
│   ├── csfloat.php
│   ├── currency.php
│   └── lang.php
├── database/
│   └── schema.sql        # Complete DB schema
├── includes/
│   ├── header.php        # Navigation, sidebar, search
│   └── footer.php        # JS utilities, CSRF helper
├── lang/
│   ├── en.php
│   └── fr.php
├── public/
│   ├── css/waves.css
│   └── uploads/avatars/
├── scripts/              # CLI utilities
│   ├── auto_scan.php
│   ├── refresh_skin_cache.php
│   ├── collect_prices.php
│   ├── download_all_skins.php
│   ├── download_cached_skins.php
│   └── download_via_steam_v2.php
├── views/
│   ├── auth/             # Login, Register, OAuth callbacks
│   ├── errors/           # 404, 403, 500, 503
│   ├── legal/            # Privacy, Terms
│   ├── tracker.php       # Price tracking & charts
│   ├── deals.php         # Deal finder
│   ├── alerts.php        # Notifications
│   ├── watchlist.php     # Tracked skins
│   ├── compare.php       # Multi-marketplace comparison
│   ├── settings.php      # User preferences, 2FA
│   ├── plans.php         # Subscription management
│   ├── history.php       # Deal history
│   └── landing.php       # Public homepage
├── index.php             # Dashboard
├── .htaccess
├── .env.example
└── .gitignore
```

## Screenshots

*Coming soon*

## License

All rights reserved. This project is proprietary software.

## Author

**Adam Bellanger** - [GitHub](https://github.com/AdamBellanger)
