<?php
require_once ROOT_PATH . '/helpers/Response.php';
require_once ROOT_PATH . '/helpers/Validator.php';
require_once ROOT_PATH . '/config/database.php';

class BaseController {
    protected array $payload = [];

    public function __construct() {}

    // ── Called by Router before action ────────────────────────────────────────
    public function setPayload(array $payload): void {
        $this->payload = $payload;
    }

    // ── Auth helpers ──────────────────────────────────────────────────────────
    protected function userId(): int {
        return (int) ($this->payload['user_id'] ?? 0);
    }

    protected function restaurantId(): int {
        return (int) ($this->payload['restaurant_id'] ?? 0);
    }

    protected function userRole(): string {
        return $this->payload['role'] ?? '';
    }

    // ── Accept multiple allowed roles ─────────────────────────────────────────
    protected function requireRole(string ...$roles): void {
        if (!in_array($this->userRole(), $roles, true)) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Forbidden: insufficient permissions']);
            exit();
        }
    }

    // ── Request helpers ───────────────────────────────────────────────────────
    protected function getBody(): array {
        static $body = null;
        if ($body === null) {
            $body = json_decode(file_get_contents('php://input'), true) ?? [];
        }
        return $body;
    }

protected function validate(array $data, array $rules): void {
    $validator = Validator::make($data, $rules);
    if ($validator->fails()) {
        http_response_code(422);
        echo json_encode(['success' => false, 'errors' => $validator->errors()]);
        exit();
    }
}

}
