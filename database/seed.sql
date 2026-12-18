-- ============================================================================
-- Restaurant QR Menu SaaS — Seed Data (Milestone 1: Foundation)
-- ============================================================================

SET NAMES utf8mb4;

-- ----------------------------------------------------------------------------
-- Default Plans (from PRD §8)
-- Use -1 in limits_json to represent Unlimited.
-- ----------------------------------------------------------------------------
INSERT INTO `plans` (`name`, `slug`, `price_monthly`, `price_yearly`, `limits_json`, `features_json`, `is_active`, `sort_order`)
VALUES
(
    'Trial (14 Days)',
    'trial',
    0.00,
    0.00,
    '{"items": 50, "categories": 10, "tables": 5}',
    '{"images": true, "variants_addons": false, "whatsapp_order": true, "analytics": "basic", "multi_language": false, "remove_branding": false, "custom_domain": false}',
    1,
    1
),
(
    'Starter',
    'starter',
    299.00,
    2990.00,
    '{"items": 150, "categories": 30, "tables": 25}',
    '{"images": true, "variants_addons": true, "whatsapp_order": true, "analytics": "basic", "multi_language": false, "remove_branding": false, "custom_domain": false}',
    1,
    2
),
(
    'Pro',
    'pro',
    699.00,
    6990.00,
    '{"items": -1, "categories": -1, "tables": -1}',
    '{"images": true, "variants_addons": true, "whatsapp_order": true, "analytics": "advanced", "multi_language": true, "remove_branding": true, "custom_domain": true}',
    1,
    3
)
ON DUPLICATE KEY UPDATE
    `name` = VALUES(`name`),
    `price_monthly` = VALUES(`price_monthly`),
    `price_yearly` = VALUES(`price_yearly`),
    `limits_json` = VALUES(`limits_json`),
    `features_json` = VALUES(`features_json`),
    `sort_order` = VALUES(`sort_order`);

-- ----------------------------------------------------------------------------
-- Default Global Settings
-- ----------------------------------------------------------------------------
INSERT INTO `settings` (`key`, `value`)
VALUES
    ('site_name', 'MenuQR SaaS'),
    ('support_email', 'support@example.com'),
    ('support_phone', ''),
    ('announcement_banner', ''),
    ('trial_days', '14'),
    ('grace_days', '3'),
    ('gst_percent', '18'),
    ('require_email_verification', '0')
ON DUPLICATE KEY UPDATE `value` = VALUES(`value`);

-- ----------------------------------------------------------------------------
-- Default Super Admin Account
-- Email: admin@menuqr.local
-- Password: ChangeMe@123  (BCRYPT hash — change immediately after first login!)
-- ----------------------------------------------------------------------------
INSERT INTO `users` (`restaurant_id`, `name`, `email`, `phone`, `password_hash`, `role`, `email_verified_at`, `status`)
VALUES
(
    NULL,
    'Super Admin',
    'admin@menuqr.local',
    '+919000000000',
    '$2y$10$2BtaE.AUEE46cg2x0bgdoeZwC4N6gppfiZw5r3xuDZCWrZYWMMHHq',
    'super_admin',
    NOW(),
    'active'
)
ON DUPLICATE KEY UPDATE `name` = VALUES(`name`);
