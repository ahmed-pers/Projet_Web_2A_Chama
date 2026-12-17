<?php
require_once __DIR__ . '/../../config/Database.php';
require_once __DIR__ . '/../../models/SettingsModel.php';
require_once __DIR__ . '/../../helpers/Translator.php';

Translator::init();

$pdo = Database::getConnection();
$settings = (new SettingsModel($pdo))->get();

$activePage = $activePage ?? '';
$hidePageHead = $hidePageHead ?? false;

function navCurrent(string $name, string $activePage): string
{
    return $name === $activePage ? ' class="active"' : '';
}

function langLink(string $code): string
{
    $q = $_GET;
    $q['lang'] = $code;
    return '?' . http_build_query($q);
}
?><!DOCTYPE html>
<html lang="<?= Translator::lang() ?>" dir="<?= Translator::dir() ?>">
<head>
<meta charset="UTF-8">
<title>MyBledi - <?= t('smart_vet') ?> - <?= htmlspecialchars($pageTitle ?? '') ?></title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=<?= urlencode($settings['font_heading']) ?>:wght@600;700&family=<?= urlencode($settings['font_body']) ?>:wght@400;500;600&display=swap" rel="stylesheet">
<link rel="icon" href="../<?= htmlspecialchars($settings['site_logo'] ?? 'assets/img/smart-vet.png') ?>">
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../assets/css/theme.css">
<link rel="stylesheet" href="../assets/css/portal-look.css">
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
<body>

<header class="sv-topbar">
  <a class="sv-brand" href="smart-vet.php">
    <img class="sv-mark" src="../<?= htmlspecialchars($settings['site_logo'] ?? 'assets/img/smart-vet.png') ?>" alt="Smart Vet">
    <span><strong><?= t('smart_vet') ?></strong><small>MyBledi</small></span>
  </a>

  <nav class="sv-tabs" aria-label="<?= t('other_services') ?>">
    <a href="../../transport/index.html"><?= t('svc_transport') ?></a>
    <a href="../../frontoffice/lost-and-found.html"><?= t('svc_lostfound') ?></a>
    <a href="../../FixMyCity/index.php?action=report_form"><?= t('svc_fixmycity') ?></a>
    <a href="../../frontoffice/smart-queue.html"><?= t('svc_queue') ?></a>
    <a href="smart-vet.php" aria-current="page"><?= t('smart_vet') ?></a>
    <a href="../../frontoffice/smart-sport.html"><?= t('svc_sport') ?></a>
  </nav>

  <div class="topbar-utility">
    <a class="sv-home-btn" href="../../services.php">&larr; <?= t('all_services') ?></a>
    <button type="button" class="icon-btn" onclick="mbToggleTheme()" title="<?= t('toggle_theme') ?>" aria-label="<?= t('toggle_theme') ?>">◐</button>
    <div class="lang-dropdown">
      <button type="button" id="langBtn" class="icon-btn" onclick="mbToggleLangMenu(event)" title="<?= t('language_label') ?>" aria-label="<?= t('language_label') ?>">🌐</button>
      <div id="langMenu" class="lang-dropdown-list">
        <a href="<?= langLink('en') ?>" class="<?= Translator::lang() === 'en' ? 'active' : '' ?>">🇬🇧 English</a>
        <a href="<?= langLink('fr') ?>" class="<?= Translator::lang() === 'fr' ? 'active' : '' ?>">🇫🇷 Français</a>
        <a href="<?= langLink('ar') ?>" class="<?= Translator::lang() === 'ar' ? 'active' : '' ?>">🇹🇳 العربية</a>
      </div>
    </div>
  </div>
</header>

<div class="site-shell">
  <main class="site-main">
    <nav class="site-service-nav" aria-label="<?= t('smart_vet') ?>">
      <a href="smart-vet.php"<?= navCurrent('home', $activePage) ?>>🏠 <?= t('nav_home') ?></a>
      <a href="pets.php"<?= navCurrent('pets', $activePage) ?>>🐾 <?= t('nav_pets') ?></a>
      <a href="appointments.php"<?= navCurrent('appointments', $activePage) ?>>📅 <?= t('nav_appointments') ?></a>
      <a href="support.php"<?= navCurrent('support', $activePage) ?>>✉️ <?= t('nav_support') ?></a>
    </nav>
<?php if (!$hidePageHead): ?>
<div class="page-head"><h1><?= htmlspecialchars($pageTitle ?? '') ?></h1></div>
<?php endif; ?>
