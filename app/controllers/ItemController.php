<?php
declare(strict_types=1);

/**
 * Menu Items Controller (Web + JSON API)
 */
final class ItemController extends Controller
{
    private const ALLOWED_TAGS = ['Bestseller', 'New', 'Chef Special'];

    public function index(array $params = []): void
    {
        $restaurantId = (int) Auth::restaurantId();
        $restaurant   = Restaurant::findById($restaurantId);
        $categories   = Category::allForRestaurant($restaurantId);

        $filters = [
            'category_id' => $_GET['category_id'] ?? '',
            'food_type'   => $_GET['food_type'] ?? '',
            'status'      => $_GET['status'] ?? '',
            'search'      => $_GET['search'] ?? '',
        ];

        $items      = Item::listForRestaurant($restaurantId, $filters);
        $limitCheck = PlanGuard::checkItemLimit($restaurantId, 1);

        $this->render('dashboard/items/index', [
            'title'       => 'Menu Items — ' . config('app.name', 'MenuQR SaaS'),
            'headerTitle' => 'Menu Items',
            'activeNav'   => 'items',
            'restaurant'  => $restaurant,
            'categories'  => $categories,
            'items'       => $items,
            'filters'     => $filters,
            'limitCheck'  => $limitCheck,
        ], 'layouts/dashboard');
    }

    public function create(array $params = []): void
    {
        $restaurantId = (int) Auth::restaurantId();
        $restaurant   = Restaurant::findById($restaurantId);
        $categories   = Category::allForRestaurant($restaurantId);
        $addonGroups  = AddonGroup::allWithAddons($restaurantId);
        $limitCheck   = PlanGuard::checkItemLimit($restaurantId, 1);

        $this->render('dashboard/items/form', [
            'title'            => 'Add Menu Item — ' . config('app.name', 'MenuQR SaaS'),
            'headerTitle'      => 'Add Menu Item',
            'activeNav'        => 'items',
            'restaurant'       => $restaurant,
            'categories'       => $categories,
            'addonGroups'      => $addonGroups,
            'item'             => null,
            'limitCheck'       => $limitCheck,
            'hasVariantsAddon' => PlanGuard::hasFeature($restaurantId, 'variants_addons'),
            'hasMultiLang'     => PlanGuard::hasFeature($restaurantId, 'multi_language'),
            'allowedTags'      => self::ALLOWED_TAGS,
            'errors'           => Flash::consumeErrors(),
        ], 'layouts/dashboard');

        Flash::clearOldInput();
    }

    public function edit(array $params = []): void
    {
        $restaurantId = (int) Auth::restaurantId();
        $itemId       = (int) ($params['id'] ?? 0);
        $item         = Item::findForRestaurant($itemId, $restaurantId);

        if (!$item) {
            abort(404, 'Menu item not found.');
        }

        $restaurant  = Restaurant::findById($restaurantId);
        $categories  = Category::allForRestaurant($restaurantId);
        $addonGroups = AddonGroup::allWithAddons($restaurantId);

        $this->render('dashboard/items/form', [
            'title'            => 'Edit Menu Item — ' . config('app.name', 'MenuQR SaaS'),
            'headerTitle'      => 'Edit Menu Item',
            'activeNav'        => 'items',
            'restaurant'       => $restaurant,
            'categories'       => $categories,
            'addonGroups'      => $addonGroups,
            'item'             => $item,
            'limitCheck'       => ['allowed' => true, 'message' => ''],
            'hasVariantsAddon' => PlanGuard::hasFeature($restaurantId, 'variants_addons'),
            'hasMultiLang'     => PlanGuard::hasFeature($restaurantId, 'multi_language'),
            'allowedTags'      => self::ALLOWED_TAGS,
            'errors'           => Flash::consumeErrors(),
        ], 'layouts/dashboard');

        Flash::clearOldInput();
    }

