<?php
// Shared dark-mode + language controls for the MyBledi topbar.
// Set $toolsBase to the relative path to the project root (e.g. '../', '../../').
$toolsBase = $toolsBase ?? '../';
?>
<div class="header-tools">
  <button type="button" class="theme-toggle" data-theme-toggle
          data-label-dark="Switch to light mode" data-label-light="Switch to dark mode"
          aria-label="Toggle dark mode" title="Toggle dark mode" aria-pressed="false">
    <span class="theme-icon-moon" aria-hidden="true">☾</span>
    <span class="theme-icon-sun" aria-hidden="true">☀</span>
  </button>
  <div class="lang-switch" aria-label="Language">
    <a class="lang-link" href="#" data-lang-link="en" lang="en" title="English">EN</a>
    <a class="lang-link" href="#" data-lang-link="fr" lang="fr" title="Français">FR</a>
    <a class="lang-link" href="#" data-lang-link="ar" lang="ar" title="العربية">AR</a>
  </div>
</div>
<script src="<?= htmlspecialchars($toolsBase, ENT_QUOTES, 'UTF-8') ?>assets/js/mb-tools.js"></script>
