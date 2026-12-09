<?php
/**
 * Shared top of every BACK OFFICE page (dashboard, pets, appointments, vets,
 * messages, settings). Deliberately looks nothing like the front office:
 * a dark sidebar instead of a top navbar, so the admin always knows which
 * side of the site they are on.
 *
 * Variables expected before this file is included:
 *   $pageTitle   (string) e.g. "Pets"
 *   $activePage  (string) 'dashboard'|'pets'|'appointments'|'vets'|'messages'|'settings'
 *
 * This file ALSO enforces the login: every back office page becomes
 * protected just by including this file.
 */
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
function navBack($name, $activePage)
{
    return $name === $activePage ? ' class="active"' : '';
}
function langLinkBack($code) {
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
</head>
<body class="office-back">

<div class="admin-shell">
  <aside class="admin-sidebar">
    <div class="admin-brand">
      <img class="brand-logo" src="../<?= htmlspecialchars($settings['site_logo'] ?? 'assets/img/smart-vet.png') ?>" alt="Smart Vet">
      <div><strong>MyBledi</strong><small><?= t('smart_vet') ?> admin</small></div>
    </div>

    <nav class="admin-nav">
      <a href="dashboard.php"<?= navBack('dashboard', $activePage) ?>><span>📊</span> <?= t('nav_dashboard') ?></a>
      <a href="pets.php"<?= navBack('pets', $activePage) ?>><span>🐾</span> <?= t('nav_pets') ?></a>
      <a href="appointments.php"<?= navBack('appointments', $activePage) ?>><span>📅</span> <?= t('nav_appointments') ?></a>
      <a href="vets.php"<?= navBack('vets', $activePage) ?>><span>🩺</span> <?= t('vets_title') ?></a>
      <a href="messages.php"<?= navBack('messages', $activePage) ?>>
        <span>✉️</span> <?= t('nav_messages') ?>
        <?php if ($openMessages > 0): ?><span class="nav-pill"><?= $openMessages ?></span><?php endif; ?>
      </a>
      <a href="settings.php"<?= navBack('settings', $activePage) ?>><span>⚙️</span> <?= t('nav_settings') ?></a>
    </nav>

    <div class="admin-sidebar-foot">
      <div class="admin-whoami"><?= t('signed_in_as') ?><br><strong><?= htmlspecialchars($_SESSION['admin_username'] ?? $_SESSION['username'] ?? 'admin') ?></strong></div>
      <a class="btn btn-outline btn-block" href="logout.php"><?= t('log_out') ?></a>
      <a class="backlink" href="../frontoffice/Smart_Vet.html">&larr; <?= t('open_front_office') ?></a>
    </div>
  </aside>

  <main class="admin-main">
    <div class="admin-topbar">
      <div class="topbar-utility">
        <button type="button" class="icon-btn" onclick="mbToggleTheme()" title="<?= t('toggle_theme') ?>" aria-label="<?= t('toggle_theme') ?>">🌓</button>
        <div class="lang-dropdown">
          <button type="button" id="langBtn" class="icon-btn" onclick="mbToggleLangMenu(event)" title="<?= t('language_label') ?>" aria-label="<?= t('language_label') ?>">🌐</button>
          <div id="langMenu" class="lang-dropdown-list">
            <a href="<?= langLinkBack('en') ?>" class="<?= Translator::lang() === 'en' ? 'active' : '' ?>">🇬🇧 English</a>
            <a href="<?= langLinkBack('fr') ?>" class="<?= Translator::lang() === 'fr' ? 'active' : '' ?>">🇫🇷 Français</a>
            <a href="<?= langLinkBack('ar') ?>" class="<?= Translator::lang() === 'ar' ? 'active' : '' ?>">🇹🇳 العربية</a>
          </div>
        </div>
      </div>
    </div>
    <div class="page-head"><h1><?= htmlspecialchars($pageTitle) ?></h1></div>
