<?php
/**
 * Contrôleur des comptes utilisateurs (inscription, connexion, profil).
 */
class UserController extends Controller
{
    private $userModel;
    private $ticketModel;

    public function __construct()
    {
        $this->userModel = new User();
        $this->ticketModel = new Ticket();
    }

    public function register()
    {
        if ($this->isLoggedIn()) {
            $this->redirect('user/profile');
        }

        $this->view('user/register', ['errors' => [], 'old' => []]);
    }

    public function store()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('user/register');
        }

        if ($this->isLoggedIn()) {
            $this->redirect('user/profile');
        }

        $old = [
            'name'  => trim($_POST['name'] ?? ''),
            'email' => strtolower(trim($_POST['email'] ?? '')),
            'phone' => trim($_POST['phone'] ?? ''),
        ];

        $validator = new Validator($_POST);
        $validator
            ->required('name', 'Le nom')
            ->min('name', 3, 'Le nom')
            ->max('name', 100, 'Le nom')
            ->required('email', 'L\'email')
            ->email('email', 'L\'email')
            ->max('email', 150, 'L\'email')
            ->required('password', 'Le mot de passe')
            ->min('password', 6, 'Le mot de passe')
            ->max('password', 100, 'Le mot de passe')
            ->required('password_confirm', 'La confirmation')
            ->same('password_confirm', 'password', 'La confirmation');

        if ($old['phone'] !== '') {
            $validator->phone('phone', 'Le téléphone');
        }

        if (!$validator->passes()) {
            $this->view('user/register', ['errors' => $validator->errors(), 'old' => $old]);
            return;
        }

        $result = $this->userModel->create([
            'name'     => $old['name'],
            'email'    => $old['email'],
            'password' => $_POST['password'] ?? '',
            'phone'    => $old['phone'],
        ]);

        if (!$result['success']) {
            $this->view('user/register', [
                'errors' => ['global' => implode(' ', $result['errors'])],
                'old'    => $old,
            ]);
            return;
        }

        $user = $this->userModel->findSafe($result['id']);
        session_regenerate_id(true);
        $_SESSION['user'] = $user;
        $this->flash('success', 'Compte créé avec succès. Bienvenue !');
        $this->redirect('user/profile');
    }

    public function login()
    {
        if ($this->isLoggedIn()) {
            $this->redirect($this->isAdmin() ? 'admin/dashboard' : 'user/profile');
        }

        $this->view('user/login', ['error' => '', 'email' => '']);
    }

    public function auth()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('user/login');
        }

        if ($this->isLoggedIn()) {
            $this->redirect($this->isAdmin() ? 'admin/dashboard' : 'user/profile');
        }

        $email = strtolower(trim($_POST['email'] ?? ''));
        $password = $_POST['password'] ?? '';
        $key = 'login_' . sha1($email . '|' . ($_SERVER['REMOTE_ADDR'] ?? 'local'));

        if ($this->loginLocked($key)) {
            $this->view('user/login', [
                'error' => 'Trop de tentatives. Réessayez dans quelques minutes.',
                'email' => $email,
            ]);
            return;
        }

        $user = $this->userModel->attemptLogin($email, $password);

        if (!$user) {
            $this->failedLogin($key);
            $this->view('user/login', [
                'error' => 'Email ou mot de passe incorrect.',
                'email' => $email,
            ]);
            return;
        }

        $this->clearLoginAttempts($key);
        session_regenerate_id(true);
        $_SESSION['user'] = $user;

        if ($user['role'] === 'admin') {
            $this->flash('success', 'Bienvenue dans le back office.');
            $this->redirect('admin/dashboard');
        }

        $this->flash('success', 'Connexion réussie.');
        $this->redirect('user/profile');
    }

    public function profile()
    {
        $this->requireLogin();

        $user = $this->currentUser();
        $tickets = $this->ticketModel->findByUser((int) $user['id']);

        $this->view('user/profile', [
            'user'    => $user,
            'tickets' => $tickets,
        ]);
    }

    public function logout()
    {
        unset($_SESSION['user']);
        session_regenerate_id(true);
        $this->flash('success', 'Vous êtes déconnecté.');
        $this->redirect('home');
    }
}
