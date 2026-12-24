<?php
$adminPage = $adminPage ?? 'reports';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>FixMyCity Admin - MyBledi</title>
  <link rel="stylesheet" href="../smart-queue/assets/css/style.css?v=15">
  <link rel="stylesheet" href="assets/css/admin.css">
  <link rel="stylesheet" href="assets/css/layout.css">
  <link rel="stylesheet" href="../assets/css/backoffice.css">
</head>
<body class="mb-backoffice admin-body">
  <div class="admin-shell">
    <aside class="sidebar">
      <a class="brand" href="../services.php">
        <img class="brand-logo" src="../assets/img/mybledi.png" alt="MyBledi">
        MyBledi
      </a>
      <p class="sidebar-caption">FixMyCity · Back office</p>

      <nav class="side-nav" aria-label="FixMyCity administration">
        <a href="index.php?action=admin_reports"<?= $adminPage === 'reports' ? ' class="active" aria-current="page"' : '' ?>>Reports moderation</a>
        <a href="index.php?action=admin_categories"<?= $adminPage === 'categories' ? ' class="active" aria-current="page"' : '' ?>>Categories</a>
        <span class="side-sep"></span>
        <a class="side-link" href="index.php?action=reports">Front office</a>
        <a class="side-link" href="../services.php">All services</a>
      </nav>

      <div class="sidebar-tools">
        <?php $toolsBase = '../'; include dirname(__DIR__, 4) . '/assets/partials/header-tools.php'; ?>
      </div>

      <div class="sidebar-foot">
        <p>Signed in as</p>
        <strong id="admin-name"><?= e($_SESSION['username'] ?? '') ?></strong>
        <a class="side-logout" href="index.php?action=logout">Log out</a>
      </div>
    </aside>

    <div class="admin-content">
      <main class="admin-main">
