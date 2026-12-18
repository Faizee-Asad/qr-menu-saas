<?php
declare(strict_types=1);

/**
 * Owner Dashboard Controller
 */
final class DashboardController extends Controller
{
    public function index(array $params = []): void
    {
        $user         = Auth::user();
        $restaurantId = (int) Auth::restaurantId();
        $restaurant   = Restaurant::findById($restaurantId);

        if (!$restaurant) {
            abort(404, 'Restaurant profile not found.');
        }

        $summary = Restaurant::getDashboardSummary($restaurantId);

        $checklist = [
            [
                'label' => 'Add your restaurant logo & details',
                'done'  => !empty($restaurant['logo']),
                'href'  => '/app/settings',
                'cta'   => 'Upload Logo',
            ],
            [
                'label' => 'Create your first menu category',
                'done'  => $summary['categories_count'] > 0,
                'href'  => '/app/categories',
                'cta'   => 'Add Category',
                'ready' => true,
            ],
            [
                'label' => 'Add your first menu item',
                'done'  => $summary['items_count'] > 0,
                'href'  => '/app/items/new',
                'cta'   => 'Add Item',
                'ready' => true,
            ],
            [
                'label' => 'Generate & download your QR code',
                'done'  => $summary['tables_count'] > 0,
                'href'  => '/app/qr',
                'cta'   => 'Create QR',
                'ready' => true,
            ],
        ];

        $completedSteps = count(array_filter($checklist, static fn (array $step): bool => $step['done']));

        $this->render('dashboard/index', [
            'title'          => 'Overview — ' . config('app.name', 'MenuQR SaaS'),
            'headerTitle'    => 'Dashboard Overview',
            'activeNav'      => 'overview',
            'user'           => $user,
            'restaurant'     => $restaurant,
            'summary'        => $summary,
            'checklist'      => $checklist,
            'completedSteps' => $completedSteps,
        ], 'layouts/dashboard');
    }
}
