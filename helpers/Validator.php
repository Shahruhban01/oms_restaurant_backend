<?php

class Validator {
    private array $data;
    private array $errors = [];

    public function __construct(array $data) {
        $this->data = $data;
    }

    public static function make(array $data, array $rules): self {
        $v = new self($data);
        foreach ($rules as $field => $ruleStr) {
            $fieldRules = explode('|', $ruleStr);
            foreach ($fieldRules as $rule) {
                $v->applyRule($field, $rule);
            }
        }
        return $v;
    }

    private function applyRule(string $field, string $rule): void {
        $value = $this->data[$field] ?? null;

        if ($rule === 'required') {
            if ($value === null || $value === '') {
                $this->errors[$field][] = "{$field} is required";
            }
            return;
        }

        // Skip other rules if field is empty (not required)
        if ($value === null || $value === '') return;

        if ($rule === 'email') {
            if (!filter_var($value, FILTER_VALIDATE_EMAIL)) {
                $this->errors[$field][] = "{$field} must be a valid email";
            }
        } elseif (str_starts_with($rule, 'min:')) {
            $min = (int) substr($rule, 4);
            if (is_string($value) && mb_strlen($value) < $min) {
                $this->errors[$field][] = "{$field} must be at least {$min} characters";
            } elseif (is_numeric($value) && (float)$value < $min) {
                $this->errors[$field][] = "{$field} must be at least {$min}";
            }
        } elseif (str_starts_with($rule, 'max:')) {
            $max = (int) substr($rule, 4);
            if (is_string($value) && mb_strlen($value) > $max) {
                $this->errors[$field][] = "{$field} must not exceed {$max} characters";
            } elseif (is_numeric($value) && (float)$value > $max) {
                $this->errors[$field][] = "{$field} must not exceed {$max}";
            }
        } elseif (str_starts_with($rule, 'in:')) {
            $allowed = explode(',', substr($rule, 3));
            if (!in_array($value, $allowed, true)) {
                $this->errors[$field][] = "{$field} must be one of: " . implode(', ', $allowed);
            }
        } elseif ($rule === 'numeric') {
            if (!is_numeric($value)) {
                $this->errors[$field][] = "{$field} must be numeric";
            }
        } elseif ($rule === 'integer') {
            if (!filter_var($value, FILTER_VALIDATE_INT)) {
                $this->errors[$field][] = "{$field} must be an integer";
            }
        } elseif ($rule === 'boolean') {
            if (!in_array($value, [true, false, 0, 1, '0', '1'], true)) {
                $this->errors[$field][] = "{$field} must be boolean";
            }
        }
    }

    public function fails(): bool {
        return !empty($this->errors);
    }

    public function errors(): array {
        return $this->errors;
    }

    public function firstError(): string {
        foreach ($this->errors as $fieldErrors) {
            return $fieldErrors[0];
        }
        return 'Validation failed';
    }
}
