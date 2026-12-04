<?php
/**
 * Shared top of every PHP page in the FRONT office (pets.php, appointments.php, support.php).
 * Variables expected before this file is included:
 *   $pageTitle   (string) e.g. "My pets"
 *   $activePage  (string) 'pets', 'appointments' or 'support' - which nav link to highlight
 *
 * Also pulls site_settings from the DB, so colors/fonts/support info edited
 * from the back office (backoffice/settings.php) apply here automatically.
 */
require_once __DIR__ . '/../../config/Database.php';
require_once __DIR__ . '/../../models/SettingsModel.php';
$settings = (new SettingsModel(Database::getConnection()))->get();

$activePage = $activePage ?? '';
function navCurrent($name, $activePage) { return $name === $activePage ? ' aria-current="page"' : ''; }
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>MyBledi - Smart Vet - <?= htmlspecialchars($pageTitle) ?></title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=<?= urlencode($settings['font_heading']) ?>:wght@600;700&family=<?= urlencode($settings['font_body']) ?>:wght@400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../assets/css/theme.css">
<style>
:root {
  --mb-navy: <?= htmlspecialchars($settings['color_primary']) ?>;
  --mb-teal: <?= htmlspecialchars($settings['color_accent']) ?>;
  --mb-gold: <?= htmlspecialchars($settings['color_gold']) ?>;
  --font-heading: '<?= htmlspecialchars($settings['font_heading']) ?>', sans-serif;
  --font-body: '<?= htmlspecialchars($settings['font_body']) ?>', sans-serif;
}
</style>
</head>
<body>

<header class="topnav">
  <span class="nav-badge">🐾</span>
  <span class="nav-brand">MyBledi<small>Smart Vet</small></span>
  <nav>
    <ul>
      <li><a href="Smart_Vet.html">Smart Vet home</a></li>
      <li><a href="pets.php"<?= navCurrent('pets', $activePage) ?>>My pets</a></li>
      <li><a href="appointments.php"<?= navCurrent('appointments', $activePage) ?>>Appointments</a></li>
      <li><a href="support.php"<?= navCurrent('support', $activePage) ?>>Support</a></li>
      <li><a href="../backoffice/dashboard.php">Admin</a></li>
    </ul>
  </nav>
</header>

<main>
<div class="page-head"><h1><?= htmlspecialchars($pageTitle) ?></h1></div>
