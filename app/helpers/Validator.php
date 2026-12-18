<?php
declare(strict_types=1);

/**
 * Input Validation Helper
 * Rule syntax: 'required|email|min:6|max:120|in:veg,nonveg,egg'
 */
final class Validator
{
    private array $data;
    private array $errors = [];

    public function __construct(array $data)
    {
        $this->data = $data;
    }

    public static function make(array $data, array $rules, array $labels = []): self
    {
        $validator = new self($data);
        $validator->validate($rules, $labels);
        return $validator;
    }

    public function validate(array $rules, array $labels = []): bool
    {
        $this->errors = [];

        foreach ($rules as $field => $ruleSpec) {
            $ruleList = is_array($ruleSpec) ? $ruleSpec : explode('|', (string) $ruleSpec);
            $label    = $labels[$field] ?? ucfirst(str_replace('_', ' ', (string) $field));
            $value    = $this->data[$field] ?? null;

            $isEmpty = $value === null || (is_string($value) && trim($value) === '') || (is_array($value) && count($value) === 0);

            foreach ($ruleList as $rule) {
                $parts = explode(':', (string) $rule, 2);
                $name  = trim($parts[0]);
                $param = $parts[1] ?? null;

                if ($name === 'nullable' || $name === '') {
                    continue;
                }

                if ($name === 'required') {
                    if ($isEmpty) {
                        $this->addError($field, "{$label} is required.");
                        break;
                    }
                    continue;
                }

                // Skip optional rules if field is empty
                if ($isEmpty) {
                    continue;
                }

                $this->applyRule($field, $label, $value, $name, $param);
            }
        }

        return $this->passes();
    }

    private function applyRule(string $field, string $label, mixed $value, string $name, ?string $param): void
    {
        $str = is_scalar($value) ? trim((string) $value) : '';

        switch ($name) {
            case 'email':
                if (!filter_var($str, FILTER_VALIDATE_EMAIL)) {
                    $this->addError($field, "{$label} must be a valid email address.");
                }
                break;

            case 'min':
                $min = (int) $param;
                if (mb_strlen($str, 'UTF-8') < $min) {
                    $this->addError($field, "{$label} must be at least {$min} characters.");
                }
                break;

            case 'max':
                $max = (int) $param;
                if (mb_strlen($str, 'UTF-8') > $max) {
                    $this->addError($field, "{$label} must not exceed {$max} characters.");
                }
                break;

            case 'numeric':
                if (!is_numeric($str)) {
                    $this->addError($field, "{$label} must be a number.");
                }
                break;

            case 'min_val':
                if (!is_numeric($str) || (float) $str < (float) $param) {
                    $this->addError($field, "{$label} must be at least {$param}.");
                }
                break;

            case 'max_val':
                if (!is_numeric($str) || (float) $str > (float) $param) {
                    $this->addError($field, "{$label} must not exceed {$param}.");
                }
                break;

            case 'integer':
                if (filter_var($str, FILTER_VALIDATE_INT) === false) {
                    $this->addError($field, "{$label} must be a whole number.");
                }
                break;

            case 'in':
                $allowed = array_map('trim', explode(',', (string) $param));
                if (!in_array($str, $allowed, true)) {
                    $this->addError($field, "{$label} contains an invalid selection.");
                }
                break;

            case 'url':
                if (!filter_var($str, FILTER_VALIDATE_URL)) {
                    $this->addError($field, "{$label} must be a valid URL.");
                }
                break;

            case 'phone':
                if (!preg_match('/^[+\d\s\-()]{7,20}$/', $str)) {
                    $this->addError($field, "{$label} must be a valid phone number.");
                }
                break;

            case 'slug':
                if (!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $str)) {
                    $this->addError($field, "{$label} may only contain lowercase letters, numbers, and hyphens.");
                }
                break;

            case 'hex_color':
                if (!preg_match('/^#[0-9a-fA-F]{6}$/', $str)) {
                    $this->addError($field, "{$label} must be a valid hex color (e.g. #0F5C4D).");
                }
                break;

            case 'confirmed':
                $confirmField = $field . '_confirmation';
                $confirmValue = $this->data[$confirmField] ?? null;
                if ($value !== $confirmValue) {
                    $this->addError($field, "{$label} confirmation does not match.");
                }
                break;
        }
    }

    private function addError(string $field, string $message): void
    {
        if (!isset($this->errors[$field])) {
            $this->errors[$field] = $message;
        }
    }

    public function passes(): bool
    {
        return count($this->errors) === 0;
    }

    public function fails(): bool
    {
        return !$this->passes();
    }

    public function errors(): array
    {
        return $this->errors;
    }

    public function firstError(): ?string
    {
        if (empty($this->errors)) {
            return null;
        }
        return reset($this->errors);
    }
}
