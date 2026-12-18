<?php
declare(strict_types=1);

/**
 * Restaurant Settings, Design & Owner Profile Controller
 */
final class SettingsController extends Controller
{
    private const THEMES = [
        'classic' => ['name' => 'Classic Bistro',   'desc' => 'Warm, clean cards with clear category tabs.'],
        'modern'  => ['name' => 'Modern Minimal',   'desc' => 'Crisp spacing and bold typography.'],
        'compact' => ['name' => 'Compact List',     'desc' => 'Dense menu layout ideal for large catalogs.'],
        'dark'    => ['name' => 'Midnight Lounge',  'desc' => 'Sleek dark surface for cafés, bars, and lounges.'],
        'editorial' => ['name' => 'Chef Editorial', 'desc' => 'Photo-forward showcase for signature dishes.'],
    ];

    private const FONTS = [
        'Inter',
        'Poppins',
        'DM Sans',
        'Playfair Display',
        'Outfit',
    ];

    private const LANGUAGES = [
        'en' => 'English',
        'hi' => 'Hindi',
        'ur' => 'Urdu',
        'mr' => 'Marathi',
    ];

    public function edit(array $params = []): void
    {
        $restaurantId = (int) Auth::restaurantId();
        $restaurant   = Restaurant::findById($restaurantId);
        if (!$restaurant) {
            abort(404, 'Restaurant not found.');
        }

        $errors = Flash::consumeErrors();

        $this->render('dashboard/settings', [
            'title'       => 'Restaurant Settings — ' . config('app.name', 'MenuQR SaaS'),
            'headerTitle' => 'Restaurant Profile & Settings',
            'activeNav'   => 'settings',
            'restaurant'  => $restaurant,
            'social'      => $this->decodeJson($restaurant['social_json'] ?? null),
            'hours'       => $this->decodeJson($restaurant['opening_hours_json'] ?? null),
            'languages'   => self::LANGUAGES,
            'errors'      => $errors,
        ], 'layouts/dashboard');

        Flash::clearOldInput();
    }

