<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';

final class SportDatabase
{
    private static ?PDO $pdo = null;

    public static function get(): PDO
    {
        if (self::$pdo === null) {
            $config = require __DIR__ . '/config.php';
            $dbName = (string) $config['db_name'];
            $options = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ];

            $host = getenv('DB_HOST') ?: 'localhost';
            $user = getenv('DB_USER') ?: 'root';
            $pass = getenv('DB_PASS') !== false ? (string) getenv('DB_PASS') : '';

            try {
                self::$pdo = new PDO("mysql:host={$host};dbname={$dbName};charset=utf8mb4", $user, $pass, $options);
            } catch (PDOException $e) {
                if ($e->getCode() !== '1049' && !str_contains($e->getMessage(), 'Unknown database')) {
                    throw $e;
                }
                $server = new PDO("mysql:host={$host};charset=utf8mb4", $user, $pass, $options);
                $server->exec("CREATE DATABASE IF NOT EXISTS `{$dbName}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
                self::$pdo = new PDO("mysql:host={$host};dbname={$dbName};charset=utf8mb4", $user, $pass, $options);
                self::importSchema(self::$pdo);
            }

            if (!self::$pdo->query("SHOW TABLES LIKE 'stadiums'")->fetchColumn()) {
                self::importSchema(self::$pdo);
            }
        }
        return self::$pdo;
    }

    private static function importSchema(PDO $pdo): void
    {
        $file = __DIR__ . '/smartcity_sport.sql';
        if (!is_file($file)) {
            return;
        }
        $sql = preg_replace('/^\xEF\xBB\xBF/', '', (string) file_get_contents($file));
        foreach (preg_split('/;\s*[\r\n]+/', $sql) ?: [] as $statement) {
            $statement = trim($statement);
            $lines = array_values(array_filter(
                array_map('trim', preg_split('/\R/', $statement) ?: []),
                static fn(string $line): bool => $line !== '' && !str_starts_with($line, '--')
            ));
            $statement = trim(implode("\n", $lines));
            if ($statement === '' || preg_match('/^(CREATE\s+DATABASE|USE)\b/i', $statement)) {
                continue;
            }
            try {
                $pdo->exec($statement);
            } catch (Throwable) {
                // Schema statements are idempotent on bootstrap; skip individual failures.
            }
        }
    }
}

final class SmartCsrf
{
    private const KEY = '_smart_sport_csrf_token';

    public static function token(): string
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
        if (empty($_SESSION[self::KEY]) || !is_string($_SESSION[self::KEY])) {
            $_SESSION[self::KEY] = bin2hex(random_bytes(32));
        }
        return $_SESSION[self::KEY];
    }

    public static function inputField(): string
    {
        return '<input type="hidden" name="csrf_token" value="' . e(self::token()) . '">';
    }

    public static function validate(?string $submitted): bool
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
        if (empty($_SESSION[self::KEY]) || !is_string($_SESSION[self::KEY])
            || !is_string($submitted) || $submitted === '') {
            return false;
        }
        return hash_equals($_SESSION[self::KEY], $submitted);
    }
}

function e(mixed $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
