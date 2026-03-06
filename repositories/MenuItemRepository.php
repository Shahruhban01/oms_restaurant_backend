<?php
class MenuItemRepository extends BaseRepository {
    protected string $table = 'menu_items';

    // ← NO constructor needed

    public function allByRestaurant(int $restaurantId, ?int $categoryId = null): array {
        $sql    = "SELECT * FROM menu_items WHERE restaurant_id = ? AND deleted_at IS NULL";
        $values = [$restaurantId];
        if ($categoryId) {
            $sql     .= " AND category_id = ?";
            $values[] = $categoryId;
        }
        $sql .= " ORDER BY sort_order ASC, name ASC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($values);
        return $stmt->fetchAll();
    }

    public function create(array $data): int {
        return $this->insert($data);
    }

    public function updateById(int $id, array $data): bool {
        return $this->update($id, $data);
    }

    public function toggleAvailability(int $id): void {
        $stmt = $this->db->prepare(
            "UPDATE menu_items SET is_available = NOT is_available, updated_at = NOW() WHERE id = ?"
        );
        $stmt->execute([$id]);
    }

    public function softDeleteById(int $id): bool {
        return $this->softDelete($id);
    }
}
