<?php
// Module owner: Liew Zheng Hao.

/**
 * TULFMS — Ownership Claim Verification and Handover Management
 * Server-side input validation with human-readable error messages.
 *
 * Author: [Your Full Name]
 * Module: BMIT3173 Integrative Programming — Module 4
 */

declare(strict_types=1);

namespace App\Core;

use DateTime;

class Validator
{
    /** @var array<string, array<int, string>> */
    private array $errors = [];

    private function __construct(
        private readonly array $data,
        private readonly array $rules
    ) {
        $this->run();
    }

    public static function make(array $data, array $rules): self
    {
        return new self($data, $rules);
    }

    public function fails(): bool
    {
        return $this->errors !== [];
    }

    /** @return array<string, array<int, string>> */
    public function errors(): array
    {
        return $this->errors;
    }

    public function firstError(): ?string
    {
        foreach ($this->errors as $messages) {
            if (isset($messages[0])) {
                return $messages[0];
            }
        }

        return null;
    }

    /** @return array<string, mixed> */
    public function validated(): array
    {
        $validated = [];

        foreach (array_keys($this->rules) as $field) {
            $value = $this->data[$field] ?? null;

            if (is_string($value)) {
                $value = trim($value);
            }

            $ruleList = $this->ruleList($this->rules[$field]);

            if (is_string($value) && $value === '' && in_array('nullable', $ruleList, true)) {
                $value = null;
            }

            $validated[$field] = $value;
        }

        return $validated;
    }

    private function run(): void
    {
        foreach ($this->rules as $field => $rules) {
            $ruleList = $this->ruleList($rules);
            $value = $this->data[$field] ?? null;
            $isEmpty = $value === null
                || (is_string($value) && trim($value) === '')
                || (is_array($value) && $value === []);

            if ($isEmpty && in_array('nullable', $ruleList, true)) {
                continue;
            }

            if (in_array('required', $ruleList, true) && $isEmpty) {
                $this->addError($field, $this->label($field) . ' is required.');
                continue;
            }

            if ($isEmpty) {
                continue;
            }

            $isNumericField = in_array('integer', $ruleList, true) || in_array('numeric', $ruleList, true);

            foreach ($ruleList as $rule) {
                if (in_array($rule, ['required', 'nullable'], true)) {
                    continue;
                }

                [$name, $parameter] = array_pad(explode(':', $rule, 2), 2, null);
                $name = strtolower(trim($name));

                $error = $this->checkRule($field, $name, $parameter, $value, $isNumericField, $ruleList);

                if ($error !== null) {
                    $this->addError($field, $error);
                    break;
                }
            }
        }
    }

    private function checkRule(
        string $field,
        string $rule,
        ?string $parameter,
        mixed $value,
        bool $isNumericField,
        array $ruleList
    ): ?string {
        $label = $this->label($field);

        return match ($rule) {
            'string' => is_string($value) ? null : $label . ' must be text.',
            'integer' => filter_var($value, FILTER_VALIDATE_INT) !== false
                ? null
                : $label . ' must be a whole number.',
            'numeric' => is_numeric($value) ? null : $label . ' must be a number.',
            'email' => filter_var((string) $value, FILTER_VALIDATE_EMAIL) !== false
                ? null
                : $label . ' must be a valid email address.',
            'min' => $this->checkMin($label, $value, (float) $parameter, $isNumericField),
            'max' => $this->checkMax($label, $value, (float) $parameter, $isNumericField),
            'in' => in_array((string) $value, array_map('trim', explode(',', (string) $parameter)), true)
                ? null
                : $label . ' must be one of: ' . str_replace(',', ', ', (string) $parameter) . '.',
            'date' => strtotime((string) $value) !== false ? null : $label . ' must be a valid date.',
            'date_format' => $this->checkDateFormat($label, (string) $value, (string) $parameter),
            'before_or_equal' => $this->checkBeforeOrEqual($label, (string) $value, (string) $parameter),
            'after_or_equal' => $this->checkAfterOrEqual($label, (string) $value, (string) $parameter),
            'phone' => preg_match('/^[0-9+\-\s()]{7,30}$/', (string) $value) === 1
                ? null
                : $label . ' must be a valid phone number.',
            'boolean' => in_array(strtolower((string) $value), ['0', '1', 'true', 'false', 'yes', 'no'], true)
                ? null
                : $label . ' must be true or false.',
            'array' => is_array($value) ? null : $label . ' must be a list.',
            'confirmed' => (string) $value === (string) ($this->data[$field . '_confirmation'] ?? '')
                ? null
                : $label . ' confirmation does not match.',
            'same' => (string) $value === (string) ($this->data[(string) $parameter] ?? '')
                ? null
                : $label . ' does not match ' . $this->label((string) $parameter) . '.',
            'regex' => preg_match((string) $parameter, (string) $value) === 1
                ? null
                : $label . ' does not meet the required format.',
            default => null,
        };
    }

    private function checkMin(string $label, mixed $value, float $minimum, bool $numeric): ?string
    {
        if ($numeric) {
            return (float) $value >= $minimum
                ? null
                : $label . ' must be at least ' . $this->number($minimum) . '.';
        }

        $length = is_array($value) ? count($value) : mb_strlen((string) $value);
        $unit = is_array($value) ? ' item(s)' : ' characters';

        return $length >= $minimum
            ? null
            : $label . ' must be at least ' . $this->number($minimum) . $unit . '.';
    }

    private function checkMax(string $label, mixed $value, float $maximum, bool $numeric): ?string
    {
        if ($numeric) {
            return (float) $value <= $maximum
                ? null
                : $label . ' may not be greater than ' . $this->number($maximum) . '.';
        }

        $length = is_array($value) ? count($value) : mb_strlen((string) $value);
        $unit = is_array($value) ? ' item(s)' : ' characters';

        return $length <= $maximum
            ? null
            : $label . ' may not exceed ' . $this->number($maximum) . $unit . '.';
    }

    private function checkDateFormat(string $label, string $value, string $format): ?string
    {
        $date = DateTime::createFromFormat($format, $value);

        return $date !== false && $date->format($format) === $value
            ? null
            : $label . ' must use the format ' . $format . '.';
    }

    private function checkBeforeOrEqual(string $label, string $value, string $target): ?string
    {
        $targetTime = $target === 'today' ? strtotime('today 23:59:59') : strtotime($target);
        $valueTime = strtotime($value);

        return $valueTime !== false && $targetTime !== false && $valueTime <= $targetTime
            ? null
            : $label . ' must be on or before ' . $target . '.';
    }

    private function checkAfterOrEqual(string $label, string $value, string $target): ?string
    {
        $targetTime = $target === 'today' ? strtotime('today 00:00:00') : strtotime($target);
        $valueTime = strtotime($value);

        return $valueTime !== false && $targetTime !== false && $valueTime >= $targetTime
            ? null
            : $label . ' must be on or after ' . $target . '.';
    }

    private function addError(string $field, string $message): void
    {
        $this->errors[$field][] = $message;
    }

    /** @return array<int, string> */
    private function ruleList(mixed $rules): array
    {
        if (is_array($rules)) {
            return array_values(array_map('strval', $rules));
        }

        return array_values(array_filter(array_map('trim', explode('|', (string) $rules))));
    }

    private function label(string $field): string
    {
        return ucfirst(str_replace('_', ' ', $field));
    }

    private function number(float $value): string
    {
        return floor($value) === $value ? (string) (int) $value : (string) $value;
    }
}
