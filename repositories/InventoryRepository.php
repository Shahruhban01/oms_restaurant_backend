<?php
require_once __DIR__ . '/../core/BaseRepository.php';

class InventoryRepository extends BaseRepository {
    protected string $table = 'inventory';

    public function allByRestaurant(int $restaurantId): array {
        $stmt = $this->db->prepare(
            "SELECT * FROM inventory WHERE restaurant_id=? AND deleted_at IS NULL ORDER BY name ASC"
        );
        $stmt->execute([$restaurantId]);
        return $stmt->fetchAll();
    }

    // public function findById(int $id, bool $withTenant = true): ?array {
    //     $sql    = "SELECT * FROM inventory WHERE id=? AND deleted_at IS NULL";
    //     $params = [$id];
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

    public function create(array $data): int { return $this->insert($data); }
    public function updateById(int $id, array $data): bool { return $this->update($id, $data); }
    public function softDeleteById(int $id): bool { return $this->softDelete($id); }

    public function getLogs(int $inventoryId, int $restaurantId, int $limit = 50): array {
        $stmt = $this->db->prepare(
            "SELECT il.*, u.name as user_name
             FROM inventory_logs il
             LEFT JOIN users u ON u.id=il.created_by
             WHERE il.inventory_id=? AND il.restaurant_id=?
             ORDER BY il.created_at DESC
             LIMIT ?"
        );
        $stmt->execute([$inventoryId, $restaurantId, $limit]);
        return $stmt->fetchAll();
    }
}
