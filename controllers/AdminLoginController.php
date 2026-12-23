<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

if (!function_exists('e')) {
    function e($value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}

/**
 * Back office login: an admin signs in with his EMAIL and a NUMERIC password (6 to 12 digits).
 * Kept apart from AuthController (the teammate's file), so it survives the merge.
 * Only accounts with role = 'admin' are accepted. Password check = password_verify() on the bcrypt hash.
 */
class AdminLoginController
{
    private const MAX_FAILS    = 5;      // wrong attempts before a short lock
    private const LOCK_SECONDS = 300;
    // Hash of a throw-away password: checked when the email is unknown, so timing does not reveal accounts
    private const DUMMY_HASH   = '$2y$10$x2i9s2.JkJdH94fiwdODIOkKjl.5nnH8y09RxKhVFLkpRkoGDTuZ.';

    private PDO $db;
    private AuthController $auth;

    public function __construct(AuthController $auth)
    {
        $this->db   = Database::getConnexion();
        $this->auth = $auth;
    }

    /** GET - the login form */
    public function showLogin(array $errors = [], array $old = []): void
    {
        if (($_SESSION['role'] ?? '') === 'admin') {
            header('Location: index.php?action=admin_reports');
            exit;
        }
        $csrfToken = $this->auth->getCsrfToken();
        require __DIR__ . '/../views/backoffice/admin_login.php';
    }

    /** POST - check the credentials */
    public function login(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            header('Location: index.php?action=admin_login');
            exit;
        }
        if (!$this->csrfOk($_POST['csrf_token'] ?? null)) {
            http_response_code(403);
            die('Invalid security token. Go back and try again.');
        }

        // short lock after too many wrong attempts
        if (($_SESSION['admin_lock_until'] ?? 0) > time()) {
            $wait = (int) ceil(($_SESSION['admin_lock_until'] - time()) / 60);
            $this->showLogin(['form' => "Too many attempts. Try again in about {$wait} minute(s)."]);
            return;
        }

        $email    = trim((string) ($_POST['email'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $old      = ['email' => $email];

        // server-side validation (the JS only helps the user, it is never trusted)
        $errors = [];
        if ($email === '' || strlen($email) > 150 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Enter a valid email address.';
        }
        if (!ctype_digit($password) || strlen($password) < 6 || strlen($password) > 12) {
            $errors['password'] = 'The password is numeric: 6 to 12 digits.';
        }
        if ($errors) {
            $this->showLogin($errors, $old);
            return;
        }

        $stmt = $this->db->prepare("SELECT id, username, password FROM users WHERE email = :email AND role = 'admin' LIMIT 1");
        $stmt->execute(['email' => $email]);
        $admin = $stmt->fetch();

        $ok = password_verify($password, $admin['password'] ?? self::DUMMY_HASH) && $admin !== false;

        if (!$ok) {
            $_SESSION['admin_fails'] = (int) ($_SESSION['admin_fails'] ?? 0) + 1;
            if ($_SESSION['admin_fails'] >= self::MAX_FAILS) {
                $_SESSION['admin_lock_until'] = time() + self::LOCK_SECONDS;
                $_SESSION['admin_fails']      = 0;
            }
            $this->showLogin(['form' => 'Incorrect email or password.'], $old);
            return;
        }

        session_regenerate_id(true);               // new session id after login (session fixation)
        unset($_SESSION['admin_fails'], $_SESSION['admin_lock_until']);
        $_SESSION['user_id']  = (int) $admin['id'];
        $_SESSION['username'] = (string) $admin['username'];
        $_SESSION['role']     = 'admin';

        header('Location: index.php?action=admin_reports');
        exit;
    }

    /** POST - log out (CSRF protected) */
    public function logout(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || !$this->csrfOk($_POST['csrf_token'] ?? null)) {
            http_response_code(403);
            die('Invalid request.');
        }
        $_SESSION = [];
        session_destroy();
        header('Location: index.php?action=admin_login');
        exit;
    }

    private function csrfOk(?string $token): bool
    {
        return is_string($token) && $token !== ''
            && hash_equals((string) ($_SESSION['csrf_token'] ?? ''), $token);
    }
}
