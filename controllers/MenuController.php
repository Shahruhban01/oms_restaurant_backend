<?php
require_once __DIR__ . '/../core/BaseController.php';
require_once __DIR__ . '/../repositories/CategoryRepository.php';
require_once __DIR__ . '/../repositories/MenuItemRepository.php';
require_once __DIR__ . '/../services/PlanEnforcementService.php';
require_once __DIR__ . '/../services/ActivityLogger.php';
require_once __DIR__ . '/../helpers/IdValidator.php';

class MenuController extends BaseController {
    private CategoryRepository $catRepo;
    private MenuItemRepository $itemRepo;

public function __construct() {
    parent::__construct();
    $this->catRepo  = new CategoryRepository();  // ← no args
    $this->itemRepo = new MenuItemRepository();  // ← no args
}




    // ── Categories ──────────────────────────────────────────
    public function categories(array $params = []): void {
        Response::success($this->catRepo->allByRestaurant($this->restaurantId()));
    }

    public function storeCategory(array $params = []): void {
        $this->requireRole('admin');
        $body = $this->getBody();
        $this->validate($body, ['name' => 'required|min:1|max:100']);

        $plan    = $GLOBALS['tenant_plan'] ?? 'free';
        (new PlanEnforcementService($this->restaurantId(), $plan))->enforceCategoryLimit();

        $id = $this->catRepo->create([
            'restaurant_id' => $this->restaurantId(),
            'name'          => $body['name'],
            'sort_order'    => (int)($body['sort_order'] ?? 0),
            'created_by'    => $this->userId(),
            'created_at'    => date('Y-m-d H:i:s'),
            'updated_at'    => date('Y-m-d H:i:s'),
        ]);
        ActivityLogger::log('create_category', 'categories', $id);
        Response::success(['id' => $id], 'Category created', 201);
    }

    public function updateCategory(array $params = []): void {
        $this->requireRole('admin');
        $id   = IdValidator::validate($params['id']);
        $body = $this->getBody();
        $this->validate($body, ['name' => 'required|min:1|max:100']);
        $this->catRepo->updateById($id, [
            'name'       => $body['name'],
            'sort_order' => (int)($body['sort_order'] ?? 0),
            'updated_by' => $this->userId(),
        ]);
        ActivityLogger::log('update_category', 'categories', $id);
        Response::success(null, 'Category updated');
    }

    public function destroyCategory(array $params = []): void {
        $this->requireRole('admin');
        $id = IdValidator::validate($params['id']);
        // Check if category has items
        $db   = get_db();
        $stmt = $db->prepare(
            "SELECT COUNT(*) FROM menu_items WHERE category_id=? AND restaurant_id=? AND deleted_at IS NULL"
        );
        $stmt->execute([$id, $this->restaurantId()]);
        if ((int) $stmt->fetchColumn() > 0) {
            Response::error('Cannot delete category that has menu items. Remove items first.', 409);
        }
        $this->catRepo->softDeleteById($id);
        ActivityLogger::log('delete_category', 'categories', $id);
        Response::success(null, 'Category deleted');
    }

    // ── Menu Items ───────────────────────────────────────────
    public function items(array $params = []): void {
        $catId = isset($_GET['category_id']) ? (int) $_GET['category_id'] : null;
        Response::success($this->itemRepo->allByRestaurant($this->restaurantId(), $catId));
    }

    public function storeItem(array $params = []): void {
        $this->requireRole('admin');
        $body = $this->getBody();
        $this->validate($body, [
            'name'        => 'required|min:1|max:200',
            'price'       => 'required|numeric',
            'category_id' => 'required|integer',
        ]);

        $plan    = $GLOBALS['tenant_plan'] ?? 'free';
        (new PlanEnforcementService($this->restaurantId(), $plan))->enforceMenuItemLimit();

        // Validate category belongs to this restaurant
        $cat = $this->catRepo->findById((int) $body['category_id']);
        if (!$cat || $cat['restaurant_id'] !== $this->restaurantId()) {
            Response::error('Category not found', 404);
        }

        $id = $this->itemRepo->create([
            'restaurant_id' => $this->restaurantId(),
            'category_id'   => $body['category_id'],
            'name'          => $body['name'],
            'description'   => $body['description'] ?? null,
            'price'         => round((float) $body['price'], 2),
            'is_available'  => 1,
            'sort_order'    => (int)($body['sort_order'] ?? 0),
            'created_by'    => $this->userId(),
            'created_at'    => date('Y-m-d H:i:s'),
            'updated_at'    => date('Y-m-d H:i:s'),
        ]);
        ActivityLogger::log('create_menu_item', 'menu_items', $id);
        Response::success(['id' => $id], 'Menu item created', 201);
    }

    public function updateItem(array $params = []): void {
        $this->requireRole('admin');
        $id   = IdValidator::validate($params['id']);
        $body = $this->getBody();
        $this->validate($body, [
            'name'  => 'required|min:1|max:200',
            'price' => 'required|numeric',
        ]);
        $this->itemRepo->updateById($id, [
            'name'        => $body['name'],
            'description' => $body['description'] ?? null,
            'price'       => round((float) $body['price'], 2),
            'category_id' => (int)($body['category_id'] ?? 0),
            'sort_order'  => (int)($body['sort_order'] ?? 0),
            'updated_by'  => $this->userId(),
        ]);
        ActivityLogger::log('update_menu_item', 'menu_items', $id);
        Response::success(null, 'Menu item updated');
    }

    public function toggleItem(array $params = []): void {
        $this->requireRole('admin');
        $id = IdValidator::validate($params['id']);
        $this->itemRepo->toggleAvailability($id);
        ActivityLogger::log('toggle_menu_item', 'menu_items', $id);
        Response::success(null, 'Availability updated');
    }

    public function destroyItem(array $params = []): void {
        $this->requireRole('admin');
        $id = IdValidator::validate($params['id']);
        $this->itemRepo->softDeleteById($id);
        ActivityLogger::log('delete_menu_item', 'menu_items', $id);
        Response::success(null, 'Menu item deleted');
    }
}
