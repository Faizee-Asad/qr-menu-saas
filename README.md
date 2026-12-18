# Restaurant QR Menu SaaS

A cloud-based, multi-tenant **QR Menu SaaS** built for restaurants and cafés to sign up, manage digital menus, generate table QR codes, track scans, and accept subscription payments — designed to run smoothly on shared hosting (Hostinger) with zero framework or build-step dependencies.

## Tech Stack

- **Backend:** Plain PHP 8.1+ (no framework, no Composer required), PDO with prepared statements only
- **Database:** MySQL 8 / MariaDB (`InnoDB`, `utf8mb4`)
- **Frontend:** Vanilla HTML5, CSS3 (hand-written with CSS variables), ES6+ JavaScript
- **CDN Libraries:** `qr-code-styling` (QR generation), `SortableJS` (drag-and-drop reorder), `Chart.js` (analytics), `Google Fonts`
- **PWA-Lite:** Web App Manifest (`/manifest.json`, `/m/{slug}/manifest.json`) + offline Service Worker (`/sw.js`)

## Folder Structure

```text
/public_html          # Web root (index.php, .htaccess, sw.js, robots.txt, assets, uploads)
/app
  /controllers        # HTTP request handlers (Auth, Dashboard, Menu, QR, Analytics, Billing, Admin)
  /models             # Tenant-isolated PDO models
  /views              # Escaped PHP templates & layouts
  /helpers            # Config, Database, Session, Csrf, Flash, Validator, Router, PlanGuard, MenuCache, ImageUploader, RazorpayService
  /middleware         # CsrfMiddleware, AuthMiddleware, GuestMiddleware, OwnerMiddleware, AdminMiddleware
/config               # config.php + config.example.php (copy to config.local.php)
/database             # schema.sql and seed.sql
/storage              # Runtime logs, sessions, file cache (blocked via .htaccess, ignored by Git)
```

## Local Setup

1. **Create database & import schema**
   - Create a MySQL database named `qr_menu_saas` (`utf8mb4_unicode_ci`).
   - Import `database/schema.sql`.
   - Import `database/seed.sql` (seeds `Trial (14 Days)`, `Starter`, `Pro` plans, default settings, and Super Admin `admin@menuqr.local` / `ChangeMe@123`).
   - **Immediately change the default Super Admin password** after signing in at `/login`.

2. **Configure environment**
   - Copy `config/config.example.php` to `config/config.local.php` and set your DB credentials.
   - Ensure PHP extensions `pdo_mysql`, `mbstring`, `fileinfo`, `openssl`, `curl`, and `gd` (with WebP support) are enabled in `php.ini`.

3. **Run local dev server**
   ```bash
   php -S localhost:8000 -t public_html public_html/index.php
   ```
   - Landing page: `http://localhost:8000/`
   - Live Demo Menu: `http://localhost:8000/demo`
   - Health check: `http://localhost:8000/health`

## Hostinger Shared Hosting Deployment Guide (No SSH Required)

1. **Upload files**
   - Recommended: Upload `/app`, `/config`, `/database`, and `/storage` one level **above** `public_html` (in your domain root `/home/uXXXXXX/domains/yourdomain.com/`) and put the contents of `/public_html` inside `domains/yourdomain.com/public_html/`.
   - Alternative (if using Git auto-deploy directly into `public_html`): Keep the root `.htaccess` in place — it blocks direct HTTP access to `/app`, `/config`, `/database`, and `/storage`.

2. **Create MySQL database in hPanel**
   - In Hostinger hPanel → **Databases → Management**, create a new MySQL database and user.
   - Open **phpMyAdmin** and import `database/schema.sql`, then `database/seed.sql`.

3. **Create production config**
   - In File Manager, copy `config/config.example.php` to `config/config.local.php`:
     - Set `'env' => 'production'` and `'debug' => false`.
     - Set `'url' => 'https://yourdomain.com'`.
     - Set a strong 64-character random string for `'app.key'`.
     - Fill in your Hostinger MySQL `database`, `username`, and `password`.

4. **Enable HTTPS & permissions**
   - In `public_html/.htaccess`, uncomment the two HTTPS redirect lines (`RewriteCond %{HTTPS} !=on` / `RewriteRule ^ https://...`).
   - Verify PHP has write permissions (`0755`) on `/storage/logs`, `/storage/sessions`, `/storage/cache`, and `/public_html/uploads`.
   - Confirm PHP 8.1+ with `gd` (WebP) and `fileinfo` is active in hPanel → **Advanced → PHP Configuration**.

5. **Configure Razorpay & SMTP**
   - Sign in as Super Admin at `https://yourdomain.com/login` → `/admin/settings`.
   - Enter your **Razorpay Key ID**, **Key Secret**, and **Webhook Secret**, plus SMTP details.
   - In the Razorpay Dashboard → **Webhooks**, add `https://yourdomain.com/api/payments/webhook` and subscribe to `payment.captured` and `order.paid`.

## Daily Database Backup Instructions

- **Hostinger Automated Backups:** Verify daily/weekly backups in hPanel → **Files → Backups**.
- **Automated Cron Backup (hPanel → Advanced → Cron Jobs):** Run once daily (e.g., `0 2 * * *`):
  ```bash
  mysqldump --single-transaction -u DB_USER -p'DB_PASS' DB_NAME | gzip > /home/USER/backups/qr_menu_$(date +\%F).sql.gz
  ```
- Prune backups older than 30 days and periodically test restoring a dump into a staging database.

## Security Checklist

- All SQL queries use PDO prepared statements (`ATTR_EMULATE_PREPARES => false`).
- Passwords hashed with `PASSWORD_BCRYPT`; session IDs and CSRF tokens rotate on login.
- CSRF verification enforced on all state-changing routes (`POST`, `PUT`, `DELETE`).
- Every tenant query filters strictly by `Auth::restaurantId()` from session.
- Image uploads verified via `finfo` MIME + extension whitelist, re-encoded to WebP via GD, and PHP execution disabled in `/public_html/uploads/.htaccess`.
- IP rate limiting enabled on auth, `/api/track`, and `/api/call-waiter`.
- Razorpay webhooks verified via HMAC-SHA256 (`hash_equals`) with idempotent transaction locking (`FOR UPDATE`).

## Build Milestones

- [x] **Milestone 1:** Foundation (folder structure, `.htaccess`, router, config, `schema.sql`, `seed.sql`, core helpers)
- [x] **Milestone 2:** Auth (signup, login, logout, reset password, roles, middleware)
- [x] **Milestone 3:** Owner dashboard shell + restaurant settings + image upload
- [x] **Milestone 4:** Categories & Items CRUD (variants, add-ons, sold-out toggle, reorder)
- [x] **Milestone 5:** Public menu page (themes, search, filters, item sheet)
- [x] **Milestone 6:** QR + Tables (generate, style, download, printable sheets)
- [x] **Milestone 7:** Cart + WhatsApp order, call-waiter, tracking beacon
- [x] **Milestone 8:** Analytics dashboard
- [x] **Milestone 9:** Plans, limits, trial, expiry lock, Razorpay integration, invoices
- [x] **Milestone 10:** Super admin panel
- [x] **Milestone 11:** Landing page, pricing, demo menu, SEO
- [x] **Milestone 12:** Hardening (security pass, caching, PWA service worker, README + deployment guide)