    public function store(array $params = []): void
    {
        $restaurantId = (int) Auth::restaurantId();
        $wantsJson    = is_json_request();

        $limitCheck = PlanGuard::checkItemLimit($restaurantId, 1);
        if (!$limitCheck['allowed']) {
            if ($wantsJson) {
                $this->json(['ok' => false, 'error' => $limitCheck['message']], 403);
            }
            Flash::error($limitCheck['message']);
            $this->redirect('/app/items');
        }

        $payload   = $this->extractPayload();
        $validator = $this->validateItem($payload, $restaurantId);

        if ($validator !== []) {
            if ($wantsJson) {
                $this->json(['ok' => false, 'error' => reset($validator), 'errors' => $validator], 422);
            }
            Flash::setOldInput($payload);
            Flash::setErrors($validator);
            $this->redirect('/app/items/new');
        }

        $imagePath = null;
        if (!empty($_FILES['image']['name'])) {
            try {
                $imagePath = ImageUploader::upload($_FILES['image'], $restaurantId, 800);
            } catch (Throwable $e) {
                if ($wantsJson) {
                    $this->json(['ok' => false, 'error' => $e->getMessage()], 422);
                }
                Flash::setOldInput($payload);
                Flash::error($e->getMessage());
                $this->redirect('/app/items/new');
            }
        }

        $hasVariantsAddon = PlanGuard::hasFeature($restaurantId, 'variants_addons');
        $hasMultiLang     = PlanGuard::hasFeature($restaurantId, 'multi_language');

        $variants      = $hasVariantsAddon ? $this->parseVariants() : [];
        $addonGroupIds = $hasVariantsAddon ? ($payload['addon_group_ids'] ?? []) : [];

        $itemId = Item::create($restaurantId, [
            'category_id'     => $payload['category_id'],
            'name'            => $payload['name'],
            'name_alt'        => $hasMultiLang && $payload['name_alt'] !== '' ? $payload['name_alt'] : null,
            'description'     => $payload['description'] !== '' ? $payload['description'] : null,
            'description_alt' => $hasMultiLang && $payload['description_alt'] !== '' ? $payload['description_alt'] : null,
            'price'           => $payload['price'],
            'image'           => $imagePath,
            'food_type'       => $payload['food_type'],
            'spice_level'     => $payload['spice_level'],
            'tags_json'       => json_encode($payload['tags'], JSON_UNESCAPED_UNICODE),
            'is_active'       => $payload['is_active'],
            'is_soldout'      => $payload['is_soldout'],
        ], $variants, $addonGroupIds);

        AuditLog::record('item.created', Auth::id(), $restaurantId, ['item_id' => $itemId]);
        MenuCache::forget($restaurantId);

        if ($wantsJson) {
            $this->json(['ok' => true, 'item' => Item::findForRestaurant($itemId, $restaurantId)], 201);
        }

        Flash::clearOldInput();
        Flash::success('Menu item created.');
        $this->redirect('/app/items');
    }

    public function update(array $params = []): void
    {
        $restaurantId = (int) Auth::restaurantId();
        $itemId       = (int) ($params['id'] ?? 0);
        $wantsJson    = is_json_request();

        $existing = Item::findForRestaurant($itemId, $restaurantId);
        if (!$existing) {
            if ($wantsJson) {
                $this->json(['ok' => false, 'error' => 'Menu item not found.'], 404);
            }
            abort(404, 'Menu item not found.');
        }

        $payload = $this->extractPayload();
        $errors  = $this->validateItem($payload, $restaurantId);

        if ($errors !== []) {
            if ($wantsJson) {
                $this->json(['ok' => false, 'error' => reset($errors), 'errors' => $errors], 422);
            }
            Flash::setOldInput($payload);
            Flash::setErrors($errors);
            $this->redirect('/app/items/' . $itemId . '/edit');
        }

        $imagePath = $existing['image'];
        try {
            if (!empty($_POST['remove_image'])) {
                ImageUploader::delete($imagePath, $restaurantId);
                $imagePath = null;
            }
            if (!empty($_FILES['image']['name'])) {
                $newPath = ImageUploader::upload($_FILES['image'], $restaurantId, 800);
                ImageUploader::delete($imagePath, $restaurantId);
                $imagePath = $newPath;
            }
        } catch (Throwable $e) {
            if ($wantsJson) {
                $this->json(['ok' => false, 'error' => $e->getMessage()], 422);
            }
            Flash::error($e->getMessage());
            $this->redirect('/app/items/' . $itemId . '/edit');
        }

        $hasVariantsAddon = PlanGuard::hasFeature($restaurantId, 'variants_addons');
        $hasMultiLang     = PlanGuard::hasFeature($restaurantId, 'multi_language');

        $variants      = $hasVariantsAddon ? $this->parseVariants() : $existing['variants'];
        $addonGroupIds = $hasVariantsAddon ? ($payload['addon_group_ids'] ?? []) : $existing['addon_group_ids'];

        Item::update($itemId, $restaurantId, [
            'category_id'     => $payload['category_id'],
            'name'            => $payload['name'],
            'name_alt'        => $hasMultiLang ? ($payload['name_alt'] !== '' ? $payload['name_alt'] : null) : $existing['name_alt'],
            'description'     => $payload['description'] !== '' ? $payload['description'] : null,
            'description_alt' => $hasMultiLang ? ($payload['description_alt'] !== '' ? $payload['description_alt'] : null) : $existing['description_alt'],
            'price'           => $payload['price'],
            'image'           => $imagePath,
            'food_type'       => $payload['food_type'],
            'spice_level'     => $payload['spice_level'],
            'tags_json'       => json_encode($payload['tags'], JSON_UNESCAPED_UNICODE),
            'is_active'       => $payload['is_active'],
            'is_soldout'      => $payload['is_soldout'],
        ], $variants, $addonGroupIds);

        AuditLog::record('item.updated', Auth::id(), $restaurantId, ['item_id' => $itemId]);
        MenuCache::forget($restaurantId);

        if ($wantsJson) {
            $this->json(['ok' => true, 'item' => Item::findForRestaurant($itemId, $restaurantId)]);
        }

        Flash::clearOldInput();
        Flash::success('Menu item updated.');
        $this->redirect('/app/items');
    }

