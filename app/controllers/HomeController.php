<?php
declare(strict_types=1);

/**
 * Public Marketing, Pricing, Demo Menu & SEO Controller
 */
final class HomeController extends Controller
{
    public function index(array $params = []): void
    {
        $plans = $this->loadPlansSafely();

        $this->render('home/index', [
            'title'           => config('app.name', 'MenuQR SaaS') . ' — Digital QR Menu for Restaurants & Cafés',
            'metaDescription' => 'Create a fast mobile-first QR menu for your restaurant or café in under 10 minutes. Manage items, table QR codes, WhatsApp orders, and scan analytics.',
            'canonicalUrl'    => base_url() . '/',
            'plans'           => $plans,
        ]);
    }

    public function pricing(array $params = []): void
    {
        $plans = $this->loadPlansSafely();

        $this->render('home/pricing', [
            'title'           => 'Pricing — ' . config('app.name', 'MenuQR SaaS'),
            'metaDescription' => 'Simple, transparent monthly and yearly pricing for digital restaurant QR menus. Start with a 14-day free trial, no credit card required.',
            'canonicalUrl'    => base_url() . '/pricing',
            'plans'           => $plans,
        ]);
    }

    public function demo(array $params = []): void
    {
        $restaurant = [
            'id'                     => 0,
            'name'                   => 'Spice Garden Bistro',
            'slug'                   => 'demo',
            'logo'                   => null,
            'cover_image'            => null,
            'tagline'                => 'Wood-Fired Kitchen & Craft Beverages · Demo Menu',
            'address'                => '42 MG Road, Indiranagar, Bengaluru',
            'phone'                  => '+91 98765 43210',
            'whatsapp'               => '+919876543210',
            'maps_url'               => 'https://maps.google.com',
            'wifi_name'              => 'SpiceGarden_Guest',
            'wifi_pass'              => 'Welcome@2026',
            'currency_symbol'        => '₹',
            'currency_position'      => 'before',
            'tax_label'              => 'Prices inclusive of 5% GST',
            'service_charge_note'    => 'No service charge',
            'theme'                  => 'classic',
            'primary_color'          => '#0F5C4D',
            'font'                   => 'Inter',
            'whatsapp_order_enabled' => 1,
            'call_waiter_enabled'    => 1,
            'default_lang'           => 'en',
            'noindex_enabled'        => 0,
        ];

        $categories = [
            [
                'id'   => 101,
                'name' => 'Starters & Small Plates',
                'name_alt' => 'शुरुआती व्यंजन',
                'items' => [
                    [
                        'id'              => 1001,
                        'category_id'     => 101,
                        'name'            => 'Smoked Paneer Tikka',
                        'name_alt'        => 'स्मोक्ड पनीर टिक्का',
                        'description'     => 'Charcoal-grilled cottage cheese marinated in hung curd, Kashmiri chilli, and fenugreek.',
                        'description_alt' => 'हंग कर्ड और कश्मीरी मिर्च में मैरीनेट किया तंदूरी पनीर।',
                        'price'           => 260,
                        'image'           => null,
                        'food_type'       => 'veg',
                        'spice_level'     => 'medium',
                        'tags'            => ['Bestseller'],
                        'is_soldout'      => false,
                        'variants'        => [
                            ['id' => 1, 'label' => 'Half (4 pcs)', 'price' => 180],
                            ['id' => 2, 'label' => 'Full (8 pcs)', 'price' => 320],
                        ],
                        'addon_groups'    => [
                            [
                                'id'         => 1,
                                'name'       => 'Extra Dips',
                                'min_select' => 0,
                                'max_select' => 2,
                                'addons'     => [
                                    ['id' => 11, 'name' => 'Mint Chutney', 'price' => 20],
                                    ['id' => 12, 'name' => 'Garlic Mayo', 'price' => 30],
                                ],
                            ],
                        ],
                    ],
                    [
                        'id'              => 1002,
                        'category_id'     => 101,
                        'name'            => 'Crispy Pepper Chicken',
                        'name_alt'        => 'क्रिस्पी पेपर चिकन',
                        'description'     => 'Wok-tossed chicken bites with crushed black pepper, curry leaves, and roasted garlic.',
                        'description_alt' => null,
                        'price'           => 295,
                        'image'           => null,
                        'food_type'       => 'nonveg',
                        'spice_level'     => 'hot',
                        'tags'            => ['Chef Special'],
                        'is_soldout'      => false,
                        'variants'        => [],
                        'addon_groups'    => [],
                    ],
                ],
            ],
            [
                'id'   => 102,
                'name' => 'Wood-Fired Pizzas',
                'name_alt' => 'वुड-फायर्ड पिज़्ज़ा',
                'items' => [
                    [
                        'id'              => 1003,
                        'category_id'     => 102,
                        'name'            => 'Margherita Classica',
                        'name_alt'        => 'मार्गेरीटा क्लासिक',
                        'description'     => 'San Marzano tomato sauce, fresh buffalo mozzarella, basil leaves, and extra virgin olive oil.',
                        'description_alt' => null,
                        'price'           => 340,
                        'image'           => null,
                        'food_type'       => 'veg',
                        'spice_level'     => 'none',
                        'tags'            => ['Bestseller'],
                        'is_soldout'      => false,
                        'variants'        => [
                            ['id' => 3, 'label' => 'Regular (9")', 'price' => 340],
                            ['id' => 4, 'label' => 'Large (12")', 'price' => 490],
                        ],
                        'addon_groups'    => [
                            [
                                'id'         => 2,
                                'name'       => 'Extra Toppings',
                                'min_select' => 0,
                                'max_select' => 3,
                                'addons'     => [
                                    ['id' => 21, 'name' => 'Extra Mozzarella', 'price' => 60],
                                    ['id' => 22, 'name' => 'Jalapeños', 'price' => 40],
                                    ['id' => 23, 'name' => 'Roasted Mushrooms', 'price' => 50],
                                ],
                            ],
                        ],
                    ],
                    [
                        'id'              => 1004,
                        'category_id'     => 102,
                        'name'            => 'Truffle Burrata Pizza',
                        'name_alt'        => null,
                        'description'     => 'Creamy burrata, wild mushrooms, and white truffle oil on 48-hour sourdough crust.',
                        'description_alt' => null,
                        'price'           => 540,
                        'image'           => null,
                        'food_type'       => 'veg',
                        'spice_level'     => 'none',
                        'tags'            => ['New'],
                        'is_soldout'      => true,
                        'variants'        => [],
                        'addon_groups'    => [],
                    ],
                ],
            ],
            [
                'id'   => 103,
                'name' => 'Beverages & Desserts',
                'name_alt' => 'पेय और मिठाई',
                'items' => [
                    [
                        'id'              => 1005,
                        'category_id'     => 103,
                        'name'            => 'Belgian Dark Chocolate Mousse',
                        'name_alt'        => null,
                        'description'     => 'Silky 70% dark chocolate mousse topped with sea-salt caramel crisp.',
                        'description_alt' => null,
                        'price'           => 210,
                        'image'           => null,
                        'food_type'       => 'egg',
                        'spice_level'     => 'none',
                        'tags'            => ['Bestseller'],
                        'is_soldout'      => false,
                        'variants'        => [],
                        'addon_groups'    => [],
                    ],
                    [
                        'id'              => 1006,
                        'category_id'     => 103,
                        'name'            => 'Mint & Ginger Cooler',
                        'name_alt'        => null,
                        'description'     => 'Freshly muddled mint, cold-pressed ginger, lime juice, and sparkling soda.',
                        'description_alt' => null,
                        'price'           => 140,
                        'image'           => null,
                        'food_type'       => 'veg',
                        'spice_level'     => 'none',
                        'tags'            => [],
                        'is_soldout'      => false,
                        'variants'        => [],
                        'addon_groups'    => [],
                    ],
                ],
            ],
        ];

        $this->render('menu/show', [
            'restaurant'     => $restaurant,
            'table'          => null,
            'tableLabel'     => 'Table 4 (Demo)',
            'categories'     => $categories,
            'social'         => ['instagram' => 'https://instagram.com'],
            'hours'          => ['weekdays' => '11:00 AM – 11:00 PM', 'weekend' => '11:00 AM – 11:45 PM'],
            'showLangSwitch' => true,
            'removeBranding' => false,
        ], null);
    }

