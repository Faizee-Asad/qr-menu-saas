<p align="center">
  <img src="docs/assets/banner.svg" alt="Restaurant QR Menu SaaS — digital menus, table QR codes, WhatsApp ordering, scan analytics and Razorpay subscriptions" width="100%">
</p>

<h1 align="center">Restaurant QR Menu SaaS</h1>

<p align="center">
  <strong>Turn every table into a digital menu.</strong><br>
  A cloud-based, multi-tenant QR menu platform for restaurants and cafés — sign up, build your menu,
  print table QR codes, take WhatsApp orders, track every scan, and collect subscription payments.
</p>

<p align="center">
  <img alt="PHP 8.1+" src="https://img.shields.io/badge/PHP-8.1%2B-777BB4?style=for-the-badge&logo=php&logoColor=white">
  <img alt="MySQL 8" src="https://img.shields.io/badge/MySQL-8-4479A1?style=for-the-badge&logo=mysql&logoColor=white">
  <img alt="No framework" src="https://img.shields.io/badge/Framework-None%20Needed-16a34a?style=for-the-badge">
  <img alt="Razorpay" src="https://img.shields.io/badge/Payments-Razorpay-0C2451?style=for-the-badge">
  <img alt="PWA" src="https://img.shields.io/badge/PWA-Offline%20Ready-5A0FC8?style=for-the-badge&logo=pwa&logoColor=white">
</p>

<p align="center">
  <a href="#-features">Features</a> ·
  <a href="#-how-it-works">How It Works</a> ·
  <a href="#-plans">Plans</a> ·
  <a href="#local-setup">Local Setup</a> ·
  <a href="#hostinger-shared-hosting-deployment-guide-no-ssh-required">Deployment</a> ·
  <a href="#security-checklist">Security</a>
</p>

> **Built for real-world hosting:** plain PHP 8.1+ and MySQL, **zero framework and zero build-step dependencies** — it runs smoothly even on shared hosting (Hostinger), so a small restaurant can go live without a DevOps team.

---

## ✨ Features

| Area | What you get |
|---|---|
| 🍽️ **Digital Menu** | Categories, items, variants & add-ons, veg/non-veg, sold-out toggle, drag-and-drop reorder, item photos (auto WebP) |
| 📱 **Table QR Codes** | Styled QR generation per table, download & printable QR sheets for the dining floor |
| 💬 **WhatsApp Ordering** | Cart → WhatsApp order flow, plus a one-tap **Call Waiter** button for guests |
| 🎨 **Menu Themes** | Public menu themes, search & filters, item detail sheet, PWA-lite with offline service worker |
| 📊 **Scan Analytics** | Track menu scans and guest activity with a Chart.js analytics dashboard |
| 💳 **Subscriptions** | Trial, Starter & Pro plans with limits, expiry lock, Razorpay payments, webhooks & invoices |
| 🏢 **Multi-Tenant** | Every restaurant is fully isolated — tenant-scoped queries on every request |
| 🛡️ **Super Admin** | Manage restaurants, plans, payments, settings and audit logs from one panel |
| 🔐 **Security First** | PDO prepared statements, CSRF on every state-changing route, bcrypt passwords, rate limiting, verified image uploads |

## 🔄 How It Works

1. **Restaurant signs up** — a 14-day free trial starts automatically.
2. **Owner builds the menu** — categories, items, prices, photos, variants and add-ons from the dashboard.
3. **Tables get QR codes** — generate, style and print a QR sheet for every table.
4. **Guests scan & order** — the menu opens instantly on their phone (no app install), they add items to the cart and order on WhatsApp, or tap Call Waiter.
5. **Owner grows with data** — scan analytics show what guests actually look at; upgrading is one Razorpay payment away.

## 💰 Plans

| Plan | Price | Items | Categories | Tables | Highlights |
|---|---|---|---|---|---|
| **Trial** | Free · 14 days | 50 | 10 | 5 | Images, WhatsApp ordering, basic analytics |
| **Starter** | ₹299/mo · ₹2,990/yr | 150 | 30 | 25 | Variants & add-ons, WhatsApp ordering, basic analytics |
| **Pro** | ₹699/mo · ₹6,990/yr | Unlimited | Unlimited | Unlimited | Advanced analytics, multi-language, remove branding, custom domain |

---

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

---

## 🗺️ Roadmap

- [ ] Live demo deployment with a public demo restaurant
- [ ] Screenshots & product tour in this README
- [ ] Multi-language public menus (Pro)
- [ ] Custom domain onboarding guide (Pro)

## 👤 Author

**Asad Faizee** — builder of [UtilzyHub](https://utilzyhub.com/) (free online tools) and [BharatSkills](https://github.com/Faizee-Asad/BharatSkills) (India-first AI agent skills).

- 🌐 Portfolio: [asadfaizee.is-a.dev](https://asadfaizee.is-a.dev/)
- 🐙 GitHub: [@Faizee-Asad](https://github.com/Faizee-Asad)
- 🐦 X / Twitter: [@faizee_asad](https://twitter.com/faizee_asad)

## 📄 License

All rights reserved © Asad Faizee. This is a commercial SaaS product — please contact the author before reusing the code.
