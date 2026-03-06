<?php

class IdValidator {
    /**
     * Validate that a given ID is a positive integer.
     * Prevents ID enumeration and injection attacks.
     */
    public static function validate(mixed $id): int {
        $id = filter_var($id, FILTER_VALIDATE_INT);
        if ($id === false || $id <= 0) {
            Response::error('Invalid resource identifier', 400);
        }
        return (int) $id;
    }

    /**
     * Validate and return multiple IDs from array.
     */
    public static function validateArray(array $ids): array {
        return array_map(fn($id) => self::validate($id), $ids);
    }
}
