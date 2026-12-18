<?php
/**
 * Copy this file to config.local.php for environment-specific overrides.
 * config.local.php should be excluded from version control (.gitignore).
 */

return [
    'app' => [
        'env'   => 'local',
        'debug' => true,
        'url'   => 'http://localhost:8000',
    ],
    'db' => [
        'host'     => '127.0.0.1',
        'port'     => 3306,
        'database' => 'qr_menu_saas',
        'username' => 'root',
        'password' => '',
    ],
];
