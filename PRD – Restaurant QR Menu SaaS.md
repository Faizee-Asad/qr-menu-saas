# PRD – Restaurant QR Menu SaaS

Version 1.0 | Owner: Asad Faizee (NISS) | Stack: PHP + MySQL + HTML/CSS/JS (no framework)

## 1. Product Overview

A cloud-based, multi-tenant SaaS where any restaurant/café can sign up, build a digital menu, and get a QR code. Customers scan the QR and see a fast, mobile-first menu. No app install. Restaurants pay a monthly/yearly subscription.

**One-line pitch:** Sign up → add menu → download QR → go live in 10 minutes.

## 2. Goals

- Restaurant owner can go live in under 10 minutes.
- Menu page loads in under 2 seconds on 4G.
- Single codebase serves unlimited restaurants (multi-tenant).
- Revenue via subscription plans with feature limits.

**Non-goals (v1):** native mobile apps, payment gateway for customer orders, POS integration, delivery.

## 3. User Roles

| Role | Description |
| --- | --- |
| Super Admin | Asad/NISS team. Manages all restaurants, plans, payments, support. |
| Restaurant Owner | Manages own restaurant, menu, QR, settings, subscription. |
| Restaurant Staff (optional, Phase 2) | Limited access: toggle item availability, view orders. |
| Customer | Scans QR, views menu, optionally sends WhatsApp order / calls waiter. No login. |

## 4. Technical Constraints (MUST FOLLOW)

- Backend: **PHP 8.1+ (plain PHP, no Laravel/Symfony/CodeIgniter)**. Use PDO with prepared statements only.
- Database: **MySQL 8 / MariaDB**, InnoDB, utf8mb4.
- Frontend: **HTML5, CSS3, vanilla JavaScript (ES6+)**. No React/Vue/jQuery/Bootstrap/Tailwind build step. Hand-written responsive CSS with CSS variables.
- No Composer dependency required. Allowed external libs via CDN only: a QR library (qrcodejs or qr-code-styling), Chart.js (analytics), Google Fonts.
- Hosting target: shared hosting (Hostinger) with Apache + `.htaccess`. Must work without SSH, Node, or queue workers.
- Architecture: simple MVC-style folders, a front controller (`index.php`) and a tiny custom router.
- Mobile-first. PWA-lite (manifest + service worker cache for the public menu).

## 5. Multi-Tenancy Model

- One shared database; every tenant table has `restaurant_id`.
- Public menu URL (v1): `https://yourdomain.com/m/{slug}` and table-specific `https://yourdomain.com/m/{slug}?t={table_no}`.
- Phase 2: custom subdomain `{slug}.yourdomain.com` and custom domain mapping (Pro plan).
- Every query on tenant data MUST filter by `restaurant_id` taken from the session, never from user input.

## 6. Features

### 6.1 MVP (Phase 1)

**A. Auth & Onboarding**

- Owner signup: name, email, phone, password, restaurant name. Auto-generate unique slug.
- Email verification (optional toggle), login, logout, forgot/reset password (token, 1 hour expiry).
- 14-day free trial starts on signup. No card needed.
- Onboarding checklist on dashboard: add logo → add category → add first item → download QR.

**B. Restaurant Profile & Settings**

- Name, logo, cover image, tagline, address, phone, WhatsApp number, Google Maps link, social links, Wi-Fi name/password (shown on menu), opening hours.
- Currency symbol and currency position, tax/GST label (display only), service-charge note.
- Language: English/Hindi/Urdu/Marathi labels per item (name + description in 2 languages, Pro).

**C. Menu Management**

- Categories: name, optional image, sort order (drag and drop), active/inactive, optional time window (e.g. Breakfast 7–11).
- Items: name, description, price, image (optional), category, veg / non-veg / egg indicator, spice level, tags (Bestseller, New, Chef Special), active/inactive, **Sold-out toggle** (one click).
- Variants (size/portion): e.g. Half ₹120 / Full ₹220.
- Add-ons: e.g. Extra cheese ₹30 (group, min/max select).
- Bulk actions: hide/show, delete, move category.
- CSV import/export of menu.
- Image upload: JPG/PNG/WebP, max 3 MB, server-side resize with GD to max 800px and convert to WebP, stored in `/uploads/{restaurant_id}/`.

