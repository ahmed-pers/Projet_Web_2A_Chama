<?php

require_once __DIR__ . '/Translator.php';

class Validator
{
    private array $data;
    private array $errors = [];

    public function __construct(array $data)
    {
        $this->data = $data;
    }

    public function errors(): array
    {
        return $this->errors;
    }

    public function passes(): bool
    {
        return $this->errors === [];
    }

    public function addError(string $field, string $key): void
    {
        if (!isset($this->errors[$field])) {
            $this->errors[$field] = Translator::get($key);
        }
    }

    private function value(string $field): string
    {
        return trim((string) ($this->data[$field] ?? ''));
    }

    private function filled(string $field): bool
    {
        return $this->value($field) !== '';
    }

    public function required(string $field): self
    {
        if (!$this->filled($field)) {
            $this->addError($field, 'err_required');
        }
        return $this;
    }

    public function name(string $field, int $min = 2, int $max = 50): self
    {
        $value = $this->value($field);
        if ($value === '') {
            return $this;
        }
        if (!preg_match("/^[\p{L}][\p{L}\s'\-]*$/u", $value)) {
            $this->addError($field, 'err_letters_only');
        } else {
            $this->length($field, $min, $max);
        }
        return $this;
    }

    public function length(string $field, int $min, int $max): self
    {
        $value = $this->value($field);
        if ($value === '') {
            return $this;
        }
        $len = mb_strlen($value);
        if ($len < $min) {
            $this->addError($field, 'err_too_short');
        } elseif ($len > $max) {
            $this->addError($field, 'err_too_long');
        }
        return $this;
    }

    public function email(string $field): self
    {
        $value = $this->value($field);
        if ($value !== '' && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
            $this->addError($field, 'err_email');
        }
        return $this;
    }

    public function phone(string $field): self
    {
        $value = preg_replace('/[\s.\-]/', '', $this->value($field));
        if ($value !== '' && !preg_match('/^\+?[0-9]{8,15}$/', $value)) {
            $this->addError($field, 'err_phone');
        }
        return $this;
    }

    public function integerBetween(string $field, int $min, int $max): self
    {
        $value = $this->value($field);
        if ($value === '') {
            return $this;
        }
        if (!preg_match('/^[0-9]+$/', $value) || (int) $value < $min || (int) $value > $max) {
            $this->addError($field, 'err_age_range');
        }
        return $this;
    }

    public function in(string $field, array $allowed): self
    {
        $value = $this->value($field);
        if ($value !== '' && !in_array($value, $allowed, true)) {
            $this->addError($field, 'err_choice');
        }
        return $this;
    }

    public function date(string $field, bool $notPast = true): self
    {
        $value = $this->value($field);
        if ($value === '') {
            return $this;
        }
        $date = DateTime::createFromFormat('!Y-m-d', $value);
        if ($date === false || $date->format('Y-m-d') !== $value) {
            $this->addError($field, 'err_date');
        } elseif ($notPast && $value < date('Y-m-d')) {
            $this->addError($field, 'err_date_past');
        }
        return $this;
    }

    public function time(string $field): self
    {
        $value = $this->value($field);
        if ($value !== '' && !preg_match('/^([01][0-9]|2[0-3]):[0-5][0-9](:[0-5][0-9])?$/', $value)) {
            $this->addError($field, 'err_time');
        }
        return $this;
    }

    public function hexColor(string $field): self
    {
        if (!preg_match('/^#[0-9a-fA-F]{6}$/', $this->value($field))) {
            $this->addError($field, 'err_color');
        }
        return $this;
    }
}

if (!function_exists('fieldError')) {
    function fieldError(array $errors, string $field): string
    {
        if (!isset($errors[$field])) {
            return '';
        }
        return '<span class="field-error">' . htmlspecialchars($errors[$field], ENT_QUOTES, 'UTF-8') . '</span>';
    }

    function fieldClass(array $errors, string $field): string
    {
        return isset($errors[$field]) ? ' class="has-error"' : '';
    }
}
