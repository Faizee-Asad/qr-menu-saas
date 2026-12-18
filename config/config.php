<?php
/**
 * Application Configuration
 *
 * Keep this file outside the public web root on production (e.g. above /public_html).
 * You may override values via environment variables or a local config.local.php file.
 */

$baseConfig = [
    'app' => [
        'name'      => 'MenuQR SaaS',
        'env'       => getenv('APP_ENV') ?: 'local', // 'local' or 'production'
        'debug'     => (getenv('APP_ENV') ?: 'local') !== 'production',
        'url'       => getenv('APP_URL') ?: '', // Leave empty to auto-detect from request
        'timezone'  => 'Asia/Kolkata',
        'key'       => getenv('APP_KEY') ?: 'change-this-to-a-random-64-char-secret-string-in-production',
    ],

    'db' => [
        'host'      => getenv('DB_HOST') ?: '127.0.0.1',
        'port'      => (int)(getenv('DB_PORT') ?: 3306),
        'database'  => getenv('DB_NAME') ?: 'qr_menu_saas',
        'username'  => getenv('DB_USER') ?: 'root',
        'password'  => getenv('DB_PASS') ?: '',
        'charset'   => 'utf8mb4',
        'collation' => 'utf8mb4_unicode_ci',
    ],

    'session' => [
        'name'      => 'menuqr_session',
        'lifetime'  => 7200, // 2 hours in seconds
        'path'      => '/',
        'samesite'  => 'Lax',
        'save_path' => dirname(__DIR__) . '/storage/sessions',
    ],

    'security' => [
        'csrf_token_name' => '_csrf_token',
        'password_algo'   => PASSWORD_BCRYPT,
        'rate_limits'     => [
            'login'       => ['max' => 10, 'window' => 300],
            'signup'      => ['max' => 5,  'window' => 600],
            'track'       => ['max' => 120, 'window' => 60],
            'call_waiter' => ['max' => 10, 'window' => 300],
        ],
    ],

    'uploads' => [
        'max_bytes'     => 3 * 1024 * 1024, // 3 MB
        'allowed_mimes' => ['image/jpeg', 'image/png', 'image/webp'],
        'max_width'     => 800,
        'path'          => dirname(__DIR__) . '/public_html/uploads',
    ],

    'paths' => [
        'root'    => dirname(__DIR__),
        'app'     => dirname(__DIR__) . '/app',
        'public'  => dirname(__DIR__) . '/public_html',
        'storage' => dirname(__DIR__) . '/storage',
        'logs'    => dirname(__DIR__) . '/storage/logs',
        'cache'   => dirname(__DIR__) . '/storage/cache',
    ],

    'razorpay' => [
        'key_id'         => getenv('RAZORPAY_KEY_ID') ?: '',
        'key_secret'     => getenv('RAZORPAY_KEY_SECRET') ?: '',
        'webhook_secret' => getenv('RAZORPAY_WEBHOOK_SECRET') ?: '',
    ],

    'mail' => [
        'from_name'  => 'MenuQR SaaS',
        'from_email' => 'noreply@example.com',
        'smtp_host'  => '',
        'smtp_port'  => 587,
        'smtp_user'  => '',
        'smtp_pass'  => '',
    ],
];

// Optional local overrides (gitignored)
$localConfigPath = __DIR__ . '/config.local.php';
if (is_file($localConfigPath)) {
    $localConfig = require $localConfigPath;
    if (is_array($localConfig)) {
        $baseConfig = array_replace_recursive($baseConfig, $localConfig);
    }
}

return $baseConfig;
