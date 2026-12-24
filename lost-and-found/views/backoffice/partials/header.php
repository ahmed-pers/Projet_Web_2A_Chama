<?php
$adminPage = $adminPage ?? '';
$pendingCount = $pendingCount ?? 0;
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Lost &amp; Found - Back Office - MyBledi</title>
  <link rel="stylesheet" href="../smart-queue/assets/css/style.css?v=15">
  <link rel="stylesheet" href="assets/css/style.css">
  <link rel="stylesheet" href="../assets/css/backoffice.css">
</head>
<body class="mb-backoffice admin-body">
  <div class="admin-shell">
    <aside class="sidebar">
      <a class="brand" href="../services.php">
        <img class="brand-logo" src="../assets/img/mybledi.png" alt="MyBledi">
        MyBledi
      </a>
      <p class="sidebar-caption">Lost &amp; Found · Back office</p>

      <nav class="side-nav" aria-label="Lost &amp; Found administration">
        <a href="index.php?action=admin_items&amp;status=pending"<?= $adminPage === 'items' ? ' class="active" aria-current="page"' : '' ?>>Pending items<?= (int) $pendingCount > 0 ? ' <span>' . (int) $pendingCount . '</span>' : '' ?></a>
        <a href="index.php?action=admin_items&amp;status=">All items</a>
        <a href="index.php?action=admin_categories"<?= $adminPage === 'categories' ? ' class="active" aria-current="page"' : '' ?>>Categories</a>
        <a href="index.php?action=admin_messages"<?= $adminPage === 'messages' ? ' class="active" aria-current="page"' : '' ?>>Messages</a>
        <span class="side-sep"></span>
        <a class="side-link" href="index.php?action=dashboard">Front office</a>
        <a class="side-link" href="../services.php">All services</a>
      </nav>

      <div class="sidebar-tools">
        <?php $toolsBase = '../'; include dirname(__DIR__, 4) . '/assets/partials/header-tools.php'; ?>
      </div>

      <div class="sidebar-foot">
        <p>Signed in as</p>
        <strong><?= e($_SESSION['username'] ?? '') ?></strong>
        <a class="side-logout" href="index.php?action=logout">Log out</a>
      </div>
    </aside>

    <div class="admin-content">
      <main class="admin-main">
<?php if (!empty($notice)): ?>
        <p class="notice <?= e($notice['type']) ?>" role="status"><?= e($notice['text']) ?></p>
<?php endif; ?>
