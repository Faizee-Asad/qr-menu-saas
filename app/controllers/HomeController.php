<?php
declare(strict_types=1);

/**
 * Home Controller (Milestone 1 Foundation)
 * Serves the foundation check / starter page and health endpoint.
 */
final class HomeController extends Controller
{
    public function index(array $params = []): void
    {
        $this->render('home/index', [
            'title' => config('app.name', 'MenuQR SaaS') . ' — Digital QR Menu Platform',
        ]);
    }

    public function health(array $params = []): void
    {
        $dbOk = false;
        $dbError = null;

        try {
            Database::fetchColumn('SELECT 1');
            $dbOk = true;
        } catch (Throwable $e) {
            $dbError = config('app.debug') ? $e->getMessage() : 'Database connection failed';
        }

        $this->json([
            'ok'       => $dbOk,
            'app'      => config('app.name'),
            'php'      => PHP_VERSION,
            'database' => $dbOk ? 'connected' : 'unavailable',
            'error'    => $dbError,
            'time'     => date('c'),
        ], $dbOk ? 200 : 503);
    }
}
