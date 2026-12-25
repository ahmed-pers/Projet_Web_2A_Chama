<?php
declare(strict_types=1);

/* Shared input validation and CSRF helpers. */

function clean_input(mixed $value, bool $preserveLines = false): string
{
    $s = trim((string) $value);
    $s = str_replace("\0", '', $s);
    $s = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $s) ?? $s;

    if ($preserveLines) {
        $s = preg_replace("/\r\n?/", "\n", $s) ?? $s;
        $s = preg_replace('/\n{3,}/', "\n\n", $s) ?? $s;
        return trim($s);
    }

    $s = preg_replace('/\s+/u', ' ', $s) ?? $s;
    return trim($s);
}

function chars(string $value): int
{
    return mb_strlen($value, 'UTF-8');
}

function len_between(string $value, int $min, int $max): bool
{
    $n = chars($value);
    return $n >= $min && $n <= $max;
}

function valid_email(string $value): bool
{
    return chars($value) <= 120 && filter_var($value, FILTER_VALIDATE_EMAIL) !== false;
}

function valid_contact(string $value): bool
{
    if (valid_email($value)) {
        return true;
    }
    return (bool) preg_match('/^\+?[0-9][0-9 ().\-]{2,119}$/', $value);
}

function date_error_key(string $value, bool $allowFuture = false): string
{
    if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $value, $m)) {
        return 'bad_date';
    }
    if (!checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
        return 'bad_date';
    }
    if (!$allowFuture && $value > date('Y-m-d')) {
        return 'date_future';
    }
    return '';
}

function valid_date(string $value, bool $allowFuture = false): bool
{
    return date_error_key($value, $allowFuture) === '';
}

function one_of(string $value, array $allowed): bool
{
    return in_array($value, $allowed, true);
}

/**
 * Build a LIKE pattern with escaped wildcards.
 * Uses ! as the escape character so it is portable across MySQL/MariaDB.
 */
function like_pattern(string $value): string
{
    $value = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $value);
    return '%' . $value . '%';
}

function field_length_error(string $value, int $min, int $max, string $labelKey): string
{
    if (!len_between($value, $min, $max)) {
        return sprintf(t('field_length'), t($labelKey), $min, $max);
    }
    return '';
}

function field_max_error(string $value, int $max, string $labelKey): string
{
    if (chars($value) > $max) {
        return sprintf(t('field_max'), t($labelKey), $max);
    }
    return '';
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . h(csrf_token()) . '">';
}

function csrf_valid(): bool
{
    $sent = (string) ($_POST['csrf_token'] ?? '');
    $stored = (string) ($_SESSION['csrf_token'] ?? '');
    return $sent !== '' && $stored !== '' && hash_equals($stored, $sent);
}

function require_csrf(): void
{
    if (!csrf_valid()) {
        $_SESSION['flash_error'] = t('session_expired');
        go(item_url('home'));
    }
}

function post_action_form(
    string $action,
    int $id,
    string $labelKey,
    string $class = 'link-muted',
    array $hidden = [],
    string $confirmKey = '',
    array $query = []
): string {
    $fields = csrf_field();
    foreach ($hidden as $name => $value) {
        $fields .= '<input type="hidden" name="' . h((string) $name) . '" value="' . h((string) $value) . '">';
    }
    $confirm = $confirmKey !== '' ? ' data-confirm="' . h(t($confirmKey)) . '"' : '';
    return '<form method="post" action="' . h(item_url($action, $id, $query)) . '" class="inline-form">'
        . $fields
        . '<button type="submit" class="' . h($class) . '"' . $confirm . '>' . h(t($labelKey)) . '</button>'
        . '</form>';
}

/** Submit button associated with a separate form via HTML5 form attribute (no nested forms). */
function post_action_button(
    string $formId,
    string $labelKey,
    string $class = 'link-muted',
    string $confirmKey = ''
): string {
    $confirm = $confirmKey !== '' ? ' data-confirm="' . h(t($confirmKey)) . '"' : '';
    return '<button type="submit" form="' . h($formId) . '" class="' . h($class) . '"' . $confirm . '>'
        . h(t($labelKey)) . '</button>';
}