    public function destroy(array $params = []): void
    {
        $restaurantId = (int) Auth::restaurantId();
        $itemId       = (int) ($params['id'] ?? 0);
        $wantsJson    = is_json_request();

        $existing = Item::findForRestaurant($itemId, $restaurantId);
        if (!$existing) {
            if ($wantsJson) {
                $this->json(['ok' => false, 'error' => 'Menu item not found.'], 404);
            }
            abort(404, 'Menu item not found.');
        }

        Item::delete($itemId, $restaurantId);
        ImageUploader::delete($existing['image'] ?? null, $restaurantId);
        AuditLog::record('item.deleted', Auth::id(), $restaurantId, ['item_id' => $itemId]);
        MenuCache::forget($restaurantId);

        if ($wantsJson) {
            $this->json(['ok' => true]);
        }

        Flash::success('Menu item deleted.');
        $this->redirect('/app/items');
    }

    public function toggle(array $params = []): void
    {
        $restaurantId = (int) Auth::restaurantId();
        $itemId       = (int) ($params['id'] ?? 0);

        $next = Item::toggleActive($itemId, $restaurantId);
        if ($next === null) {
            $this->json(['ok' => false, 'error' => 'Menu item not found.'], 404);
        }

        AuditLog::record('item.toggled_active', Auth::id(), $restaurantId, ['item_id' => $itemId, 'is_active' => $next]);
        MenuCache::forget($restaurantId);
        $this->json(['ok' => true, 'is_active' => $next]);
    }

    public function soldout(array $params = []): void
    {
        $restaurantId = (int) Auth::restaurantId();
        $itemId       = (int) ($params['id'] ?? 0);

        $next = Item::toggleSoldout($itemId, $restaurantId);
        if ($next === null) {
            $this->json(['ok' => false, 'error' => 'Menu item not found.'], 404);
        }

        AuditLog::record('item.toggled_soldout', Auth::id(), $restaurantId, ['item_id' => $itemId, 'is_soldout' => $next]);
        MenuCache::forget($restaurantId);
        $this->json(['ok' => true, 'is_soldout' => $next]);
    }

    public function bulk(array $params = []): void
    {
        $restaurantId     = (int) Auth::restaurantId();
        $itemIds          = $_POST['item_ids'] ?? [];
        $action           = trim((string) ($_POST['bulk_action'] ?? ''));
        $targetCategoryId = !empty($_POST['target_category_id']) ? (int) $_POST['target_category_id'] : null;

        if (!is_array($itemIds) || $itemIds === []) {
            Flash::warning('Please select at least one item.');
            $this->redirect('/app/items');
        }

        if ($action === 'move') {
            if ($targetCategoryId === null || !Category::findForRestaurant($targetCategoryId, $restaurantId)) {
                Flash::error('Please choose a valid target category.');
                $this->redirect('/app/items');
            }
        }

        $affected = Item::bulkAction($restaurantId, $itemIds, $action, $targetCategoryId);
        if ($affected > 0) {
            MenuCache::forget($restaurantId);
            AuditLog::record('item.bulk_action', Auth::id(), $restaurantId, ['action' => $action, 'count' => $affected]);
            Flash::success("Updated {$affected} item(s).");
        } else {
            Flash::warning('No items were updated.');
        }

        $this->redirect('/app/items');
    }

