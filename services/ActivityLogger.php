<?php
require_once __DIR__ . '/../config/database.php';

class ActivityLogger {
    public static function log(
        string $action,
        string $entity,
        ?int $entityId = null,
        ?array $metadata = null
    ): void {
        try {
            $db       = get_db();
            $authUser = $GLOBALS['auth_user'] ?? [];
            $stmt     = $db->prepare(
                'INSERT INTO activity_logs
                 (user_id, restaurant_id, action, entity, entity_id, metadata, ip_address, created_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, NOW())'
            );
            $stmt->execute([
                $authUser['user_id']       ?? null,
                $authUser['restaurant_id'] ?? null,
                $action,
                $entity,
                $entityId,
                $metadata ? json_encode($metadata) : null,
                $_SERVER['REMOTE_ADDR'] ?? null,
            ]);
        } catch (\Throwable $e) {
            // Never let logging crash the request
            @error_log('ActivityLogger failed: ' . $e->getMessage());
        }
    }
}
