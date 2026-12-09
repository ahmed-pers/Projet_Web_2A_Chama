<?php

require_once __DIR__ . '/../models/AdminModel.php';
require_once __DIR__ . '/../helpers/Validator.php';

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

    public static function requireLogin(): void
    {
        if (!self::isLoggedIn()) {
            header('Location: login.php');
            exit;
        }
    }

    public static function attemptLogin(PDO $pdo, string $username, string $password): array
    {
        self::startSession();

        $validator = (new Validator(['username' => $username, 'password' => $password]))
            ->required('username')->length('username', 3, 50)
            ->required('password');

        if (!$validator->passes()) {
            return $validator->errors();
        }

        $admin = (new AdminModel($pdo))->findByUsername($username);

        if ($admin === null || !password_verify($password, $admin['password_hash'])) {
            return ['form' => Translator::get('err_login')];
        }

        session_regenerate_id(true);
        $_SESSION['admin_id'] = (int) $admin['id_admin'];
        $_SESSION['admin_username'] = $admin['username'];

        return [];
    }

    public static function logout(): void
    {
        self::startSession();
        $_SESSION = [];
        session_destroy();
    }
}
