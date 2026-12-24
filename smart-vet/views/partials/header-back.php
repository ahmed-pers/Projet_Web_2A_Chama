<?php
require_once __DIR__ . '/../../config/Database.php';
require_once __DIR__ . '/../../controllers/AuthController.php';
require_once __DIR__ . '/../../models/SettingsModel.php';
require_once __DIR__ . '/../../models/SupportModel.php';
require_once __DIR__ . '/../../helpers/Translator.php';

AuthController::requireLogin();
Translator::init();

$pdo = Database::getConnection();
$settings = (new SettingsModel($pdo))->get();
$openMessages = (new SupportModel($pdo))->countOpen();

$activePage = $activePage ?? '';

function navBack(string $name, string $activePage): string
{
    return $name === $activePage ? ' class="active" aria-current="page"' : '';
}

function langLinkBack(string $code): string
{
    $q = $_GET;
    $q['lang'] = $code;
    return '?' . http_build_query($q);
}
?><!DOCTYPE html>
<html lang="<?= Translator::lang() ?>" dir="<?= Translator::dir() ?>">
<head>
<meta charset="UTF-8">
<title>Smart Vet admin - <?= htmlspecialchars($pageTitle) ?></title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=<?= urlencode($settings['font_heading']) ?>:wght@600;700&family=<?= urlencode($settings['font_body']) ?>:wght@400;500;600&display=swap" rel="stylesheet">
<link rel="icon" href="../<?= htmlspecialchars($settings['site_logo'] ?? 'assets/img/smart-vet.png') ?>">
<link rel="stylesheet" href="../assets/css/theme.css">
<style>
:root {
  --mb-navy: <?= htmlspecialchars($settings['color_primary']) ?>;
  --mb-teal: <?= htmlspecialchars($settings['color_accent']) ?>;
  --mb-gold: <?= htmlspecialchars($settings['color_gold']) ?>;
  --font-heading: '<?= htmlspecialchars($settings['font_heading']) ?>', "Segoe UI", sans-serif;
  --font-body: '<?= htmlspecialchars($settings['font_body']) ?>', "Segoe UI", sans-serif;
}
</style>
<script>
(function(){try{if(localStorage.getItem('mb-theme')==='dark'){document.documentElement.setAttribute('data-theme','dark');}}catch(e){}})();
</script>
<link rel="stylesheet" href="../../assets/css/backoffice.css">
</head>
<body class="office-back mb-backoffice admin-body">

<div class="admin-shell">
  <aside class="sidebar">
    <a class="brand" href="../../services.php">
      <img class="brand-logo" src="../../assets/img/mybledi.png" alt="MyBledi">
      MyBledi
    </a>
    <p class="sidebar-caption">Smart Vet · <?= t('nav_dashboard') ?></p>

    <nav class="side-nav" aria-label="Smart Vet administration">
      <a href="dashboard.php"<?= navBack('dashboard', $activePage) ?>><?= t('nav_dashboard') ?></a>
      <a href="pets.php"<?= navBack('pets', $activePage) ?>><?= t('nav_pets') ?></a>
      <a href="appointments.php"<?= navBack('appointments', $activePage) ?>><?= t('nav_appointments') ?></a>
      <a href="vets.php"<?= navBack('vets', $activePage) ?>><?= t('vets_title') ?></a>
      <a href="messages.php"<?= navBack('messages', $activePage) ?>><?= t('nav_messages') ?><?= $openMessages > 0 ? ' (' . (int) $openMessages . ')' : '' ?></a>
      <a href="settings.php"<?= navBack('settings', $activePage) ?>><?= t('nav_settings') ?></a>
      <span class="side-sep"></span>
      <a class="side-link" href="../frontoffice/smart-vet.php"><?= t('open_front_office') ?></a>
      <a class="side-link" href="../../services.php">All services</a>
    </nav>

    <div class="sidebar-tools">
      <span class="lang-switch" aria-label="<?= t('language_label') ?>">
        <a class="lang-link <?= Translator::lang() === 'en' ? 'active' : '' ?>" href="<?= langLinkBack('en') ?>">EN</a>
        <a class="lang-link <?= Translator::lang() === 'fr' ? 'active' : '' ?>" href="<?= langLinkBack('fr') ?>">FR</a>
        <a class="lang-link <?= Translator::lang() === 'ar' ? 'active' : '' ?>" href="<?= langLinkBack('ar') ?>">AR</a>
      </span>
      <button type="button" class="theme-toggle" onclick="mbToggleTheme()" aria-label="<?= t('toggle_theme') ?>" title="<?= t('toggle_theme') ?>">
        <span class="theme-icon-moon" aria-hidden="true">☾</span>
        <span class="theme-icon-sun" aria-hidden="true">☀</span>
      </button>
    </div>

    <div class="sidebar-foot">
      <p><?= t('nav_dashboard') ?></p>
      <strong>Smart Vet</strong>
      <a class="side-logout" href="logout.php"><?= t('log_out') ?></a>
    </div>
  </aside>

  <div class="admin-content">
    <main class="admin-main">
      <div class="page-head"><h1><?= htmlspecialchars($pageTitle) ?></h1></div>
