<?php
declare(strict_types=1);

date_default_timezone_set('Africa/Tunis');
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function h(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function go(string $url): void
{
    header('Location: ' . $url);
    exit;
}

function item_url(string $action = 'home', int $id = 0, array $extra = []): string
{
    $params = array_merge(['action' => $action], $extra);
    if ($id > 0) {
        $params['id'] = $id;
    }
    if ($action === 'home') {
        unset($params['action']);
        if ($id <= 0) {
            $base = 'index.php';
            return $params ? $base . '?' . http_build_query($params) : $base;
        }
    }
    return 'index.php?' . http_build_query($params);
}

function current_user(): ?array { return $_SESSION['user'] ?? null; }
function is_logged_in(): bool { return current_user() !== null; }
function is_admin(): bool { return (current_user()['role'] ?? '') === 'admin'; }

function require_login(): void
{
    if (!is_logged_in()) {
        $_SESSION['flash_error'] = t('login_required');
        go(item_url('login'));
    }
}
function require_admin(): void
{
    if (!is_admin()) {
        $_SESSION['flash_error'] = t('admin_required');
        go(item_url('home'));
    }
}
function flash(string $key): string
{
    $msg = (string) ($_SESSION[$key] ?? '');
    unset($_SESSION[$key]);
    return $msg;
}
function owns_item(array $item): bool
{
    $u = current_user();
    return $u && (int) $u['user_id'] === (int) $item['user_id'];
}
function can_manage_item(array $item): bool
{
    return is_admin() || owns_item($item);
}
function e(string $key, array $values): string
{
    return h((string) ($values[$key] ?? ''));
}
