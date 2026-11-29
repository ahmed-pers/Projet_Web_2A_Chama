<?php
// CONTRÔLEUR : session, rôles et protection CSRF (aucun HTML ici).

/** Échappe une valeur avant de l'afficher dans une vue (anti-XSS). */
function e($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

class Auth
{
    public static function start()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
            session_start();
        }
    }

    public static function login(array $user)
    {
        self::start();
        session_regenerate_id(true); // évite la fixation de session
        $_SESSION['user'] = [
            'id'    => (int) $user['id'],
            'nom'   => $user['nom'],
            'email' => $user['email'],
            'role'  => $user['role'],
        ];
    }

    public static function user()
    {
        self::start();
        return $_SESSION['user'] ?? null;
    }

    public static function check()
    {
        return self::user() !== null;
    }

    /** Page d'accueil selon le rôle. */
    public static function homeFor($role)
    {
        return $role === 'admin' ? 'admin.php' : 'dashboard.php';
    }

    /** Bloque l'accès si non connecté ou si le rôle ne correspond pas. */
    public static function requireRole($role)
    {
        $u = self::user();
        if ($u === null) {
            header('Location: login.php');
            exit;
        }
        if ($u['role'] !== $role) {
            header('Location: ' . self::homeFor($u['role']));
            exit;
        }
        return $u;
    }

    public static function logout()
    {
        self::start();
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        session_destroy();
    }

    // ---- CSRF ----
    public static function csrfToken()
    {
        self::start();
        if (empty($_SESSION['csrf'])) {
            $_SESSION['csrf'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf'];
    }

    public static function verifyCsrf($token)
    {
        self::start();
        return !empty($_SESSION['csrf']) && is_string($token) && hash_equals($_SESSION['csrf'], $token);
    }

    // ---- Messages flash (affichés une seule fois) ----
    public static function setFlash($type, $message)
    {
        self::start();
        $_SESSION['flash'] = ['type' => $type, 'message' => $message];
    }

    public static function takeFlash()
    {
        self::start();
        $f = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);
        return $f;
    }
}
