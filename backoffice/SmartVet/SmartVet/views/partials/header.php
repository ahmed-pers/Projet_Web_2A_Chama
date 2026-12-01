<?php
/**
 * Shared top of every page of this module.
 * Variables expected before this file is included:
 *   $pageTitle   (string) e.g. "My pets"
 *   $office      (string) 'front' or 'back'
 *   $activePage  (string) 'home', 'pets', 'appointments' or 'vets' - which nav link to highlight
 */
$activePage = $activePage ?? '';
function navCurrent($name, $activePage) { return $name === $activePage ? ' aria-current="page"' : ''; }
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>MyBledi - Smart Vet - <?= htmlspecialchars($pageTitle) ?></title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="stylesheet" href="../../assets/css/theme.css">
</head>
<body>

<header class="topnav">
  <span class="nav-badge">🐾</span>
  <span class="nav-brand">MyBledi<small>Smart Vet<?= $office === 'back' ? ' — admin' : '' ?></small></span>
  <nav>
    <ul>
      <li><a href="home.php"<?= navCurrent('home', $activePage) ?>>Home</a></li>
      <?php if ($office === 'front'): ?>
        <li><a href="pets.php"<?= navCurrent('pets', $activePage) ?>>My pets</a></li>
        <li><a href="appointments.php"<?= navCurrent('appointments', $activePage) ?>>Appointments</a></li>
        <li><a href="../backoffice/home.php">Back office</a></li>
      <?php else: ?>
        <li><a href="pets.php"<?= navCurrent('pets', $activePage) ?>>Pets</a></li>
        <li><a href="appointments.php"<?= navCurrent('appointments', $activePage) ?>>Appointments</a></li>
        <li><a href="vets.php"<?= navCurrent('vets', $activePage) ?>>Veterinarians</a></li>
        <li><a href="../frontoffice/home.php">Front office</a></li>
      <?php endif; ?>
    </ul>
  </nav>
</header>

<main>
<?php if ($activePage !== 'home'): ?>
  <div class="page-head"><h1><?= htmlspecialchars($pageTitle) ?></h1></div>
<?php endif; ?>
