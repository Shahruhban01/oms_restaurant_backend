<?php
class CorsMiddleware {
    public static function apply(): void {
        $origin = $_SERVER['HTTP_ORIGIN'] ?? '';

        $allowed = [
            'https://restaurant-api.developerruhban.com',
            'http://localhost:3000',
            'http://localhost:5173',
            'http://127.0.0.1:3000',
            'http://127.0.0.1:5173',
        ];

        $envOrigin = env('CORS_ORIGIN', '');
        if ($envOrigin && !in_array($envOrigin, $allowed, true)) {
            $allowed[] = $envOrigin;
        }

        if (in_array($origin, $allowed, true)) {
            header('Access-Control-Allow-Origin: ' . $origin);
        } elseif (empty($origin)) {
            header('Access-Control-Allow-Origin: *');
        }
        // ← if origin not in allowed list, send NO header (browser blocks it — correct)

        header('Access-Control-Allow-Credentials: true');
        header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS, PATCH');
        header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With, Accept, Origin');
        header('Access-Control-Max-Age: 86400');

        if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
            http_response_code(204);
            exit();
        }
    }
}
