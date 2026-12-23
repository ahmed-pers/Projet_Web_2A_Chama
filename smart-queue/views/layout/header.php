<?php
$currentUrl = isset($_GET['url']) ? (string) $_GET['url'] : '';
$isAdminArea = strpos($_SERVER['REQUEST_URI'], 'url=admin') !== false;
$isUserLogged = isset($_SESSION['user']);
$isAdminLogged = $isUserLogged && ($_SESSION['user']['role'] ?? '') === 'admin';
$showAdminShell = $isAdminArea && $isAdminLogged;
$firstName = $isUserLogged ? explode(' ', trim($_SESSION['user']['name']))[0] : '';

// Petit sélecteur de langue réutilisé dans le site et le back office.
$langSwitcher = function () {
    echo '<div class="lang-switch" aria-label="' . e(t('lang.label')) . '">';
    foreach (available_languages() as $code => $label) {
        $active = current_lang() === $code ? ' active' : '';
        echo '<a class="lang-link' . $active . '" href="' . e(lang_url($code)) . '"'
            . ' hreflang="' . e($code) . '" lang="' . e($code) . '" title="' . e($label) . '">'
            . strtoupper($code) . '</a>';
    }
    echo '</div>';
};

// Bouton mode sombre / clair. Le JS change le libellé selon le thème actif.
$themeToggle = function () {
    echo '<button type="button" class="theme-toggle" data-theme-toggle aria-pressed="false"'
        . ' data-label-dark="' . e(t('theme.toDark')) . '"'
        . ' data-label-light="' . e(t('theme.toLight')) . '"'
        . ' title="' . e(t('theme.toDark')) . '"'
        . ' aria-label="' . e(t('theme.toDark')) . '">'
        . '<span class="theme-icon-moon" aria-hidden="true">&#9789;</span>'
        . '<span class="theme-icon-sun" aria-hidden="true">&#9728;</span>'
        . '</button>';
};
?>
<!DOCTYPE html>
<html lang="<?= e(current_lang()) ?>" dir="<?= e(lang_dir()) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e(t('app.title')) ?></title>
    <link rel="icon" type="image/png" href="<?= BASE_URL ?>/assets/img/logo.png">
    <script>
        // Applique le thème enregistré avant le premier affichage (pas de flash).
        (function () {
            try {
                if (localStorage.getItem('sq-theme') === 'dark') {
                    document.documentElement.setAttribute('data-theme', 'dark');
                }
            } catch (error) {
                // localStorage indisponible : on reste en mode clair.
            }
        })();
    </script>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css?v=15">
</head>
<body class="<?= $showAdminShell ? 'admin-body' : '' ?>">

<?php if ($showAdminShell): ?>
    <div class="admin-shell">
        <aside class="sidebar">
            <a class="brand" href="<?= BASE_URL ?>/index.php">
                <img class="brand-logo" src="<?= BASE_URL ?>/assets/img/logo.png" alt="">
                Smart<span>Queue</span>
            </a>
            <p class="sidebar-caption"><?= e(t('adminnav.caption')) ?></p>

            <nav class="side-nav">
                <a href="<?= BASE_URL ?>/index.php?url=admin/dashboard"
                   class="<?= $currentUrl === 'admin/dashboard' ? 'active' : '' ?>">
                    <?= e(t('adminnav.dashboard')) ?>
                </a>
                <a href="<?= BASE_URL ?>/index.php?url=admin/services"
                   class="<?= strpos($currentUrl, 'admin/services') === 0 ? 'active' : '' ?>">
                    <?= e(t('adminnav.services')) ?>
                </a>
                <a href="<?= BASE_URL ?>/index.php?url=admin/tickets"
                   class="<?= strpos($currentUrl, 'admin/tickets') === 0 ? 'active' : '' ?>">
                    <?= e(t('adminnav.tickets')) ?>
                </a>
                <a href="<?= BASE_URL ?>/index.php?url=admin/users"
                   class="<?= strpos($currentUrl, 'admin/users') === 0 ? 'active' : '' ?>">
                    <?= e(t('adminnav.users')) ?>
                </a>
                <span class="side-sep"></span>
                <a class="side-link" href="<?= BASE_URL ?>/index.php"><?= e(t('adminnav.site')) ?></a>
            </nav>

            <div class="sidebar-tools">
                <?php $themeToggle(); ?>
                <?php $langSwitcher(); ?>
            </div>

            <div class="sidebar-foot">
                <p><?= e(t('adminnav.connected')) ?></p>
                <strong><?= e($_SESSION['user']['email']) ?></strong>
                <a class="side-logout" href="<?= BASE_URL ?>/index.php?url=user/logout"><?= e(t('nav.logout')) ?></a>
            </div>
        </aside>

        <div class="admin-content">
            <main class="admin-main">
                <?php if (!empty($_SESSION['flash'])): ?>
                    <div class="alert alert-<?= e($_SESSION['flash']['type']) ?>">
                        <?= e($_SESSION['flash']['message']) ?>
                    </div>
                    <?php unset($_SESSION['flash']); ?>
                <?php endif; ?>
