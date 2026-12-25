<?php
declare(strict_types=1);

date_default_timezone_set('Africa/Tunis');
if (session_status() === PHP_SESSION_NONE) {
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'httponly' => true,
        'secure' => $isHttps,
        'samesite' => 'Lax',
    ]);
    session_name('mybledi_session');
    session_start();

    // Idle session expiry (2 hours) with periodic regeneration for logged-in users.
    $now = time();
    if (isset($_SESSION['last_activity']) && $now - (int) $_SESSION['last_activity'] > 7200) {
        $_SESSION = [];
        session_regenerate_id(true);
    }
    if (isset($_SESSION['user']) && (!isset($_SESSION['last_regen']) || $now - (int) $_SESSION['last_regen'] > 900)) {
        session_regenerate_id(true);
        $_SESSION['last_regen'] = $now;
    }
    $_SESSION['last_activity'] = $now;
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

/** Avatar with initials fallback; never exposes private user data. */
function avatar_html(?array $user, string $class = 'avatar'): string
{
    $name = trim((string) ($user['full_name'] ?? '?'));
    $avatar = (string) ($user['avatar'] ?? '');
    if ($avatar !== '' && preg_match('/^[a-f0-9]{32}\.(jpg|png|gif|webp)$/', $avatar)) {
        return '<img class="' . h($class) . '" src="' . h(image_url($avatar)) . '" alt="' . h($name) . '" loading="lazy">';
    }
    $parts = preg_split('/\s+/u', $name) ?: [];
    $initials = '';
    foreach (array_slice($parts, 0, 2) as $part) {
        $initials .= mb_strtoupper(mb_substr($part, 0, 1, 'UTF-8'), 'UTF-8');
    }
    if ($initials === '') $initials = '?';
    return '<span class="' . h($class) . ' avatar-initials" aria-hidden="true">' . h($initials) . '</span>';
}

function verified_badge(?array $user): string
{
    if (!$user || empty($user['email_verified'])) return '';
    return '<span class="verified-badge" title="' . h(t('verified_account')) . '" aria-label="' . h(t('verified_account')) . '">&#10003;</span>';
}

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

/** Whitelisted search/filter parameters carried across detail/back links. */
function filter_params(): array
{
    $keys = ['q', 'category_id', 'type', 'location', 'brand', 'color', 'date_from', 'date_to', 'status', 'sort'];
    $params = [];
    foreach ($keys as $key) {
        $value = $_GET[$key] ?? '';
        if ($value !== '' && $value !== null) {
            $params[$key] = is_scalar($value) ? (string) $value : '';
        }
    }
    return array_filter($params, static fn($value) => $value !== '');
}

function filtered_item_url(string $action = 'home', int $id = 0, array $extra = []): string
{
    return item_url($action, $id, array_merge(filter_params(), $extra));
}

/** Preserve every active filter when moving between result pages. */
function pagination_url(int $page, string $action = 'list'): string
{
    $params = filter_params();
    $params['page'] = max(1, $page);
    return item_url($action, 0, $params);
}
