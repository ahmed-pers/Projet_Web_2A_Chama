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
      <a class="<?= $section==='dashboard'?'active':'' ?>" href="<?= h(item_url('admin',0,['section'=>'dashboard'])) ?>"><span class="nav-ic">Ã¢â€“Â£</span> <?= h(t('dashboard')) ?></a>
      <a class="<?= $section==='items'?'active':'' ?>" href="<?= h(item_url('admin',0,['section'=>'items'])) ?>"><span class="nav-ic">Ã¢â€”Â«</span> <?= h(t('manage_items')) ?></a>
      <a class="<?= $section==='users'?'active':'' ?>" href="<?= h(item_url('admin',0,['section'=>'users'])) ?>"><span class="nav-ic">Ã¢â€”â€°</span> <?= h(t('manage_users')) ?></a>
      <a class="<?= $section==='messages'?'active':'' ?>" href="<?= h(item_url('admin',0,['section'=>'messages'])) ?>"><span class="nav-ic">Ã¢Å“â€°</span> <?= h(t('manage_messages')) ?></a>
      <a href="<?= h(item_url('home')) ?>"><span class="nav-ic">Ã¢â€ â€”</span> <?= h(t('home')) ?></a>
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
        <p class="eyebrow"><?= h(t('today')) ?> â€¢ <?= date('d/m/Y') ?></p>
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
            <a class="<?= $lang === 'ar' ? 'active' : '' ?>" href="<?= h(lang_url('ar')) ?>">Ã˜Â¹Ã˜Â±Ã˜Â¨Ã™Å </a>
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
        <div class="stat-card"><span class="stat-icon">Ã°Å¸â€œâ€¹</span><div><strong><?= (int)$counts['total'] ?></strong><p><?= h(t('items')) ?></p></div></div>
        <div class="stat-card"><span class="stat-icon lost">!</span><div><strong><?= (int)$counts['lost'] ?></strong><p><?= h(t('total_lost')) ?></p></div></div>
        <div class="stat-card"><span class="stat-icon found">Ã¢Å“â€œ</span><div><strong><?= (int)$counts['found'] ?></strong><p><?= h(t('total_found')) ?></p></div></div>
        <div class="stat-card"><span class="stat-icon returned">Ã°Å¸â€˜Â¤</span><div><strong><?= (int)$counts['users'] ?></strong><p><?= h(t('users')) ?></p></div></div>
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
                      <span class="muted">Ã¢â‚¬â€</span>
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
