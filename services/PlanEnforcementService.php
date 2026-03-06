<?php
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../exceptions/AppException.php';

class PlanEnforcementService {
    private PDO $db;
    private int $restaurantId;
    private string $plan;
    private array $limits;

    public function __construct(int $restaurantId, string $plan) {
        $this->db           = get_db();
        $this->restaurantId = $restaurantId;
        $this->plan         = $plan;
        $this->limits       = PLAN_LIMITS[$plan] ?? PLAN_LIMITS['free'];
    }

    public function getLimits(): array {
        return $this->limits;
    }

    public function enforceStaffLimit(): void {
        $count = $this->count('users', "role IN ('waiter','kitchen','cashier')");
        if ($count >= $this->limits['max_staff']) {
            throw new AppException(
                "Staff limit reached ({$this->limits['max_staff']}) for your plan. Upgrade to add more.",
                403
            );
        }
    }

    public function enforceTableLimit(): void {
        $count = $this->count('tables');
        if ($count >= $this->limits['max_tables']) {
            throw new AppException(
                "Table limit reached ({$this->limits['max_tables']}) for your plan. Upgrade to add more.",
                403
            );
        }
    }

    public function enforceMenuItemLimit(): void {
        $count = $this->count('menu_items');
        if ($count >= $this->limits['max_menu_items']) {
            throw new AppException(
                "Menu item limit reached ({$this->limits['max_menu_items']}) for your plan.",
                403
            );
        }
    }

    public function enforceCategoryLimit(): void {
        $count = $this->count('categories');
        if ($count >= $this->limits['max_categories']) {
            throw new AppException(
                "Category limit reached ({$this->limits['max_categories']}) for your plan.",
                403
            );
        }
    }

    public function enforceInventoryLimit(): void {
        $count = $this->count('inventory');
        if ($count >= $this->limits['max_inventory']) {
            throw new AppException(
                "Inventory item limit reached ({$this->limits['max_inventory']}) for your plan.",
                403
            );
        }
    }

    public function enforceDailyOrderLimit(): void {
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) FROM orders
             WHERE restaurant_id = ? AND DATE(created_at) = CURDATE() AND deleted_at IS NULL"
        );
        $stmt->execute([$this->restaurantId]);
        $count = (int) $stmt->fetchColumn();
        if ($count >= $this->limits['max_daily_orders']) {
            throw new AppException(
                "Daily order limit reached ({$this->limits['max_daily_orders']}) for your plan.",
                403
            );
        }
    }

    public function getUsageStats(): array {
        return [
            'staff'       => ['used' => $this->count('users', "role IN ('waiter','kitchen','cashier')"),    'limit' => $this->limits['max_staff']],
            'tables'      => ['used' => $this->count('tables'),      'limit' => $this->limits['max_tables']],
            'menu_items'  => ['used' => $this->count('menu_items'),  'limit' => $this->limits['max_menu_items']],
            'categories'  => ['used' => $this->count('categories'),  'limit' => $this->limits['max_categories']],
            'inventory'   => ['used' => $this->count('inventory'),   'limit' => $this->limits['max_inventory']],
            'daily_orders'=> [
                'used'  => $this->getDailyOrderCount(),
                'limit' => $this->limits['max_daily_orders'],
            ],
            'plan'        => $this->plan,
        ];
    }

    private function count(string $table, string $extraWhere = ''): int {
        $sql    = "SELECT COUNT(*) FROM {$table} WHERE restaurant_id = ? AND deleted_at IS NULL";
        if ($extraWhere) $sql .= " AND ({$extraWhere})";
        $stmt   = $this->db->prepare($sql);
        $stmt->execute([$this->restaurantId]);
        return (int) $stmt->fetchColumn();
    }

    private function getDailyOrderCount(): int {
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) FROM orders
             WHERE restaurant_id = ? AND DATE(created_at) = CURDATE() AND deleted_at IS NULL"
        );
        $stmt->execute([$this->restaurantId]);
        return (int) $stmt->fetchColumn();
    }
}
