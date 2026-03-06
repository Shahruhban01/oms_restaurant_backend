<?php
require_once __DIR__ . '/../core/BaseController.php';
require_once __DIR__ . '/../services/OrderService.php';
require_once __DIR__ . '/../repositories/OrderRepository.php';
require_once __DIR__ . '/../helpers/IdValidator.php';

class OrderController extends BaseController {
    private OrderService    $service;
    private OrderRepository $repo;

    public function __construct() {
        parent::__construct();
        $this->service = new OrderService();
        $this->repo    = new OrderRepository();
    }

    public function index(array $params = []): void {
        $from = $_GET['from'] ?? date('Y-m-d');
        $to   = $_GET['to']   ?? date('Y-m-d');
        $orders = $this->repo->findByDateRange($this->restaurantId(), $from, $to);
        Response::success($orders);
    }

    public function active(array $params = []): void {
        $orders = $this->repo->findActiveByRestaurant($this->restaurantId());
        Response::success($orders);
    }

    public function show(array $params = []): void {
        $id    = IdValidator::validate($params['id']);
        $order = $this->repo->findWithItems($id);
        if (!$order) Response::error('Order not found', 404);
        Response::success($order);
    }

    public function store(array $params = []): void {
        $this->requireRole('waiter', 'admin', 'cashier');
        $body = $this->getBody();
        $this->validate($body, [
            'table_id' => 'required|integer',
        ]);

        $plan  = $GLOBALS['tenant_plan'] ?? 'free';
        $order = $this->service->createOrder(
            $this->restaurantId(),
            $plan,
            $body,
            $this->userId()
        );
        Response::success($order, 'Order created', 201);
    }

    public function updateItems(array $params = []): void {
        $this->requireRole('waiter', 'admin');
        $id   = IdValidator::validate($params['id']);
        $body = $this->getBody();
        if (empty($body['items'])) Response::error('Items are required', 422);
        $order = $this->service->updateOrderItems($id, $body['items'], $this->restaurantId(), $this->userId());
        Response::success($order, 'Order updated');
    }

    public function updateStatus(array $params = []): void {
        $id   = IdValidator::validate($params['id']);
        $body = $this->getBody();
        $this->validate($body, ['status' => 'required|in:preparing,ready,served,cancelled']);
        $order = $this->service->updateOrderStatus($id, $body['status'], $this->userId());
        Response::success($order, 'Order status updated');
    }

    public function poll(array $params = []): void {
        // Differential polling — only returns records changed since `since`
        $since = $_GET['since'] ?? date('Y-m-d H:i:s', time() - 30);
        $updated = $this->repo->getUpdatedSince($this->restaurantId(), $since);
        Response::success([
            'orders'    => $updated,
            'server_ts' => date('Y-m-d H:i:s'),
        ]);
    }

    // Waiter-specific: today's personal orders
    public function myOrders(array $params = []): void {
        $this->requireRole('waiter');
        $orders = $this->repo->findByWaiter($this->userId(), $this->restaurantId(), date('Y-m-d'));
        Response::success($orders);
    }
}
