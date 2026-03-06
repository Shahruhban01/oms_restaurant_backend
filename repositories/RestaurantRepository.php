<?php
require_once __DIR__ . '/../core/BaseRepository.php';

class RestaurantRepository extends BaseRepository {
    protected string $table = 'restaurants';

    public function findAll(bool $withTenant = false, string $orderBy = 'created_at DESC'): array {
        $stmt = $this->db->prepare(
            "SELECT r.*, 
                    (SELECT COUNT(*) FROM users u WHERE u.restaurant_id=r.id AND u.role='admin' AND u.deleted_at IS NULL) as admin_count,
                    (SELECT COUNT(*) FROM orders o WHERE o.restaurant_id=r.id AND o.deleted_at IS NULL) as total_orders
             FROM restaurants r
             WHERE r.deleted_at IS NULL
             ORDER BY {$orderBy}"
        );
        $stmt->execute();
        return $stmt->fetchAll();
    }

    // public function findById(int $id, bool $withTenant = false): ?array {
    //     $stmt = $this->db->prepare(
    //         "SELECT * FROM restaurants WHERE id = ? AND deleted_at IS NULL LIMIT 1"
    //     );
    //     $stmt->execute([$id]);
    //     return $stmt->fetch() ?: null;
    // }
    public function findById(int $id, bool $withTenant = true): ?array {
    return parent::findById($id, $withTenant);
}

    public function create(array $data): int {
        return $this->insert($data);
    }

    public function updateById(int $id, array $data): bool {
        $sets   = implode(', ', array_map(fn($c) => "{$c} = ?", array_keys($data)));
        $params = array_values($data);
        $params[] = $id;
        $stmt = $this->db->prepare(
            "UPDATE restaurants SET {$sets}, updated_at=NOW() WHERE id=? AND deleted_at IS NULL"
        );
        $stmt->execute($params);
        return $stmt->rowCount() > 0;
    }

    public function toggleActive(int $id): array {
        $this->db->prepare(
            "UPDATE restaurants SET is_active=IF(is_active=1,0,1), updated_at=NOW() WHERE id=? AND deleted_at IS NULL"
        )->execute([$id]);
        return $this->findById($id);
    }

    public function softDeleteById(int $id): bool {
        $stmt = $this->db->prepare(
            "UPDATE restaurants SET deleted_at=NOW() WHERE id=? AND deleted_at IS NULL"
        );
        $stmt->execute([$id]);
        return $stmt->rowCount() > 0;
    }
}
