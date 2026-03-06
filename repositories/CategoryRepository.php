<?php
class CategoryRepository extends BaseRepository {
    protected string $table = 'categories';

    // ← NO constructor needed — BaseRepository::__construct() handles get_db()

    public function allByRestaurant(int $restaurantId): array {
        $stmt = $this->db->prepare(
            "SELECT * FROM categories 
             WHERE restaurant_id = ? AND deleted_at IS NULL 
             ORDER BY sort_order ASC, name ASC"
        );
        $stmt->execute([$restaurantId]);
        return $stmt->fetchAll();
    }

    public function create(array $data): int {
        return $this->insert($data);
    }

    public function updateById(int $id, array $data): bool {
        return $this->update($id, $data);
    }

    public function softDeleteById(int $id): bool {
        return $this->softDelete($id);
    }
}
