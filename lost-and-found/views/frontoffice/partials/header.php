<?php
$currentPage = $currentPage ?? '';
$unread = $unread ?? 0;
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Lost &amp; Found - MyBledi</title>
  <link rel="stylesheet" href="../smart-queue/assets/css/style.css?v=15">
  <link rel="stylesheet" href="assets/css/style.css">
  <style>
    :root{--gold:#6366f1;--gold-dark:#4f46e5;--gold-soft:#eef2ff;--gold-line:#c7d2fe;--gold-ink:#4338ca;--gold-bright:#a5b4fc;--accent:#6366f1;--accent-dark:#4f46e5;--accent-soft:#eef2ff;}
    .brand-logo{width:38px;height:38px;object-fit:contain;border-radius:10px}
    .services-menu{position:relative}
    .services-menu > summary{list-style:none;cursor:pointer;padding:8px 14px;border:1px solid var(--line-strong);border-radius:8px;background:var(--surface);color:var(--ink);font-size:.86rem;font-weight:700}
    .services-menu > summary::-webkit-details-marker{display:none}
    .services-menu[open] > summary{background:var(--accent-soft);border-color:var(--accent)}
    .services-menu-list{position:absolute;top:calc(100% + 8px);right:0;min-width:220px;padding:8px;border:1px solid var(--line);border-radius:12px;background:var(--surface);box-shadow:var(--shadow);display:grid;gap:2px;z-index:30}
    .services-menu-list a{padding:9px 10px;border-radius:8px;color:var(--ink-soft);font-size:.86rem;font-weight:600;text-decoration:none}
    .services-menu-list a:hover{background:var(--accent-soft);color:var(--ink)}
    @media(max-width:700px){.services-menu-list{right:auto;left:0}}
  </style>
</head>
<body>
  <header class="site-header">
    <div class="container header-inner">
      <a class="brand" href="../services.php">
        <img class="brand-logo" src="../assets/img/mybledi.png" alt="MyBledi">
        MyBledi
      </a>
      <nav class="main-nav">
        <a href="index.php?action=dashboard"<?= $currentPage === 'dashboard' ? ' aria-current="page"' : '' ?>>Dashboard</a>
        <a href="index.php?action=items"<?= $currentPage === 'items' ? ' aria-current="page"' : '' ?>>Items</a>
        <a href="index.php?action=report_form"<?= $currentPage === 'report_form' ? ' aria-current="page"' : '' ?>>Report an item</a>
        <a href="index.php?action=my_items"<?= $currentPage === 'my_items' ? ' aria-current="page"' : '' ?>>My items</a>
        <a href="index.php?action=messages"<?= $currentPage === 'messages' ? ' aria-current="page"' : '' ?>>Messages<?= (int) $unread > 0 ? ' (' . (int) $unread . ')' : '' ?></a>
        <details class="services-menu">
          <summary>Other services</summary>
          <div class="services-menu-list">
            <a href="../FixMyCity/index.php?action=report_form">FixMyCity</a>
            <a href="../smart-queue/index.php">Smart Queue</a>
            <a href="../frontoffice/smart-sport.php">Smart Sport</a>
            <a href="../smart-vet/frontoffice/smart-vet.php">Smart Vet</a>
            <a href="../frontoffice/transport.php">Transport</a>
            <a href="../services.php">All services</a>
          </div>
        </details>
        <a class="nav-admin" href="index.php?action=admin_items">Back office</a>
        <?php if (!empty($_SESSION['user_id'])): ?>
          <a class="nav-user" href="index.php?action=logout">Log out</a>
        <?php else: ?>
          <a class="nav-cta" href="../FixMyCity/index.php?action=auth">Log in</a>
        <?php endif; ?>
      </nav>
      <?php $toolsBase = '../'; include dirname(__DIR__, 4) . '/assets/partials/header-tools.php'; ?>
    </div>
  </header>

  <main class="container page">
<?php if (!empty($notice)): ?>
    <p class="notice <?= e($notice['type']) ?>" role="status"><?= e($notice['text']) ?></p>
<?php endif; ?>
