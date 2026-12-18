<?php

declare(strict_types=1);

namespace App\Core;

class Validator
{
    /**
     * Validate $data against $rules.
     *
     * @param  array<string, mixed> $data
     * @param  array<string, string> $rules e.g. ['name' => 'required|max:255', 'email' => 'required|email|unique:users,email']
     * @return array<string, string> field => first error message
     */
    public static function validate(array $data, array $rules): array
    {
        $errors = [];

        foreach ($rules as $field => $ruleString) {
            $rulesList = array_map('trim', explode('|', (string) $ruleString));
            $value = $data[$field] ?? null;

            foreach ($rulesList as $rule) {
                $name = $rule;
                $param = null;

                if (str_contains($rule, ':')) {
                    [$name, $param] = explode(':', $rule, 2);
                }

                $message = self::check($field, $value, $name, $param, $data);
                if ($message !== null) {
                    $errors[$field] = $message;
                    break;
                }
            }
        }

        return $errors;
    }

    private static function check(string $field, mixed $value, string $rule, ?string $param, array $data): ?string
    {
        $label = ucfirst(str_replace(['_', '-'], ' ', $field));

        switch ($rule) {
            case 'required':
                if (self::blank($value)) {
                    return "The $label field is required.";
                }
                break;

            case 'email':
                if (!self::blank($value) && !filter_var((string) $value, FILTER_VALIDATE_EMAIL)) {
                    return "The $label must be a valid email address.";
                }
                break;

            case 'min':
                if (!self::blank($value) && mb_strlen((string) $value) < (int) $param) {
                    return "The $label must be at least $param characters.";
                }
                break;

            case 'max':
                if (!self::blank($value) && mb_strlen((string) $value) > (int) $param) {
                    return "The $label must not exceed $param characters.";
                }
                break;

            case 'numeric':
                if (!self::blank($value) && !is_numeric($value)) {
                    return "The $label must be a number.";
                }
                break;

            case 'integer':
                if (!self::blank($value) && !preg_match('/^-?\d+$/', (string) $value)) {
                    return "The $label must be an integer.";
                }
                break;

            case 'gte':
                if (!self::blank($value) && (float) $value < (float) $param) {
                    return "The $label must be at least $param.";
                }
                break;

            case 'lte':
                if (!self::blank($value) && (float) $value > (float) $param) {
                    return "The $label must not exceed $param.";
                }
                break;

            case 'in':
                $allowed = array_map('trim', explode(',', (string) $param));
                if (!self::blank($value) && !in_array((string) $value, $allowed, true)) {
                    return "The selected $label is invalid.";
                }
                break;

            case 'confirmed':
                if ($value !== ($data[$field . '_confirmation'] ?? null)) {
                    return "The $label confirmation does not match.";
                }
                break;

            case 'unique':
                [$table, $column] = array_pad(explode(',', (string) $param), 2, null);
                $column = $column ?: 'id';
                if (self::blank($value)) {
                    break;
                }
                $id = $data['id'] ?? null;
                if ($id !== null) {
                    $exists = Database::fetch("SELECT 1 FROM `$table` WHERE `$column` = ? AND `id` != ?", [(string) $value, (int) $id]);
                } else {
                    $exists = Database::fetch("SELECT 1 FROM `$table` WHERE `$column` = ?", [(string) $value]);
                }
                if ($exists) {
                    return "The $label has already been taken.";
                }
                break;

            case 'exists':
                [$table, $column] = array_pad(explode(',', (string) $param), 2, null);
                $column = $column ?: 'id';
                if (!self::blank($value)) {
                    $exists = Database::fetch("SELECT 1 FROM `$table` WHERE `$column` = ?", [(string) $value]);
                    if (!$exists) {
                        return "The selected $label is invalid.";
                    }
                }
                break;

            case 'boolean':
                if (!self::blank($value) && !in_array($value, [0, 1, '0', '1', true, false, 'on'], true)) {
                    return "The $label field is invalid.";
                }
                break;

            case 'date':
                if (!self::blank($value) && !strtotime((string) $value)) {
                    return "The $label must be a valid date.";
                }
                break;
        }

        return null;
    }

    private static function blank(mixed $value): bool
    {
        return $value === null || $value === '' || (is_array($value) && count($value) === 0);
    }
}
