<?php

require_once __DIR__ . '/../models/AdminModel.php';

/**
 * Handles the admin login session.
 * Every backoffice page starts by calling AuthController::requireLogin(),
 * which sends the visitor to login.php if they are not signed in.
 */
class AuthController
{
    private static function startSession(): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
    }

    public static function isLoggedIn(): bool
    {
        self::startSession();
        return !empty($_SESSION['admin_id'])
            || (!empty($_SESSION['user_id']) && ($_SESSION['role'] ?? '') === 'admin');
    }

    /** call this at the very top of every protected backoffice page */
    public static function requireLogin(): void
    {
        self::startSession();
        if (empty($_SESSION['admin_id'])
            && (empty($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin')) {
            header('Location: login.php');
            exit;
        }
    }

    /** @return string empty string on success, an error message on failure */
    public static function attemptLogin(PDO $pdo, string $username, string $password): string
    {
        self::startSession();

        if ($username === '' || $password === '') {
            return 'Please enter your username and password.';
        }

        $admin = (new AdminModel($pdo))->findByUsername($username);

        if ($admin === null || !password_verify($password, $admin['password_hash'])) {
            return 'Wrong username or password.';
        }

        $_SESSION['admin_id'] = (int) $admin['id_admin'];
        $_SESSION['admin_username'] = $admin['username'];
        return '';
    }

    public static function logout(): void
    {
        self::startSession();
        $_SESSION = [];
        session_destroy();
    }
}
