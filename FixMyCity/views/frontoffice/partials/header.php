<?php
$currentPage = $currentPage ?? '';
$loggedIn = !empty($_SESSION['user_id']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>FixMyCity - MyBledi</title>
  <link rel="stylesheet" href="../smart-queue/assets/css/style.css?v=15">
  <link rel="stylesheet" href="assets/css/style.css">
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
        <a href="index.php?action=report_form" data-i18n="nav.report"<?= $currentPage === 'report_form' ? ' aria-current="page"' : '' ?>>Report a problem</a>
        <a href="index.php?action=reports" data-i18n="nav.reports"<?= in_array($currentPage, ['reports','mine'], true) ? ' aria-current="page"' : '' ?>>All reports</a>
        <a href="index.php?action=reports&amp;mine=1" data-i18n="nav.myreports"<?= $currentPage === 'mine' ? ' aria-current="page"' : '' ?>>My reports</a>
        <a href="index.php?action=info" data-i18n="nav.info"<?= $currentPage === 'info' ? ' aria-current="page"' : '' ?>>How to use</a>
        <details class="services-menu">
          <summary data-i18n="nav.other">Other services</summary>
          <div class="services-menu-list">
            <a href="../lost-and-found/index.php?action=dashboard">Lost &amp; Found</a>
            <a href="../smart-queue/index.php">Smart Queue</a>
            <a href="../frontoffice/smart-sport.php">Smart Sport</a>
            <a href="../smart-vet/frontoffice/smart-vet.php">Smart Vet</a>
            <a href="../frontoffice/transport.php">Transport</a>
            <a href="../services.php">All services</a>
          </div>
        </details>
        <?php if (!empty($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
          <a class="nav-admin" href="index.php?action=admin_reports">Back office</a>
        <?php endif; ?>
        <?php if ($loggedIn): ?>
          <a class="nav-user" href="index.php?action=logout">Log out</a>
        <?php else: ?>
          <a class="nav-cta" href="index.php?action=auth">Log in</a>
        <?php endif; ?>
      </nav>
      <?php $toolsBase = '../'; include dirname(__DIR__, 3) . '/../assets/partials/header-tools.php'; ?>
    </div>
  </header>

  <main class="container page">
