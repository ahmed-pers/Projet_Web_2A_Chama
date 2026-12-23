<?php
$adminPage = $adminPage ?? '';
$pendingCount = $pendingCount ?? 0;
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Lost &amp; Found - Back Office</title>
  <link rel="stylesheet" href="../smart-queue/assets/css/style.css?v=15">
  <link rel="stylesheet" href="assets/css/style.css">
  <style>:root{--gold:#6366f1;--gold-dark:#4f46e5;--gold-soft:#eef2ff;--gold-line:#c7d2fe;--gold-ink:#4338ca;--gold-bright:#a5b4fc;--accent:#6366f1;--accent-dark:#4f46e5;--accent-soft:#eef2ff;}</style>
</head>
<body>
  <header class="site-header">
    <div class="container header-inner">
      <a class="brand" href="../services.php">
        <img class="brand-logo" src="../assets/img/mybledi.png" alt="MyBledi">
        MyBledi
      </a>
      <nav class="main-nav">
        <a href="index.php?action=admin_items&amp;status=pending"<?= $adminPage === 'items' ? ' aria-current="page"' : '' ?>>Pending<?= (int)$pendingCount > 0 ? ' (' . (int)$pendingCount . ')' : '' ?></a>
        <a href="index.php?action=admin_items&amp;status=">All items</a>
        <a href="index.php?action=admin_categories"<?= $adminPage === 'categories' ? ' aria-current="page"' : '' ?>>Categories</a>
        <a href="index.php?action=admin_messages"<?= $adminPage === 'messages' ? ' aria-current="page"' : '' ?>>Messages</a>
        <a class="nav-admin" href="index.php?action=dashboard">Front office</a>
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
        <a class="nav-user" href="index.php?action=logout">Log out</a>
      </nav>
      <?php $toolsBase = '../'; include dirname(__DIR__, 4) . '/assets/partials/header-tools.php'; ?>
    </div>
  </header>

  <main class="container page">
<?php if (!empty($notice)): ?>
  <p class="notice <?= e($notice['type']) ?>" role="status"><?= e($notice['text']) ?></p>
<?php endif; ?>