<?php else: ?>
    <header class="site-header">
        <div class="container header-inner">
            <a class="brand" href="<?= BASE_URL ?>/index.php">
                <img class="brand-logo" src="<?= BASE_URL ?>/assets/img/logo.png" alt="">
                Smart<span>Queue</span>
            </a>

            <nav class="main-nav">
                <?php if ($isAdminArea): ?>
                    <a href="<?= BASE_URL ?>/index.php"><?= e(t('nav.backToSite')) ?></a>
                <?php else: ?>
                    <a href="<?= BASE_URL ?>/index.php"><?= e(t('nav.home')) ?></a>
                    <a href="<?= BASE_URL ?>/index.php?url=queue/status"><?= e(t('nav.track')) ?></a>

                    <?php if ($isUserLogged): ?>
                        <a class="nav-user" href="<?= BASE_URL ?>/index.php?url=user/profile"><?= e(t('nav.myTickets')) ?></a>
                        <span class="nav-user-name"><?= e(t('nav.hello', ['name' => $firstName])) ?></span>
                        <a class="nav-logout" href="<?= BASE_URL ?>/index.php?url=user/logout"><?= e(t('nav.logout')) ?></a>
                    <?php else: ?>
                        <a class="nav-user" href="<?= BASE_URL ?>/index.php?url=user/login"><?= e(t('nav.login')) ?></a>
                        <a class="nav-signup" href="<?= BASE_URL ?>/index.php?url=user/register"><?= e(t('nav.register')) ?></a>
                    <?php endif; ?>

                    <a class="nav-cta" href="<?= BASE_URL ?>/index.php?url=queue/take"><?= e(t('nav.take')) ?></a>

                    <?php if ($isAdminLogged): ?>
                        <a class="nav-admin" href="<?= BASE_URL ?>/index.php?url=admin/dashboard"><?= e(t('nav.backOffice')) ?></a>
                    <?php elseif (!$isUserLogged): ?>
                        <a class="nav-admin" href="<?= BASE_URL ?>/index.php?url=admin/login"><?= e(t('nav.admin')) ?></a>
                    <?php endif; ?>
                <?php endif; ?>
            </nav>

            <div class="header-tools">
                <?php $themeToggle(); ?>
                <?php $langSwitcher(); ?>
            </div>
        </div>
    </header>

    <main class="container page">
        <?php if (!empty($_SESSION['flash'])): ?>
            <div class="alert alert-<?= e($_SESSION['flash']['type']) ?>">
                <?= e($_SESSION['flash']['message']) ?>
            </div>
            <?php unset($_SESSION['flash']); ?>
        <?php endif; ?>
<?php endif; ?>
