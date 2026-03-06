<?php
require_once __DIR__ . '/../config/database.php';

abstract class BaseRepository {
    protected PDO $db;
    protected string $table;
    protected ?int $restaurantId = null;

    public function __construct() {
        $this->db = get_db();
        // Auto-inject restaurant context from global auth
        $authUser = $GLOBALS['auth_user'] ?? [];
        if (!empty($authUser['restaurant_id'])) {
            $this->restaurantId = (int) $authUser['restaurant_id'];
        }
    }

    /**
     * Set restaurant context explicitly (for SuperAdmin operations)
     */
    public function setRestaurantId(int $id): void {
        $this->restaurantId = $id;
    }

    /**
     * Enforce tenant isolation — throws if no restaurant context
     */
    protected function requireTenant(): int {
        if (!$this->restaurantId) {
            throw new RuntimeException('Tenant context not set');
        }
        return $this->restaurantId;
    }

    public function findById(int $id, bool $withTenant = true): ?array {
        $sql = "SELECT * FROM {$this->table} WHERE id = ? AND deleted_at IS NULL";
        $params = [$id];
        if ($withTenant) {
            $sql .= " AND restaurant_id = ?";
            $params[] = $this->requireTenant();
        }
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetch() ?: null;
    }

    protected function findAll(bool $withTenant = true, string $orderBy = 'created_at DESC'): array {
        $sql = "SELECT * FROM {$this->table} WHERE deleted_at IS NULL";
        $params = [];
        if ($withTenant) {
            $sql .= " AND restaurant_id = ?";
            $params[] = $this->requireTenant();
        }
        $sql .= " ORDER BY {$orderBy}";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    protected function softDelete(int $id, bool $withTenant = true): bool {
        $sql = "UPDATE {$this->table} SET deleted_at = NOW() WHERE id = ? AND deleted_at IS NULL";
        $params = [$id];
        if ($withTenant) {
            $sql .= " AND restaurant_id = ?";
            $params[] = $this->requireTenant();
        }
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->rowCount() > 0;
    }

    protected function countBy(array $conditions, bool $withTenant = true): int {
        $where  = [];
        $params = [];
        foreach ($conditions as $col => $val) {
            $where[]  = "{$col} = ?";
            $params[] = $val;
        }
        $where[] = "deleted_at IS NULL";
        if ($withTenant) {
            $where[]  = "restaurant_id = ?";
            $params[] = $this->requireTenant();
        }
        $sql  = "SELECT COUNT(*) FROM {$this->table} WHERE " . implode(' AND ', $where);
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    protected function insert(array $data): int {
        $cols     = implode(', ', array_keys($data));
        $placeholders = implode(', ', array_fill(0, count($data), '?'));
        $stmt = $this->db->prepare("INSERT INTO {$this->table} ({$cols}) VALUES ({$placeholders})");
        $stmt->execute(array_values($data));
        return (int) $this->db->lastInsertId();
    }

    protected function update(int $id, array $data, bool $withTenant = true): bool {
        $sets   = implode(', ', array_map(fn($col) => "{$col} = ?", array_keys($data)));
        $params = array_values($data);
        $sql    = "UPDATE {$this->table} SET {$sets}, updated_at = NOW() WHERE id = ? AND deleted_at IS NULL";
        $params[] = $id;
        if ($withTenant) {
            $sql .= " AND restaurant_id = ?";
            $params[] = $this->requireTenant();
        }
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->rowCount() > 0;
    }
}
