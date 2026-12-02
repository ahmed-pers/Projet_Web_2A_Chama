<?php
$currentUrl = isset($_GET['url']) ? (string) $_GET['url'] : '';
$isAdminArea = strpos($_SERVER['REQUEST_URI'], 'url=admin') !== false;
$isUserLogged = isset($_SESSION['user']);
$isAdminLogged = $isUserLogged && ($_SESSION['user']['role'] ?? '') === 'admin';
$showAdminShell = $isAdminArea && $isAdminLogged;
$firstName = $isUserLogged ? explode(' ', trim($_SESSION['user']['name']))[0] : '';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Smart Queue — Gestion de file d'attente</title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css?v=2">
</head>
<body class="<?= $showAdminShell ? 'admin-body' : '' ?>">

<?php if ($showAdminShell): ?>
    <div class="admin-shell">
        <aside class="sidebar">
            <a class="brand" href="<?= BASE_URL ?>/index.php">Smart<span>Queue</span></a>
            <p class="sidebar-caption">Back office</p>

            <nav class="side-nav">
                <a href="<?= BASE_URL ?>/index.php?url=admin/dashboard"
                   class="<?= $currentUrl === 'admin/dashboard' ? 'active' : '' ?>">
                    Tableau de bord
                </a>
                <a href="<?= BASE_URL ?>/index.php?url=admin/services"
                   class="<?= strpos($currentUrl, 'admin/services') === 0 ? 'active' : '' ?>">
                    Services
                </a>
                <a href="<?= BASE_URL ?>/index.php?url=admin/tickets"
                   class="<?= strpos($currentUrl, 'admin/tickets') === 0 ? 'active' : '' ?>">
                    Tickets
                </a>
                <a href="<?= BASE_URL ?>/index.php?url=admin/users"
                   class="<?= strpos($currentUrl, 'admin/users') === 0 ? 'active' : '' ?>">
                    Utilisateurs
                </a>
                <span class="side-sep"></span>
                <a class="side-link" href="<?= BASE_URL ?>/index.php">Voir le site</a>
            </nav>

            <div class="sidebar-foot">
                <p>Connecté en tant que</p>
                <strong><?= e($_SESSION['user']['email']) ?></strong>
                <a class="side-logout" href="<?= BASE_URL ?>/index.php?url=user/logout">Déconnexion</a>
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
            <a class="brand" href="<?= BASE_URL ?>/index.php">Smart<span>Queue</span></a>

            <nav class="main-nav">
                <?php if ($isAdminArea): ?>
                    <a href="<?= BASE_URL ?>/index.php">Retour au site</a>
                <?php else: ?>
                    <a href="<?= BASE_URL ?>/index.php">Accueil</a>
                    <a href="<?= BASE_URL ?>/index.php?url=queue/status">Suivre un ticket</a>

                    <?php if ($isUserLogged): ?>
                        <a class="nav-user" href="<?= BASE_URL ?>/index.php?url=user/profile">Mes tickets</a>
                        <span class="nav-user-name">Bonjour <?= e($firstName) ?></span>
                        <a class="nav-logout" href="<?= BASE_URL ?>/index.php?url=user/logout">Déconnexion</a>
                    <?php else: ?>
                        <a class="nav-user" href="<?= BASE_URL ?>/index.php?url=user/login">Connexion</a>
                        <a class="nav-signup" href="<?= BASE_URL ?>/index.php?url=user/register">Inscription</a>
                    <?php endif; ?>

                    <a class="nav-cta" href="<?= BASE_URL ?>/index.php?url=queue/take">Prendre un ticket</a>

                    <?php if ($isAdminLogged): ?>
                        <a class="nav-admin" href="<?= BASE_URL ?>/index.php?url=admin/dashboard">Back office</a>
                    <?php elseif (!$isUserLogged): ?>
                        <a class="nav-admin" href="<?= BASE_URL ?>/index.php?url=admin/login">Admin</a>
                    <?php endif; ?>
                <?php endif; ?>
            </nav>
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