**D. QR Code Management**

- Generate QR for main menu URL (client-side JS, download PNG/SVG/PDF-ready).
- Table QR: owner enters number of tables → system creates `Table 1…N`, each with its own URL; bulk download as ZIP-free printable page (A4 grid with table labels).
- QR styling: color, logo in center, frame text (“Scan for Menu”).
- Printable table-tent and A4 poster templates (HTML print CSS).

**E. Public Customer Menu**

- Fast server-rendered HTML page, mobile-first, sticky category tabs, search bar, veg-only filter.
- Item cards with image, price, veg dot, tags, sold-out label (greyed).
- Item detail bottom-sheet with variants/add-ons.
- Theme: owner picks from 4–5 themes + primary color + font.
- “Call Waiter” button (Phase 1 simple: shows toast and logs request; Phase 2 live notification).
- Footer: address, call, WhatsApp, Maps, social, “Powered by” badge (removable in paid plans).
- Offline-friendly via service worker (cache last menu).

**F. Cart & WhatsApp Order (optional toggle)**

- Customer adds items to a local cart (localStorage), enters name/table no, taps **Send Order on WhatsApp**. Message is pre-formatted with items, qty, variants, total.
- No server-side order storage in MVP.

**G. Analytics (basic)**

- Total scans (daily/weekly/monthly), scans per table, most viewed items, device type. Logged via lightweight beacon (`/api/track`), no personal data.

**H. Subscription & Billing**

- Plans: Free Trial, Starter, Pro (see §8).
- Payment gateway: **Razorpay** (primary) – subscription/one-time payment links; manual UPI/bank approval option by Super Admin.
- Auto-lock: after expiry, public menu shows a polite “Menu temporarily unavailable” page; dashboard allows renewal only. 3-day grace period.
- GST invoice PDF/HTML for each payment.

**I. Super Admin Panel**

- Dashboard: total restaurants, active/trial/expired, MRR, new signups, scans.
- Restaurants list: search, view, suspend, extend trial/plan, impersonate login.
- Plans CRUD (price, limits, feature flags).
- Payments list and manual payment entry.
- Global settings: site name, logo, SMTP, Razorpay keys, support contact.
- Announcements banner for all owners.
- Audit log.

### 6.2 Phase 2

- Live ordering from table (order stored in DB), kitchen display screen, order status, staff accounts, sound alerts (polling every 5s; no websockets needed).
- Call-waiter live notification to dashboard.
- Custom subdomain/custom domain.
- Multiple outlets per owner.
- Coupons/offers banner, happy-hour pricing.
- Customer feedback/ratings with Google Review redirect.
- Item-level multi-language and auto-translate.
- Reseller/white-label mode for agencies (important for NISS partners).
- Email/WhatsApp notifications for expiry reminders.

## 7. Pages & Routes

**Public**

- `/` landing page (hero, features, pricing, demo menu, FAQ, signup CTA)
- `/pricing`, `/login`, `/signup`, `/forgot-password`, `/reset-password`
- `/m/{slug}` public menu, `/demo` demo menu

**Owner dashboard** (`/app/...`)

- `/app` overview · `/app/categories` · `/app/items` · `/app/items/new` · `/app/qr` · `/app/tables` · `/app/design` · `/app/settings` · `/app/analytics` · `/app/billing` · `/app/profile`

**Super admin** (`/admin/...`)

- `/admin` · `/admin/restaurants` · `/admin/plans` · `/admin/payments` · `/admin/settings` · `/admin/logs`

**API (JSON, session + CSRF protected)**

