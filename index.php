<?php
declare(strict_types=1);

$config = require __DIR__ . '/config/config.php';
$gouvernorats = require __DIR__ . '/config/gouvernorats.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/core/Csrf.php';
require_once __DIR__ . '/core/Auth.php';
require_once __DIR__ . '/core/Validator.php';
require_once __DIR__ . '/core/View.php';
require_once __DIR__ . '/core/Router.php';
require_once __DIR__ . '/helpers/format.php';
require_once __DIR__ . '/helpers/team_balancer.php';
require_once __DIR__ . '/models/BaseModel.php';
require_once __DIR__ . '/models/Stadium.php';
require_once __DIR__ . '/models/MatchModel.php';
require_once __DIR__ . '/models/Participation.php';
require_once __DIR__ . '/controllers/MatchController.php';
require_once __DIR__ . '/controllers/ParticipationController.php';
require_once __DIR__ . '/controllers/StadiumController.php';

try {
    $auth = new Auth($config);
    $pdo = Database::getConnection();

    $stadiumModel = new Stadium($pdo);
    $matchModel = new MatchModel($pdo);
    $participationModel = new Participation($pdo);

    $view = new View(__DIR__ . '/views', [
        'config' => $config,
        'auth' => $auth,
    ]);

    $matchController = new MatchController($matchModel, $participationModel, $stadiumModel, $view, $auth, $config);
    $participationController = new ParticipationController($participationModel, $matchModel, $stadiumModel, $view, $auth, $config);
    $stadiumController = new StadiumController($stadiumModel, $view, $auth, $gouvernorats);

    $router = new Router();
    $registerRoutes = require __DIR__ . '/routes/web.php';
    $registerRoutes($router, $matchController, $participationController, $stadiumController, $auth);

    $route = Router::resolveRequestedRoute();
    $method = (string)($_SERVER['REQUEST_METHOD'] ?? 'GET');
    $router->dispatch($method, $route, $auth);
} catch (Throwable $e) {
    error_log('[SmartSport Fatal] ' . $e->getMessage());
    http_response_code(500);
    echo '<!DOCTYPE html><html lang="fr"><head><meta charset="UTF-8"><title>Erreur — Smart Sport</title></head><body style="font-family:sans-serif;padding:32px;">';
    echo '<h1>Erreur technique Smart Sport</h1>';
    echo '<p>' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8') . '</p>';
    echo '<p>Vérifiez que MySQL est démarré et que le fichier <code>database/smartcity.sql</code> a bien été importé.</p>';
    echo '</body></html>';
}
