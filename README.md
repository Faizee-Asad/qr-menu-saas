# Restaurant QR Menu SaaS

A cloud-based, multi-tenant **QR Menu SaaS** built for restaurants and cafés to sign up, manage digital menus, generate table QR codes, and go live in under 10 minutes.

## Tech Stack

- **Backend:** Plain PHP 8.1+ (no framework, no Composer required), PDO with prepared statements
- **Database:** MySQL 8 / MariaDB (`InnoDB`, `utf8mb4`)
- **Frontend:** Vanilla HTML5, CSS3 (hand-written with CSS variables), ES6+ JavaScript
- **Hosting Target:** Shared hosting (e.g., Hostinger) with Apache + `.htaccess`

## Folder Structure

```text
/public_html          # Web root (front controller index.php, .htaccess, assets, uploads)
/app
  /controllers        # HTTP request handlers
  /models             # Database models
  /views              # PHP templates & layouts
  /helpers            # Config, Database, Session, Csrf, Flash, Validator, Router
  /middleware         # Request middleware (CSRF, Auth, Tenant, etc.)
/config               # App & DB configuration (copy config.example.php -> config.local.php)
/database             # schema.sql and seed.sql
/storage              # Runtime logs, sessions, file cache (ignored by Git)
```

## Local Setup

1. **Create database & import schema**
   - Create a MySQL database named `qr_menu_saas` (`utf8mb4_unicode_ci`).
   - Import `database/schema.sql`.
   - Import `database/seed.sql` (seeds default plans, settings, and an initial super admin: `admin@menuqr.local` / `ChangeMe@123` — change immediately).

2. **Configure environment**
   - Copy `config/config.example.php` to `config/config.local.php` and update your database credentials.
   - Ensure PHP extensions `pdo_mysql`, `mbstring`, `fileinfo`, `openssl`, and `gd` (for Milestone 3+ image uploads) are enabled in `php.ini`.

3. **Run local dev server**
   ```bash
   php -S localhost:8000 -t public_html public_html/index.php
   ```
   - Home: `http://localhost:8000/`
   - Health check: `http://localhost:8000/health`

## Production Deployment (Hostinger / Apache)

- Point the domain DocumentRoot to `/public_html` (recommended). If Apache serves from the repository root, the root `.htaccess` blocks direct HTTP access to `/app`, `/config`, `/database`, and `/storage`.
- Copy `config/config.example.php` to `config/config.local.php` with `env => 'production'`, `debug => false`, a strong random `app.key`, and production DB/Razorpay/SMTP credentials.
- Uncomment the HTTPS redirect rules in `public_html/.htaccess` once SSL is active.
- Ensure `/storage/logs`, `/storage/sessions`, `/storage/cache`, and `/public_html/uploads` are writable by PHP.

### Daily Database Backup

Schedule a daily database dump via Hostinger hPanel (**Files → Backups** or **Advanced → Cron Jobs**) using `mysqldump`:
```bash
mysqldump -u DB_USER -p'DB_PASS' qr_menu_saas | gzip > /home/USER/backups/qr_menu_$(date +\%F).sql.gz
```
Retain at least 14–30 days of backups off-site.

## Build Milestones

- [x] **Milestone 1:** Foundation (folder structure, `.htaccess`, router, config, `schema.sql`, `seed.sql`, core helpers)
- [ ] **Milestone 2:** Auth (signup, login, logout, reset password, roles, middleware)
- [ ] **Milestone 3:** Owner dashboard shell + restaurant settings + image upload
- [ ] **Milestone 4:** Categories & Items CRUD (variants, add-ons, sold-out toggle, reorder)
- [ ] **Milestone 5:** Public menu page (themes, search, filters, item sheet)
- [ ] **Milestone 6:** QR + Tables (generate, style, download, printable sheets)
- [ ] **Milestone 7:** Cart + WhatsApp order, call-waiter, tracking beacon
- [ ] **Milestone 8:** Analytics dashboard
- [ ] **Milestone 9:** Plans, limits, trial, expiry lock, Razorpay integration, invoices
- [ ] **Milestone 10:** Super admin panel
- [ ] **Milestone 11:** Landing page, pricing, demo menu, SEO
- [ ] **Milestone 12:** Hardening (security pass, caching, PWA service worker, deployment guide)
