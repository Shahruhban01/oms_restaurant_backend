<?php
require_once __DIR__ . '/../config/env.php';

class JWT {
    private static function base64UrlEncode(string $data): string {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    private static function base64UrlDecode(string $data): string {
        return base64_decode(strtr($data, '-_', '+/') . str_repeat('=', 3 - (3 + strlen($data)) % 4));
    }

    public static function generate(array $payload): string {
        $secret  = env('JWT_SECRET');
        $expiry  = (int) env('JWT_EXPIRY', 86400);
        $header  = self::base64UrlEncode(json_encode(['alg' => 'HS256', 'typ' => 'JWT']));
        $payload['iat'] = time();
        $payload['exp'] = time() + $expiry;
        $payloadEncoded = self::base64UrlEncode(json_encode($payload));
        $signature = self::base64UrlEncode(hash_hmac('sha256', "$header.$payloadEncoded", $secret, true));
        return "$header.$payloadEncoded.$signature";
    }

    public static function verify(string $token): array {
        $parts = explode('.', $token);
        if (count($parts) !== 3) throw new RuntimeException('Invalid token structure');

        $secret = env('JWT_SECRET');
        [$header, $payload, $signature] = $parts;
        $expectedSig = self::base64UrlEncode(hash_hmac('sha256', "$header.$payload", $secret, true));

        if (!hash_equals($expectedSig, $signature)) {
            throw new RuntimeException('Invalid token signature');
        }

        $data = json_decode(self::base64UrlDecode($payload), true);
        if (!$data || !isset($data['exp'])) throw new RuntimeException('Invalid token payload');
        if ($data['exp'] < time()) throw new RuntimeException('Token expired');

        return $data;
    }
}
