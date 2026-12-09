<?php
/**
 * Point d'entrée unique de l'application (front controller).
 *
 * Exemples d'URL :
 *   index.php                                  -> accueil (front office)
 *   index.php?url=queue/take                   -> prendre un ticket
 *   index.php?url=queue/status                 -> suivre un ticket
 *   index.php?url=admin/dashboard              -> tableau de bord (back office)
 *   index.php?url=admin/services               -> liste des services
 *   index.php?url=admin/tickets                -> liste des tickets
 */

session_start();

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/core/Database.php';
require_once __DIR__ . '/core/Model.php';
require_once __DIR__ . '/core/Controller.php';
require_once __DIR__ . '/core/Validator.php';
require_once __DIR__ . '/core/helpers.php';
require_once __DIR__ . '/core/i18n.php';

// Changement de langue depuis le sélecteur (?lang=fr|en|ar).
if (isset($_GET['lang'])) {
    set_lang((string) $_GET['lang']);
}

// Chargement automatique des modèles et des contrôleurs.
spl_autoload_register(function ($class) {
    foreach (['models', 'controllers'] as $folder) {
        $file = __DIR__ . '/' . $folder . '/' . $class . '.php';
        if (file_exists($file)) {
            require_once $file;
            return;
        }
    }
});

$url   = isset($_GET['url']) ? trim($_GET['url'], '/') : '';
$parts = $url === '' ? [] : explode('/', $url);

// Détection de l'espace back office (URL qui commence par "admin/...").
$isAdmin = !empty($parts) && $parts[0] === 'admin';
if ($isAdmin) {
    array_shift($parts);
}

$page   = $parts[0] ?? ($isAdmin ? 'dashboard' : 'home');
$action = $parts[1] ?? 'index';
$params = array_slice($parts, 2);

$controllerName = ucfirst($page) . 'Controller';
if ($isAdmin) {
    $controllerName = 'Admin' . $controllerName;
}

if (!class_exists($controllerName)) {
    http_response_code(404);
    $controller = new HomeController();
    $controller->notFound();
    exit;
}

$controller = new $controllerName();

if (!method_exists($controller, $action)) {
    http_response_code(404);
    $controller->notFound();
    exit;
}

call_user_func_array([$controller, $action], $params);
