<?php
declare(strict_types=1);

/**
 * Global Utility & View Functions
 */

/**
 * Escape output for safe HTML rendering (XSS prevention).
 */
function e(mixed $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Read a configuration value using dot notation.
 */
function config(string $key, mixed $default = null): mixed
{
    return Config::get($key, $default);
}

/**
 * Detect or read the application's base URL (without trailing slash).
 */
function base_url(): string
{
    $configured = rtrim((string) Config::get('app.url', ''), '/');
    if ($configured !== '') {
        return $configured;
    }

    $https = (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off')
        || (isset($_SERVER['SERVER_PORT']) && (int) $_SERVER['SERVER_PORT'] === 443)
        || (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower((string) $_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https');

    $scheme = $https ? 'https' : 'http';
    $host   = $_SERVER['HTTP_HOST'] ?? 'localhost';

    // Support subdirectory installs cleanly
    $scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
    $basePath  = ($scriptDir === '/' || $scriptDir === '.') ? '' : rtrim($scriptDir, '/');

    return "{$scheme}://{$host}{$basePath}";
}

/**
 * Build an absolute or root-relative URL for an internal route.
 */
function url(string $path = ''): string
{
    $cleanPath = '/' . ltrim($path, '/');
    $scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
    $basePath  = ($scriptDir === '/' || $scriptDir === '.') ? '' : rtrim($scriptDir, '/');

    return $basePath . ($cleanPath === '//' ? '/' : $cleanPath);
}

/**
 * Build a URL for a static asset inside /public_html/assets.
 */
function asset(string $path): string
{
    return url('assets/' . ltrim($path, '/'));
}

/**
 * Render a PHP view template, optionally wrapped in a layout.
 */
function view(string $template, array $data = [], ?string $layout = 'layouts/main'): void
{
    $viewsDir     = (string) Config::get('paths.app') . '/views';
    $templateFile = $viewsDir . '/' . str_replace('.', '/', $template) . '.php';

    if (!is_file($templateFile)) {
        throw new RuntimeException("View not found: {$template}");
    }

    extract($data, EXTR_SKIP);

    ob_start();
    require $templateFile;
    $content = (string) ob_get_clean();

    if ($layout === null) {
        echo $content;
        return;
    }

    $layoutFile = $viewsDir . '/' . str_replace('.', '/', $layout) . '.php';
    if (!is_file($layoutFile)) {
        throw new RuntimeException("Layout not found: {$layout}");
    }

    require $layoutFile;
}

/**
 * Return a JSON response and terminate.
 */
function json_response(array $payload, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store, no-cache, must-revalidate');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/**
 * Redirect to a route or URL and terminate.
 */
function redirect(string $path, int $status = 302): never
{
    $target = preg_match('#^https?://#i', $path) ? $path : url($path);
    header('Location: ' . $target, true, $status);
    exit;
}

/**
 * Render an HTTP error page (or JSON error for API routes) and terminate.
 */
function abort(int $code = 404, string $message = ''): never
{
    http_response_code($code);

    $requestUri = $_SERVER['REQUEST_URI'] ?? '';
    $acceptsJson = str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json')
        || str_starts_with((string) parse_url($requestUri, PHP_URL_PATH), '/api/');

    if ($acceptsJson) {
        json_response([
            'ok'      => false,
            'error'   => $message !== '' ? $message : "HTTP {$code}",
            'code'    => $code,
        ], $code);
    }

    $errorView = match ($code) {
        403     => 'errors/403',
        404     => 'errors/404',
        default => 'errors/500',
    };
    $viewsDir  = (string) Config::get('paths.app') . '/views';

    if (is_file($viewsDir . '/' . $errorView . '.php')) {
        view($errorView, [
            'title'   => "Error {$code}",
            'code'    => $code,
            'message' => $message,
        ], 'layouts/main');
    } else {
        echo '<h1>Error ' . (int) $code . '</h1><p>' . e($message) . '</p>';
    }
    exit;
}

/**
 * Detect whether the current request expects JSON.
 */
function is_json_request(): bool
{
    $accept      = $_SERVER['HTTP_ACCEPT'] ?? '';
    $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
    $uriPath     = (string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);

    return str_contains($accept, 'application/json')
        || str_contains($contentType, 'application/json')
        || str_starts_with($uriPath, '/api/');
}

/**
 * Parse JSON request body safely.
 */
function json_input(): array
{
    $raw = file_get_contents('php://input');
    if ($raw === false || trim($raw) === '') {
        return [];
    }

    $decoded = json_decode($raw, true);
    return is_array($decoded) ? $decoded : [];
}

/**
 * Write a structured message to /storage/logs/app.log.
 */
function app_log(string $level, string $message, array $context = []): void
{
    $logsDir = (string) Config::get('paths.logs');
    if (!is_dir($logsDir)) {
        @mkdir($logsDir, 0755, true);
    }

    $date    = date('Y-m-d H:i:s');
    $ctxJson = $context !== [] ? ' ' . json_encode($context, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) : '';
    $line    = "[{$date}] [" . strtoupper($level) . "] {$message}{$ctxJson}" . PHP_EOL;

    @file_put_contents($logsDir . '/app.log', $line, FILE_APPEND | LOCK_EX);
}

/**
 * Get the client's IP address safely.
 */
function client_ip(): string
{
    return substr((string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'), 0, 45);
}

/**
 * Format a monetary price according to restaurant settings.
 */
function format_price(float|int|string $amount, string $symbol = '₹', string $position = 'before'): string
{
    $formatted = number_format((float) $amount, 2, '.', '');
    // Trim trailing .00 for cleaner menu display
    if (str_ends_with($formatted, '.00')) {
        $formatted = substr($formatted, 0, -3);
    }

    return $position === 'after' ? "{$formatted} {$symbol}" : "{$symbol}{$formatted}";
}
