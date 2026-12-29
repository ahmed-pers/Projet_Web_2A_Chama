<?php
declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$services = [
    ['name' => 'FixMyCity', 'description' => 'Report local problems and follow their progress.', 'category' => 'Community', 'url' => 'FixMyCity/index.php?action=report_form', 'mark' => 'FC'],
    ['name' => 'Smart Lost & Found', 'description' => 'Report lost and found items, get smart match suggestions, and reconnect belongings with their owners.', 'category' => 'Community', 'url' => 'lost-and-found/index.php?action=dashboard', 'mark' => 'LF'],
    ['name' => 'Smart Queue', 'description' => 'Browse public services and reserve a queue ticket.', 'category' => 'City services', 'url' => 'smart-queue/index.php', 'mark' => 'SQ'],
    ['name' => 'Smart Sport', 'description' => 'Explore the Smart Sport service module.', 'category' => 'Lifestyle', 'url' => 'frontoffice/smart-sport.php', 'mark' => 'SS'],
    ['name' => 'Smart Vet', 'description' => 'Explore the Smart Vet service module.', 'category' => 'Lifestyle', 'url' => 'smart-vet/frontoffice/smart-vet.php', 'mark' => 'SV'],
    ['name' => 'Transport', 'description' => 'Open the transport service and vehicle module.', 'category' => 'City services', 'url' => 'frontoffice/transport.php', 'mark' => 'TR'],
];
$username = (string) ($_SESSION['username'] ?? '');
$role = (string) ($_SESSION['role'] ?? '');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>MyBledi - Services</title>
    <link rel="stylesheet" href="smart-queue/assets/css/style.css?v=15">
    <style>
      .hero-copy .portal-kicker{margin-top:10px}
      .service-category-tag{display:block;color:var(--muted);font-size:.64rem;font-weight:700;letter-spacing:.09em;text-transform:uppercase;margin-top:4px}
      .portal-admin-links{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}
      .portal-admin-links a{display:flex;flex-direction:column;gap:5px;padding:18px 20px;border:1px solid var(--line);border-left:3px solid var(--gold);border-radius:14px;background:var(--surface);color:var(--ink);font-weight:700}
      .portal-admin-links a span{color:var(--muted);font-size:.82rem;font-weight:500}
      .portal-admin-links a:hover{border-color:var(--line-strong);border-left-color:var(--gold-dark)}
      .admin-block{padding-top:8px}
      .brand-logo{width:38px;height:38px;object-fit:contain;border-radius:10px}
      .services-menu{position:relative}
      .services-menu > summary{list-style:none;cursor:pointer;padding:8px 14px;border:1px solid var(--line-strong);border-radius:8px;background:var(--surface);color:var(--ink);font-size:.86rem;font-weight:700}
      .services-menu > summary::-webkit-details-marker{display:none}
      .services-menu[open] > summary{background:var(--accent-soft);border-color:var(--accent)}
      .services-menu-list{position:absolute;top:calc(100% + 8px);right:0;min-width:220px;padding:8px;border:1px solid var(--line);border-radius:12px;background:var(--surface);box-shadow:var(--shadow);display:grid;gap:2px;z-index:30}
      .services-menu-list a{padding:9px 10px;border-radius:8px;color:var(--ink-soft);font-size:.86rem;font-weight:600;text-decoration:none}
      .services-menu-list a:hover{background:var(--accent-soft);color:var(--ink)}
      @media(max-width:700px){.portal-admin-links{grid-template-columns:1fr}.services-menu-list{right:auto;left:0}}
    </style>
