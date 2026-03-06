<?php
require_once __DIR__ . '/../core/BaseRepository.php';

class UserRepository extends BaseRepository {
    protected string $table = 'users';

    public function findByEmail(string $email): ?array {
        $stmt = $this->db->prepare(
            "SELECT * FROM users WHERE email = ? AND deleted_at IS NULL LIMIT 1"
        );
        $stmt->execute([strtolower($email)]);
        return $stmt->fetch() ?: null;
    }

    public function findStaffByRestaurant(int $restaurantId): array {
        $stmt = $this->db->prepare(
            "SELECT id, name, email, role, is_active, created_at, updated_at
             FROM users
             WHERE restaurant_id = ? AND role IN ('waiter','kitchen','cashier')
             AND deleted_at IS NULL
             ORDER BY role, name"
        );
        $stmt->execute([$restaurantId]);
        return $stmt->fetchAll();
    }

    public function createStaff(array $data): int {
        return $this->insert($data);
    }

    public function updateById(int $id, array $data): bool {
        return $this->update($id, $data);
    }

    public function toggleActive(int $id, int $restaurantId): bool {
        $stmt = $this->db->prepare(
            "UPDATE users SET is_active = IF(is_active=1,0,1), updated_at=NOW()
             WHERE id=? AND restaurant_id=? AND deleted_at IS NULL"
        );
        $stmt->execute([$id, $restaurantId]);
        return $stmt->rowCount() > 0;
    }

    public function resetPassword(int $id, string $hash, int $restaurantId): bool {
        $stmt = $this->db->prepare(
            "UPDATE users SET password_hash=?, updated_at=NOW()
             WHERE id=? AND restaurant_id=? AND deleted_at IS NULL"
        );
        $stmt->execute([$hash, $id, $restaurantId]);
        return $stmt->rowCount() > 0;
    }

    public function softDeleteById(int $id, int $restaurantId): bool {
        return $this->softDelete($id);
    }
}
