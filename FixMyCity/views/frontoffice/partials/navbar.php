<?php
// View: display only. Top navbar shared by every front office page. Needs $currentPage
// ('report_form' | 'reports' | 'mine' | 'info'). Needs nothing else.
$navIsAdmin = ($_SESSION['role'] ?? '') === 'admin';
$is = static fn (string $page): string => ($currentPage ?? '') === $page ? ' aria-current="page"' : '';
?>
  <header class="site-header">
    <div class="nav">
      <a class="brand" href="index.php?action=report_form" aria-label="FIXMYCITY">
        <img src="assets/imgs/logo.png" alt="" width="48" height="48">
        <span><span class="brand-b">Fix</span><span class="brand-l">MyCity</span></span>
      </a>

      <nav class="nav-links" aria-label="Main">
        <a href="../services.php" data-i18n="nav_services">All services</a>
        <a href="index.php?action=reports"<?= $is('reports') ?> data-i18n="nav_all">All reports</a>
        <a href="index.php?action=reports&amp;mine=1"<?= $is('mine') ?> data-i18n="nav_reports">My reports</a>
        <a href="index.php?action=info"<?= $is('info') ?> data-i18n="nav_info">How to use</a>
      </nav>

      <div class="nav-actions">
        <a class="btn btn-gold" href="index.php?action=report_form"<?= $is('report_form') ?> data-i18n="nav_report">Report a problem</a>
        <?php if ($navIsAdmin): ?>
          <a class="btn btn-outline btn-small" href="index.php?action=admin_reports">Back office</a>
        <?php endif; ?>
        <a class="btn btn-outline btn-small" href="index.php?action=logout" data-i18n="nav_logout">Log out</a>
        <button type="button" id="theme-toggle" class="theme-toggle" aria-pressed="false" aria-label="Switch to night mode" title="Night mode">
          <svg class="icon-moon" viewBox="0 0 24 24" aria-hidden="true"><path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z"/></svg>
          <svg class="icon-sun" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg>
        </button>
      </div>
    </div>
  </header>
