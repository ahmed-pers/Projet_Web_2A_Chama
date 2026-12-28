<?php
declare(strict_types=1);

final class Validator
{
    private array $errors = [];
    private array $data;

    public function __construct(array $data)
    {
        $this->data = $data;
    }

    public function hasErrors(): bool
    {
        return count($this->errors) > 0;
    }

    public function getErrors(): array
    {
        return $this->errors;
    }

    public function addError(string $field, string $message): void
    {
        if (!isset($this->errors[$field])) {
            $this->errors[$field] = $message;
        }
    }

    public function getString(string $field): string
    {
        $val = $this->data[$field] ?? '';
        return is_string($val) ? trim($val) : '';
    }

    public function required(string $field, string $label): self
    {
        if ($this->getString($field) === '') {
            $this->addError($field, "Le champ « {$label} » est obligatoire.");
        }
        return $this;
    }

    public function maxLength(string $field, string $label, int $max): self
    {
        $val = $this->getString($field);
        if ($val !== '' && mb_strlen($val, 'UTF-8') > $max) {
            $this->addError($field, "Le champ « {$label} » ne doit pas dépasser {$max} caractères.");
        }
        return $this;
    }

    public function email(string $field, string $label = 'Adresse email'): self
    {
        $val = $this->getString($field);
        if ($val !== '' && filter_var($val, FILTER_VALIDATE_EMAIL) === false) {
            $this->addError($field, "{$label} invalide.");
        }
        return $this;
    }

    public function phone(string $field, string $label = 'Téléphone'): self
    {
        $val = $this->getString($field);
        if ($val !== '' && !preg_match('/^[0-9+\-\s().]{6,30}$/', $val)) {
            $this->addError($field, "Le format de « {$label} » est invalide.");
        }
        return $this;
    }

    public function inList(string $field, string $label, array $allowed): self
    {
        $val = $this->getString($field);
        if ($val !== '' && !in_array($val, $allowed, true)) {
            $this->addError($field, "La valeur sélectionnée pour « {$label} » n'est pas valide.");
        }
        return $this;
    }

    public function positiveInt(string $field, string $label, int $min = 1, ?int $max = null): self
    {
        $raw = $this->data[$field] ?? null;
        if ($raw === null || $raw === '' || filter_var($raw, FILTER_VALIDATE_INT) === false) {
            $this->addError($field, "Le champ « {$label} » doit être un nombre entier.");
            return $this;
        }
        $intVal = (int)$raw;
        if ($intVal < $min) {
            $this->addError($field, "Le champ « {$label} » doit être supérieur ou égal à {$min}.");
            return $this;
        }
        if ($max !== null && $intVal > $max) {
            $this->addError($field, "Le champ « {$label} » ne doit pas dépasser {$max}.");
        }
        return $this;
    }

    public function date(string $field, string $label = 'Date du match'): self
    {
        $val = $this->getString($field);
        if ($val === '') {
            return $this;
        }
        $dt = DateTimeImmutable::createFromFormat('Y-m-d', $val);
        if (!$dt || $dt->format('Y-m-d') !== $val) {
            $this->addError($field, "Le format de « {$label} » est invalide (AAAA-MM-JJ).");
        }
        return $this;
    }

    public function notPastDate(string $field, string $label = 'Date du match'): self
    {
        $val = $this->getString($field);
        $dt = DateTimeImmutable::createFromFormat('Y-m-d', $val);
        if ($dt && $dt->format('Y-m-d') === $val) {
            $today = new DateTimeImmutable('today');
            if ($dt < $today) {
                $this->addError($field, "{$label} ne peut pas être dans le passé.");
            }
        }
        return $this;
    }

    public function time(string $field, string $label): self
    {
        $val = $this->getString($field);
        if ($val === '') {
            return $this;
        }
        $dt = DateTimeImmutable::createFromFormat('H:i:s', $val) ?: DateTimeImmutable::createFromFormat('H:i', $val);
        if (!$dt) {
            $this->addError($field, "Le format de « {$label} » est invalide.");
        }
        return $this;
    }

    public function endTimeAfterStartTime(string $startField, string $endField): self
    {
        $startStr = $this->getString($startField);
        $endStr = $this->getString($endField);
        $startDt = DateTimeImmutable::createFromFormat('H:i:s', $startStr) ?: DateTimeImmutable::createFromFormat('H:i', $startStr);
        $endDt = DateTimeImmutable::createFromFormat('H:i:s', $endStr) ?: DateTimeImmutable::createFromFormat('H:i', $endStr);
        if ($startDt && $endDt && $endDt <= $startDt) {
            $this->addError($endField, "L'heure de fin doit être strictement supérieure à l'heure de début.");
        }
        return $this;
    }

    public function decimalRange(string $field, string $label, float $min, float $max): self
    {
        $val = $this->getString($field);
        if ($val === '') {
            return $this;
        }
        $normalized = str_replace(',', '.', $val);
        if (!is_numeric($normalized)) {
            $this->addError($field, "Le champ « {$label} » doit être une coordonnée décimale valide.");
            return $this;
        }
        $num = (float)$normalized;
        if ($num < $min || $num > $max) {
            $this->addError($field, "Le champ « {$label} » doit être compris entre {$min} et {$max}.");
        }
        return $this;
    }
}
