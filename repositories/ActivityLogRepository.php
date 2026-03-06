<?php
require_once __DIR__ . '/../core/BaseRepository.php';

class ActivityLogRepository extends BaseRepository {
    protected string $table = 'activity_logs';

    public function findByRestaurant(int $restaurantId, int $limit = 100): array {
        $stmt = $this->db->prepare(
            "SELECT al.*, u.name as user_name, u.role as user_role
             FROM activity_logs al
             LEFT JOIN users u ON u.id=al.user_id
             WHERE al.restaurant_id=?
             ORDER BY al.created_at DESC
             LIMIT ?"
        );
        $stmt->execute([$restaurantId, $limit]);
        return $stmt->fetchAll();
    }

    public function findAllSystem(int $limit = 200): array {
        $stmt = $this->db->prepare(
            "SELECT al.*, u.name as user_name, u.role as user_role, r.name as restaurant_name
             FROM activity_logs al
             LEFT JOIN users u ON u.id=al.user_id
             LEFT JOIN restaurants r ON r.id=al.restaurant_id
             ORDER BY al.created_at DESC
             LIMIT ?"
        );
        $stmt->execute([$limit]);
        return $stmt->fetchAll();
    }
}
