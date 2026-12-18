<?php
declare(strict_types=1);

/**
 * Front Controller
 * Single entry point for all HTTP requests.
 */

// Allow PHP's built-in dev server (`php -S`) to serve existing static files directly.
if (PHP_SAPI === 'cli-server') {
    $staticPath = __DIR__ . parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
    if (is_file($staticPath)) {
        return false;
    }
}

$rootPath = dirname(__DIR__);

// 1. Load configuration
require_once $rootPath . '/app/helpers/Config.php';
Config::load($rootPath . '/config/config.php');

// 2. Configure PHP runtime & error handling
date_default_timezone_set((string) Config::get('app.timezone', 'Asia/Kolkata'));

if (!headers_sent()) {
    header('X-Frame-Options: SAMEORIGIN');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    if (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off') {
        header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
    }
}

if (Config::get('app.debug', false)) {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
    error_reporting(E_ALL & ~E_DEPRECATED & ~E_STRICT);
}

// 3. Load core helpers
require_once $rootPath . '/app/helpers/functions.php';
require_once $rootPath . '/app/helpers/Database.php';
require_once $rootPath . '/app/helpers/Session.php';
require_once $rootPath . '/app/helpers/Csrf.php';
require_once $rootPath . '/app/helpers/Flash.php';
require_once $rootPath . '/app/helpers/Validator.php';
require_once $rootPath . '/app/helpers/Router.php';

// 4. Simple PSR-0-style autoloader for controllers, models, and middleware
spl_autoload_register(static function (string $class) use ($rootPath): void {
    $directories = [
        $rootPath . '/app/controllers/',
        $rootPath . '/app/models/',
        $rootPath . '/app/middleware/',
        $rootPath . '/app/helpers/',
    ];

    foreach ($directories as $dir) {
        $file = $dir . $class . '.php';
        if (is_file($file)) {
            require_once $file;
            return;
        }
    }
});

// 5. Global exception handler
set_exception_handler(static function (Throwable $e): void {
    app_log('error', $e->getMessage(), [
        'file' => $e->getFile(),
        'line' => $e->getLine(),
    ]);

    if (Config::get('app.debug', false)) {
        if (is_json_request()) {
            json_response([
                'ok'    => false,
                'error' => $e->getMessage(),
                'file'  => $e->getFile(),
                'line'  => $e->getLine(),
            ], 500);
        }

        http_response_code(500);
        echo '<pre style="font-family:monospace;padding:1.5rem;background:#fef2f2;color:#991b1b;">';
        echo e(get_class($e) . ': ' . $e->getMessage() . "\n" . $e->getFile() . ':' . $e->getLine() . "\n\n" . $e->getTraceAsString());
        echo '</pre>';
        exit;
    }

    abort(500, 'An unexpected error occurred. Please try again later.');
});

// 6. Start secure session
Session::start();

// 7. Determine clean request path (handles subdirectory installs and PHP built-in server)
$requestUri  = $_SERVER['REQUEST_URI'] ?? '/';
$parsedPath  = (string) parse_url($requestUri, PHP_URL_PATH);
$scriptDir   = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));

if ($scriptDir !== '/' && $scriptDir !== '.' && str_starts_with($parsedPath, $scriptDir)) {
    $parsedPath = substr($parsedPath, strlen($scriptDir)) ?: '/';
}

// 8. Register routes and dispatch
$router = new Router();
require $rootPath . '/app/routes.php';
$router->dispatch($_SERVER['REQUEST_METHOD'] ?? 'GET', $parsedPath);
