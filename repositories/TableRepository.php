<?php
require_once __DIR__ . '/../core/BaseRepository.php';

class TableRepository extends BaseRepository {
    protected string $table = 'tables';

    public function findAllByRestaurant(int $restaurantId): array {
        $stmt = $this->db->prepare(
            "SELECT t.*, 
                    (SELECT o.id FROM orders o WHERE o.table_id=t.id AND o.status NOT IN ('served','cancelled') AND o.deleted_at IS NULL LIMIT 1) as active_order_id
             FROM tables t
             WHERE t.restaurant_id=? AND t.deleted_at IS NULL
             ORDER BY t.table_number ASC"
        );
        $stmt->execute([$restaurantId]);
        return $stmt->fetchAll();
    }

    // public function findById(int $id, bool $withTenant = true): ?array {
    //     $params = [$id];
    //     $sql = "SELECT * FROM tables WHERE id=? AND deleted_at IS NULL";
    //     if ($withTenant && $this->restaurantId) {
    //         $sql .= " AND restaurant_id=?";
    //         $params[] = $this->restaurantId;
    //     }
    //     $stmt = $this->db->prepare($sql . " LIMIT 1");
    //     $stmt->execute($params);
    //     return $stmt->fetch() ?: null;
    // }
    public function findById(int $id, bool $withTenant = true): ?array {
    return parent::findById($id, $withTenant);
}

    public function create(array $data): int {
        return $this->insert($data);
    }

    public function updateById(int $id, array $data): bool {
        return $this->update($id, $data);
    }

    public function setStatus(int $id, string $status): void {
        $this->db->prepare(
            "UPDATE tables SET status=?, updated_at=NOW() WHERE id=?"
        )->execute([$status, $id]);
    }

    public function softDeleteById(int $id): bool {
        return $this->softDelete($id);
    }
}
