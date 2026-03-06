<?php
require_once __DIR__ . '/../core/BaseController.php';
require_once __DIR__ . '/../repositories/InventoryRepository.php';
require_once __DIR__ . '/../services/InventoryService.php';
require_once __DIR__ . '/../services/PlanEnforcementService.php';
require_once __DIR__ . '/../services/ActivityLogger.php';
require_once __DIR__ . '/../helpers/IdValidator.php';

class InventoryController extends BaseController {
    private InventoryRepository $repo;
    private InventoryService    $service;

    public function __construct() {
        parent::__construct();
        $this->repo    = new InventoryRepository();
        $this->service = new InventoryService();
    }

    public function index(array $params = []): void {
        $this->requireRole('admin', 'cashier');
        $items = $this->repo->allByRestaurant($this->restaurantId());
        Response::success($items);
    }

    public function lowStock(array $params = []): void {
        $this->requireRole('admin', 'cashier');
        $items = $this->service->getLowStockItems($this->restaurantId());
        Response::success($items);
    }

    public function store(array $params = []): void {
        $this->requireRole('admin');
        $body = $this->getBody();
        $this->validate($body, [
            'name'                => 'required|min:1|max:200',
            'quantity'            => 'required|numeric',
            'unit'                => 'required|min:1|max:50',
            'low_stock_threshold' => 'required|numeric',
        ]);

        $plan    = $GLOBALS['tenant_plan'] ?? 'free';
        (new PlanEnforcementService($this->restaurantId(), $plan))->enforceInventoryLimit();

        $id = $this->repo->create([
            'restaurant_id'      => $this->restaurantId(),
            'name'               => $body['name'],
            'quantity'           => (float) $body['quantity'],
            'unit'               => $body['unit'],
            'low_stock_threshold'=> (float) $body['low_stock_threshold'],
            'created_by'         => $this->userId(),
            'created_at'         => date('Y-m-d H:i:s'),
            'updated_at'         => date('Y-m-d H:i:s'),
        ]);
        ActivityLogger::log('create_inventory', 'inventory', $id);
        Response::success(['id' => $id], 'Inventory item created', 201);
    }

    public function update(array $params = []): void {
        $this->requireRole('admin');
        $id   = IdValidator::validate($params['id']);
        $body = $this->getBody();
        $this->validate($body, [
            'name'                => 'required|min:1|max:200',
            'unit'                => 'required',
            'low_stock_threshold' => 'required|numeric',
        ]);
        $this->repo->updateById($id, [
            'name'               => $body['name'],
            'unit'               => $body['unit'],
            'low_stock_threshold'=> (float) $body['low_stock_threshold'],
            'updated_by'         => $this->userId(),
        ]);
        ActivityLogger::log('update_inventory', 'inventory', $id);
        Response::success(null, 'Inventory item updated');
    }

    public function adjust(array $params = []): void {
        $this->requireRole('admin', 'cashier');
        $id   = IdValidator::validate($params['id']);
        $body = $this->getBody();
        $this->validate($body, [
            'quantity_change' => 'required|numeric',
            'reason'          => 'required|min:3|max:200',
        ]);
        $item = $this->service->adjustStock(
            $id,
            (float) $body['quantity_change'],
            $body['reason'],
            $this->restaurantId(),
            $this->userId()
        );
        Response::success($item, 'Stock adjusted');
    }

    public function logs(array $params = []): void {
        $this->requireRole('admin');
        $id   = IdValidator::validate($params['id']);
        $logs = $this->repo->getLogs($id, $this->restaurantId());
        Response::success($logs);
    }

    public function destroy(array $params = []): void {
        $this->requireRole('admin');
        $id = IdValidator::validate($params['id']);
        $this->repo->softDeleteById($id);
        ActivityLogger::log('delete_inventory', 'inventory', $id);
        Response::success(null, 'Inventory item deleted');
    }
}
