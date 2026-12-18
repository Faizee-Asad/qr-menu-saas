<?php
declare(strict_types=1);

/**
 * Category Management Controller (Web + JSON API)
 */
final class CategoryController extends Controller
{
    public function index(array $params = []): void
    {
        $restaurantId = (int) Auth::restaurantId();
        $categories   = Category::allForRestaurant($restaurantId);
        $limitCheck   = PlanGuard::checkCategoryLimit($restaurantId, 1);
        $hasMultiLang = PlanGuard::hasFeature($restaurantId, 'multi_language');

        $editCategory = null;
        if (!empty($_GET['edit'])) {
            $editCategory = Category::findForRestaurant((int) $_GET['edit'], $restaurantId);
        }

        $this->render('dashboard/categories', [
            'title'        => 'Categories — ' . config('app.name', 'MenuQR SaaS'),
            'headerTitle'  => 'Menu Categories',
            'activeNav'    => 'categories',
            'categories'   => $categories,
            'editCategory' => $editCategory,
            'limitCheck'   => $limitCheck,
            'hasMultiLang' => $hasMultiLang,
            'errors'       => Flash::consumeErrors(),
        ], 'layouts/dashboard');

        Flash::clearOldInput();
    }

    public function store(array $params = []): void
    {
        $restaurantId = (int) Auth::restaurantId();
        $wantsJson    = is_json_request();

        $limitCheck = PlanGuard::checkCategoryLimit($restaurantId, 1);
        if (!$limitCheck['allowed']) {
            if ($wantsJson) {
                $this->json(['ok' => false, 'error' => $limitCheck['message']], 403);
            }
            Flash::error($limitCheck['message']);
            $this->redirect('/app/categories');
        }

        $payload = $this->extractPayload();
        $validator = $this->validate($payload, [
            'name'           => 'required|min:1|max:120',
            'name_alt'       => 'max:120',
            'available_from' => 'max:8',
            'available_to'   => 'max:8',
        ]);

        if ($validator->fails()) {
            if ($wantsJson) {
                $this->json(['ok' => false, 'error' => $validator->firstError(), 'errors' => $validator->errors()], 422);
            }
            Flash::setOldInput($payload);
            Flash::setErrors($validator->errors());
            $this->redirect('/app/categories');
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
                $this->redirect('/app/categories');
            }
        }

        $hasMultiLang = PlanGuard::hasFeature($restaurantId, 'multi_language');

        $categoryId = Category::create($restaurantId, [
            'name'           => $payload['name'],
            'name_alt'       => ($hasMultiLang && $payload['name_alt'] !== '') ? $payload['name_alt'] : null,
            'image'          => $imagePath,
            'is_active'      => $payload['is_active'],
            'available_from' => $this->normalizeTime($payload['available_from']),
            'available_to'   => $this->normalizeTime($payload['available_to']),
        ]);

        AuditLog::record('category.created', Auth::id(), $restaurantId, ['category_id' => $categoryId]);
        MenuCache::forget($restaurantId);

        if ($wantsJson) {
            $category = Category::findForRestaurant($categoryId, $restaurantId);
            $this->json(['ok' => true, 'category' => $category], 201);
        }

        Flash::clearOldInput();
        Flash::success('Category created.');
        $this->redirect('/app/categories');
    }

    public function update(array $params = []): void
    {
        $restaurantId = (int) Auth::restaurantId();
        $categoryId   = (int) ($params['id'] ?? 0);
        $wantsJson    = is_json_request();

        $existing = Category::findForRestaurant($categoryId, $restaurantId);
        if (!$existing) {
            if ($wantsJson) {
                $this->json(['ok' => false, 'error' => 'Category not found.'], 404);
            }
            abort(404, 'Category not found.');
        }

        $payload = $this->extractPayload();
        $validator = $this->validate($payload, [
            'name'           => 'required|min:1|max:120',
            'name_alt'       => 'max:120',
            'available_from' => 'max:8',
            'available_to'   => 'max:8',
        ]);

        if ($validator->fails()) {
            if ($wantsJson) {
                $this->json(['ok' => false, 'error' => $validator->firstError(), 'errors' => $validator->errors()], 422);
            }
            Flash::setErrors($validator->errors());
            $this->redirect('/app/categories?edit=' . $categoryId);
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
            $this->redirect('/app/categories?edit=' . $categoryId);
        }

        $hasMultiLang = PlanGuard::hasFeature($restaurantId, 'multi_language');

        Category::update($categoryId, $restaurantId, [
            'name'           => $payload['name'],
            'name_alt'       => $hasMultiLang ? ($payload['name_alt'] !== '' ? $payload['name_alt'] : null) : $existing['name_alt'],
            'image'          => $imagePath,
            'is_active'      => $payload['is_active'],
            'available_from' => $this->normalizeTime($payload['available_from']),
            'available_to'   => $this->normalizeTime($payload['available_to']),
        ]);

        AuditLog::record('category.updated', Auth::id(), $restaurantId, ['category_id' => $categoryId]);
        MenuCache::forget($restaurantId);

        if ($wantsJson) {
            $category = Category::findForRestaurant($categoryId, $restaurantId);
            $this->json(['ok' => true, 'category' => $category]);
        }

        Flash::success('Category updated.');
        $this->redirect('/app/categories');
    }

    public function destroy(array $params = []): void
    {
        $restaurantId = (int) Auth::restaurantId();
        $categoryId   = (int) ($params['id'] ?? 0);
        $wantsJson    = is_json_request();

        $existing = Category::findForRestaurant($categoryId, $restaurantId);
        if (!$existing) {
            if ($wantsJson) {
                $this->json(['ok' => false, 'error' => 'Category not found.'], 404);
            }
            abort(404, 'Category not found.');
        }

        Category::delete($categoryId, $restaurantId);
        ImageUploader::delete($existing['image'] ?? null, $restaurantId);
        AuditLog::record('category.deleted', Auth::id(), $restaurantId, ['category_id' => $categoryId]);
        MenuCache::forget($restaurantId);

        if ($wantsJson) {
            $this->json(['ok' => true]);
        }

        Flash::success('Category deleted.');
        $this->redirect('/app/categories');
    }

    public function reorder(array $params = []): void
    {
        $restaurantId = (int) Auth::restaurantId();
        $body = json_input();
        $order = $body['order'] ?? ($_POST['order'] ?? []);

        if (!is_array($order) || $order === []) {
            $this->json(['ok' => false, 'error' => 'Invalid category order payload.'], 422);
        }

        Category::reorder($restaurantId, $order);
        MenuCache::forget($restaurantId);
        AuditLog::record('category.reordered', Auth::id(), $restaurantId);

        $this->json(['ok' => true]);
    }

    private function extractPayload(): array
    {
        $json = str_contains($_SERVER['CONTENT_TYPE'] ?? '', 'application/json') ? json_input() : [];
        $src  = $json !== [] ? $json : $_POST;

        return [
            'name'           => trim((string) ($src['name'] ?? '')),
            'name_alt'       => trim((string) ($src['name_alt'] ?? '')),
            'is_active'      => isset($src['is_active']) ? (int) (bool) $src['is_active'] : 0,
            'available_from' => trim((string) ($src['available_from'] ?? '')),
            'available_to'   => trim((string) ($src['available_to'] ?? '')),
        ];
    }

    private function normalizeTime(string $time): ?string
    {
        if ($time === '') {
            return null;
        }
        if (preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $time)) {
            return strlen($time) === 5 ? $time . ':00' : $time;
        }
        return null;
    }
}
