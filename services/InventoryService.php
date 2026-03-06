<?php
require_once __DIR__ . '/../repositories/InventoryRepository.php';
require_once __DIR__ . '/../services/ActivityLogger.php';
require_once __DIR__ . '/../config/database.php';

class InventoryService {
    private InventoryRepository $repo;
    private PDO $db;

    public function __construct() {
        $this->repo = new InventoryRepository();
        $this->db   = get_db();
    }

    /**
     * Deduct inventory based on menu item's linked ingredient mappings.
     * Silently skips if no inventory item linked.
     */
    public function deductOnOrder(int $menuItemId, int $quantity, int $restaurantId): void {
        $stmt = $this->db->prepare(
            "SELECT i.id, i.name, i.quantity, im.deduct_quantity
             FROM inventory_menu_map im
             JOIN inventory i ON i.id = im.inventory_id
             WHERE im.menu_item_id = ? AND i.restaurant_id = ? AND i.deleted_at IS NULL"
        );
        $stmt->execute([$menuItemId, $restaurantId]);
        $mappings = $stmt->fetchAll();

        foreach ($mappings as $m) {
            $deduct   = (float) $m['deduct_quantity'] * $quantity;
            $newQty   = max(0, (float) $m['quantity'] - $deduct);
            $updStmt  = $this->db->prepare(
                "UPDATE inventory SET quantity = ?, updated_at = NOW() WHERE id = ? AND restaurant_id = ?"
            );
            $updStmt->execute([$newQty, $m['id'], $restaurantId]);

            // Log inventory change
            $this->logAdjustment($m['id'], $restaurantId, -$deduct, 'order_deduction');
        }
    }

    public function adjustStock(int $inventoryId, float $quantityChange, string $reason, int $restaurantId, int $userId): array {
        $item = $this->repo->findById($inventoryId);
        if (!$item) throw new \RuntimeException('Inventory item not found');

        $newQty = max(0, (float) $item['quantity'] + $quantityChange);
        $this->db->prepare(
            "UPDATE inventory SET quantity = ?, updated_at = NOW() WHERE id = ? AND restaurant_id = ?"
        )->execute([$newQty, $inventoryId, $restaurantId]);

        $this->logAdjustment($inventoryId, $restaurantId, $quantityChange, $reason, $userId);
        ActivityLogger::log('adjust_inventory', 'inventory', $inventoryId, [
            'change' => $quantityChange, 'reason' => $reason
        ]);

        return $this->repo->findById($inventoryId);
    }

    public function getLowStockItems(int $restaurantId): array {
        $stmt = $this->db->prepare(
            "SELECT * FROM inventory
             WHERE restaurant_id = ? AND quantity <= low_stock_threshold AND deleted_at IS NULL
             ORDER BY quantity ASC"
        );
        $stmt->execute([$restaurantId]);
        return $stmt->fetchAll();
    }

    private function logAdjustment(int $inventoryId, int $restaurantId, float $change, string $reason, ?int $userId = null): void {
        $authUser = $GLOBALS['auth_user'] ?? [];
        $uid      = $userId ?? $authUser['user_id'] ?? null;
        $this->db->prepare(
            "INSERT INTO inventory_logs (inventory_id, restaurant_id, quantity_change, reason, created_by, created_at)
             VALUES (?, ?, ?, ?, ?, NOW())"
        )->execute([$inventoryId, $restaurantId, $change, $reason, $uid]);
    }
}