    public function sitemap(array $params = []): void
    {
        $base = base_url();
        $urls = [
            ['loc' => $base . '/',        'priority' => '1.0', 'changefreq' => 'weekly'],
            ['loc' => $base . '/pricing', 'priority' => '0.9', 'changefreq' => 'weekly'],
            ['loc' => $base . '/demo',    'priority' => '0.8', 'changefreq' => 'weekly'],
            ['loc' => $base . '/signup',  'priority' => '0.7', 'changefreq' => 'monthly'],
            ['loc' => $base . '/login',   'priority' => '0.5', 'changefreq' => 'monthly'],
        ];

        try {
            $menus = Database::fetchAll(
                "SELECT slug, updated_at
                 FROM restaurants
                 WHERE status IN ('trial', 'active') AND noindex_enabled = 0
                 ORDER BY id DESC
                 LIMIT 500"
            );
            foreach ($menus as $m) {
                $urls[] = [
                    'loc'        => $base . '/m/' . $m['slug'],
                    'lastmod'    => date('Y-m-d', strtotime((string) $m['updated_at'])),
                    'priority'   => '0.6',
                    'changefreq' => 'daily',
                ];
            }
        } catch (Throwable $e) {
            // Keep static routes if DB is temporarily unreachable
        }

        header('Content-Type: application/xml; charset=utf-8');
        echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
        foreach ($urls as $u) {
            echo "  <url>\n";
            echo '    <loc>' . e($u['loc']) . "</loc>\n";
            if (!empty($u['lastmod'])) {
                echo '    <lastmod>' . e($u['lastmod']) . "</lastmod>\n";
            }
            echo '    <changefreq>' . e($u['changefreq']) . "</changefreq>\n";
            echo '    <priority>' . e($u['priority']) . "</priority>\n";
            echo "  </url>\n";
        }
        echo "</urlset>\n";
        exit;
    }

    public function manifest(array $params = []): void
    {
        header('Content-Type: application/manifest+json; charset=utf-8');
        echo json_encode([
            'name'             => config('app.name', 'MenuQR SaaS') . ' — Demo Menu',
            'short_name'       => 'MenuQR',
            'start_url'        => url('/demo'),
            'scope'            => url('/'),
            'display'          => 'standalone',
            'background_color' => '#ffffff',
            'theme_color'      => '#0F5C4D',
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

    private function loadPlansSafely(): array
    {
        try {
            return Plan::allActive();
        } catch (Throwable $e) {
            return [];
        }
    }
}
