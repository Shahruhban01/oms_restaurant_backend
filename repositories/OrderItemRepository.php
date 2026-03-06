<?php
require_once __DIR__ . '/../core/BaseRepository.php';

class OrderItemRepository extends BaseRepository {
    protected string $table = 'order_items';

    public function createItem(array $data): int { return $this->insert($data); }

    public function findByOrderId(int $orderId): array {
        $stmt = $this->db->prepare(
            "SELECT * FROM order_items WHERE order_id=? AND deleted_at IS NULL ORDER BY id ASC"
        );
        $stmt->execute([$orderId]);
        return $stmt->fetchAll();
    }

    public function deleteByOrderId(int $orderId, int $restaurantId): void {
        $this->db->prepare(
            "UPDATE order_items SET deleted_at=NOW() WHERE order_id=? AND restaurant_id=? AND deleted_at IS NULL"
        )->execute([$orderId, $restaurantId]);
    }

    public function updateItemStatus(int $itemId, string $status, int $restaurantId): bool {
        $stmt = $this->db->prepare(
            "UPDATE order_items SET status=?, updated_at=NOW()
             WHERE id=? AND restaurant_id=? AND deleted_at IS NULL"
        );
        $stmt->execute([$status, $itemId, $restaurantId]);
        return $stmt->rowCount() > 0;
    }
}
