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
            <a class="<?= $lang === 'ar' ? 'active' : '' ?>" href="<?= h(lang_url('ar')) ?>">ÃƒËœÃ‚Â¹ÃƒËœÃ‚Â±ÃƒËœÃ‚Â¨Ãƒâ„¢Ã…Â </a>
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

