<?php
/**
 * Validator Class
 * 
 * Input validation and sanitization utilities
 */

class Validator {
    
    private array $errors = [];
    private array $data = [];
    
    public function __construct(array $data) {
        $this->data = $data;
    }
    
    /**
     * Create validator instance
     */
    public static function make(array $data): self {
        return new self($data);
    }
    
    /**
     * Validate required fields
     */
    public function required(array $fields): self {
        foreach ($fields as $field) {
            if (!isset($this->data[$field]) || trim($this->data[$field]) === '') {
                $this->addError($field, ucfirst(str_replace('_', ' ', $field)) . ' is required');
            }
        }
        return $this;
    }
    
    /**
     * Validate email format
     */
    public function email(string $field): self {
        if (isset($this->data[$field]) && !empty($this->data[$field])) {
            if (!filter_var($this->data[$field], FILTER_VALIDATE_EMAIL)) {
                $this->addError($field, 'Invalid email address');
            }
        }
        return $this;
    }
    
    /**
     * Validate minimum length
     */
    public function minLength(string $field, int $min): self {
        if (isset($this->data[$field]) && strlen($this->data[$field]) < $min) {
            $this->addError($field, ucfirst(str_replace('_', ' ', $field)) . " must be at least {$min} characters");
        }
        return $this;
    }
    
    /**
     * Validate maximum length
     */
    public function maxLength(string $field, int $max): self {
        if (isset($this->data[$field]) && strlen($this->data[$field]) > $max) {
            $this->addError($field, ucfirst(str_replace('_', ' ', $field)) . " must not exceed {$max} characters");
        }
        return $this;
    }
    
    /**
     * Validate numeric value
     */
    public function numeric(string $field): self {
        if (isset($this->data[$field]) && !empty($this->data[$field])) {
            if (!is_numeric($this->data[$field])) {
                $this->addError($field, ucfirst(str_replace('_', ' ', $field)) . ' must be a number');
            }
        }
        return $this;
    }
    
    /**
     * Validate integer value
     */
    public function integer(string $field): self {
        if (isset($this->data[$field]) && !empty($this->data[$field])) {
            if (!filter_var($this->data[$field], FILTER_VALIDATE_INT)) {
                $this->addError($field, ucfirst(str_replace('_', ' ', $field)) . ' must be an integer');
            }
        }
        return $this;
    }
    
    /**
     * Validate date format
     */
    public function date(string $field, string $format = 'Y-m-d'): self {
        if (isset($this->data[$field]) && !empty($this->data[$field])) {
            $dateTime = \DateTime::createFromFormat($format, $this->data[$field]);
            if (!$dateTime || $dateTime->format($format) !== $this->data[$field]) {
                $this->addError($field, 'Invalid date format. Expected: ' . $format);
            }
        }
        return $this;
    }
    
    /**
     * Validate field matches another
     */
    public function matches(string $field, string $matchField): self {
        if (isset($this->data[$field]) && isset($this->data[$matchField])) {
            if ($this->data[$field] !== $this->data[$matchField]) {
                $this->addError($field, ucfirst(str_replace('_', ' ', $field)) . ' does not match');
            }
        }
        return $this;
    }
    
    /**
     * Validate field in array of values
     */
    public function in(string $field, array $values): self {
        if (isset($this->data[$field]) && !in_array($this->data[$field], $values, true)) {
            $this->addError($field, 'Invalid selection');
        }
        return $this;
    }
    
    /**
     * Validate URL format
     */
    public function url(string $field): self {
        if (isset($this->data[$field]) && !empty($this->data[$field])) {
            if (!filter_var($this->data[$field], FILTER_VALIDATE_URL)) {
                $this->addError($field, 'Invalid URL format');
            }
        }
        return $this;
    }
    
    /**
     * Validate alpha characters only
     */
    public function alpha(string $field): self {
        if (isset($this->data[$field]) && !empty($this->data[$field])) {
            if (!ctype_alpha($this->data[$field])) {
                $this->addError($field, 'Only alphabetic characters are allowed');
            }
        }
        return $this;
    }
    
    /**
     * Validate alphanumeric characters
     */
    public function alphanumeric(string $field): self {
        if (isset($this->data[$field]) && !empty($this->data[$field])) {
            if (!ctype_alnum($this->data[$field])) {
                $this->addError($field, 'Only alphanumeric characters are allowed');
            }
        }
        return $this;
    }
    
    /**
     * Validate file upload
     */
    public function file(string $field, array $allowedTypes = [], int $maxSize = 0): self {
        if (isset($_FILES[$field]) && $_FILES[$field]['error'] !== UPLOAD_ERR_NO_FILE) {
            $file = $_FILES[$field];
            
            if ($file['error'] !== UPLOAD_ERR_OK) {
                $this->addError($field, 'File upload error occurred');
                return $this;
            }
            
            // Check file size
            if ($maxSize > 0 && $file['size'] > $maxSize) {
                $this->addError($field, 'File size exceeds maximum allowed size');
            }
            
            // Check file type
            if (!empty($allowedTypes) && !in_array($file['type'], $allowedTypes, true)) {
                $this->addError($field, 'File type not allowed');
            }
        }
        return $this;
    }
    
    /**
     * Custom validation rule
     */
    public function rule(string $field, callable $callback, string $message): self {
        if (isset($this->data[$field])) {
            if (!$callback($this->data[$field], $this->data)) {
                $this->addError($field, $message);
            }
        }
        return $this;
    }
    
    /**
     * Add custom error
     */
    private function addError(string $field, string $message): void {
        if (!isset($this->errors[$field])) {
            $this->errors[$field] = [];
        }
        $this->errors[$field][] = $message;
    }
    
    /**
     * Check if validation passed
     */
    public function passes(): bool {
        return empty($this->errors);
    }
    
    /**
     * Check if validation failed
     */
    public function fails(): bool {
        return !empty($this->errors);
    }
    
    /**
     * Get all errors
     */
    public function errors(): array {
        return $this->errors;
    }
    
    /**
     * Get first error for a field
     */
    public function firstError(string $field): ?string {
        return $this->errors[$field][0] ?? null;
    }
    
    /**
     * Get all error messages as flat array
     */
    public function allErrors(): array {
        $messages = [];
        foreach ($this->errors as $fieldErrors) {
            $messages = array_merge($messages, $fieldErrors);
        }
        return $messages;
    }
    
    /**
     * Get validated data (sanitized)
     */
    public function validated(): array {
        $sanitized = [];
        foreach ($this->data as $key => $value) {
            if (is_string($value)) {
                $sanitized[$key] = htmlspecialchars(trim($value), ENT_QUOTES, 'UTF-8');
            } else {
                $sanitized[$key] = $value;
            }
        }
        return $sanitized;
    }
    
    /**
     * Get raw data
     */
    public function getData(): array {
        return $this->data;
    }
    
    /**
     * Get specific field value
     */
    public function get(string $field, $default = null) {
        return $this->data[$field] ?? $default;
    }
    
    /**
     * Check if field exists
     */
    public function has(string $field): bool {
        return isset($this->data[$field]);
    }
}
