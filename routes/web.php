<?php
declare(strict_types=1);

return static function (
    Router $router,
    MatchController $matchController,
    ParticipationController $participationController,
    StadiumController $stadiumController,
    Auth $auth
): void {
    // Front Office
    $router->add('GET', 'front/dashboard', [$matchController, 'frontDashboard']);
    $router->add('GET', 'front/matchs', [$matchController, 'frontIndex']);
    $router->add('GET', 'front/matchs/show', [$matchController, 'frontShow']);
    $router->add('GET', 'front/stades', [$stadiumController, 'frontIndex']);
    $router->add('GET', 'front/participations/create', [$participationController, 'frontCreate']);
    $router->add('POST', 'front/participations/store', [$participationController, 'frontStore']);
    $router->add('GET', 'front/participations/status', [$participationController, 'frontStatus']);

    // Route dédiée /admin : vérifie la session / rôle admin, redirige les utilisateurs ordinaires
    // vers le Front Office, affiche la page de connexion si non connecté, ou le Dashboard Back Office.
    $router->add('GET', 'admin', static function () use ($auth, $matchController): void {
        if ($auth->isBackOfficeAuthenticated()) {
            $matchController->backDashboard();
            return;
        }
        if ($auth->hasExplicitNonAdminSession()) {
            $auth->setFlash('error', 'Accès réservé aux administrateurs. Redirection vers le Front Office.');
            header('Location: index.php?r=front/dashboard');
            exit;
        }
        require __DIR__ . '/../views/back/login.php';
    });

    // Authentification Back Office (utilise le système Auth et la session existants)
    $router->add('GET', 'back/login', static function () use ($auth): void {
        if ($auth->isBackOfficeAuthenticated()) {
            header('Location: index.php?r=back/dashboard');
            exit;
        }
        if ($auth->hasExplicitNonAdminSession()) {
            $auth->setFlash('error', 'Accès réservé aux administrateurs. Redirection vers le Front Office.');
            header('Location: index.php?r=front/dashboard');
            exit;
        }
        require __DIR__ . '/../views/back/login.php';
    });

    $router->add('POST', 'back/login', static function () use ($auth): void {
        if ($auth->hasExplicitNonAdminSession()) {
            $auth->setFlash('error', 'Accès réservé aux administrateurs.');
            header('Location: index.php?r=front/dashboard');
            exit;
        }
        if (!Csrf::validate($_POST['csrf_token'] ?? null)) {
            $auth->setFlash('error', 'Jeton CSRF invalide.');
            header('Location: index.php?r=back/login');
            exit;
        }
        $pin = trim((string)($_POST['pin'] ?? ''));
        if ($auth->loginBackOffice($pin)) {
            $auth->setFlash('success', 'Bienvenue dans le Back Office Smart Sport.');
            header('Location: index.php?r=back/dashboard');
            exit;
        }
        $auth->setFlash('error', 'Code d\'accès incorrect.');
        header('Location: index.php?r=back/login');
        exit;
    });

    $router->add('POST', 'back/logout', static function () use ($auth): void {
        if (Csrf::validate($_POST['csrf_token'] ?? null)) {
            $auth->logoutBackOffice();
            $auth->setFlash('info', 'Vous avez été déconnecté du Back Office.');
        }
        header('Location: index.php?r=front/dashboard');
        exit;
    });

    // Back Office (toutes les routes protégées côté serveur)
    $router->add('GET', 'back/dashboard', [$matchController, 'backDashboard'], true);

    $router->add('GET', 'back/matchs', [$matchController, 'backIndex'], true);
    $router->add('GET', 'back/matchs/create', [$matchController, 'backCreate'], true);
    $router->add('POST', 'back/matchs/store', [$matchController, 'backStore'], true);
    $router->add('GET', 'back/matchs/edit', [$matchController, 'backEdit'], true);
    $router->add('POST', 'back/matchs/update', [$matchController, 'backUpdate'], true);
    $router->add('POST', 'back/matchs/delete', [$matchController, 'backDelete'], true);

    $router->add('GET', 'back/participations', [$participationController, 'backIndex'], true);
    $router->add('POST', 'back/participations/status', [$participationController, 'backUpdateStatus'], true);
    $router->add('POST', 'back/participations/delete', [$participationController, 'backDelete'], true);
    $router->add('GET', 'back/teams', [$participationController, 'backTeams'], true);

    $router->add('GET', 'back/stades', [$stadiumController, 'backIndex'], true);
    $router->add('GET', 'back/stades/create', [$stadiumController, 'backCreate'], true);
    $router->add('POST', 'back/stades/store', [$stadiumController, 'backStore'], true);
    $router->add('GET', 'back/stades/edit', [$stadiumController, 'backEdit'], true);
    $router->add('POST', 'back/stades/update', [$stadiumController, 'backUpdate'], true);
    $router->add('POST', 'back/stades/delete', [$stadiumController, 'backDelete'], true);
};
