<?php
class SuperAdminMiddleware {
    public static function handle(array $payload): array {
        // Payload already verified by AuthMiddleware — just check role
        $role = strtolower(trim($payload['role'] ?? ''));

        if ($role !== 'superadmin') {
            http_response_code(403);
            echo json_encode([
                'success' => false,
                'message' => 'Forbidden: superadmin access only',
            ]);
            exit();
        }

        return $payload;
    }
}
