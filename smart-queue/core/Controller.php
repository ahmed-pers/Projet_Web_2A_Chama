<?php
/**
 * Contrôleur de base : chargement des vues, redirections et messages flash.
 */
class Controller
{
    protected function model($name)
    {
        return new $name();
    }

    protected function view($path, $data = [])
    {
        extract($data);
        require __DIR__ . '/../views/layout/header.php';
        require __DIR__ . '/../views/' . $path . '.php';
        require __DIR__ . '/../views/layout/footer.php';
    }

    protected function redirect($url)
    {
        header('Location: ' . BASE_URL . '/index.php?url=' . ltrim($url, '/'));
        exit;
    }

    protected function flash($type, $message)
    {
        $_SESSION['flash'] = ['type' => $type, 'message' => $message];
    }

    protected function currentUser()
    {
        return $_SESSION['user'] ?? null;
    }

    protected function isLoggedIn()
    {
        return $this->currentUser() !== null;
    }

    protected function isAdmin()
    {
        $user = $this->currentUser();
        return $user && $user['role'] === 'admin';
    }

    protected function requireLogin()
    {
        if (!$this->isLoggedIn()) {
            $this->flash('error', 'Veuillez vous connecter pour continuer.');
            $this->redirect('user/login');
        }
    }

    protected function requireAdmin()
    {
        if (!$this->isLoggedIn()) {
            $this->flash('error', 'Veuillez vous connecter pour accéder au back office.');
            $this->redirect('user/login');
        }

        if (!$this->isAdmin()) {
            $this->flash('error', 'Accès réservé à l\'administrateur.');
            $this->redirect('home');
        }
    }

    // Anti-tentatives simples : 5 essais maximum toutes les 15 minutes.
    protected function loginLocked($key)
    {
        $attempt = $_SESSION[$key] ?? ['count' => 0, 'time' => time()];

        if (time() - (int) $attempt['time'] > 900) {
            $attempt = ['count' => 0, 'time' => time()];
        }

        $_SESSION[$key] = $attempt;

        return (int) $attempt['count'] >= 5;
    }

    protected function failedLogin($key)
    {
        $attempt = $_SESSION[$key] ?? ['count' => 0, 'time' => time()];

        if (time() - (int) $attempt['time'] > 900) {
            $attempt = ['count' => 0, 'time' => time()];
        }

        $attempt['count'] = (int) $attempt['count'] + 1;
        $_SESSION[$key] = $attempt;
    }

    protected function clearLoginAttempts($key)
    {
        unset($_SESSION[$key]);
    }

    public function notFound()
    {
        http_response_code(404);
        $this->view('errors/404');
    }
}
