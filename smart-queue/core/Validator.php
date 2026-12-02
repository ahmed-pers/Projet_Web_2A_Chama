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
            $this->errors[$field] = "$label est obligatoire.";
        }
        return $this;
    }

    public function min($field, $length, $label)
    {
        $value = $this->value($field);
        if ($value !== '' && mb_strlen($value) < $length) {
            $this->errors[$field] = "$label doit contenir au moins $length caractères.";
        }
        return $this;
    }

    public function max($field, $length, $label)
    {
        $value = $this->value($field);
        if ($value !== '' && mb_strlen($value) > $length) {
            $this->errors[$field] = "$label ne doit pas dépasser $length caractères.";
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
            $this->errors[$field] = "$label doit être un nombre entier.";
        } elseif ((int) $value < $min || (int) $value > $max) {
            $this->errors[$field] = "$label doit être compris entre $min et $max.";
        }
        return $this;
    }

    public function phone($field, $label)
    {
        $value = $this->value($field);
        if ($value !== '' && !preg_match('/^[0-9]{8}$/', $value)) {
            $this->errors[$field] = "$label doit contenir 8 chiffres (ex : 25123456).";
        }
        return $this;
    }

    public function email($field, $label)
    {
        $value = $this->value($field);
        if ($value !== '' && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
            $this->errors[$field] = "$label n'est pas une adresse email valide.";
        }
        return $this;
    }

    public function same($field, $other, $label)
    {
        if ($this->value($field) !== $this->value($other)) {
            $this->errors[$field] = "$label ne correspond pas au mot de passe.";
        }
        return $this;
    }

    public function prefix($field, $label)
    {
        $value = $this->value($field);
        if ($value !== '' && !preg_match('/^[A-Za-z]{2,4}$/', $value)) {
            $this->errors[$field] = "$label doit contenir 2 à 4 lettres (ex : CL).";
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
