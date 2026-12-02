<?php
/**
 * Contrôleur d'authentification du back office.
 * Les identifiants sont dans la table users et vérifiés avec password_verify().
 */
class AdminLoginController extends Controller
{
    public function index()
    {
        if ($this->isAdmin()) {
            $this->redirect('admin/dashboard');
        }

        $this->view('admin/login', ['error' => '', 'email' => '']);
    }

    public function auth()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('admin/login');
        }

        if ($this->isAdmin()) {
            $this->redirect('admin/dashboard');
        }

        $email = strtolower(trim($_POST['email'] ?? ''));
        $password = $_POST['password'] ?? '';
        $key = 'login_admin_' . sha1($email . '|' . ($_SERVER['REMOTE_ADDR'] ?? 'local'));

        if ($this->loginLocked($key)) {
            $this->view('admin/login', [
                'error' => 'Trop de tentatives. Réessayez dans quelques minutes.',
                'email' => $email,
            ]);
            return;
        }

        $user = (new User())->attemptLogin($email, $password);

        if (!$user || $user['role'] !== 'admin') {
            $this->failedLogin($key);
            error_log('Smart Queue : tentative de connexion admin échouée pour ' . $email);
            $this->view('admin/login', [
                'error' => 'Email ou mot de passe incorrect.',
                'email' => $email,
            ]);
            return;
        }

        $this->clearLoginAttempts($key);
        session_regenerate_id(true);
        $_SESSION['user'] = $user;
        $this->flash('success', 'Bienvenue dans le back office.');
        $this->redirect('admin/dashboard');
    }

    public function logout()
    {
        unset($_SESSION['user']);
        session_regenerate_id(true);
        $this->flash('success', 'Vous êtes déconnecté.');
        $this->redirect('home');
    }
}