- `POST /api/categories`, `PUT /api/categories/{id}`, `DELETE ...`, `POST /api/categories/reorder`
- `POST /api/items`, `PUT /api/items/{id}`, `POST /api/items/{id}/toggle`, `POST /api/items/{id}/soldout`, `DELETE ...`
- `POST /api/upload`, `POST /api/tables/generate`
- `POST /api/track` (public, rate-limited), `POST /api/call-waiter` (public, rate-limited)
- `POST /api/payments/create`, `POST /api/payments/webhook` (Razorpay signature verified)

## 8. Plans & Limits (editable by Super Admin)

| Feature | Trial (14d) | Starter | Pro |
| --- | --- | --- | --- |
| Price (suggested) | ₹0 | ₹299/mo | ₹699/mo |
| Items | 50 | 150 | Unlimited |
| Categories | 10 | 30 | Unlimited |
| Tables QR | 5 | 25 | Unlimited |
| Images | Yes | Yes | Yes |
| Variants & add-ons | No | Yes | Yes |
| WhatsApp order | Yes | Yes | Yes |
| Analytics | Basic | Basic | Advanced |
| Multi-language | No | No | Yes |
| Remove “Powered by” | No | No | Yes |
| Custom domain | No | No | Yes (Phase 2) |

All limits enforced server-side through a central `PlanGuard` helper.

## 9. Database Schema (MySQL)

All tables: `id BIGINT UNSIGNED AUTO_INCREMENT PK`, `created_at`, `updated_at`. Add indexes on every foreign key and on `(restaurant_id, sort_order)`.

- **users**: id, restaurant\_id (nullable for super admin), name, email (unique), phone, password\_hash, role ENUM(super\_admin, owner, staff), email\_verified\_at, last\_login\_at, status.
- **restaurants**: id, owner\_id, name, slug (unique), logo, cover\_image, tagline, address, phone, whatsapp, maps\_url, social\_json, wifi\_name, wifi\_pass, opening\_hours\_json, currency\_symbol, theme, primary\_color, font, whatsapp\_order\_enabled, call\_waiter\_enabled, default\_lang, status ENUM(trial, active, expired, suspended), trial\_ends\_at.
- **plans**: id, name, price\_monthly, price\_yearly, limits\_json, features\_json, is\_active, sort\_order.
- **subscriptions**: id, restaurant\_id, plan\_id, starts\_at, ends\_at, status, billing\_cycle.
- **payments**: id, restaurant\_id, subscription\_id, amount, tax, method, gateway\_ref, status, invoice\_no, paid\_at.
- **categories**: id, restaurant\_id, name, name\_alt, image, sort\_order, is\_active, available\_from, available\_to.
- **items**: id, restaurant\_id, category\_id, name, name\_alt, description, description\_alt, price, image, food\_type ENUM(veg, nonveg, egg), spice\_level, tags\_json, is\_active, is\_soldout, sort\_order.
- **item\_variants**: id, item\_id, label, price, sort\_order.
- **addon\_groups**: id, restaurant\_id, name, min\_select, max\_select.
- **addons**: id, group\_id, name, price.
- **item\_addon\_groups**: item\_id, group\_id.
- **tables**: id, restaurant\_id, label, token (unique).
- **scan\_logs**: id, restaurant\_id, table\_id (nullable), item\_id (nullable), event ENUM(scan, item\_view, whatsapp\_order, call\_waiter), device, created\_at. (Index on restaurant\_id, created\_at.)
- **password\_resets**: id, user\_id, token\_hash, expires\_at.
- **settings**: key, value (global).
- **audit\_logs**: id, user\_id, restaurant\_id, action, meta\_json, ip, created\_at.
- Phase 2: **orders**, **order\_items**, **waiter\_calls**, **staff\_permissions**.

## 10. Folder Structure

```
/public_html
  index.php              (front controller)
  .htaccess              (rewrite everything to index.php, block /app /config)
  /assets  (css, js, img)
  /uploads
/app
  /controllers  /models  /views  /helpers  /middleware
/config
  config.php  (DB, keys; outside web root if possible)
/database
  schema.sql  seed.sql
/storage
  logs
```

## 11. Security Requirements

