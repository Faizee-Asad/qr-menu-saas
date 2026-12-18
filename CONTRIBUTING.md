# Contributing to Restaurant QR Menu SaaS

Thanks for your interest. This is a commercial product (see the License
section in the README — all rights reserved), so contributions are accepted
as pull requests that the maintainer reviews and merges at their discretion.
Please open an issue first for anything larger than a small fix, so effort
isn't wasted on changes that don't fit the product direction.

## Local setup

Requirements: PHP 8.1+, MySQL 8, no framework and no build step.

1. Create a MySQL database `qr_menu_saas` (`utf8mb4_unicode_ci`).
2. Import `database/schema.sql`, then `database/seed.sql`.
3. Copy `config/config.example.php` to `config/config.php` and fill in your
   database and app settings. **Never commit `config/config.php` or any
   real credentials.**
4. Point your web server document root at `public_html/`, or use PHP's
   built-in server for a quick look.

Full details, including shared-hosting deployment, are in the README.

## Branch and PR flow

1. Fork the repo and create a branch from `main`
   (`fix/...`, `feat/...`, `docs/...`).
2. Keep each PR focused on one change.
3. Make sure `php -l` passes on every PHP file you touched — CI runs a
   syntax check on PHP 8.1, 8.2 and 8.3 for every PR.
4. If tests are present (`tests/`), run `php tests/run.php` and make sure
   they pass; add tests for new helper logic where practical.
5. Describe what changed, why, and how you tested it in the PR body.

## Coding style

Match the existing codebase:

- `declare(strict_types=1);` at the top of every PHP file.
- Plain PHP, no framework, no new Composer dependencies without discussing
  it in an issue first — the project must keep running on shared hosting.
- Final helper classes with static methods in `app/helpers/`, controllers in
  `app/controllers/`, models in `app/models/`, views in `app/views/`.
- Escape all output in views with `e()`. Use prepared statements for every
  query. Include the CSRF field (`Csrf::field()`) in every form.
- 4-space indentation, opening braces on their own line for classes/methods.

## Security

Never commit secrets, production data, or customer information. Report
security issues privately to the maintainer instead of opening a public
issue (see `SECURITY.md`).