    public function exportCsv(array $params = []): void
    {
        $restaurantId = (int) Auth::restaurantId();
        $restaurant   = Restaurant::findById($restaurantId);
        $items        = Item::listForRestaurant($restaurantId);

        $slug = $restaurant['slug'] ?? 'menu';
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . preg_replace('/[^a-z0-9\-]/', '', $slug) . '-menu.csv"');

        $out = fopen('php://output', 'w');
        // UTF-8 BOM for clean Excel compatibility
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, ['category', 'name', 'description', 'price', 'food_type', 'spice_level', 'tags', 'is_active', 'is_soldout']);

        foreach ($items as $item) {
            $tags = json_decode((string) ($item['tags_json'] ?? '[]'), true);
            $tagStr = is_array($tags) ? implode('|', $tags) : '';

            fputcsv($out, [
                $this->safeCsvCell((string) $item['category_name']),
                $this->safeCsvCell((string) $item['name']),
                $this->safeCsvCell((string) ($item['description'] ?? '')),
                (string) $item['price'],
                (string) $item['food_type'],
                (string) $item['spice_level'],
                $this->safeCsvCell($tagStr),
                (string) $item['is_active'],
                (string) $item['is_soldout'],
            ]);
        }

        fclose($out);
        exit;
    }

    public function importCsv(array $params = []): void
    {
        $restaurantId = (int) Auth::restaurantId();

        if (empty($_FILES['csv_file']['tmp_name']) || ($_FILES['csv_file']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            Flash::error('Please upload a valid CSV file.');
            $this->redirect('/app/items');
        }

        if ((int) ($_FILES['csv_file']['size'] ?? 0) > 2 * 1024 * 1024) {
            Flash::error('CSV file size must be under 2 MB.');
            $this->redirect('/app/items');
        }

        $handle = fopen((string) $_FILES['csv_file']['tmp_name'], 'r');
        if ($handle === false) {
            Flash::error('Could not open uploaded CSV file.');
            $this->redirect('/app/items');
        }

        $header = fgetcsv($handle);
        if (!is_array($header)) {
            fclose($handle);
            Flash::error('CSV file appears to be empty.');
            $this->redirect('/app/items');
        }

        // Strip UTF-8 BOM from first header cell if present
        $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $header[0]);
        $columns = array_map(static fn ($col): string => strtolower(trim((string) $col)), $header);
        $colIndex = array_flip($columns);

        if (!isset($colIndex['category'], $colIndex['name'], $colIndex['price'])) {
            fclose($handle);
            Flash::error('CSV must include at least "category", "name", and "price" columns.');
            $this->redirect('/app/items');
        }

        $imported = 0;
        $skipped  = 0;
        $limitHit = false;

        try {
            while (($row = fgetcsv($handle)) !== false) {
                $catName  = trim((string) ($row[$colIndex['category']] ?? ''));
                $itemName = trim((string) ($row[$colIndex['name']] ?? ''));
                $rawPrice = trim((string) ($row[$colIndex['price']] ?? '0'));

                if ($catName === '' || $itemName === '' || !is_numeric($rawPrice)) {
                    $skipped++;
                    continue;
                }

                $itemLimit = PlanGuard::checkItemLimit($restaurantId, 1);
                if (!$itemLimit['allowed']) {
                    $limitHit = true;
                    break;
                }

                $category = Category::findByNameForRestaurant($catName, $restaurantId);
                if (!$category) {
                    $catLimit = PlanGuard::checkCategoryLimit($restaurantId, 1);
                    if (!$catLimit['allowed']) {
                        $limitHit = true;
                        break;
                    }
                    $catId = Category::create($restaurantId, ['name' => $catName, 'is_active' => 1]);
                } else {
                    $catId = (int) $category['id'];
                }

                $foodType = strtolower(trim((string) ($row[$colIndex['food_type'] ?? -1] ?? 'veg')));
                if (!in_array($foodType, ['veg', 'nonveg', 'egg'], true)) {
                    $foodType = 'veg';
                }

                $spice = strtolower(trim((string) ($row[$colIndex['spice_level'] ?? -1] ?? 'none')));
                if (!in_array($spice, ['none', 'mild', 'medium', 'hot'], true)) {
                    $spice = 'none';
                }

                $rawTags = trim((string) ($row[$colIndex['tags'] ?? -1] ?? ''));
                $tags = $rawTags !== ''
                    ? array_values(array_intersect(self::ALLOWED_TAGS, array_map('trim', explode('|', $rawTags))))
                    : [];

                Item::create($restaurantId, [
                    'category_id' => $catId,
                    'name'        => mb_substr($itemName, 0, 160, 'UTF-8'),
                    'description' => isset($colIndex['description']) ? trim((string) ($row[$colIndex['description']] ?? '')) : null,
                    'price'       => max(0, (float) $rawPrice),
                    'food_type'   => $foodType,
                    'spice_level' => $spice,
                    'tags_json'   => json_encode($tags, JSON_UNESCAPED_UNICODE),
                    'is_active'   => isset($colIndex['is_active']) ? (int) ((string) ($row[$colIndex['is_active']] ?? '1') !== '0') : 1,
                    'is_soldout'  => isset($colIndex['is_soldout']) ? (int) ((string) ($row[$colIndex['is_soldout']] ?? '0') === '1') : 0,
                ]);
                $imported++;
            }
        } finally {
            fclose($handle);
        }

        MenuCache::forget($restaurantId);
        AuditLog::record('item.csv_imported', Auth::id(), $restaurantId, ['imported' => $imported, 'skipped' => $skipped]);

        if ($limitHit) {
            Flash::warning("Imported {$imported} item(s). Stopped early because your plan limit was reached.");
        } else {
            Flash::success("Imported {$imported} item(s)" . ($skipped > 0 ? " ({$skipped} invalid row(s) skipped)." : '.'));
        }
        $this->redirect('/app/items');
    }

    private function extractPayload(): array
    {
        $json = str_contains($_SERVER['CONTENT_TYPE'] ?? '', 'application/json') ? json_input() : [];
        $src  = $json !== [] ? $json : $_POST;

        $tags = $src['tags'] ?? [];
        if (!is_array($tags)) {
            $tags = [];
        }
        $cleanTags = array_values(array_intersect(self::ALLOWED_TAGS, array_map('strval', $tags)));

        return [
            'category_id'     => (int) ($src['category_id'] ?? 0),
            'name'            => trim((string) ($src['name'] ?? '')),
            'name_alt'        => trim((string) ($src['name_alt'] ?? '')),
            'description'     => trim((string) ($src['description'] ?? '')),
            'description_alt' => trim((string) ($src['description_alt'] ?? '')),
            'price'           => trim((string) ($src['price'] ?? '0')),
            'food_type'       => trim((string) ($src['food_type'] ?? 'veg')),
            'spice_level'     => trim((string) ($src['spice_level'] ?? 'none')),
            'tags'            => $cleanTags,
            'is_active'       => isset($src['is_active']) ? (int) (bool) $src['is_active'] : 0,
            'is_soldout'      => isset($src['is_soldout']) ? (int) (bool) $src['is_soldout'] : 0,
            'addon_group_ids' => is_array($src['addon_group_ids'] ?? null) ? $src['addon_group_ids'] : [],
        ];
    }

    private function validateItem(array $payload, int $restaurantId): array
    {
        $validator = $this->validate($payload, [
            'category_id' => 'required|integer|min_val:1',
            'name'        => 'required|min:1|max:160',
            'name_alt'    => 'max:160',
            'price'       => 'required|numeric|min_val:0',
            'food_type'   => 'required|in:veg,nonveg,egg',
            'spice_level' => 'required|in:none,mild,medium,hot',
        ], [
            'category_id' => 'Category',
        ]);

        $errors = $validator->errors();
        if (empty($errors['category_id'])) {
            if (!Category::findForRestaurant((int) $payload['category_id'], $restaurantId)) {
                $errors['category_id'] = 'Selected category does not belong to your restaurant.';
            }
        }
        return $errors;
    }

    private function parseVariants(): array
    {
        $labels = $_POST['variant_label'] ?? [];
        $prices = $_POST['variant_price'] ?? [];
        if (!is_array($labels)) {
            return [];
        }

        $variants = [];
        foreach ($labels as $idx => $rawLabel) {
            $label = trim((string) $rawLabel);
            if ($label === '') {
                continue;
            }
            $price = isset($prices[$idx]) && is_numeric($prices[$idx]) ? max(0, (float) $prices[$idx]) : 0.0;
            $variants[] = ['label' => mb_substr($label, 0, 80, 'UTF-8'), 'price' => $price];
        }
        return $variants;
    }

    /**
     * Prevent CSV formula injection when opened in Excel/Sheets.
     */
    private function safeCsvCell(string $value): string
    {
        if ($value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'" . $value;
        }
        return $value;
    }
}
