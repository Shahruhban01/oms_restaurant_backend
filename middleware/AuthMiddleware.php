<?php
class AuthMiddleware {
    public static function handle(): array {
        $token = self::extractToken();

        if (!$token) {
            http_response_code(401);
            echo json_encode(['success' => false, 'message' => 'No token provided']);
            exit();
        }

        try {
            $payload = JWT::verify($token); // ← was JWT::decode(), now JWT::verify()
            return $payload;
        } catch (\Exception $e) {
            http_response_code(401);
            echo json_encode(['success' => false, 'message' => 'Invalid or expired token']);
            exit();
        }
    }

    private static function extractToken(): ?string {
        $checks = [
            $_SERVER['HTTP_AUTHORIZATION']          ?? '',
            $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '',
        ];

        foreach ($checks as $value) {
            if (preg_match('/Bearer\s+(.+)/i', $value, $m)) {
                return trim($m[1]);
            }
        }

        if (function_exists('getallheaders')) {
            foreach (getallheaders() as $k => $v) {
                if (strtolower($k) === 'authorization') {
                    if (preg_match('/Bearer\s+(.+)/i', $v, $m)) {
                        return trim($m[1]);
                    }
                }
            }
        }

        return null;
    }
}
