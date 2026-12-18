# Security Policy

## Reporting a Vulnerability

If you find a security issue in Restaurant QR Menu SaaS, please report it
privately instead of opening a public issue:

- Open a [private security advisory](https://github.com/Faizee-Asad/qr-menu-saas/security/advisories/new), or
- Contact the author via [asadfaizee.is-a.dev](https://asadfaizee.is-a.dev/)

Please include steps to reproduce and the affected page/route. You can expect
an acknowledgement within a few days.

## Built-in Protections

- PDO prepared statements everywhere (`ATTR_EMULATE_PREPARES => false`)
- Passwords hashed with `PASSWORD_BCRYPT`; session IDs and CSRF tokens rotate on login
- CSRF verification on all state-changing routes
- Strict tenant isolation on every query
- Image uploads verified by MIME + extension, re-encoded to WebP, PHP execution disabled in uploads
- IP rate limiting on auth, tracking and call-waiter endpoints
- Razorpay webhooks verified via HMAC-SHA256 with idempotent transaction locking

## Deployment Reminder

Never commit real credentials. Production secrets belong in
`config/config.local.php` (gitignored) or environment variables, and the
seeded Super Admin password must be changed immediately after first login.
