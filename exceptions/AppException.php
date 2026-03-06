<?php

class AppException extends RuntimeException {
    private int $statusCode;
    private array $context;

    public function __construct(
        string $message,
        int $statusCode = 400,
        array $context = [],
        \Throwable $previous = null
    ) {
        parent::__construct($message, $statusCode, $previous);
        $this->statusCode = $statusCode;
        $this->context    = $context;
    }

    public function getStatusCode(): int {
        return $this->statusCode;
    }

    public function getContext(): array {
        return $this->context;
    }
}
