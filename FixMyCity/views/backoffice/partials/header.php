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
</head>
<body>
  <header class="site-header">
    <div class="container header-inner">
      <a class="brand" href="../services.php">
        <img class="brand-logo" src="../assets/img/mybledi.png" alt="MyBledi">
        MyBledi
      </a>
      <nav class="main-nav">
        <a href="index.php?action=admin_reports"<?= $adminPage === 'reports' ? ' aria-current="page"' : '' ?>>Reports moderation</a>
        <a href="index.php?action=admin_categories"<?= $adminPage === 'categories' ? ' aria-current="page"' : '' ?>>Categories</a>
        <a class="nav-admin" href="index.php?action=reports">Front office</a>
        <details class="services-menu">
          <summary>Other services</summary>
          <div class="services-menu-list">
            <a href="../lost-and-found/index.php?action=dashboard">Lost &amp; Found</a>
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
