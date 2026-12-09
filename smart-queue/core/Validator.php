<?php
/**
 * Petite classe de validation des formulaires côté PHP.
 * Elle complète la validation JavaScript (double contrôle : client + serveur).
 */
class Validator
{
    private $data;
    private $errors = [];

    public function __construct(array $data)
    {
        $this->data = $data;
    }

    private function value($field)
    {
        return isset($this->data[$field]) ? trim((string) $this->data[$field]) : '';
    }

    public function required($field, $label)
    {
        if ($this->value($field) === '') {
            $this->errors[$field] = t('val.required', ['label' => $label]);
        }
        return $this;
    }

    public function min($field, $length, $label)
    {
        $value = $this->value($field);
        if ($value !== '' && mb_strlen($value) < $length) {
            $this->errors[$field] = t('val.min', ['label' => $label, 'min' => $length]);
        }
        return $this;
    }

    public function max($field, $length, $label)
    {
        $value = $this->value($field);
        if ($value !== '' && mb_strlen($value) > $length) {
            $this->errors[$field] = t('val.max', ['label' => $label, 'max' => $length]);
        }
        return $this;
    }

    public function integer($field, $min, $max, $label)
    {
        $value = $this->value($field);

        if ($value === '') {
            return $this;
        }

        if (!ctype_digit($value)) {
            $this->errors[$field] = t('val.integer', ['label' => $label]);
        } elseif ((int) $value < $min || (int) $value > $max) {
            $this->errors[$field] = t('val.between', ['label' => $label, 'min' => $min, 'max' => $max]);
        }
        return $this;
    }

    public function phone($field, $label)
    {
        $value = $this->value($field);
        if ($value !== '' && !preg_match('/^[0-9]{8}$/', $value)) {
            $this->errors[$field] = t('val.phone', ['label' => $label]);
        }
        return $this;
    }

    public function email($field, $label)
    {
        $value = $this->value($field);
        if ($value !== '' && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
            $this->errors[$field] = t('val.email', ['label' => $label]);
        }
        return $this;
    }

    public function same($field, $other, $label)
    {
        if ($this->value($field) !== $this->value($other)) {
            $this->errors[$field] = t('val.same', ['label' => $label]);
        }
        return $this;
    }

    public function prefix($field, $label)
    {
        $value = $this->value($field);
        if ($value !== '' && !preg_match('/^[A-Za-z]{2,4}$/', $value)) {
            $this->errors[$field] = t('val.prefix', ['label' => $label]);
        }
        return $this;
    }

    public function addError($field, $message)
    {
        $this->errors[$field] = $message;
        return $this;
    }

    public function passes()
    {
        return empty($this->errors);
    }

    public function errors()
    {
        return $this->errors;
    }
}
