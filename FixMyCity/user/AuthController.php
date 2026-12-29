<?php
require_once __DIR__ . '/../config/database.php';

class AuthController
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnexion();
    }

    public function register(): void
    {
        self::requirePost();
        $this->verifyCsrfOrRedirect();
        $username = trim((string) ($_POST['username'] ?? ''));
        $email = trim((string) ($_POST['email'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        if (mb_strlen($username) < 3 || mb_strlen($username) > 50 || !filter_var($email, FILTER_VALIDATE_EMAIL)
            || mb_strlen($email) > 150 || strlen($password) < 8 || $password !== (string) ($_POST['password_confirm'] ?? '')) {
            self::redirect('invalid');
        }
        try {
            $stmt = $this->db->prepare('INSERT INTO users (username, email, password, role) VALUES (?, ?, ?, \'user\')');
            $stmt->execute([$username, $email, password_hash($password, PASSWORD_DEFAULT)]);
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') self::redirect('exists');
            throw $e;
        }
        self::redirect('registered');
    }

    public function login(): void
    {
        self::requirePost();
        $this->verifyCsrfOrRedirect();
        $identity = trim((string) ($_POST['identity'] ?? ''));
        $stmt = $this->db->prepare('SELECT id, username, email, password, role FROM users WHERE username = :name OR email = :email LIMIT 1');
        $stmt->execute(['name' => $identity, 'email' => $identity]);
        $user = $stmt->fetch();
        if (!$user || !password_verify((string) ($_POST['password'] ?? ''), $user['password'])) self::redirect('credentials');
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int) $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['email'] = $user['email'];
        $_SESSION['role'] = $user['role'];
        $next = self::safeReturn((string) ($_POST['next'] ?? ''));
        $default = $user['role'] === 'admin' ? '../services.php#admin' : '../services.php';
        header('Location: ' . ($next !== '' ? $next : $default));
        exit;
    }

    public function forgotPassword(): void
    {
        self::requirePost();
        $this->verifyCsrfOrRedirect();
        $email = trim((string) ($_POST['email'] ?? ''));
        if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $stmt = $this->db->prepare('SELECT id FROM users WHERE email = ?');
            $stmt->execute([$email]);
            $userId = $stmt->fetchColumn();
            if ($userId) {
                $token = bin2hex(random_bytes(32));
                $hash = hash('sha256', $token);
                $stmt = $this->db->prepare('INSERT INTO password_reset (user_id, token_hash, expires_at) VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 1 HOUR)) ON DUPLICATE KEY UPDATE token_hash = VALUES(token_hash), expires_at = VALUES(expires_at)');
                $stmt->execute([$userId, $hash]);
                $link = $this->baseUrl() . '/index.php?action=auth&mode=reset&token=' . urlencode($token);
                $sent = @mail($email, 'FIXMYCITY password reset', "Use this link within one hour to reset your password:\n\n$link");
                if (!$sent && (($_SERVER['HTTP_HOST'] ?? '') === 'localhost' || str_starts_with($_SERVER['HTTP_HOST'] ?? '', 'localhost:'))) {
                    header('Location: index.php?action=auth&message=sent&mode=reset&token=' . urlencode($token));
                    exit;
                }
            }
        }
        self::redirect('sent');
    }

    public function resetPassword(): void
    {
        self::requirePost();
        $this->verifyCsrfOrRedirect();
        $token = (string) ($_POST['token'] ?? '');
        $password = (string) ($_POST['password'] ?? '');
        if (strlen($token) !== 64 || strlen($password) < 8) self::redirect('expired');
        $stmt = $this->db->prepare('SELECT user_id FROM password_reset WHERE token_hash = ? AND expires_at > NOW()');
        $stmt->execute([hash('sha256', $token)]);
        $userId = $stmt->fetchColumn();
        if (!$userId) self::redirect('expired');
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare('UPDATE users SET password = ? WHERE id = ?');
            $stmt->execute([password_hash($password, PASSWORD_DEFAULT), $userId]);
            $stmt = $this->db->prepare('DELETE FROM password_reset WHERE user_id = ?');
            $stmt->execute([$userId]);
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
        self::redirect('reset');
    }

    public function logout(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
        }
        session_destroy();
        header('Location: index.php?action=auth');
        exit;
    }

    public static function isAuthenticated(): bool { return !empty($_SESSION['user_id']); }
    public static function hasRole(string $role): bool { return self::isAuthenticated() && ($_SESSION['role'] ?? null) === $role; }
    /** Only allow safe relative return paths (no open redirects). */
    public static function safeReturn(string $raw): string
    {
        $raw = trim($raw);
        if ($raw === '' || str_contains($raw, '://') || str_starts_with($raw, '//')
            || str_contains($raw, '\\') || preg_match('/[\r\n]/', $raw)) {
            return '';
        }
        if (str_starts_with($raw, '../') || str_starts_with($raw, 'index.php?')
            || str_starts_with($raw, '/Projet_Web_2A_Chama/')) {
            return $raw;
        }
        return '';
    }

    public static function requireAuth(): void {
        if (!self::isAuthenticated()) {
            $script = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
            if (strpos($script, '/FixMyCity/') !== false) {
                $login = 'index.php?action=auth';
            } else {
                // From any other module, go to the shared FixMyCity auth page.
                $login = '../FixMyCity/index.php?action=auth';
                if (preg_match('#^(.*)/(lost-and-found|transport|smart-vet|smart-queue|mybledi|frontoffice|backoffice)(/.*)?$#', $script, $m)) {
                    $login = $m[1] . '/FixMyCity/index.php?action=auth';
                }
            }
            if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') {
                $requestUri = (string) ($_SERVER['REQUEST_URI'] ?? '');
                $next = self::safeReturn($requestUri);
                if ($next !== '' && !str_contains($next, 'action=auth') && !str_contains($next, 'action=logout')) {
                    $login .= '&next=' . rawurlencode($next);
                }
            }
            header('Location: ' . $login);
            exit;
        }
    }
    public static function requireRole(string $role): void { self::requireAuth(); if (($_SESSION['role'] ?? null) !== $role) { http_response_code(403); die('Access denied.'); } }

    public function getCsrfToken(): string
    {
        if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        return $_SESSION['csrf_token'];
    }

    private function verifyCsrfOrRedirect(): void
    {
        $token = (string) ($_POST['csrf_token'] ?? '');
        if ($token === '' || !hash_equals($this->getCsrfToken(), $token)) self::redirect('invalid');
    }

    private function baseUrl(): string
    {
        $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
        return ($https ? 'https://' : 'http://') . ($_SERVER['HTTP_HOST'] ?? 'localhost') . rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? '/userCrud/index.php'), '/');
    }

    private static function requirePost(): void { if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') { http_response_code(405); exit('Method not allowed'); } }
    private static function redirect(string $message): void {
        $next = self::safeReturn((string) ($_POST['next'] ?? $_GET['next'] ?? ''));
        header('Location: index.php?action=auth&message=' . urlencode($message) . ($next !== '' ? '&next=' . rawurlencode($next) : ''));
        exit;
    }
}
