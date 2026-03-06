<?php
class RateLimitMiddleware {
    public static function handle(array $payload = []): array {
        $ip      = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        $max     = (int) env('RATE_LIMIT_MAX', 60);
        $window  = (int) env('RATE_LIMIT_WINDOW', 60);
        $key     = sys_get_temp_dir() . '/rl_' . md5($ip);

        $data = file_exists($key) ? json_decode(file_get_contents($key), true) : ['count' => 0, 'start' => time()];

        if ((time() - $data['start']) > $window) {
            $data = ['count' => 0, 'start' => time()];
        }

        $data['count']++;
        file_put_contents($key, json_encode($data));

        if ($data['count'] > $max) {
            http_response_code(429);
            echo json_encode(['success' => false, 'message' => 'Too many requests']);
            exit();
        }

        return $payload;
    }
}
