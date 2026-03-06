<?php
require_once __DIR__ . '/../core/BaseController.php';
require_once __DIR__ . '/../repositories/OrderRepository.php';
require_once __DIR__ . '/../repositories/OrderItemRepository.php';
require_once __DIR__ . '/../helpers/IdValidator.php';
require_once __DIR__ . '/../services/ActivityLogger.php';

class KitchenController extends BaseController {
    private OrderRepository     $orderRepo;
    private OrderItemRepository $itemRepo;

    public function __construct() {
        parent::__construct();
        $this->orderRepo = new OrderRepository();
        $this->itemRepo  = new OrderItemRepository();
    }

    public function board(array $params = []): void {
        $this->requireRole('kitchen', 'admin');
        $orders = $this->orderRepo->findKitchenOrders($this->restaurantId());
        Response::success($orders);
    }

    public function poll(array $params = []): void {
        $this->requireRole('kitchen', 'admin');
        $since   = $_GET['since'] ?? date('Y-m-d H:i:s', time() - 10);
        $orders  = $this->orderRepo->getUpdatedSince($this->restaurantId(), $since);
        Response::success([
            'orders'    => $orders,
            'server_ts' => date('Y-m-d H:i:s'),
        ]);
    }

    public function updateOrderStatus(array $params = []): void {
        $this->requireRole('kitchen', 'admin');
        $id   = IdValidator::validate($params['id']);
        $body = $this->getBody();
        $this->validate($body, ['status' => 'required|in:preparing,ready']);

        $order = $this->orderRepo->findById($id);
        if (!$order || $order['restaurant_id'] !== $this->restaurantId()) {
            Response::error('Order not found', 404);
        }

        $validNext = ['pending' => 'preparing', 'preparing' => 'ready'];
        if (($validNext[$order['status']] ?? null) !== $body['status']) {
            Response::error("Invalid status transition from '{$order['status']}'", 409);
        }

        $this->orderRepo->update($id, ['status' => $body['status'], 'updated_by' => $this->userId()]);
        ActivityLogger::log('kitchen_status_update', 'orders', $id, ['status' => $body['status']]);
        Response::success(null, 'Order status updated');
    }

    public function updateItemStatus(array $params = []): void {
        $this->requireRole('kitchen', 'admin');
        $itemId = IdValidator::validate($params['item_id']);
        $body   = $this->getBody();
        $this->validate($body, ['status' => 'required|in:preparing,ready']);
        $this->itemRepo->updateItemStatus($itemId, $body['status'], $this->restaurantId());
        Response::success(null, 'Item status updated');
    }
}
