<?php
require_once __DIR__ . '/../repositories/OrderRepository.php';
require_once __DIR__ . '/../repositories/OrderItemRepository.php';
require_once __DIR__ . '/../repositories/MenuItemRepository.php';
require_once __DIR__ . '/../repositories/TableRepository.php';
require_once __DIR__ . '/../services/InventoryService.php';
require_once __DIR__ . '/../services/PlanEnforcementService.php';
require_once __DIR__ . '/../services/ActivityLogger.php';
require_once __DIR__ . '/../exceptions/AppException.php';
require_once __DIR__ . '/../config/database.php';

class OrderService {
    private OrderRepository    $orderRepo;
    private OrderItemRepository $itemRepo;
    private MenuItemRepository  $menuRepo;
    private TableRepository     $tableRepo;
    private InventoryService    $inventoryService;
    private PDO                 $db;

    public function __construct() {
        $this->db               = get_db();
        $this->orderRepo        = new OrderRepository();
        $this->itemRepo         = new OrderItemRepository();
        $this->menuRepo         = new MenuItemRepository();
        $this->tableRepo        = new TableRepository();
        $this->inventoryService = new InventoryService();
    }

    public function createOrder(int $restaurantId, string $plan, array $data, int $createdBy): array {
        $planService = new PlanEnforcementService($restaurantId, $plan);
        $planService->enforceDailyOrderLimit();

        // Validate table
        $table = $this->tableRepo->findById((int) $data['table_id']);
        if (!$table) {
            throw new AppException('Table not found', 404);
        }
        if ($table['status'] === 'occupied') {
            throw new AppException('Table is already occupied', 409);
        }

        // Validate items
        if (empty($data['items']) || !is_array($data['items'])) {
            throw new AppException('Order must contain at least one item', 422);
        }

        $subtotal = 0;
        $resolvedItems = [];

        foreach ($data['items'] as $item) {
            if (empty($item['menu_item_id']) || empty($item['quantity'])) {
                throw new AppException('Each order item requires menu_item_id and quantity', 422);
            }
            $menuItem = $this->menuRepo->findById((int) $item['menu_item_id']);
            if (!$menuItem) {
                throw new AppException("Menu item #{$item['menu_item_id']} not found", 404);
            }
            if (!(int) $menuItem['is_available']) {
                throw new AppException("'{$menuItem['name']}' is currently unavailable", 409);
            }
            $qty   = max(1, (int) $item['quantity']);
            $price = (float) $menuItem['price'];
            $resolvedItems[] = [
                'menu_item_id' => $menuItem['id'],
                'name'         => $menuItem['name'],
                'quantity'     => $qty,
                'unit_price'   => $price,
                'total_price'  => round($price * $qty, 2),
                'notes'        => $item['notes'] ?? null,
            ];
            $subtotal += round($price * $qty, 2);
        }

        $taxRate  = (float) ($data['tax_rate'] ?? 0);
        $discount = (float) ($data['discount'] ?? 0);
        $tax      = round($subtotal * ($taxRate / 100), 2);
        $total    = round($subtotal + $tax - $discount, 2);

        $this->db->beginTransaction();
        try {
            $orderId = $this->orderRepo->createOrder([
                'restaurant_id' => $restaurantId,
                'table_id'      => $table['id'],
                'created_by'    => $createdBy,
                'status'        => 'pending',
                'subtotal'      => $subtotal,
                'tax_rate'      => $taxRate,
                'tax_amount'    => $tax,
                'discount'      => $discount,
                'total'         => $total,
                'notes'         => $data['notes'] ?? null,
                'payment_status'=> 'unpaid',
            ]);

            foreach ($resolvedItems as $ri) {
                $this->itemRepo->createItem(array_merge($ri, [
                    'order_id'      => $orderId,
                    'restaurant_id' => $restaurantId,
                    'status'        => 'pending',
                ]));
            }

            // Mark table as occupied
            $this->tableRepo->setStatus($table['id'], 'occupied');

            // Deduct inventory
            foreach ($resolvedItems as $ri) {
                $this->inventoryService->deductOnOrder(
                    $ri['menu_item_id'],
                    $ri['quantity'],
                    $restaurantId
                );
            }

            $this->db->commit();

            ActivityLogger::log('create_order', 'orders', $orderId, ['total' => $total]);

            return $this->orderRepo->findById($orderId);
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function updateOrderItems(int $orderId, array $newItems, int $restaurantId, int $updatedBy): array {
        $order = $this->orderRepo->findById($orderId);
        if (!$order) throw new AppException('Order not found', 404);
        if ($order['status'] !== 'pending') {
            throw new AppException('Only pending orders can be modified', 409);
        }

        // Same item resolution logic as create
        $subtotal = 0;
        $resolvedItems = [];
        foreach ($newItems as $item) {
            $menuItem = $this->menuRepo->findById((int) $item['menu_item_id']);
            if (!$menuItem) throw new AppException("Menu item not found", 404);
            if (!(int) $menuItem['is_available']) throw new AppException("'{$menuItem['name']}' is unavailable", 409);
            $qty   = max(1, (int) $item['quantity']);
            $price = (float) $menuItem['price'];
            $resolvedItems[] = [
                'menu_item_id' => $menuItem['id'],
                'name'         => $menuItem['name'],
                'quantity'     => $qty,
                'unit_price'   => $price,
                'total_price'  => round($price * $qty, 2),
                'notes'        => $item['notes'] ?? null,
            ];
            $subtotal += round($price * $qty, 2);
        }

        $taxRate  = (float) $order['tax_rate'];
        $discount = (float) $order['discount'];
        $tax      = round($subtotal * ($taxRate / 100), 2);
        $total    = round($subtotal + $tax - $discount, 2);

        $this->db->beginTransaction();
        try {
            // Remove old items
            $this->itemRepo->deleteByOrderId($orderId, $restaurantId);

            // Re-insert
            foreach ($resolvedItems as $ri) {
                $this->itemRepo->createItem(array_merge($ri, [
                    'order_id'      => $orderId,
                    'restaurant_id' => $restaurantId,
                    'status'        => 'pending',
                ]));
            }

            $this->orderRepo->update($orderId, [
                'subtotal'   => $subtotal,
                'tax_amount' => $tax,
                'total'      => $total,
                'updated_by' => $updatedBy,
            ]);

            $this->db->commit();
            ActivityLogger::log('update_order', 'orders', $orderId);
            return $this->orderRepo->findWithItems($orderId);
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function updateOrderStatus(int $orderId, string $newStatus, int $updatedBy): array {
        require_once __DIR__ . '/../config/constants.php';
        $order = $this->orderRepo->findById($orderId);
        if (!$order) throw new AppException('Order not found', 404);

        $validTransitions = [
            'pending'   => ['preparing', 'cancelled'],
            'preparing' => ['ready', 'cancelled'],
            'ready'     => ['served'],
            'served'    => [],
            'cancelled' => [],
        ];

        if (!in_array($newStatus, $validTransitions[$order['status']] ?? [], true)) {
            throw new AppException(
                "Cannot transition from '{$order['status']}' to '{$newStatus}'", 409
            );
        }

        $this->orderRepo->update($orderId, [
            'status'     => $newStatus,
            'updated_by' => $updatedBy,
        ]);

        // Free table when order is served or cancelled
        if (in_array($newStatus, ['served', 'cancelled'])) {
            $this->tableRepo->setStatus($order['table_id'], 'available');
        }

        ActivityLogger::log('update_order_status', 'orders', $orderId, ['new_status' => $newStatus]);
        return $this->orderRepo->findById($orderId);
    }
}
