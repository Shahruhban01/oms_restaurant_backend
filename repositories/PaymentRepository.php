<?php
require_once __DIR__ . '/../core/BaseRepository.php';

class PaymentRepository extends BaseRepository {
    protected string $table = 'payments';

    public function createPayment(array $data): int { return $this->insert($data); }

    public function findByOrderId(int $orderId): ?array {
        $stmt = $this->db->prepare(
            "SELECT * FROM payments WHERE order_id=? AND deleted_at IS NULL LIMIT 1"
        );
        $stmt->execute([$orderId]);
        return $stmt->fetch() ?: null;
    }

    public function findByRestaurantAndDate(int $restaurantId, string $date): array {
        $stmt = $this->db->prepare(
            "SELECT p.*, o.total, o.subtotal, o.table_id
             FROM payments p
             JOIN orders o ON o.id=p.order_id
             WHERE p.restaurant_id=? AND DATE(p.created_at)=? AND p.deleted_at IS NULL
             ORDER BY p.created_at DESC"
        );
        $stmt->execute([$restaurantId, $date]);
        return $stmt->fetchAll();
    }
}
