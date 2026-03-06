<?php
require_once __DIR__ . '/../exceptions/AppException.php';
require_once __DIR__ . '/../helpers/Response.php';

class GlobalExceptionHandler {
    public static function register(): void {
        set_exception_handler([self::class, 'handle']);
        set_error_handler([self::class, 'handleError']);
        register_shutdown_function([self::class, 'handleShutdown']);
    }

    public static function handle(\Throwable $e): void {
        $isProduction = env('APP_ENV', 'production') === 'production';

        if ($e instanceof AppException) {
            Response::error($e->getMessage(), $e->getStatusCode());
        }

        // Log all unexpected exceptions
        self::logException($e);

        if ($isProduction) {
            Response::error('An internal server error occurred. Please try again.', 500);
        } else {
            Response::error($e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine(), 500);
        }
    }

    public static function handleError(int $errno, string $errstr, string $errfile, int $errline): bool {
        if (!(error_reporting() & $errno)) return false;
        throw new \ErrorException($errstr, 0, $errno, $errfile, $errline);
    }

    public static function handleShutdown(): void {
        $error = error_get_last();
        if ($error && in_array($error['type'], [E_ERROR, E_CORE_ERROR, E_COMPILE_ERROR, E_PARSE])) {
            self::handle(new \ErrorException(
                $error['message'], 0, $error['type'], $error['file'], $error['line']
            ));
        }
    }

    private static function logException(\Throwable $e): void {
        $logDir  = dirname(__DIR__) . '/storage/logs';
        if (!is_dir($logDir)) @mkdir($logDir, 0750, true);
        $logFile = $logDir . '/error_' . date('Y-m-d') . '.log';
        $entry   = sprintf(
            "[%s] %s: %s in %s:%d\nStack trace:\n%s\n\n",
            date('Y-m-d H:i:s'),
            get_class($e),
            $e->getMessage(),
            $e->getFile(),
            $e->getLine(),
            $e->getTraceAsString()
        );
        @file_put_contents($logFile, $entry, FILE_APPEND | LOCK_EX);
    }
}
