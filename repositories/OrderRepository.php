<?php
require_once __DIR__ . '/../core/BaseRepository.php';

class OrderRepository extends BaseRepository {
    protected string $table = 'orders';

    public function createOrder(array $data): int { return $this->insert($data); }

    // public function findById(int $id, bool $withTenant = true): ?array {
    //     $sql    = "SELECT o.*, t.table_number, u.name as waiter_name
    //                FROM orders o
    //                LEFT JOIN tables t ON t.id=o.table_id
    //                LEFT JOIN users u ON u.id=o.created_by
    //                WHERE o.id=? AND o.deleted_at IS NULL";
    //     $params = [$id];
    //     if ($withTenant && $this->restaurantId) {
    //         $sql .= " AND o.restaurant_id=?";
    //         $params[] = $this->restaurantId;
    //     }
    //     $stmt = $this->db->prepare($sql . " LIMIT 1");
    //     $stmt->execute($params);
    //     return $stmt->fetch() ?: null;
    // }
    public function findById(int $id, bool $withTenant = true): ?array {
    return parent::findById($id, $withTenant);
}

    public function findWithItems(int $id): ?array {
        $order = $this->findById($id);
        if (!$order) return null;
        $stmt = $this->db->prepare(
            "SELECT * FROM order_items WHERE order_id=? AND deleted_at IS NULL ORDER BY id ASC"
        );
        $stmt->execute([$id]);
        $order['items'] = $stmt->fetchAll();
        return $order;
    }

    public function findActiveByRestaurant(int $restaurantId): array {
        $stmt = $this->db->prepare(
            "SELECT o.*, t.table_number, u.name as waiter_name
             FROM orders o
             LEFT JOIN tables t ON t.id=o.table_id
             LEFT JOIN users u ON u.id=o.created_by
             WHERE o.restaurant_id=? AND o.status NOT IN ('served','cancelled') AND o.deleted_at IS NULL
             ORDER BY o.created_at ASC"
        );
        $stmt->execute([$restaurantId]);
        return $stmt->fetchAll();
    }

public function findKitchenOrders(int $restaurantId): array {
    // Step 1 — fetch orders
    $stmt = $this->db->prepare(
        "SELECT o.*, t.table_number
         FROM orders o
         JOIN tables t ON t.id = o.table_id
         WHERE o.restaurant_id = ? 
           AND o.status IN ('pending','preparing') 
           AND o.deleted_at IS NULL
         ORDER BY o.created_at ASC"
    );
    $stmt->execute([$restaurantId]);
    $orders = $stmt->fetchAll();

    if (empty($orders)) return [];

    // Step 2 — fetch all items for these orders in one query
    $orderIds    = array_column($orders, 'id');
    $placeholders = implode(',', array_fill(0, count($orderIds), '?'));

    $stmt = $this->db->prepare(
        "SELECT oi.id, oi.order_id, oi.name, oi.quantity, oi.notes, oi.status
         FROM order_items oi
         WHERE oi.order_id IN ({$placeholders})
           AND oi.deleted_at IS NULL
         ORDER BY oi.id ASC"
    );
    $stmt->execute($orderIds);
    $allItems = $stmt->fetchAll();

    // Step 3 — group items by order_id
    $itemsByOrder = [];
    foreach ($allItems as $item) {
        $itemsByOrder[$item['order_id']][] = $item;
    }

    // Step 4 — attach items to each order
    foreach ($orders as &$order) {
        $order['items'] = $itemsByOrder[$order['id']] ?? [];
    }

    return $orders;
}


    public function findByWaiter(int $userId, int $restaurantId, string $date): array {
        $stmt = $this->db->prepare(
            "SELECT o.*, t.table_number FROM orders o
             JOIN tables t ON t.id=o.table_id
             WHERE o.created_by=? AND o.restaurant_id=? AND DATE(o.created_at)=? AND o.deleted_at IS NULL
             ORDER BY o.created_at DESC"
        );
        $stmt->execute([$userId, $restaurantId, $date]);
        return $stmt->fetchAll();
    }

    public function findByDateRange(int $restaurantId, string $from, string $to): array {
        $stmt = $this->db->prepare(
            "SELECT o.*, t.table_number, u.name as waiter_name
             FROM orders o
             LEFT JOIN tables t ON t.id=o.table_id
             LEFT JOIN users u ON u.id=o.created_by
             WHERE o.restaurant_id=? AND DATE(o.created_at) BETWEEN ? AND ? AND o.deleted_at IS NULL
             ORDER BY o.created_at DESC"
        );
        $stmt->execute([$restaurantId, $from, $to]);
        return $stmt->fetchAll();
    }

    public function getUpdatedSince(int $restaurantId, string $since): array {
        $stmt = $this->db->prepare(
            "SELECT o.id, o.status, o.updated_at, o.total, o.payment_status
             FROM orders o
             WHERE o.restaurant_id=? AND o.updated_at > ? AND o.deleted_at IS NULL"
        );
        $stmt->execute([$restaurantId, $since]);
        return $stmt->fetchAll();
    }

    public function update(int $id, array $data, bool $withTenant = true): bool {
        return parent::update($id, $data, $withTenant);
    }
}
