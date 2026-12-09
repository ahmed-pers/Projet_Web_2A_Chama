<?php
declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$services = [
    ['name' => 'FixMyCity', 'description' => 'Report local problems and follow their progress.', 'category' => 'Community', 'url' => 'FixMyCity/index.php?action=report_form', 'mark' => 'FC'],
    ['name' => 'Lost & Found', 'description' => 'Share lost or found items and contact their owners.', 'category' => 'Community', 'url' => 'lost-and-found/index.php?action=dashboard', 'mark' => 'LF'],
    ['name' => 'Smart Queue', 'description' => 'Browse public services and reserve a queue ticket.', 'category' => 'City services', 'url' => 'frontoffice/smart-queue.html', 'mark' => 'SQ'],
    ['name' => 'Smart Sport', 'description' => 'Explore the Smart Sport service module.', 'category' => 'Lifestyle', 'url' => 'frontoffice/smart-sport.html', 'mark' => 'SS'],
    ['name' => 'Smart Vet', 'description' => 'Explore the Smart Vet service module.', 'category' => 'Lifestyle', 'url' => 'frontoffice/Smart_Vet.html', 'mark' => 'SV'],
    ['name' => 'Transport', 'description' => 'Open the transport service and vehicle module.', 'category' => 'City services', 'url' => 'frontoffice/transport.php', 'mark' => 'TR'],
    ['name' => 'MyBledi', 'description' => 'Manage your MyBledi account and community profile.', 'category' => 'Account', 'url' => 'mybledi/Views/login.php', 'mark' => 'MB'],
];
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Services | Chama</title>
  <link rel="stylesheet" href="assets/css/portal.css">
</head>
<body>
  <header class="portal-topbar">
    <a class="portal-brand" href="services.php"><span class="portal-mark">C</span><span><strong>Chama</strong><small>Community services</small></span></a>
    <nav aria-label="Main navigation"><a class="active" href="services.php">All services</a><a href="FixMyCity/index.php?action=logout">Sign out</a></nav>
    <nav class="service-tabs" aria-label="Services">
      <a href="frontoffice/transport.php">Transport</a>
      <a href="lost-and-found/index.php?action=dashboard">Lost &amp; Found</a>
      <a href="FixMyCity/index.php?action=report_form">FixMyCity</a>
      <a href="frontoffice/smart-queue.html">Smart Queue</a>
      <a href="smart-queue/index.php">Smart Queue</a>
      <a href="frontoffice/Smart_Vet.html">Smart Vet</a>
      <a href="frontoffice/smart-sport.html">Smart Sport</a>
    </nav>
    <div class="portal-account">
      <?php if (!empty($_SESSION['user_id'])): ?>
        <span><?= htmlspecialchars((string) ($_SESSION['username'] ?? 'Account'), ENT_QUOTES, 'UTF-8') ?> · <?= htmlspecialchars((string) ($_SESSION['role'] ?? 'user'), ENT_QUOTES, 'UTF-8') ?></span>
        <a href="FixMyCity/index.php?action=logout">Sign out</a>
      <?php else: ?>
        <a href="FixMyCity/index.php?action=auth">Sign in</a>
      <?php endif; ?>
    </div>
  </header>
  <main class="portal-main">
    <section class="portal-hero"><div><span class="eyebrow">YOUR SERVICE PORTAL</span><h1>What would you like to do?</h1><p>Choose a service. You can come back here at any time to switch to another one.</p></div><span class="hero-orbit" aria-hidden="true">✦</span></section>
    <div class="section-heading"><div><span class="eyebrow">EXPLORE</span><h2>All services</h2></div><span class="service-count"><?= count($services) ?> services</span></div>
    <section class="service-grid" aria-label="Available services">
      <?php foreach ($services as $service): ?>
        <a class="service-card" href="<?= htmlspecialchars($service['url'], ENT_QUOTES, 'UTF-8') ?>">
          <span class="service-icon"><?= htmlspecialchars($service['mark'], ENT_QUOTES, 'UTF-8') ?></span>
          <span class="service-category"><?= htmlspecialchars($service['category'], ENT_QUOTES, 'UTF-8') ?></span>
          <h3><?= htmlspecialchars($service['name'], ENT_QUOTES, 'UTF-8') ?></h3>
          <p><?= htmlspecialchars($service['description'], ENT_QUOTES, 'UTF-8') ?></p>
          <span class="service-open">Open service <span aria-hidden="true">→</span></span>
        </a>
      <?php endforeach; ?>
    </section>
    <?php if (($_SESSION['role'] ?? '') === 'admin'): ?>
      <section class="admin-services" aria-label="Administrator workspaces">
        <div class="section-heading"><div><span class="eyebrow">ADMIN</span><h2>Management workspaces</h2></div></div>
        <div class="admin-service-links">
          <a href="backoffice/transport.php">Transport administration <span>Manage vehicles and rentals →</span></a>
          <a href="FixMyCity/index.php?action=admin_reports">FixMyCity administration <span>Review community reports →</span></a>
          <a href="backoffice/dashboard.php">Smart Vet administration <span>Manage pets, vets, appointments and messages →</span></a>
        </div>
      </section>
    <?php endif; ?>
  </main>
  <footer class="portal-footer">Chama · Services portal</footer>
</body>
</html>
