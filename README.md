# Jalon Solar Energy platform

One PHP backend serves everything:

| Part | URL |
|---|---|
| Website (EN / हिंदी) | `/` |
| CRM + admin panel (warranty verification, orders, dealers, reports) | `/admin` (also `/crm` or a `crm.` subdomain) |
| REST API for the Android app | `/api/*` |
| Android app (React Native / Expo) | `mobile/` |

Stack: PHP 8.1+ (no framework), MySQL / MariaDB, mPDF (warranty card + reports), ffmpeg/ffprobe (checks the 1-minute installation video), Meta WhatsApp Cloud API (optional).

## Warranty flow (main part)
1. Installer / dealer logs in to the app with OTP, enters or scans the S.N. → checked against the serial master (blocked if duplicate or not in master).
2. Fills customer + product details, answers the 5 mandatory checks (ACDB, DCDB, voltage protector, DC MCB, earthing kit — any "No" blocks submission) and records / uploads the installation video (minimum 1 minute, checked on the server; chunked + resumable upload).
3. Registration lands in **CRM → Verification queue** as *Pending*.
4. Verifier must watch the full video (buttons unlock after ~95% watched), can mark timestamps, then **Verify OK** (warranty starts, PDF card with QR generated, WhatsApp to customer + dealer in Hindi + English) or **Invalid** (reason + resubmit permission, WhatsApp sent).
5. Installer sees the reason in the app and resubmits; the CRM tracks the history.

## Shared hosting (cPanel, Linux)
1. Create a MySQL database + user in cPanel.
2. Run `composer install --no-dev` inside `backend/` on your computer (PHP 8.1+), then upload the **contents of `backend/`** (including `vendor/`) into `public_html` (or point the domain's document root to `backend/public` — better).
3. Copy `app/config.local.example.php` → `app/config.local.php` and fill in DB details, `app_url`, a long random `app_key`, and `admin_password`.
4. Open `https://your-domain/install?key=YOUR_APP_KEY` once (add `&demo=1` to load demo data). Or with SSH: `php bin/migrate.php`.
5. Make sure `storage/` is writable. ffmpeg is optional on shared hosting — without it the app's own duration check is used.
6. Log in at `/admin` with `admin_email` / `admin_password`.

## Railway
`Dockerfile` + `railway.json` at the repo root. Services: this repo (web) + MySQL. Variables on the web service:
`MYSQL_URL=${{MySQL.MYSQL_URL}}`, `APP_URL`, `APP_KEY`, `ADMIN_PASSWORD`, `STORAGE_PATH=/data` (attach a volume at `/data`), optionally `SEED_DEMO=1`. Migrations run on every start (safe to repeat).

## WhatsApp (optional)
CRM → Settings → WhatsApp: phone number ID, access token, template names. Webhook URL: `/api/whatsapp/webhook` with the verify token shown there. Until configured, messages are logged in CRM → WhatsApp log as *not configured* and a click-to-chat link is offered.

## OTP
Dev mode (default) shows the OTP on screen. In Settings switch to WhatsApp or MSG91 and turn dev mode off before going live.

## Local development
```
cd backend && composer install
export DB_HOST=127.0.0.1 DB_NAME=jalon DB_USER=jalon DB_PASS=jalon ADMIN_PASSWORD=admin123
php bin/migrate.php --demo
php -S localhost:8080 -t public public/index.php
```