- PDO prepared statements everywhere; no string-concatenated SQL.
- `password_hash(PASSWORD_BCRYPT/ARGON2)`; session regeneration on login; HttpOnly + Secure + SameSite cookies.
- CSRF token on all POST/PUT/DELETE.
- Output escaping (`htmlspecialchars`) in every view.
- Upload validation: MIME check with `finfo`, extension whitelist, re-encode via GD, random filenames, no PHP execution in `/uploads` (`.htaccess`).
- Tenant isolation check on every record access (ownership check).
- Rate limiting on login, signup, `/api/track`, `/api/call-waiter` (IP-based table).
- Razorpay webhook signature verification; idempotent payment processing.
- Security headers (CSP, X-Frame-Options, X-Content-Type-Options), HTTPS only.
- Daily DB backup instructions in README.

## 12. Non-Functional Requirements

- Public menu: under 100 KB HTML+CSS+JS first load (excluding images), lazy-loaded images, `loading="lazy"`.
- Support 1,000+ restaurants and 100k scans/day on shared/VPS hosting. Cache public menu output per restaurant (file cache, invalidated on menu change).
- Works on Android Chrome, iOS Safari, low-end devices.
- Accessibility: readable contrast, tap targets of at least 44px.
- SEO: landing page meta tags, sitemap, schema; public menu `noindex` optional toggle.

## 13. UI/UX Guidelines

- Clean, modern, mobile-first. Dashboard uses sidebar (desktop) and bottom nav (mobile).
- Design tokens via CSS variables (colors, radius, spacing). Light theme default, dark optional.
- Primary color suggestion: deep green/teal + warm orange accent (food feel).
- Empty states with clear CTA, inline validation, toast notifications, skeleton loaders.
- Drag-and-drop reordering using native JS (SortableJS via CDN allowed).

## 14. Build Plan for Antigravity (Milestones)

Give Antigravity one milestone at a time; test each before moving on.

1. **Foundation**: folder structure, `.htaccess`, router, config, DB schema.sql, helpers (DB, CSRF, session, validation, flash).
2. **Auth**: signup, login, logout, reset password, roles, middleware.
3. **Owner dashboard shell** + restaurant settings + image upload.
4. **Categories & Items CRUD** (with variants, add-ons, sold-out toggle, reorder).
5. **Public menu page** with themes, search, filters, item sheet.
6. **QR + Tables** (generate, style, download, printable sheets).
7. **Cart + WhatsApp order**, call-waiter, tracking beacon.
8. **Analytics** dashboard.
9. **Plans, limits, trial, expiry lock**, Razorpay integration, invoices.
10. **Super admin panel**.
11. **Landing page, pricing, demo menu**, SEO.
12. **Hardening**: security pass, caching, PWA service worker, README + deployment guide.

## 15. Acceptance Criteria (MVP)

- New owner can sign up, add 10 items, and download a working QR in under 10 minutes.
- Scanning QR on a phone opens the correct restaurant menu; sold-out items are visibly disabled.
- One restaurant can never view or edit another restaurant’s data (tested manually with ID tampering).
- Plan limits block creation beyond limit with a clear upgrade message.
- Expired restaurant’s public menu shows the unavailable page; renewal restores it instantly.
- Razorpay payment activates the plan automatically via webhook.
- Lighthouse mobile score above 90 on public menu (Performance, Accessibility).

## 16. Master Prompt for Antigravity

> You are building a multi-tenant Restaurant QR Menu SaaS using **plain PHP 8 (no framework), MySQL with PDO, and vanilla HTML/CSS/JS**. Follow the PRD strictly. Use a front controller with a small custom router, MVC-style folders, prepared statements, CSRF protection, and tenant isolation on every query. Mobile-first UI with hand-written CSS variables. Build only the milestone I specify, keep code modular and commented, provide `schema.sql` changes for each milestone, and list manual test steps at the end. Do not add frameworks or build tools. Target shared hosting (Hostinger, Apache, no SSH).

## 17. Open Decisions

- Final brand name and domain.
- Final pricing and yearly discount.
- Razorpay subscription vs one-time renewals.
- Whether to launch Phase 2 live ordering before first paid customers.
