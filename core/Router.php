<?php
declare(strict_types=1);

final class Router
{
    private array $routes = [];
    /** @var callable|null */
    private $notFoundHandler = null;

    public function add(string $method, string $route, callable $handler, bool $requiresBackAuth = false): void
    {
        $key = strtoupper($method) . ' ' . $this->normalizeRoute($route);
        $this->routes[$key] = [$handler, $requiresBackAuth];
    }

    public function setNotFound(callable $handler): void
    {
        $this->notFoundHandler = $handler;
    }

    public function dispatch(string $method, string $route, Auth $auth): void
    {
        $normalized = $this->normalizeRoute($route);
        $key = strtoupper($method) . ' ' . $normalized;
        if (!isset($this->routes[$key])) {
            if ($this->notFoundHandler !== null) {
                ($this->notFoundHandler)();
                return;
            }
            http_response_code(404);
            echo 'Page introuvable (404).';
            return;
        }

        [$handler, $requiresBackAuth] = $this->routes[$key];
        if ($requiresBackAuth && !$auth->isBackOfficeAuthenticated()) {
            if ($auth->hasExplicitNonAdminSession()) {
                $auth->setFlash('error', 'Accès réservé aux administrateurs. Vous avez été redirigé vers le Front Office.');
                header('Location: index.php?r=front/dashboard');
                exit;
            }
            $auth->setFlash('warning', 'Veuillez vous connecter avec un compte ou code administrateur pour accéder au Back Office.');
            header('Location: index.php?r=back/login');
            exit;
        }

        $handler();
    }

    public static function resolveRequestedRoute(string $basePath = ''): string
    {
        if (isset($_GET['r']) && is_string($_GET['r']) && trim($_GET['r']) !== '') {
            return self::cleanRoute($_GET['r']);
        }

        $requestUri = (string)($_SERVER['REQUEST_URI'] ?? '');
        $path = parse_url($requestUri, PHP_URL_PATH);
        if (!is_string($path) || $path === '') {
            return 'front/dashboard';
        }

        $scriptName = (string)($_SERVER['SCRIPT_NAME'] ?? '/index.php');
        $scriptDir = rtrim(str_replace('\\', '/', dirname($scriptName)), '/');
        if ($scriptDir !== '' && $scriptDir !== '/' && strncmp($path, $scriptDir, strlen($scriptDir)) === 0) {
            $path = substr($path, strlen($scriptDir));
        }

        $clean = trim($path, '/');
        if ($clean === '' || $clean === 'index.php') {
            return 'front/dashboard';
        }

        return self::cleanRoute($clean);
    }

    public static function cleanRoute(string $route): string
    {
        $trimmed = trim($route, "/ \t\n\r\0\x0B");
        if ($trimmed === '' || $trimmed === 'index.php') {
            return 'front/dashboard';
        }
        return $trimmed;
    }

    private function normalizeRoute(string $route): string
    {
        return self::cleanRoute($route);
    }
}
