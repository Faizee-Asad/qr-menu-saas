<?php
declare(strict_types=1);

/**
 * Add-on Groups Controller (Tenant-isolated)
 */
final class AddonController extends Controller
{
    public function index(array $params = []): void
    {
        $restaurantId = (int) Auth::restaurantId();
        $groups       = AddonGroup::allWithAddons($restaurantId);
        $allowed      = PlanGuard::hasFeature($restaurantId, 'variants_addons');

        $editGroup = null;
        if (!empty($_GET['edit'])) {
            $editGroup = AddonGroup::findForRestaurant((int) $_GET['edit'], $restaurantId);
        }

        $this->render('dashboard/addons', [
            'title'       => 'Add-on Groups — ' . config('app.name', 'MenuQR SaaS'),
            'headerTitle' => 'Add-on Groups & Extras',
            'activeNav'   => 'items',
            'groups'      => $groups,
            'editGroup'   => $editGroup,
            'allowed'     => $allowed,
            'errors'      => Flash::consumeErrors(),
        ], 'layouts/dashboard');
    }

    public function store(array $params = []): void
    {
        $restaurantId = (int) Auth::restaurantId();
        if (!PlanGuard::hasFeature($restaurantId, 'variants_addons')) {
            Flash::error('Add-ons require Starter or Pro plan.');
            $this->redirect('/app/addons');
        }

        $name      = trim((string) ($_POST['name'] ?? ''));
        $minSelect = (int) ($_POST['min_select'] ?? 0);
        $maxSelect = max(1, (int) ($_POST['max_select'] ?? 1));
        $addons    = $this->parseAddonsInput();

        $validator = $this->validate(['name' => $name], ['name' => 'required|min:1|max:120']);
        if ($validator->fails()) {
            Flash::setErrors($validator->errors());
            $this->redirect('/app/addons');
        }

        if ($addons === []) {
            Flash::error('Please add at least one add-on option.');
            $this->redirect('/app/addons');
        }

        if ($minSelect > $maxSelect) {
            $minSelect = $maxSelect;
        }

        $groupId = AddonGroup::createWithAddons($restaurantId, $name, $minSelect, $maxSelect, $addons);
        MenuCache::forget($restaurantId);
        AuditLog::record('addon_group.created', Auth::id(), $restaurantId, ['group_id' => $groupId]);

        Flash::success('Add-on group created.');
        $this->redirect('/app/addons');
    }

    public function update(array $params = []): void
    {
        $restaurantId = (int) Auth::restaurantId();
        $groupId      = (int) ($params['id'] ?? 0);

        if (!PlanGuard::hasFeature($restaurantId, 'variants_addons')) {
            Flash::error('Add-ons require Starter or Pro plan.');
            $this->redirect('/app/addons');
        }

        $existing = AddonGroup::findForRestaurant($groupId, $restaurantId);
        if (!$existing) {
            abort(404, 'Add-on group not found.');
        }

        $name      = trim((string) ($_POST['name'] ?? ''));
        $minSelect = (int) ($_POST['min_select'] ?? 0);
        $maxSelect = max(1, (int) ($_POST['max_select'] ?? 1));
        $addons    = $this->parseAddonsInput();

        $validator = $this->validate(['name' => $name], ['name' => 'required|min:1|max:120']);
        if ($validator->fails() || $addons === []) {
            Flash::error($validator->firstError() ?? 'Please provide a group name and at least one option.');
            $this->redirect('/app/addons?edit=' . $groupId);
        }

        if ($minSelect > $maxSelect) {
            $minSelect = $maxSelect;
        }

        AddonGroup::updateWithAddons($groupId, $restaurantId, $name, $minSelect, $maxSelect, $addons);
        MenuCache::forget($restaurantId);
        AuditLog::record('addon_group.updated', Auth::id(), $restaurantId, ['group_id' => $groupId]);

        Flash::success('Add-on group updated.');
        $this->redirect('/app/addons');
    }

    public function destroy(array $params = []): void
    {
        $restaurantId = (int) Auth::restaurantId();
        $groupId      = (int) ($params['id'] ?? 0);

        $deleted = AddonGroup::delete($groupId, $restaurantId);
        if ($deleted === 0) {
            abort(404, 'Add-on group not found.');
        }

        MenuCache::forget($restaurantId);
        AuditLog::record('addon_group.deleted', Auth::id(), $restaurantId, ['group_id' => $groupId]);
        Flash::success('Add-on group deleted.');
        $this->redirect('/app/addons');
    }

    private function parseAddonsInput(): array
    {
        $names  = $_POST['addon_name'] ?? [];
        $prices = $_POST['addon_price'] ?? [];
        $result = [];

        if (!is_array($names)) {
            return [];
        }

        foreach ($names as $idx => $rawName) {
            $cleanName = trim((string) $rawName);
            if ($cleanName === '') {
                continue;
            }
            $price = isset($prices[$idx]) && is_numeric($prices[$idx]) ? max(0, (float) $prices[$idx]) : 0.0;
            $result[] = ['name' => $cleanName, 'price' => $price];
        }

        return $result;
    }
}
