<?php
/**
 * Validator
 * Fluent validation with rules, custom messages, and error bag
 */
class Validator
{
    private array $data     = [];
    private array $rules    = [];
    private array $messages = [];
    private array $errors   = [];
    private array $validated = [];

    public function __construct(array $data, array $rules, array $messages = [])
    {
        $this->data     = $data;
        $this->rules    = $rules;
        $this->messages = $messages;
    }

    /**
     * Static factory
     */
    public static function make(array $data, array $rules, array $messages = []): self
    {
        return new self($data, $rules, $messages);
    }

    /**
     * Run validation and return true if all pass
     */
    public function validate(): bool
    {
        $this->errors    = [];
        $this->validated = [];

        foreach ($this->rules as $field => $ruleString) {
            $fieldRules = is_array($ruleString) ? $ruleString : explode('|', $ruleString);
            $value      = $this->getValue($field);

            foreach ($fieldRules as $rule) {
                [$ruleName, $ruleParam] = $this->parseRule($rule);

                $passed = $this->applyRule($ruleName, $field, $value, $ruleParam);

                if (!$passed) {
                    $this->addError($field, $ruleName, $ruleParam);
                    break; // Stop on first failure per field
                }
            }

            if (!isset($this->errors[$field])) {
                $this->validated[$field] = $value;
            }
        }

        return empty($this->errors);
    }

    public function fails(): bool
    {
        return !$this->validate();
    }

    public function errors(): array
    {
        return $this->errors;
    }

    public function firstError(string $field): ?string
    {
        return $this->errors[$field] ?? null;
    }

    public function validated(): array
    {
        return $this->validated;
    }

    // ─── Rule Engine ──────────────────────────────────────────────────────────

    private function applyRule(string $rule, string $field, mixed $value, ?string $param): bool
    {
        return match ($rule) {
            'required'       => $this->ruleRequired($value),
            'nullable'       => true,
            'sometimes'      => true,
            'string'         => is_string($value) || is_null($value),
            'numeric'        => is_numeric($value),
            'integer'        => filter_var($value, FILTER_VALIDATE_INT) !== false,
            'email'          => filter_var($value, FILTER_VALIDATE_EMAIL) !== false,
            'url'            => filter_var($value, FILTER_VALIDATE_URL) !== false,
            'boolean'        => in_array($value, [true, false, 0, 1, '0', '1'], true),
            'alpha'          => (bool) preg_match('/^[a-zA-Z]+$/', (string) $value),
            'alpha_num'      => (bool) preg_match('/^[a-zA-Z0-9]+$/', (string) $value),
            'alpha_dash'     => (bool) preg_match('/^[a-zA-Z0-9_\-]+$/', (string) $value),
            'min'            => $this->ruleMin($value, $param),
            'max'            => $this->ruleMax($value, $param),
            'between'        => $this->ruleBetween($value, $param),
            'min_length'     => strlen((string) $value) >= (int) $param,
            'max_length'     => strlen((string) $value) <= (int) $param,
            'in'             => in_array($value, explode(',', $param ?? '')),
            'not_in'         => !in_array($value, explode(',', $param ?? '')),
            'same'           => $value === $this->getValue($param ?? ''),
            'confirmed'      => $value === $this->getValue($field . '_confirmation'),
            'date'           => $this->ruleDate($value),
            'date_after'     => $this->ruleDateAfter($value, $param),
            'date_before'    => $this->ruleDateBefore($value, $param),
            'unique'         => $this->ruleUnique($value, $param, $field),
            'exists'         => $this->ruleExists($value, $param),
            'regex'          => $this->ruleRegex($value, $param),
            'phone'          => $this->rulePhone($value),
            'strong_password'=> $this->ruleStrongPassword($value),
            'file'           => isset($_FILES[$field]) && $_FILES[$field]['error'] === UPLOAD_ERR_OK,
            'image'          => $this->ruleImage($field),
            default          => true,
        };
    }

    private function ruleRequired(mixed $value): bool
    {
        if (is_null($value)) {
            return false;
        }
        if (is_string($value)) {
            return trim($value) !== '';
        }
        if (is_array($value)) {
            return !empty($value);
        }
        return true;
    }

    private function ruleMin(mixed $value, ?string $param): bool
    {
        if (is_numeric($value)) {
            return (float) $value >= (float) $param;
        }
        return strlen((string) $value) >= (int) $param;
    }

    private function ruleMax(mixed $value, ?string $param): bool
    {
        if (is_numeric($value)) {
            return (float) $value <= (float) $param;
        }
        return strlen((string) $value) <= (int) $param;
    }

    private function ruleBetween(mixed $value, ?string $param): bool
    {
        [$min, $max] = explode(',', $param ?? '0,0');
        if (is_numeric($value)) {
            return (float) $value >= (float) $min && (float) $value <= (float) $max;
        }
        $len = strlen((string) $value);
        return $len >= (int) $min && $len <= (int) $max;
    }

    private function ruleDate(mixed $value): bool
    {
        if (empty($value)) {
            return false;
        }
        $d = date_parse((string) $value);
        return $d['error_count'] === 0 && $d['warning_count'] === 0;
    }

    private function ruleDateAfter(mixed $value, ?string $param): bool
    {
        return strtotime((string) $value) > strtotime((string) $param);
    }

    private function ruleDateBefore(mixed $value, ?string $param): bool
    {
        return strtotime((string) $value) < strtotime((string) $param);
    }

