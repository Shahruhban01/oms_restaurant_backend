<?php
class TenantMiddleware {
    public static function handle(array $payload = []): array {
        if (empty($payload['restaurant_id'])) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'No restaurant context']);
            exit();
        }

        $db   = get_db();
        $stmt = $db->prepare(
            "SELECT id, name, is_active, plan FROM restaurants WHERE id = ? LIMIT 1"
        );
        $stmt->execute([$payload['restaurant_id']]);
        $restaurant = $stmt->fetch();

        if (!$restaurant) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Restaurant not found']);
            exit();
        }

        if (!(bool) $restaurant['is_active']) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Restaurant account is suspended']);
            exit();
        }

        $payload['plan'] = $restaurant['plan']; // 'free','pro_once','pro_monthly','enterprise'
        return $payload;
    }
}
