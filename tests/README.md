# Tests

Zero-dependency unit tests — no PHPUnit, no Composer, matching the
project's shared-hosting-friendly approach.

## Run

```bash
php tests/run.php
```

Exit code `0` means everything passed; `1` means failures (each is printed
as `FAIL` with its name).

## Coverage

Pure helpers that need no database:

- `Validator` — required/email/min/max/in/slug/hex_color/numeric/min_val/
  integer/phone/confirmed rules
- `Config` — dot-notation access and defaults
- `Csrf` — token generation, verification, rotation, field/meta rendering
- `Flash` — message queue and old-input handling (passwords/tokens stripped)
- `functions.php` — `e()`, `format_price()`, `client_ip()`, `url()`,
  `asset()`, `base_url()`

Not covered yet: DB-backed helpers (`RateLimiter`, `PlanGuard`, `Auth`,
models, controllers) — those need a MySQL test fixture, which is a natural
next step.
