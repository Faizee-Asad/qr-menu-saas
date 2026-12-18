<?php
declare(strict_types=1);

/**
 * Public Customer Menu Controller
 * Renders fast, mobile-first server-rendered menus at /m/{slug}.
 */
final class PublicMenuController extends Controller
{
    public function show(array $params = []): void
    {
        $slug       = mb_strtolower(trim((string) ($params['slug'] ?? '')), 'UTF-8');
        $restaurant = Restaurant::findBySlug($slug);

        if (!$restaurant) {
            abort(404, 'Restaurant menu not found.');
        }

        if (!Restaurant::isPubliclyAccessible($restaurant)) {
            $this->render('menu/unavailable', [
                'restaurant' => $restaurant,
            ], null);
            return;
        }

        $restaurantId = (int) $restaurant['id'];
        $tableParam   = trim((string) ($_GET['t'] ?? ''));
        $table        = $tableParam !== '' ? Restaurant::resolveTable($restaurantId, $tableParam) : null;

        $payload = Restaurant::getPublicMenuPayload($restaurantId);
        $categories = $this->filterByTimeWindow($payload['categories'] ?? []);

        $social = json_decode((string) ($restaurant['social_json'] ?? '{}'), true) ?: [];
        $hours  = json_decode((string) ($restaurant['opening_hours_json'] ?? '{}'), true) ?: [];

        // Check whether any category or item actually has alternate language text
        $showLangSwitch = false;
        if (!empty($payload['has_multi_lang'])) {
            foreach ($categories as $cat) {
                if (!empty($cat['name_alt'])) {
                    $showLangSwitch = true;
                    break;
                }
                foreach ($cat['items'] as $it) {
                    if (!empty($it['name_alt']) || !empty($it['description_alt'])) {
                        $showLangSwitch = true;
                        break 2;
                    }
                }
            }
        }

        $this->render('menu/show', [
            'restaurant'     => $restaurant,
            'table'          => $table,
            'tableLabel'     => $table ? $table['label'] : ($tableParam !== '' ? $tableParam : ''),
            'categories'     => $categories,
            'social'         => $social,
            'hours'          => $hours,
            'showLangSwitch' => $showLangSwitch,
            'removeBranding' => !empty($payload['remove_branding']),
        ], null);
    }

    public function manifest(array $params = []): void
    {
        $slug       = mb_strtolower(trim((string) ($params['slug'] ?? '')), 'UTF-8');
        $restaurant = Restaurant::findBySlug($slug);
        if (!$restaurant) {
            abort(404, 'Restaurant not found.');
        }

        $primaryColor = preg_match('/^#[0-9a-fA-F]{6}$/', (string) ($restaurant['primary_color'] ?? ''))
            ? $restaurant['primary_color']
            : '#0F5C4D';

        header('Content-Type: application/manifest+json; charset=utf-8');
        echo json_encode([
            'name'             => $restaurant['name'] . ' — Menu',
            'short_name'       => mb_substr((string) $restaurant['name'], 0, 20, 'UTF-8'),
            'start_url'        => url('/m/' . $restaurant['slug']),
            'scope'            => url('/m/' . $restaurant['slug']),
            'display'          => 'standalone',
            'background_color' => '#ffffff',
            'theme_color'      => $primaryColor,
            'icons'            => [
                [
                    'src'     => asset('img/icon.svg'),
                    'sizes'   => 'any',
                    'type'    => 'image/svg+xml',
                    'purpose' => 'any maskable',
                ],
            ],
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        exit;
    }

    /**
     * Filter out categories whose configured daily time window is currently inactive.
     */
    private function filterByTimeWindow(array $categories): array
    {
        $nowTime = date('H:i:s');
        $visible = [];

        foreach ($categories as $cat) {
            $from = $cat['available_from'] ?? null;
            $to   = $cat['available_to'] ?? null;

            if (empty($from) || empty($to)) {
                $visible[] = $cat;
                continue;
            }

            // Support both normal (07:00-11:00) and overnight (22:00-02:00) windows
            $isWithin = $from <= $to
                ? ($nowTime >= $from && $nowTime <= $to)
                : ($nowTime >= $from || $nowTime <= $to);

            if ($isWithin) {
                $visible[] = $cat;
            }
        }

        return $visible;
    }
}