</head>
<body>
    <header class="site-header">
        <div class="container header-inner">
            <a class="brand" href="services.php">
                <img class="brand-logo" src="assets/img/mybledi.png" alt="MyBledi">
                MyBledi
            </a>

            <nav class="main-nav">
                <a href="services.php" aria-current="page">All services</a>
                <details class="services-menu">
                    <summary>Other services</summary>
                    <div class="services-menu-list">
                        <?php foreach ($services as $service): ?>
                            <a href="<?= htmlspecialchars($service['url'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($service['name'], ENT_QUOTES, 'UTF-8') ?></a>
                        <?php endforeach; ?>
                    </div>
                </details>
            </nav>
            <?php $toolsBase = './'; include __DIR__ . '/assets/partials/header-tools.php'; ?>
        </div>
    </header>

    <main class="container page">
        <section class="hero">
            <div class="hero-copy">
                <span class="eyebrow">YOUR SERVICE PORTAL</span>
                <h1>What would you like <br><span>to do?</span></h1>
                <p class="hero-sub">Choose a service. You can come back here at any time to switch to another one.</p>

                <div class="hero-actions">
                    <a class="btn btn-primary btn-lg" href="#services">Browse services</a>
                </div>

                <p class="hero-note">All city services in one place.</p>
            </div>

            <aside class="live-panel">
                <div class="live-head">
                    <span class="live-dot"></span>
                    AVAILABLE SERVICES
                    <span class="live-date"><?= count($services) ?> total</span>
                </div>

                <ul class="live-list">
                    <?php foreach ($services as $service): ?>
                        <li>
                            <div>
                                <p class="live-name"><?= htmlspecialchars($service['name'], ENT_QUOTES, 'UTF-8') ?></p>
                                <p class="live-meta"><?= htmlspecialchars($service['category'], ENT_QUOTES, 'UTF-8') ?></p>
                            </div>
                            <div class="live-side">
                                <span class="live-code"><?= htmlspecialchars($service['mark'], ENT_QUOTES, 'UTF-8') ?></span>
                                <span>Service</span>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>

                <p class="live-foot">Pick a service to get started.</p>
            </aside>
        </section>

        <section class="block" id="services">
            <div class="block-head">
                <h2>All services</h2>
                <p>Choose a service below and open it.</p>
            </div>

            <div class="service-list">
                <?php foreach ($services as $service): ?>
                    <article class="service-row">
                        <span class="service-prefix"><?= htmlspecialchars($service['mark'], ENT_QUOTES, 'UTF-8') ?></span>

                        <div class="service-main">
                            <h3><?= htmlspecialchars($service['name'], ENT_QUOTES, 'UTF-8') ?></h3>
                            <p><?= htmlspecialchars($service['description'], ENT_QUOTES, 'UTF-8') ?></p>
                            <span class="service-category-tag"><?= htmlspecialchars($service['category'], ENT_QUOTES, 'UTF-8') ?></span>
                        </div>

                        <a class="btn btn-outline btn-sm" href="<?= htmlspecialchars($service['url'], ENT_QUOTES, 'UTF-8') ?>">Open service</a>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>

        <?php if ($role === 'admin'): ?>
            <section class="block admin-block" id="admin">
                <div class="block-head">
                    <h2>Administration</h2>
                    <p>Management workspaces for administrators.</p>
                </div>
                <div class="portal-admin-links">
                    <a href="FixMyCity/index.php?action=admin_reports">FixMyCity administration <span>Review community reports and categories</span></a>
                    <a href="lost-and-found/index.php?action=admin&amp;section=items">Smart Lost &amp; Found administration <span>Manage items, users, messages, matches and reports</span></a>
                    <a href="smart-queue/index.php?url=admin/dashboard">Smart Queue administration <span>Manage services, tickets and users</span></a>
                    <a href="backoffice/smart-sport.php">Smart Sport administration <span>Manage users, players, stadiums and matches</span></a>
                    <a href="smart-vet/backoffice/dashboard.php">Smart Vet administration <span>Manage pets, vets, appointments and messages</span></a>
                    <a href="backoffice/transport.php">Transport administration <span>Manage vehicles and rentals</span></a>
                </div>
            </section>
        <?php endif; ?>
    </main>

    <footer class="site-footer">
        <div class="container footer-inner">
            <a class="brand brand-small" href="services.php">
                <img class="brand-logo" src="assets/img/mybledi.png" alt="MyBledi" style="width:28px;height:28px">
                MyBledi
            </a>
            <p><?= date('Y') ?></p>
        </div>
    </footer>
</body>
</html>