    public function update(array $params = []): void
    {
        $restaurantId = (int) Auth::restaurantId();
        $restaurant   = Restaurant::findById($restaurantId);
        if (!$restaurant) {
            abort(404, 'Restaurant not found.');
        }

        $slug = mb_strtolower(trim((string) ($_POST['slug'] ?? '')), 'UTF-8');

        $input = [
            'name'                => trim((string) ($_POST['name'] ?? '')),
            'slug'                => $slug,
            'tagline'             => trim((string) ($_POST['tagline'] ?? '')),
            'address'             => trim((string) ($_POST['address'] ?? '')),
            'phone'               => trim((string) ($_POST['phone'] ?? '')),
            'whatsapp'            => trim((string) ($_POST['whatsapp'] ?? '')),
            'maps_url'            => trim((string) ($_POST['maps_url'] ?? '')),
            'instagram'           => trim((string) ($_POST['instagram'] ?? '')),
            'facebook'            => trim((string) ($_POST['facebook'] ?? '')),
            'website'             => trim((string) ($_POST['website'] ?? '')),
            'wifi_name'           => trim((string) ($_POST['wifi_name'] ?? '')),
            'wifi_pass'           => trim((string) ($_POST['wifi_pass'] ?? '')),
            'hours_weekdays'      => trim((string) ($_POST['hours_weekdays'] ?? '')),
            'hours_weekend'       => trim((string) ($_POST['hours_weekend'] ?? '')),
            'currency_symbol'     => trim((string) ($_POST['currency_symbol'] ?? '₹')),
            'currency_position'   => trim((string) ($_POST['currency_position'] ?? 'before')),
            'tax_label'           => trim((string) ($_POST['tax_label'] ?? '')),
            'service_charge_note' => trim((string) ($_POST['service_charge_note'] ?? '')),
            'default_lang'        => trim((string) ($_POST['default_lang'] ?? 'en')),
        ];

        $validator = $this->validate($input, [
            'name'                => 'required|min:2|max:150',
            'slug'                => 'required|slug|min:2|max:110',
            'tagline'             => 'max:255',
            'phone'               => 'phone',
            'whatsapp'            => 'phone',
            'maps_url'            => 'url|max:500',
            'instagram'           => 'url|max:255',
            'facebook'            => 'url|max:255',
            'website'             => 'url|max:255',
            'wifi_name'           => 'max:100',
            'wifi_pass'           => 'max:100',
            'currency_symbol'     => 'required|max:10',
            'currency_position'   => 'required|in:before,after',
            'tax_label'           => 'max:100',
            'service_charge_note' => 'max:255',
            'default_lang'        => 'required|in:en,hi,ur,mr',
        ]);

        $errors = $validator->errors();
        if (!isset($errors['slug']) && !Restaurant::isSlugAvailable($slug, $restaurantId)) {
            $errors['slug'] = 'This URL slug is already taken by another restaurant.';
        }

        if ($errors !== []) {
            Flash::setOldInput($input);
            Flash::setErrors($errors);
            $this->redirect('/app/settings');
        }

        // Handle logo upload / removal
        $logoPath  = $restaurant['logo'];
        $coverPath = $restaurant['cover_image'];

        try {
            if (!empty($_POST['remove_logo'])) {
                ImageUploader::delete($logoPath, $restaurantId);
                $logoPath = null;
            }
            if (!empty($_FILES['logo']['name'])) {
                $newLogo = ImageUploader::upload($_FILES['logo'], $restaurantId, 800);
                ImageUploader::delete($logoPath, $restaurantId);
                $logoPath = $newLogo;
            }

            if (!empty($_POST['remove_cover'])) {
                ImageUploader::delete($coverPath, $restaurantId);
                $coverPath = null;
            }
            if (!empty($_FILES['cover_image']['name'])) {
                $newCover = ImageUploader::upload($_FILES['cover_image'], $restaurantId, 800);
                ImageUploader::delete($coverPath, $restaurantId);
                $coverPath = $newCover;
            }
        } catch (Throwable $e) {
            Flash::setOldInput($input);
            Flash::error($e->getMessage());
            $this->redirect('/app/settings');
        }

        $socialJson = json_encode([
            'instagram' => $input['instagram'],
            'facebook'  => $input['facebook'],
            'website'   => $input['website'],
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        $hoursJson = json_encode([
            'weekdays' => $input['hours_weekdays'],
            'weekend'  => $input['hours_weekend'],
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        Restaurant::updateSettings($restaurantId, [
            'name'                   => $input['name'],
            'slug'                   => $input['slug'],
            'logo'                   => $logoPath,
            'cover_image'            => $coverPath,
            'tagline'                => $input['tagline'] !== '' ? $input['tagline'] : null,
            'address'                => $input['address'] !== '' ? $input['address'] : null,
            'phone'                  => $input['phone'] !== '' ? $input['phone'] : null,
            'whatsapp'               => $input['whatsapp'] !== '' ? $input['whatsapp'] : null,
            'maps_url'               => $input['maps_url'] !== '' ? $input['maps_url'] : null,
            'social_json'            => $socialJson,
            'wifi_name'              => $input['wifi_name'] !== '' ? $input['wifi_name'] : null,
            'wifi_pass'              => $input['wifi_pass'] !== '' ? $input['wifi_pass'] : null,
            'opening_hours_json'     => $hoursJson,
            'currency_symbol'        => $input['currency_symbol'],
            'currency_position'      => $input['currency_position'],
            'tax_label'              => $input['tax_label'] !== '' ? $input['tax_label'] : null,
            'service_charge_note'    => $input['service_charge_note'] !== '' ? $input['service_charge_note'] : null,
            'whatsapp_order_enabled' => !empty($_POST['whatsapp_order_enabled']) ? 1 : 0,
            'call_waiter_enabled'    => !empty($_POST['call_waiter_enabled']) ? 1 : 0,
            'default_lang'           => $input['default_lang'],
            'noindex_enabled'        => !empty($_POST['noindex_enabled']) ? 1 : 0,
        ]);

        AuditLog::record('restaurant.settings_updated', Auth::id(), $restaurantId);
        MenuCache::forget($restaurantId);
        Flash::clearOldInput();
        Flash::success('Restaurant settings saved successfully.');
        $this->redirect('/app/settings');
    }

    public function design(array $params = []): void
    {
        $restaurantId = (int) Auth::restaurantId();
        $restaurant   = Restaurant::findById($restaurantId);
        if (!$restaurant) {
            abort(404, 'Restaurant not found.');
        }

        $errors = Flash::consumeErrors();

        $this->render('dashboard/design', [
            'title'       => 'Menu Design — ' . config('app.name', 'MenuQR SaaS'),
            'headerTitle' => 'Menu Theme & Appearance',
            'activeNav'   => 'design',
            'restaurant'  => $restaurant,
            'themes'      => self::THEMES,
            'fonts'       => self::FONTS,
            'errors'      => $errors,
        ], 'layouts/dashboard');
    }

    public function updateDesign(array $params = []): void
    {
        $restaurantId = (int) Auth::restaurantId();
        $themeKeys    = implode(',', array_keys(self::THEMES));
        $fontList     = implode(',', self::FONTS);

        $input = [
            'theme'         => trim((string) ($_POST['theme'] ?? 'classic')),
            'primary_color' => trim((string) ($_POST['primary_color'] ?? '#0F5C4D')),
            'font'          => trim((string) ($_POST['font'] ?? 'Inter')),
        ];

        $validator = $this->validate($input, [
            'theme'         => "required|in:{$themeKeys}",
            'primary_color' => 'required|hex_color',
            'font'          => "required|in:{$fontList}",
        ]);

        if ($validator->fails()) {
            Flash::setErrors($validator->errors());
            $this->redirect('/app/design');
        }

        Restaurant::updateDesign($restaurantId, $input['theme'], strtoupper($input['primary_color']), $input['font']);
        MenuCache::forget($restaurantId);
        AuditLog::record('restaurant.design_updated', Auth::id(), $restaurantId, $input);

        Flash::success('Menu theme & styling updated.');
        $this->redirect('/app/design');
    }

    public function profile(array $params = []): void
    {
        $user   = Auth::user();
        $errors = Flash::consumeErrors();

        $this->render('dashboard/profile', [
            'title'       => 'My Profile — ' . config('app.name', 'MenuQR SaaS'),
            'headerTitle' => 'Account Profile',
            'activeNav'   => 'profile',
            'user'        => $user,
            'errors'      => $errors,
        ], 'layouts/dashboard');

        Flash::clearOldInput();
    }

    public function updateProfile(array $params = []): void
    {
        $userId = (int) Auth::id();
        $user   = User::findById($userId);
        if (!$user) {
            abort(404, 'User not found.');
        }

        $input = [
            'name'                      => trim((string) ($_POST['name'] ?? '')),
            'phone'                     => trim((string) ($_POST['phone'] ?? '')),
            'current_password'          => (string) ($_POST['current_password'] ?? ''),
            'new_password'              => (string) ($_POST['new_password'] ?? ''),
            'new_password_confirmation' => (string) ($_POST['new_password_confirmation'] ?? ''),
        ];

        $rules = [
            'name'  => 'required|min:2|max:120',
            'phone' => 'phone',
        ];

        $wantsPasswordChange = $input['new_password'] !== '' || $input['current_password'] !== '';
        if ($wantsPasswordChange) {
            $rules['current_password'] = 'required';
            $rules['new_password']     = 'required|min:8|max:72|confirmed';
        }

        $validator = $this->validate($input, $rules);
        $errors    = $validator->errors();

        if ($wantsPasswordChange && empty($errors['current_password'])) {
            if (!password_verify($input['current_password'], (string) $user['password_hash'])) {
                $errors['current_password'] = 'Your current password is incorrect.';
            }
        }

        if ($errors !== []) {
            Flash::setOldInput(['name' => $input['name'], 'phone' => $input['phone']]);
            Flash::setErrors($errors);
            $this->redirect('/app/profile');
        }

        User::updateProfile($userId, $input['name'], $input['phone']);
        if ($wantsPasswordChange) {
            User::updatePassword($userId, $input['new_password']);
            AuditLog::record('user.password_changed', $userId, Auth::restaurantId());
        }

        Auth::clearCache();
        Flash::clearOldInput();
        Flash::success('Your profile has been updated.');
        $this->redirect('/app/profile');
    }

    private function decodeJson(?string $raw): array
    {
        if ($raw === null || trim($raw) === '') {
            return [];
        }
        $decoded = json_decode($raw, true);
        return is_array($decoded) ? $decoded : [];
    }
}
