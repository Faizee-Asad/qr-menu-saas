<?php
declare(strict_types=1);

/**
 * Route Definitions
 * Registered on the Router instance provided by public_html/index.php.
 */

/** @var Router $router */
$router->get('/', [HomeController::class, 'index']);
$router->get('/health', [HomeController::class, 'health']);
