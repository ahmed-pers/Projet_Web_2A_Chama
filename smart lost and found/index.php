<?php
declare(strict_types=1);

/*
 * Smart Lost & Found (mybledi).
 * Keeps existing DB/functionality working: USERS, CATEGORIES, ITEMS, MESSAGES.
 * Adds: user accounts (login/register/logout), roles (user/admin), admin backoffice.
 */

require __DIR__ . '/db.php';
require __DIR__ . '/lang.php';

header('Content-Type: text/html; charset=UTF-8');

$lang = current_lang();
$dir = lang_dir();
$action = (string) ($_GET['action'] ?? 'home');
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$error = '';
$notice = '';
$item = null;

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

function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}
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

function find_user_by_email(string $email): ?array
{
    $stmt = db()->prepare('SELECT * FROM USERS WHERE email = :email LIMIT 1');
    $stmt->execute(['email' => trim(mb_strtolower($email))]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function categories(): array
{
    return db()->query('SELECT category_id, name FROM CATEGORIES ORDER BY name')->fetchAll();
}

function get_item(int $id): ?array
{
    $sql = 'SELECT i.*, c.name AS category_name, u.full_name, u.email
            FROM ITEMS i
            JOIN CATEGORIES c ON c.category_id = i.category_id
            JOIN USERS u ON u.user_id = i.user_id
            WHERE i.item_id = :id';
    $stmt = db()->prepare($sql);
    $stmt->execute(['id' => $id]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function get_counts(): array
{
    $counts = ['total' => 0, 'lost' => 0, 'found' => 0, 'returned' => 0, 'users' => 0, 'messages' => 0];
    foreach (db()->query("SELECT type, status, COUNT(*) total FROM ITEMS GROUP BY type, status")->fetchAll() as $row) {
        $counts['total'] += (int) $row['total'];
        if (isset($counts[$row['type']])) $counts[$row['type']] += (int) $row['total'];
        if ($row['status'] === 'returned') $counts['returned'] += (int) $row['total'];
    }
    $counts['users'] = (int) db()->query('SELECT COUNT(*) FROM USERS')->fetchColumn();
    $counts['messages'] = (int) db()->query('SELECT COUNT(*) FROM MESSAGES')->fetchColumn();
    return $counts;
}

/* ---------- Logout ---------- */
if ($action === 'logout') {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
    go(item_url('home'));
}

/* ---------- Register ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'register') {
    $name = trim((string) ($_POST['full_name'] ?? ''));
    $email = trim(mb_strtolower((string) ($_POST['email'] ?? '')));
    $password = (string) ($_POST['password'] ?? '');
    $confirm = (string) ($_POST['confirm_password'] ?? '');
    if ($name === '' || $email === '' || $password === '' || $confirm === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = t('register_error');
    } elseif (strlen($password) < 6) {
        $error = t('password_short');
    } elseif ($password !== $confirm) {
        $error = t('password_mismatch');
    } else {
        $existing = find_user_by_email($email);
        if ($existing && !empty($existing['password_hash'])) {
            $error = t('email_exists');
        } elseif ($existing) {
            $stmt = db()->prepare('UPDATE USERS SET full_name=:name, password_hash=:ph WHERE user_id=:id');
            $stmt->execute(['name' => $name, 'ph' => password_hash($password, PASSWORD_DEFAULT), 'id' => $existing['user_id']]);
            $_SESSION['flash_notice'] = t('account_created');
            go(item_url('login'));
        } else {
            $stmt = db()->prepare("INSERT INTO USERS (full_name, email, password_hash, role) VALUES (:name,:email,:ph,'user')");
            $stmt->execute(['name' => $name, 'email' => $email, 'ph' => password_hash($password, PASSWORD_DEFAULT)]);
            $_SESSION['flash_notice'] = t('account_created');
            go(item_url('login'));
        }
    }
}

/* ---------- Login ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'login') {
    $email = trim(mb_strtolower((string) ($_POST['email'] ?? '')));
    $password = (string) ($_POST['password'] ?? '');
    $user = find_user_by_email($email);
    if (!$user || empty($user['password_hash']) || !password_verify($password, $user['password_hash'])) {
        $error = t('login_error');
    } else {
        $_SESSION['user'] = [
            'user_id' => (int) $user['user_id'],
            'full_name' => $user['full_name'],
            'email' => $user['email'],
            'role' => $user['role'],
        ];
        go(is_admin() ? item_url('admin') : item_url('home'));
    }
}

/* ---------- Load item ---------- */
if ($id > 0) {
    $item = get_item($id);
    if (!$item && in_array($action, ['detail', 'edit', 'delete', 'returned', 'message'], true)) {
        go(item_url('home'));
    }
}

/* ---------- Save item ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array($action, ['create', 'edit'], true)) {
    require_login();
    if ($action === 'edit' && (!$item || !can_manage_item($item))) {
        $_SESSION['flash_error'] = t('owner_only');
        go(item_url('home'));
    }
    $title = trim((string) ($_POST['title'] ?? ''));
    $type = ($_POST['type'] ?? '') === 'lost' ? 'lost' : 'found';
    $categoryId = (int) ($_POST['category_id'] ?? 0);
    $location = trim((string) ($_POST['location'] ?? ''));
    $date = trim((string) ($_POST['item_date'] ?? ''));
    $description = trim((string) ($_POST['description'] ?? ''));
    $contact = trim((string) ($_POST['contact'] ?? ''));
    $status = ($_POST['status'] ?? '') === 'returned' ? 'returned' : 'active';

    $categoryOk = false;
    if ($categoryId > 0) {
        $check = db()->prepare('SELECT COUNT(*) FROM CATEGORIES WHERE category_id = :id');
        $check->execute(['id' => $categoryId]);
        $categoryOk = (int) $check->fetchColumn() > 0;
    }

    if ($title === '' || !$categoryOk || $location === '' || $date === '' || $contact === '') {
        $error = t('required');
    } elseif (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
        $error = t('bad_date');
    } else {
        $userId = (int) current_user()['user_id'];
        if ($action === 'create') {
            $stmt = db()->prepare('INSERT INTO ITEMS
                (user_id, category_id, type, title, description, location, item_date, status, contact)
                VALUES (:user_id, :category_id, :type, :title, :description, :location, :item_date, :status, :contact)');
            $stmt->execute([
                'user_id' => $userId, 'category_id' => $categoryId, 'type' => $type, 'title' => $title,
                'description' => $description, 'location' => $location, 'item_date' => $date,
                'status' => $status, 'contact' => $contact,
            ]);
            go(item_url('detail', (int) db()->lastInsertId()));
        } else {
            $ownerId = is_admin() ? (int) $item['user_id'] : $userId;
            $stmt = db()->prepare('UPDATE ITEMS SET
                user_id = :user_id, category_id = :category_id, type = :type, title = :title,
                description = :description, location = :location, item_date = :item_date,
                status = :status, contact = :contact
                WHERE item_id = :id');
            $stmt->execute([
                'user_id' => $ownerId, 'category_id' => $categoryId, 'type' => $type, 'title' => $title,
                'description' => $description, 'location' => $location, 'item_date' => $date,
                'status' => $status, 'contact' => $contact, 'id' => $id,
            ]);
            go(item_url('detail', $id));
        }
    }
}

/* ---------- Message ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'message' && $item) {
    require_login();
    $content = trim((string) ($_POST['content'] ?? ''));
    if ($content === '') {
        $error = t('required');
    } else {
        $stmt = db()->prepare('INSERT INTO MESSAGES (item_id, sender_id, content) VALUES (:item_id, :sender_id, :content)');
        $stmt->execute(['item_id' => $id, 'sender_id' => (int) current_user()['user_id'], 'content' => $content]);
        go(item_url('detail', $id) . '&sent=1');
    }
}

/* ---------- Delete / status ---------- */
if ($action === 'delete' && $id > 0) {
    require_login();
    $target = get_item($id);
    if ($target && can_manage_item($target)) {
        db()->prepare('DELETE FROM MESSAGES WHERE item_id = :id')->execute(['id' => $id]);
        db()->prepare('DELETE FROM ITEMS WHERE item_id = :id')->execute(['id' => $id]);
    }
    go(is_admin() ? item_url('admin', 0, ['section' => 'items']) : item_url('my_items'));
}
if ($action === 'returned' && $id > 0) {
    require_login();
    $target = get_item($id);
    if ($target && can_manage_item($target)) {
        db()->prepare("UPDATE ITEMS SET status = 'returned' WHERE item_id = :id")->execute(['id' => $id]);
    }
    go(item_url('detail', $id));
}

/* ---------- Admin actions ---------- */
if ($action === 'admin_delete_user' && $id > 0) {
    require_admin();
    if ($id === (int) current_user()['user_id']) {
        $_SESSION['flash_error'] = t('cannot_delete_self');
        go(item_url('admin', 0, ['section' => 'users']));
    }
    // delete user's messages and items (and messages on their items)
    $itemIds = db()->prepare('SELECT item_id FROM ITEMS WHERE user_id = :id');
    $itemIds->execute(['id' => $id]);
    foreach ($itemIds->fetchAll() as $r) {
        db()->prepare('DELETE FROM MESSAGES WHERE item_id = :iid')->execute(['iid' => $r['item_id']]);
    }
    db()->prepare('DELETE FROM MESSAGES WHERE sender_id = :id')->execute(['id' => $id]);
    db()->prepare('DELETE FROM ITEMS WHERE user_id = :id')->execute(['id' => $id]);
    db()->prepare('DELETE FROM USERS WHERE user_id = :id')->execute(['id' => $id]);
    go(item_url('admin', 0, ['section' => 'users']));
}
if ($action === 'admin_set_role' && $id > 0) {
    require_admin();
    $role = ($_GET['role'] ?? '') === 'admin' ? 'admin' : 'user';
    if ($id !== (int) current_user()['user_id']) {
        db()->prepare('UPDATE USERS SET role = :role WHERE user_id = :id')->execute(['role' => $role, 'id' => $id]);
    }
    go(item_url('admin', 0, ['section' => 'users']));
}
if ($action === 'admin_delete_message' && $id > 0) {
    require_admin();
    db()->prepare('DELETE FROM MESSAGES WHERE message_id = :id')->execute(['id' => $id]);
    go(item_url('admin', 0, ['section' => 'messages']));
}

/* ---------- Data ---------- */
$counts = get_counts();
$items = [];
$messages = [];
$typeFilter = (string) ($_GET['type'] ?? '');
$q = trim((string) ($_GET['q'] ?? ''));
$categoryFilter = (int) ($_GET['category_id'] ?? 0);
$categories = categories();

if ($action === 'home' || $action === 'list' || $action === 'my_items' || $action === 'admin') {
    $sql = 'SELECT i.*, c.name AS category_name, u.full_name, u.email
            FROM ITEMS i
            JOIN CATEGORIES c ON c.category_id = i.category_id
            JOIN USERS u ON u.user_id = i.user_id
            WHERE 1=1';
    $params = [];
    if ($action === 'my_items') {
        require_login();
        $sql .= ' AND i.user_id = :uid';
        $params['uid'] = (int) current_user()['user_id'];
    }
    if (in_array($typeFilter, ['lost', 'found'], true)) {
        $sql .= ' AND i.type = :type';
        $params['type'] = $typeFilter;
    }
    if ($categoryFilter > 0) {
        $sql .= ' AND i.category_id = :category_id';
        $params['category_id'] = $categoryFilter;
    }
    if ($q !== '') {
        $sql .= ' AND (i.title LIKE :q OR i.location LIKE :q2 OR i.description LIKE :q3 OR c.name LIKE :q4 OR u.full_name LIKE :q5)';
        $like = '%' . $q . '%';
        $params['q'] = $like; $params['q2'] = $like; $params['q3'] = $like; $params['q4'] = $like; $params['q5'] = $like;
    }
    $sql .= ' ORDER BY i.item_date DESC, i.item_id DESC';
    if ($action === 'home') $sql .= ' LIMIT 6';
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    $items = $stmt->fetchAll();
}

if ($action === 'detail' && $item) {
    $stmt = db()->prepare('SELECT m.*, u.full_name, u.email FROM MESSAGES m JOIN USERS u ON u.user_id = m.sender_id WHERE m.item_id = :id ORDER BY m.message_id DESC');
    $stmt->execute(['id' => $id]);
    $messages = $stmt->fetchAll();
    if (isset($_GET['sent'])) $notice = t('message_sent');
}

$formValues = $_POST;
if ($action === 'edit' && $item && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    $formValues = $item;
}
if ($action === 'create' && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    $preset = (string) ($_GET['type'] ?? '');
    if (in_array($preset, ['lost', 'found'], true)) $formValues['type'] = $preset;
    $formValues['item_date'] = date('Y-m-d');
    $formValues['contact'] = current_user()['email'] ?? '';
}

function e(string $key, array $values): string
{
    return h((string) ($values[$key] ?? ''));
}

function page_start(string $title): void
{
    global $lang, $dir, $action;
    $isDark = ($_COOKIE['theme'] ?? '') === 'dark';
    $u = current_user();
    ?>
<!doctype html>
<html lang="<?= h($lang) ?>" dir="<?= h($dir) ?>" data-theme="<?= $isDark ? 'dark' : 'light' ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= h($title) ?> - <?= h(t('app_name')) ?></title>
    <link rel="icon" type="image/png" href="assets/mybledi.png">
    <script>
      (function () {
        var saved = localStorage.getItem('theme');
        if (saved === 'dark' || saved === 'light') document.documentElement.dataset.theme = saved;
      })();
    </script>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<header class="site-header">
  <div class="topbar">
    <a class="brand" href="<?= h(item_url('home')) ?>">
        <img class="brand-logo" src="assets/mybledi.png" alt="mybledi logo">
        <span class="brand-text">
            <strong><?= h(t('brand')) ?></strong>
            <small><?= h(t('slogan')) ?></small>
        </span>
    </a>

    <button class="menu-toggle" id="menuToggle" aria-label="Menu">&#9776;</button>

    <div class="nav-wrap" id="navWrap">
      <nav class="main-nav" aria-label="Main navigation">
        <a href="<?= h(item_url('home')) ?>"<?= $action === 'home' ? ' class="active"' : '' ?>><?= h(t('home')) ?></a>
        <a href="<?= h(item_url('list')) ?>"<?= $action === 'list' ? ' class="active"' : '' ?>><?= h(t('browse_items')) ?></a>
        <a href="<?= h(item_url('create', 0, ['type' => 'lost'])) ?>"<?= ($action === 'create' && (($_GET['type'] ?? '') === 'lost')) ? ' class="active"' : '' ?>><?= h(t('report_lost')) ?></a>
        <a href="<?= h(item_url('create', 0, ['type' => 'found'])) ?>"<?= ($action === 'create' && (($_GET['type'] ?? '') === 'found')) ? ' class="active"' : '' ?>><?= h(t('report_found')) ?></a>
        <?php if ($u): ?>
          <a href="<?= h(item_url('my_items')) ?>"<?= $action === 'my_items' ? ' class="active"' : '' ?>><?= h(t('my_items')) ?></a>
          <?php if (($u['role'] ?? '') === 'admin'): ?>
            <a href="<?= h(item_url('admin')) ?>"<?= $action === 'admin' ? ' class="active"' : '' ?>><?= h(t('backoffice')) ?></a>
          <?php endif; ?>
        <?php endif; ?>
      </nav>

      <div class="controls">
        <div class="lang-switch" aria-label="<?= h(t('language')) ?>">
            <a class="<?= $lang === 'en' ? 'active' : '' ?>" href="<?= h(lang_url('en')) ?>">EN</a>
            <a class="<?= $lang === 'fr' ? 'active' : '' ?>" href="<?= h(lang_url('fr')) ?>">FR</a>
            <a class="<?= $lang === 'ar' ? 'active' : '' ?>" href="<?= h(lang_url('ar')) ?>">Ã˜Â¹Ã˜Â±Ã˜Â¨Ã™Å </a>
        </div>
        <button type="button" class="theme-toggle" id="themeToggle"
            data-dark="<?= h(t('dark_mode')) ?>" data-light="<?= h(t('light_mode')) ?>">
            <?= $isDark ? h(t('light_mode')) : h(t('dark_mode')) ?>
        </button>
        <?php if ($u): ?>
          <span class="user-chip"><?= h($u['full_name']) ?></span>
          <a class="btn-small btn-outline" href="<?= h(item_url('logout')) ?>"><?= h(t('logout')) ?></a>
        <?php else: ?>
          <a class="link-muted" href="<?= h(item_url('login')) ?>"><?= h(t('login')) ?></a>
          <a class="btn-small" href="<?= h(item_url('register')) ?>"><?= h(t('register')) ?></a>
        <?php endif; ?>
      </div>
    </div>
  </div>
</header>
<main class="page-main">
<?php
}

function page_end(): void
{
    ?>
</main>
<footer class="site-footer">
  <div class="footer-inner">
    <div>
      <div class="footer-brand"><?= h(t('brand')) ?></div>
      <p><?= h(t('slogan')) ?></p>
    </div>
    <div>
      <p><?= h(t('footer')) ?></p>
      <p class="muted">Ã‚Â© <?= date('Y') ?> <?= h(t('app_name')) ?></p>
    </div>
  </div>
</footer>
<script src="assets/app.js"></script>
</body>
</html>
<?php
}

function render_item_card(array $row, bool $showManage = false): void
{
    $u = current_user();
    $canManage = $showManage && $u && (is_admin() || (int)$u['user_id'] === (int)$row['user_id']);
    ?>
    <article class="item-card">
      <div class="card-top">
        <span class="badge <?= h($row['type']) ?>"><?= h(t($row['type'])) ?></span>
        <span class="status <?= h($row['status']) ?>"><?= h(t($row['status'])) ?></span>
      </div>
      <p class="category-label"><?= h($row['category_name']) ?></p>
      <h3><a href="<?= h(item_url('detail', (int) $row['item_id'])) ?>"><?= h($row['title']) ?></a></h3>
      <p class="meta"><span>Ã°Å¸â€œÂ <?= h($row['location']) ?></span> <span>Ã°Å¸â€œâ€¦ <?= h($row['item_date']) ?></span></p>
      <p class="desc"><?= h(mb_strimwidth((string) $row['description'], 0, 110, '...')) ?></p>
      <div class="card-bottom">
        <span class="contact-mini"><?= h(t('reporter')) ?>: <?= h($row['full_name']) ?></span>
      </div>
      <div class="actions">
        <a class="btn-small" href="<?= h(item_url('detail', (int) $row['item_id'])) ?>"><?= h(t('view')) ?></a>
        <?php if ($canManage): ?>
          <a class="link-muted" href="<?= h(item_url('edit', (int) $row['item_id'])) ?>"><?= h(t('edit')) ?></a>
          <a class="danger-link" href="<?= h(item_url('delete', (int) $row['item_id'])) ?>" data-confirm="<?= h(t('confirm_delete')) ?>"><?= h(t('delete')) ?></a>
        <?php endif; ?>
      </div>
    </article>
    <?php
}
?><?php
/* ---------- Views ---------- */
$flashError = flash('flash_error');
$flashNotice = flash('flash_notice');
if ($flashError && !$error) $error = $flashError;
if ($flashNotice && !$notice) $notice = $flashNotice;

if ($action === 'home') {
    page_start(t('home'));
    ?>
    <section class="hero">
      <div class="hero-inner">
        <div class="hero-copy">
          <p class="eyebrow"><?= h(t('brand')) ?> Ã¢â‚¬Â¢ <?= h(t('slogan')) ?></p>
          <h1><?= h(t('hero_title')) ?></h1>
          <p class="hero-text"><?= h(t('hero_sub')) ?></p>
          <div class="hero-actions">
            <a class="btn" href="<?= h(item_url('create', 0, ['type' => 'lost'])) ?>"><?= h(t('report_lost')) ?></a>
            <a class="btn-secondary" href="<?= h(item_url('create', 0, ['type' => 'found'])) ?>"><?= h(t('report_found')) ?></a>
          </div>
        </div>
        <div class="hero-panel">
          <div class="hero-panel-card">
            <p class="panel-label"><?= h(t('quick_actions')) ?></p>
            <a class="panel-link" href="<?= h(item_url('list')) ?>"><span>Ã°Å¸â€Å½</span> <?= h(t('browse_items')) ?></a>
            <a class="panel-link" href="<?= h(item_url('create', 0, ['type' => 'lost'])) ?>"><span>Ã°Å¸â€œÂ£</span> <?= h(t('report_lost')) ?></a>
            <a class="panel-link" href="<?= h(item_url('create', 0, ['type' => 'found'])) ?>"><span>Ã°Å¸Â¤Â</span> <?= h(t('report_found')) ?></a>
            <?php if (!is_logged_in()): ?>
              <a class="panel-link" href="<?= h(item_url('register')) ?>"><span>Ã°Å¸â€˜Â¤</span> <?= h(t('register')) ?></a>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </section>

    <section class="section">
      <?php if ($error): ?><div class="alert error"><?= h($error) ?></div><?php endif; ?>
      <?php if ($notice): ?><div class="alert success"><?= h($notice) ?></div><?php endif; ?>
      <div class="stats-grid">
        <div class="stat-card"><span class="stat-icon">Ã°Å¸â€œâ€¹</span><div><strong><?= (int) $counts['total'] ?></strong><p><?= h(t('total')) ?></p></div></div>
        <div class="stat-card"><span class="stat-icon lost">!</span><div><strong><?= (int) $counts['lost'] ?></strong><p><?= h(t('total_lost')) ?></p></div></div>
        <div class="stat-card"><span class="stat-icon found">Ã¢Å“â€œ</span><div><strong><?= (int) $counts['found'] ?></strong><p><?= h(t('total_found')) ?></p></div></div>
        <div class="stat-card"><span class="stat-icon returned">Ã¢â€ Âº</span><div><strong><?= (int) $counts['returned'] ?></strong><p><?= h(t('total_returned')) ?></p></div></div>
      </div>
    </section>

    <section class="section">
      <div class="section-head row-between">
        <div>
          <p class="eyebrow"><?= h(t('browse_items')) ?></p>
          <h2><?= h(t('latest_title')) ?></h2>
          <p class="muted"><?= h(t('latest_sub')) ?></p>
        </div>
        <a class="btn-secondary" href="<?= h(item_url('list')) ?>"><?= h(t('browse_items')) ?></a>
      </div>
      <form class="search-bar" method="get" action="index.php">
        <input type="hidden" name="action" value="list">
        <input type="text" name="q" value="<?= h($q) ?>" placeholder="<?= h(t('search_placeholder')) ?>">
        <select name="category_id">
          <option value="0"><?= h(t('all_categories')) ?></option>
          <?php foreach ($categories as $cat): ?>
            <option value="<?= (int) $cat['category_id'] ?>" <?= $categoryFilter === (int) $cat['category_id'] ? 'selected' : '' ?>><?= h($cat['name']) ?></option>
          <?php endforeach; ?>
        </select>
        <select name="type">
          <option value=""><?= h(t('all')) ?></option>
          <option value="lost" <?= $typeFilter === 'lost' ? 'selected' : '' ?>><?= h(t('lost')) ?></option>
          <option value="found" <?= $typeFilter === 'found' ? 'selected' : '' ?>><?= h(t('found')) ?></option>
        </select>
        <button class="btn" type="submit"><?= h(t('search')) ?></button>
      </form>
      <?php if (!$items): ?>
        <div class="empty"><p><?= h(t('no_items')) ?></p></div>
      <?php else: ?>
        <div class="cards-grid">
          <?php foreach ($items as $row) render_item_card($row); ?>
        </div>
      <?php endif; ?>
    </section>

    <section class="section">
      <div class="section-head">
        <p class="eyebrow"><?= h(t('app_name')) ?></p>
        <h2><?= h(t('how_title')) ?></h2>
      </div>
      <div class="steps-grid">
        <div class="step-card"><div class="step-num">1</div><h3><?= h(t('how_1')) ?></h3><p><?= h(t('how_1b')) ?></p></div>
        <div class="step-card"><div class="step-num">2</div><h3><?= h(t('how_2')) ?></h3><p><?= h(t('how_2b')) ?></p></div>
        <div class="step-card"><div class="step-num">3</div><h3><?= h(t('how_3')) ?></h3><p><?= h(t('how_3b')) ?></p></div>
      </div>
    </section>
    <?php
    page_end();

} elseif ($action === 'list') {
    page_start(t('browse_items'));
    ?>
    <section class="section page-intro">
      <p class="eyebrow"><?= h(t('app_name')) ?></p>
      <h1><?= h(t('browse_items')) ?></h1>
      <p class="muted"><?= h(t('latest_sub')) ?></p>
    </section>
    <section class="section">
      <form class="search-bar" method="get" action="index.php">
        <input type="hidden" name="action" value="list">
        <input type="text" name="q" value="<?= h($q) ?>" placeholder="<?= h(t('search_placeholder')) ?>">
        <select name="category_id">
          <option value="0"><?= h(t('all_categories')) ?></option>
          <?php foreach ($categories as $cat): ?>
            <option value="<?= (int) $cat['category_id'] ?>" <?= $categoryFilter === (int) $cat['category_id'] ? 'selected' : '' ?>><?= h($cat['name']) ?></option>
          <?php endforeach; ?>
        </select>
        <select name="type">
          <option value=""><?= h(t('all')) ?></option>
          <option value="lost" <?= $typeFilter === 'lost' ? 'selected' : '' ?>><?= h(t('lost')) ?></option>
          <option value="found" <?= $typeFilter === 'found' ? 'selected' : '' ?>><?= h(t('found')) ?></option>
        </select>
        <button class="btn" type="submit"><?= h(t('filter')) ?></button>
      </form>
      <?php if (!$items): ?>
        <div class="empty"><p><?= h(t('no_items')) ?></p><a class="btn" href="<?= h(item_url('create')) ?>"><?= h(t('add_item')) ?></a></div>
      <?php else: ?>
        <div class="cards-grid">
          <?php foreach ($items as $row) render_item_card($row, true); ?>
        </div>
      <?php endif; ?>
    </section>
    <?php
    page_end();

} elseif ($action === 'create' || $action === 'edit') {
    require_login();
    if ($action === 'edit' && (!$item || !can_manage_item($item))) { $_SESSION['flash_error'] = t('owner_only'); go(item_url('home')); }
    page_start($action === 'create' ? t('new_item') : t('edit_item'));
    ?>
    <section class="section form-page">
      <div class="form-card">
        <p class="eyebrow"><?= h(t('brand')) ?> Ã¢â‚¬Â¢ <?= h(t('app_name')) ?></p>
        <h1><?= $action === 'create' ? h(t('new_item')) : h(t('edit_item')) ?></h1>
        <p class="muted"><?= h(t('tagline')) ?></p>
        <?php if ($error): ?><div class="alert error" role="alert"><?= h($error) ?></div><?php endif; ?>
        <form method="post" class="form" data-validate>
          <div class="form-grid">
            <label><?= h(t('title')) ?> *
              <input name="title" required value="<?= e('title', $formValues) ?>" placeholder="<?= h(t('title')) ?>">
            </label>
            <label><?= h(t('type')) ?> *
              <select name="type">
                <option value="lost" <?= ($formValues['type'] ?? 'lost') === 'lost' ? 'selected' : '' ?>><?= h(t('lost')) ?></option>
                <option value="found" <?= ($formValues['type'] ?? '') === 'found' ? 'selected' : '' ?>><?= h(t('found')) ?></option>
              </select>
            </label>
          </div>
          <div class="form-grid">
            <label><?= h(t('category')) ?> *
              <select name="category_id" required>
                <option value=""><?= h(t('choose_category')) ?></option>
                <?php foreach ($categories as $cat): ?>
                  <option value="<?= (int) $cat['category_id'] ?>" <?= (string) ($formValues['category_id'] ?? '') === (string) $cat['category_id'] ? 'selected' : '' ?>><?= h($cat['name']) ?></option>
                <?php endforeach; ?>
              </select>
            </label>
            <label><?= h(t('location')) ?> *
              <input name="location" required value="<?= e('location', $formValues) ?>" placeholder="<?= h(t('location')) ?>">
            </label>
          </div>
          <div class="form-grid">
            <label><?= h(t('date')) ?> *
              <input type="date" name="item_date" required value="<?= e('item_date', $formValues) ?>">
            </label>
            <label><?= h(t('contact')) ?> *
              <input name="contact" required value="<?= e('contact', $formValues) ?>" placeholder="<?= h(t('contact')) ?>">
            </label>
          </div>
          <label><?= h(t('description')) ?>
            <textarea name="description" rows="4" placeholder="<?= h(t('description')) ?>"><?= e('description', $formValues) ?></textarea>
          </label>
          <?php if ($action === 'edit'): ?>
            <label><?= h(t('status')) ?>
              <select name="status">
                <option value="active" <?= ($formValues['status'] ?? '') === 'active' ? 'selected' : '' ?>><?= h(t('active')) ?></option>
                <option value="returned" <?= ($formValues['status'] ?? '') === 'returned' ? 'selected' : '' ?>><?= h(t('returned')) ?></option>
              </select>
            </label>
          <?php else: ?>
            <input type="hidden" name="status" value="active">
          <?php endif; ?>
          <div class="actions">
            <button class="btn" type="submit"><?= h(t('save')) ?></button>
            <a class="btn-secondary" href="<?= h(item_url($action === 'edit' && $item ? 'detail' : 'list', $action === 'edit' && $item ? (int)$item['item_id'] : 0)) ?>"><?= h(t('cancel')) ?></a>
          </div>
        </form>
      </div>
    </section>
    <?php
    page_end();

} elseif ($action === 'detail' && $item) {
    page_start(t('details'));
    $canManage = is_logged_in() && can_manage_item($item);
    ?>
    <section class="section page-intro">
      <a class="back-link" href="<?= h(item_url('list')) ?>">Ã¢â€ Â <?= h(t('back')) ?></a>
    </section>
    <section class="section detail-layout">
      <div class="detail-card">
        <div class="card-top">
          <span class="badge <?= h($item['type']) ?>"><?= h(t($item['type'])) ?></span>
          <span class="status <?= h($item['status']) ?>"><?= h(t($item['status'])) ?></span>
        </div>
        <p class="eyebrow"><?= h($item['category_name']) ?></p>
        <h1><?= h($item['title']) ?></h1>
        <?php if ($notice): ?><div class="alert success"><?= h($notice) ?></div><?php endif; ?>
        <div class="info-grid">
          <div class="info-box"><span><?= h(t('location')) ?></span><strong><?= h($item['location']) ?></strong></div>
          <div class="info-box"><span><?= h(t('date')) ?></span><strong><?= h($item['item_date']) ?></strong></div>
          <div class="info-box"><span><?= h(t('reporter')) ?></span><strong><?= h($item['full_name']) ?></strong></div>
          <div class="info-box"><span><?= h(t('contact')) ?></span><strong><?= h($item['contact']) ?></strong></div>
        </div>
        <div class="description-box">
          <span class="label"><?= h(t('description')) ?></span>
          <p><?= nl2br(h((string) ($item['description'] ?: '-'))) ?></p>
        </div>
        <div class="actions">
          <?php if ($canManage): ?>
            <a class="btn" href="<?= h(item_url('edit', (int) $item['item_id'])) ?>"><?= h(t('edit')) ?></a>
            <?php if ($item['status'] !== 'returned'): ?>
              <a class="btn-secondary" href="<?= h(item_url('returned', (int) $item['item_id'])) ?>"><?= h(t('mark_returned')) ?></a>
            <?php endif; ?>
            <a class="danger-link" href="<?= h(item_url('delete', (int) $item['item_id'])) ?>" data-confirm="<?= h(t('confirm_delete')) ?>"><?= h(t('delete')) ?></a>
          <?php endif; ?>
        </div>
      </div>

      <div class="message-card">
        <p class="eyebrow"><?= h(t('messages')) ?></p>
        <h2><?= h(t('send_message_title')) ?></h2>
        <?php if ($error): ?><div class="alert error" role="alert"><?= h($error) ?></div><?php endif; ?>
        <?php if (!$messages): ?>
          <p class="muted"><?= h(t('no_messages')) ?></p>
        <?php else: ?>
          <div class="messages">
            <?php foreach ($messages as $msg): ?>
              <div class="message">
                <div class="message-head"><strong><?= h($msg['full_name']) ?></strong><span><?= h($msg['email']) ?></span></div>
                <p><?= nl2br(h($msg['content'])) ?></p>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>

        <?php if (is_logged_in()): ?>
          <form method="post" action="<?= h(item_url('message', (int) $item['item_id'])) ?>" class="form message-form" data-validate>
            <label><?= h(t('message')) ?> *<textarea name="content" rows="4" required placeholder="<?= h(t('message')) ?>"></textarea></label>
            <button class="btn" type="submit"><?= h(t('send_message')) ?></button>
          </form>
        <?php else: ?>
          <div class="alert" style="margin-top:16px;background:var(--bg-soft);border-color:var(--line);">
            <a href="<?= h(item_url('login')) ?>"><?= h(t('login')) ?></a> <?= h(t('login_required')) ?>
          </div>
        <?php endif; ?>
      </div>
    </section>
    <?php
    page_end();

} elseif ($action === 'login') {
    if (is_logged_in()) go(item_url('home'));
    page_start(t('login'));
    ?>
    <section class="section form-page auth-page">
      <div class="form-card auth-card">
        <p class="eyebrow"><?= h(t('brand')) ?></p>
        <h1><?= h(t('login_title')) ?></h1>
        <p class="muted"><?= h(t('login_sub')) ?></p>
        <?php if ($error): ?><div class="alert error"><?= h($error) ?></div><?php endif; ?>
        <?php if ($notice): ?><div class="alert success"><?= h($notice) ?></div><?php endif; ?>
        <form method="post" class="form" data-validate>
          <label><?= h(t('your_email')) ?> *
            <input type="email" name="email" required value="<?= e('email', $_POST) ?>" placeholder="name@example.com">
          </label>
          <label><?= h(t('password')) ?> *
            <input type="password" name="password" required placeholder="Ã¢â‚¬Â¢Ã¢â‚¬Â¢Ã¢â‚¬Â¢Ã¢â‚¬Â¢Ã¢â‚¬Â¢Ã¢â‚¬Â¢">
          </label>
          <button class="btn btn-block" type="submit"><?= h(t('login')) ?></button>
        </form>
        <p class="auth-alt"><?= h(t('no_account')) ?> <a href="<?= h(item_url('register')) ?>"><?= h(t('register')) ?></a></p>
        <div class="demo-box">
          <strong>Demo admin</strong>
          <span>admin@mybledi.tn / admin123</span>
        </div>
      </div>
    </section>
    <?php
    page_end();

} elseif ($action === 'register') {
    if (is_logged_in()) go(item_url('home'));
    page_start(t('register'));
    ?>
    <section class="section form-page auth-page">
      <div class="form-card auth-card">
        <p class="eyebrow"><?= h(t('brand')) ?></p>
        <h1><?= h(t('register_title')) ?></h1>
        <p class="muted"><?= h(t('register_sub')) ?></p>
        <?php if ($error): ?><div class="alert error"><?= h($error) ?></div><?php endif; ?>
        <form method="post" class="form" data-validate>
          <label><?= h(t('your_name')) ?> *
            <input name="full_name" required value="<?= e('full_name', $_POST) ?>" placeholder="<?= h(t('your_name')) ?>">
          </label>
          <label><?= h(t('your_email')) ?> *
            <input type="email" name="email" required value="<?= e('email', $_POST) ?>" placeholder="name@example.com">
          </label>
          <label><?= h(t('password')) ?> *
            <input type="password" name="password" required minlength="6" placeholder="Ã¢â‚¬Â¢Ã¢â‚¬Â¢Ã¢â‚¬Â¢Ã¢â‚¬Â¢Ã¢â‚¬Â¢Ã¢â‚¬Â¢">
          </label>
          <label><?= h(t('confirm_password')) ?> *
            <input type="password" name="confirm_password" required minlength="6" placeholder="Ã¢â‚¬Â¢Ã¢â‚¬Â¢Ã¢â‚¬Â¢Ã¢â‚¬Â¢Ã¢â‚¬Â¢Ã¢â‚¬Â¢">
          </label>
          <button class="btn btn-block" type="submit"><?= h(t('register')) ?></button>
        </form>
        <p class="auth-alt"><?= h(t('have_account')) ?> <a href="<?= h(item_url('login')) ?>"><?= h(t('login')) ?></a></p>
      </div>
    </section>
    <?php
    page_end();

} elseif ($action === 'my_items') {
    require_login();
    page_start(t('my_items'));
    ?>
    <section class="section page-intro">
      <p class="eyebrow"><?= h(t('profile')) ?></p>
      <h1><?= h(t('my_items')) ?></h1>
      <p class="muted"><?= h(t('my_items_sub')) ?></p>
    </section>
    <section class="section">
      <?php if (!$items): ?>
        <div class="empty"><p><?= h(t('no_my_items')) ?></p><a class="btn" href="<?= h(item_url('create')) ?>"><?= h(t('add_item')) ?></a></div>
      <?php else: ?>
        <div class="cards-grid">
          <?php foreach ($items as $row) render_item_card($row, true); ?>
        </div>
      <?php endif; ?>
    </section>
    <?php
    page_end();



} elseif ($action === 'admin') {
    require_admin();
    $section = (string) ($_GET['section'] ?? 'dashboard');
    if (!in_array($section, ['dashboard','items','users','messages'], true)) $section = 'dashboard';
    $allUsers = db()->query('SELECT user_id, full_name, email, role, created_at FROM USERS ORDER BY user_id DESC')->fetchAll();
    $allMessages = db()->query('SELECT m.message_id, m.content, m.created_at, m.item_id, i.title AS item_title, u.full_name AS sender_name, u.email AS sender_email
        FROM MESSAGES m JOIN USERS u ON u.user_id = m.sender_id JOIN ITEMS i ON i.item_id = m.item_id ORDER BY m.message_id DESC')->fetchAll();
    $isDark = ($_COOKIE['theme'] ?? '') === 'dark';
    ?>
<!doctype html>
<html lang="<?= h($lang) ?>" dir="<?= h($dir) ?>" data-theme="<?= $isDark ? 'dark' : 'light' ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= h(t('backoffice')) ?> - <?= h(t('app_name')) ?></title>
    <link rel="icon" type="image/png" href="assets/mybledi.png">
    <script>
      (function () {
        var saved = localStorage.getItem('theme');
        if (saved === 'dark' || saved === 'light') document.documentElement.dataset.theme = saved;
      })();
    </script>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body class="admin-body">
<div class="admin-shell">
  <aside class="admin-sidebar" id="adminSidebar">
    <div class="admin-sidebar-brand">
      <img class="brand-logo" src="assets/mybledi.png" alt="mybledi logo">
      <div>
        <strong><?= h(t('brand')) ?></strong>
        <span><?= h(t('backoffice')) ?></span>
      </div>
    </div>

    <nav class="admin-side-nav">
      <a class="<?= $section==='dashboard'?'active':'' ?>" href="<?= h(item_url('admin',0,['section'=>'dashboard'])) ?>"><span class="nav-ic">â–£</span> <?= h(t('dashboard')) ?></a>
      <a class="<?= $section==='items'?'active':'' ?>" href="<?= h(item_url('admin',0,['section'=>'items'])) ?>"><span class="nav-ic">â—«</span> <?= h(t('manage_items')) ?></a>
      <a class="<?= $section==='users'?'active':'' ?>" href="<?= h(item_url('admin',0,['section'=>'users'])) ?>"><span class="nav-ic">â—‰</span> <?= h(t('manage_users')) ?></a>
      <a class="<?= $section==='messages'?'active':'' ?>" href="<?= h(item_url('admin',0,['section'=>'messages'])) ?>"><span class="nav-ic">âœ‰</span> <?= h(t('manage_messages')) ?></a>
      <a href="<?= h(item_url('home')) ?>"><span class="nav-ic">â†—</span> <?= h(t('home')) ?></a>
    </nav>

    <div class="admin-side-footer">
      <div class="admin-side-user">
        <span class="muted"><?= h(t('welcome')) ?></span>
        <strong><?= h(current_user()['full_name']) ?></strong>
        <small><?= h(current_user()['email']) ?></small>
      </div>
      <a class="admin-logout" href="<?= h(item_url('logout')) ?>"><?= h(t('logout')) ?></a>
    </div>
  </aside>

  <div class="admin-main">
    <header class="admin-topbar">
      <div>
        <button class="menu-toggle admin-menu-toggle" id="adminMenuToggle" aria-label="Menu">&#9776;</button>
        <p class="eyebrow"><?= h(t('today')) ?> • <?= date('d/m/Y') ?></p>
        <h1><?= h(t('backoffice')) ?></h1>
        <p class="muted">
          <?php if ($section==='dashboard') echo h(t('dashboard'));
          elseif ($section==='items') echo h(t('manage_items'));
          elseif ($section==='users') echo h(t('manage_users'));
          else echo h(t('manage_messages')); ?>
        </p>
      </div>
      <div class="admin-topbar-actions">
        <div class="lang-switch" aria-label="<?= h(t('language')) ?>">
            <a class="<?= $lang === 'en' ? 'active' : '' ?>" href="<?= h(lang_url('en')) ?>">EN</a>
            <a class="<?= $lang === 'fr' ? 'active' : '' ?>" href="<?= h(lang_url('fr')) ?>">FR</a>
            <a class="<?= $lang === 'ar' ? 'active' : '' ?>" href="<?= h(lang_url('ar')) ?>">Ø¹Ø±Ø¨ÙŠ</a>
        </div>
        <button type="button" class="theme-toggle" id="themeToggle"
            data-dark="<?= h(t('dark_mode')) ?>" data-light="<?= h(t('light_mode')) ?>">
            <?= $isDark ? h(t('light_mode')) : h(t('dark_mode')) ?>
        </button>
      </div>
    </header>

    <main class="admin-content">
      <?php if ($error): ?><div class="alert error"><?= h($error) ?></div><?php endif; ?>
      <?php if ($notice): ?><div class="alert success"><?= h($notice) ?></div><?php endif; ?>

      <div class="stats-grid admin-stats">
        <div class="stat-card"><span class="stat-icon">ðŸ“‹</span><div><strong><?= (int)$counts['total'] ?></strong><p><?= h(t('items')) ?></p></div></div>
        <div class="stat-card"><span class="stat-icon lost">!</span><div><strong><?= (int)$counts['lost'] ?></strong><p><?= h(t('total_lost')) ?></p></div></div>
        <div class="stat-card"><span class="stat-icon found">âœ“</span><div><strong><?= (int)$counts['found'] ?></strong><p><?= h(t('total_found')) ?></p></div></div>
        <div class="stat-card"><span class="stat-icon returned">ðŸ‘¤</span><div><strong><?= (int)$counts['users'] ?></strong><p><?= h(t('users')) ?></p></div></div>
      </div>

      <?php if ($section === 'dashboard'): ?>
        <div class="panel-block">
          <div class="section-head row-between">
            <div>
              <h2><?= h(t('stats')) ?></h2>
              <p class="muted"><?= h(t('total_returned')) ?>: <strong><?= (int)$counts['returned'] ?></strong> &nbsp;|&nbsp; <?= h(t('messages')) ?>: <strong><?= (int)$counts['messages'] ?></strong></p>
            </div>
          </div>
          <div class="table-wrap">
            <table class="admin-table">
              <thead><tr><th>ID</th><th><?= h(t('title')) ?></th><th><?= h(t('type')) ?></th><th><?= h(t('status')) ?></th><th><?= h(t('reporter')) ?></th><th><?= h(t('date')) ?></th><th><?= h(t('actions')) ?></th></tr></thead>
              <tbody>
              <?php foreach (array_slice($items, 0, 8) as $row): ?>
                <tr>
                  <td><?= (int)$row['item_id'] ?></td>
                  <td><?= h($row['title']) ?></td>
                  <td><span class="badge <?= h($row['type']) ?>"><?= h(t($row['type'])) ?></span></td>
                  <td><span class="status <?= h($row['status']) ?>"><?= h(t($row['status'])) ?></span></td>
                  <td><?= h($row['full_name']) ?></td>
                  <td><?= h($row['item_date']) ?></td>
                  <td class="table-actions">
                    <a href="<?= h(item_url('detail',(int)$row['item_id'])) ?>"><?= h(t('view')) ?></a>
                    <a href="<?= h(item_url('edit',(int)$row['item_id'])) ?>"><?= h(t('edit')) ?></a>
                  </td>
                </tr>
              <?php endforeach; ?>
              <?php if (!$items): ?><tr><td colspan="7" class="muted"><?= h(t('no_items')) ?></td></tr><?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>

      <?php elseif ($section === 'items'): ?>
        <div class="panel-block">
          <div class="section-head row-between">
            <div><h2><?= h(t('manage_items')) ?></h2><p class="muted"><?= h(t('published')) ?></p></div>
          </div>
          <div class="table-wrap">
            <table class="admin-table">
              <thead><tr><th>ID</th><th><?= h(t('title')) ?></th><th><?= h(t('category')) ?></th><th><?= h(t('type')) ?></th><th><?= h(t('status')) ?></th><th><?= h(t('reporter')) ?></th><th><?= h(t('date')) ?></th><th><?= h(t('actions')) ?></th></tr></thead>
              <tbody>
              <?php foreach ($items as $row): ?>
                <tr>
                  <td><?= (int)$row['item_id'] ?></td>
                  <td><?= h($row['title']) ?></td>
                  <td><?= h($row['category_name']) ?></td>
                  <td><span class="badge <?= h($row['type']) ?>"><?= h(t($row['type'])) ?></span></td>
                  <td><span class="status <?= h($row['status']) ?>"><?= h(t($row['status'])) ?></span></td>
                  <td><?= h($row['full_name']) ?></td>
                  <td><?= h($row['item_date']) ?></td>
                  <td class="table-actions">
                    <a href="<?= h(item_url('detail',(int)$row['item_id'])) ?>"><?= h(t('view')) ?></a>
                    <a href="<?= h(item_url('edit',(int)$row['item_id'])) ?>"><?= h(t('edit')) ?></a>
                    <a class="danger-link" href="<?= h(item_url('delete',(int)$row['item_id'])) ?>" data-confirm="<?= h(t('confirm_delete')) ?>"><?= h(t('delete')) ?></a>
                  </td>
                </tr>
              <?php endforeach; ?>
              <?php if (!$items): ?><tr><td colspan="8" class="muted"><?= h(t('no_items')) ?></td></tr><?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>

      <?php elseif ($section === 'users'): ?>
        <div class="panel-block">
          <div class="section-head row-between">
            <div><h2><?= h(t('manage_users')) ?></h2><p class="muted"><?= h(t('users')) ?></p></div>
          </div>
          <div class="table-wrap">
            <table class="admin-table">
              <thead><tr><th>ID</th><th><?= h(t('your_name')) ?></th><th><?= h(t('your_email')) ?></th><th><?= h(t('role')) ?></th><th><?= h(t('created_at')) ?></th><th><?= h(t('actions')) ?></th></tr></thead>
              <tbody>
              <?php foreach ($allUsers as $u): ?>
                <tr>
                  <td><?= (int)$u['user_id'] ?></td>
                  <td><?= h($u['full_name']) ?></td>
                  <td><?= h($u['email']) ?></td>
                  <td><span class="status <?= $u['role']==='admin'?'active':'returned' ?>"><?= h($u['role']==='admin' ? 'admin' : 'user') ?></span></td>
                  <td><?= h((string)$u['created_at']) ?></td>
                  <td class="table-actions">
                    <?php if ((int)$u['user_id'] !== (int)current_user()['user_id']): ?>
                      <?php if ($u['role'] === 'admin'): ?>
                        <a href="<?= h(item_url('admin_set_role',(int)$u['user_id'],['role'=>'user'])) ?>"><?= h(t('make_user')) ?></a>
                      <?php else: ?>
                        <a href="<?= h(item_url('admin_set_role',(int)$u['user_id'],['role'=>'admin'])) ?>"><?= h(t('make_admin')) ?></a>
                      <?php endif; ?>
                      <a class="danger-link" href="<?= h(item_url('admin_delete_user',(int)$u['user_id'])) ?>" data-confirm="<?= h(t('confirm_delete_user')) ?>"><?= h(t('delete')) ?></a>
                    <?php else: ?>
                      <span class="muted">â€”</span>
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>

      <?php elseif ($section === 'messages'): ?>
        <div class="panel-block">
          <div class="section-head row-between">
            <div><h2><?= h(t('manage_messages')) ?></h2><p class="muted"><?= h(t('messages')) ?></p></div>
          </div>
          <div class="table-wrap">
            <table class="admin-table">
              <thead><tr><th>ID</th><th><?= h(t('item')) ?></th><th><?= h(t('sender')) ?></th><th><?= h(t('message')) ?></th><th><?= h(t('created_at')) ?></th><th><?= h(t('actions')) ?></th></tr></thead>
              <tbody>
              <?php foreach ($allMessages as $m): ?>
                <tr>
                  <td><?= (int)$m['message_id'] ?></td>
                  <td><a href="<?= h(item_url('detail',(int)$m['item_id'])) ?>"><?= h($m['item_title']) ?></a></td>
                  <td><?= h($m['sender_name']) ?><br><span class="muted"><?= h($m['sender_email']) ?></span></td>
                  <td><?= h(mb_strimwidth((string)$m['content'],0,80,'...')) ?></td>
                  <td><?= h((string)$m['created_at']) ?></td>
                  <td class="table-actions">
                    <a class="danger-link" href="<?= h(item_url('admin_delete_message',(int)$m['message_id'])) ?>" data-confirm="<?= h(t('confirm_delete')) ?>"><?= h(t('delete')) ?></a>
                  </td>
                </tr>
              <?php endforeach; ?>
              <?php if (!$allMessages): ?><tr><td colspan="6" class="muted"><?= h(t('no_messages')) ?></td></tr><?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      <?php endif; ?>
    </main>
  </div>
</div>
<script src="assets/app.js"></script>
</body>
</html>
<?php

} else {
    go(item_url('home'));
}
