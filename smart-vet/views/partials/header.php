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
    return $name === $activePage ? ' aria-current="page"' : '';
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
<body>

<header class="site-header">
  <div class="container header-inner">
    <a class="brand" href="../../services.php">
      <img class="brand-logo" src="../../assets/img/mybledi.png" alt="MyBledi" style="width:38px;height:38px;object-fit:contain;border-radius:10px;">
      MyBledi
    </a>

    <nav class="main-nav">
      <a href="smart-vet.php"<?= navCurrent('home', $activePage) ?>><?= t('nav_home') ?></a>
      <a href="pets.php"<?= navCurrent('pets', $activePage) ?>><?= t('nav_pets') ?></a>
      <a href="appointments.php"<?= navCurrent('appointments', $activePage) ?>><?= t('nav_appointments') ?></a>
      <a href="support.php"<?= navCurrent('support', $activePage) ?>><?= t('nav_support') ?></a>
      <details class="services-menu">
        <summary><?= t('other_services') ?></summary>
        <div class="services-menu-list">
          <a href="../../FixMyCity/index.php?action=report_form"><?= t('svc_fixmycity') ?></a>
          <a href="../../lost-and-found/index.php?action=dashboard"><?= t('svc_lostfound') ?></a>
          <a href="../../smart-queue/index.php"><?= t('svc_queue') ?></a>
          <a href="../../frontoffice/smart-sport.php"><?= t('svc_sport') ?></a>
          <a href="../../frontoffice/transport.php"><?= t('svc_transport') ?></a>
          <a href="../../services.php">All services</a>
        </div>
      </details>
      <a href="../backoffice/dashboard.php" class="nav-admin"><?= t('nav_admin') ?></a>
      <span class="lang-switch" aria-label="<?= t('language_label') ?>">
        <a class="lang-link <?= Translator::lang() === 'en' ? 'active' : '' ?>" href="<?= langLink('en') ?>">EN</a>
        <a class="lang-link <?= Translator::lang() === 'fr' ? 'active' : '' ?>" href="<?= langLink('fr') ?>">FR</a>
        <a class="lang-link <?= Translator::lang() === 'ar' ? 'active' : '' ?>" href="<?= langLink('ar') ?>">AR</a>
      </span>
      <button type="button" class="theme-toggle" onclick="mbToggleTheme()" aria-label="<?= t('toggle_theme') ?>">Theme</button>
    </nav>
  </div>
</header>

<main class="container page">
<?php if (!$hidePageHead): ?>
<div class="page-head"><h1><?= htmlspecialchars($pageTitle ?? '') ?></h1></div>
<?php endif; ?>
