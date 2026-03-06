<?php
function env(string $key, $default = null): mixed {
    static $parsed = false;
    static $values = [];

    if (!$parsed) {
        $envFile = dirname(__DIR__) . '/.env';
        if (!file_exists($envFile)) {
            throw new RuntimeException('.env file not found');
        }
        $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        foreach ($lines as $line) {
            if (str_starts_with(trim($line), '#')) continue;
            if (!str_contains($line, '=')) continue;
            [$k, $v] = explode('=', $line, 2);
            $values[trim($k)] = trim($v);
        }
        $parsed = true;
    }

    return $values[$key] ?? $default;
}
