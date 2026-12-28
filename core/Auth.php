<?php
declare(strict_types=1);

final class Auth
{
    private const ROLE_KEY = '_smart_sport_role';
    private const AUTH_BACK_KEY = '_smart_sport_back_authenticated';
    private const FLASH_KEY = '_smart_sport_flash';

    private const ADMIN_ROLES = ['admin', 'administrator', 'organizer', 'organisateur'];
    private const ORDINARY_ROLES = ['user', 'player', 'joueur', 'client', 'member', 'membre', 'standard', 'guest'];

    private string $backofficePin;

    public function __construct(array $config = [])
    {
        Csrf::ensureSessionStarted();
        $this->backofficePin = (string)($config['backoffice_pin'] ?? 'sport2026');
        if (!isset($_SESSION[self::ROLE_KEY])) {
            $_SESSION[self::ROLE_KEY] = 'guest';
        }
    }

    public function currentUserId(): ?int
    {
        if (isset($_SESSION['user_id']) && is_numeric($_SESSION['user_id'])) {
            $id = (int)$_SESSION['user_id'];
            return $id > 0 ? $id : null;
        }
        return null;
    }

    public function currentRole(): string
    {
        if (!empty($_SESSION['user_role']) && is_string($_SESSION['user_role'])) {
            return strtolower(trim($_SESSION['user_role']));
        }
        if (!empty($_SESSION['role']) && is_string($_SESSION['role'])) {
            return strtolower(trim($_SESSION['role']));
        }
        return strtolower(trim((string)($_SESSION[self::ROLE_KEY] ?? 'guest')));
    }

    public function hasExplicitAdminRole(): bool
    {
        return in_array($this->currentRole(), self::ADMIN_ROLES, true);
    }

    public function hasExplicitNonAdminSession(): bool
    {
        $role = $this->currentRole();
        if (in_array($role, self::ADMIN_ROLES, true)) {
            return false;
        }
        if ($this->currentUserId() !== null || !empty($_SESSION['user_email']) || !empty($_SESSION['username'])) {
            return true;
        }
        return in_array($role, ['user', 'player', 'joueur', 'client', 'member', 'membre', 'standard'], true);
    }

    public function isBackOfficeAuthenticated(): bool
    {
        if (!empty($_SESSION[self::AUTH_BACK_KEY]) && $_SESSION[self::AUTH_BACK_KEY] === true) {
            return true;
        }
        return $this->hasExplicitAdminRole();
    }

    public function loginBackOffice(string $pin): bool
    {
        if ($pin === '' || !hash_equals($this->backofficePin, $pin)) {
            return false;
        }
        session_regenerate_id(true);
        $_SESSION[self::AUTH_BACK_KEY] = true;
        if (empty($_SESSION['user_role']) && empty($_SESSION['role'])) {
            $_SESSION[self::ROLE_KEY] = 'admin';
        }
        return true;
    }

    public function logoutBackOffice(): void
    {
        $_SESSION[self::AUTH_BACK_KEY] = false;
        $_SESSION[self::ROLE_KEY] = 'guest';
        unset($_SESSION[self::AUTH_BACK_KEY]);
    }

    public function setFlash(string $type, string $message): void
    {
        $allowedTypes = ['success', 'error', 'warning', 'info'];
        $safeType = in_array($type, $allowedTypes, true) ? $type : 'info';
        if (!isset($_SESSION[self::FLASH_KEY]) || !is_array($_SESSION[self::FLASH_KEY])) {
            $_SESSION[self::FLASH_KEY] = [];
        }
        $_SESSION[self::FLASH_KEY][] = ['type' => $safeType, 'message' => $message];
    }

    public function consumeFlashes(): array
    {
        $messages = $_SESSION[self::FLASH_KEY] ?? [];
        $_SESSION[self::FLASH_KEY] = [];
        return is_array($messages) ? $messages : [];
    }
}