    /**
     * unique:table,column,ignore_id
     */
    private function ruleUnique(mixed $value, ?string $param, string $field): bool
    {
        if (empty($param)) {
            return true;
        }
        $parts    = explode(',', $param);
        $table    = $parts[0];
        $column   = $parts[1] ?? $field;
        $ignoreId = $parts[2] ?? null;

        $sql  = "SELECT COUNT(*) AS cnt FROM `{$table}` WHERE `{$column}` = ?";
        $args = [$value];

        if ($ignoreId) {
            $sql   .= ' AND id != ?';
            $args[] = $ignoreId;
        }

        $row = Database::selectOne($sql, $args);
        return (int) ($row['cnt'] ?? 1) === 0;
    }

    /**
     * exists:table,column
     */
    private function ruleExists(mixed $value, ?string $param): bool
    {
        if (empty($param)) {
            return true;
        }
        [$table, $column] = explode(',', $param) + [null, null];
        if (!$table || !$column) {
            return true;
        }
        $row = Database::selectOne("SELECT COUNT(*) AS cnt FROM `{$table}` WHERE `{$column}` = ?", [$value]);
        return (int) ($row['cnt'] ?? 0) > 0;
    }

    private function ruleRegex(mixed $value, ?string $param): bool
    {
        return (bool) preg_match($param ?? '/.*/', (string) $value);
    }

    private function rulePhone(mixed $value): bool
    {
        // Supports international and local Rwandan formats
        return (bool) preg_match('/^\+?[\d\s\-\(\)]{7,20}$/', (string) $value);
    }

    private function ruleStrongPassword(mixed $value): bool
    {
        // Min 8 chars, at least 1 uppercase, 1 lowercase, 1 digit, 1 special char
        return (bool) preg_match(
            '/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[\W_]).{8,}$/',
            (string) $value
        );
    }

    private function ruleImage(string $field): bool
    {
        if (!isset($_FILES[$field]) || $_FILES[$field]['error'] !== UPLOAD_ERR_OK) {
            return false;
        }
        $ext  = strtolower(pathinfo($_FILES[$field]['name'], PATHINFO_EXTENSION));
        $mime = mime_content_type($_FILES[$field]['tmp_name']);
        return in_array($ext, ALLOWED_IMAGES) && str_starts_with($mime, 'image/');
    }

    // ─── Error Messages ───────────────────────────────────────────────────────

    private function addError(string $field, string $rule, ?string $param): void
    {
        $customKey = "{$field}.{$rule}";

        if (isset($this->messages[$customKey])) {
            $this->errors[$field] = $this->messages[$customKey];
            return;
        }

        if (isset($this->messages[$field])) {
            $this->errors[$field] = $this->messages[$field];
            return;
        }

        $label = ucwords(str_replace('_', ' ', $field));
        $this->errors[$field] = $this->defaultMessage($rule, $label, $param);
    }

    private function defaultMessage(string $rule, string $field, ?string $param): string
    {
        return match ($rule) {
            'required'        => "{$field} is required.",
            'string'          => "{$field} must be a string.",
            'numeric'         => "{$field} must be a number.",
            'integer'         => "{$field} must be an integer.",
            'email'           => "{$field} must be a valid email address.",
            'url'             => "{$field} must be a valid URL.",
            'boolean'         => "{$field} must be true or false.",
            'alpha'           => "{$field} may only contain letters.",
            'alpha_num'       => "{$field} may only contain letters and numbers.",
            'alpha_dash'      => "{$field} may only contain letters, numbers, dashes, and underscores.",
            'min'             => is_numeric($param) ? "{$field} must be at least {$param}." : "{$field} must be at least {$param} characters.",
            'max'             => is_numeric($param) ? "{$field} may not be greater than {$param}." : "{$field} may not exceed {$param} characters.",
            'min_length'      => "{$field} must be at least {$param} characters.",
            'max_length'      => "{$field} may not exceed {$param} characters.",
            'between'         => "{$field} must be between {$param}.",
            'in'              => "{$field} is not a valid option.",
            'not_in'          => "{$field} is not a valid option.",
            'same'            => "{$field} must match {$param}.",
            'confirmed'       => "{$field} confirmation does not match.",
            'date'            => "{$field} must be a valid date.",
            'date_after'      => "{$field} must be after {$param}.",
            'date_before'     => "{$field} must be before {$param}.",
            'unique'          => "{$field} is already taken.",
            'exists'          => "{$field} does not exist.",
            'phone'           => "{$field} must be a valid phone number.",
            'strong_password' => "{$field} must be at least 8 characters and include uppercase, lowercase, number, and special character.",
            'file'            => "{$field} must be a valid file.",
            'image'           => "{$field} must be a valid image (jpg, png, gif, webp).",
            default           => "{$field} is invalid.",
        };
    }

    // ─── Helpers ──────────────────────────────────────────────────────────────

    private function getValue(string $field): mixed
    {
        // Support dot notation: address.city
        $keys  = explode('.', $field);
        $value = $this->data;

        foreach ($keys as $key) {
            if (is_array($value) && array_key_exists($key, $value)) {
                $value = $value[$key];
            } else {
                return null;
            }
        }

        return $value;
    }

    private function parseRule(string $rule): array
    {
        if (strpos($rule, ':') !== false) {
            [$name, $param] = explode(':', $rule, 2);
            return [$name, $param];
        }
        return [$rule, null];
    }
}
