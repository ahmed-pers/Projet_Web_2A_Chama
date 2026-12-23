<?php
/**
 * Connexion unique a la base de donnees avec PDO (pattern Singleton).
 */
class Database
{
    private static $instance = null;
    private $pdo;

    private function __construct()
    {
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];

        try {
            $this->pdo = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4', DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            if ($e->getCode() === '1049' || str_contains($e->getMessage(), 'Unknown database')) {
                $serverPdo = new PDO('mysql:host=' . DB_HOST . ';charset=utf8mb4', DB_USER, DB_PASS, $options);
                $serverPdo->exec('CREATE DATABASE IF NOT EXISTS `' . DB_NAME . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
                $this->pdo = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4', DB_USER, DB_PASS, $options);
                $this->importSchema($this->pdo);
            } else {
                die('Erreur de connexion a la base de donnees : ' . $e->getMessage());
            }
        }

        // If DB exists but tables are missing, import schema.
        try {
            $hasUsers = $this->pdo->query("SHOW TABLES LIKE 'users'")->fetchColumn();
            if (!$hasUsers) {
                $this->importSchema($this->pdo);
            }
        } catch (Throwable $e) {
            // ignore
        }
    }

    private function importSchema(PDO $pdo): void
    {
        $file = __DIR__ . '/../database.sql';
        if (!is_file($file)) {
            return;
        }
        $sql = file_get_contents($file);
        if ($sql === false || trim($sql) === '') {
            return;
        }
        $sql = preg_replace('/^\xEF\xBB\xBF/', '', $sql);
        $statements = preg_split('/;\s*[\r\n]+/', $sql);
        foreach ($statements as $statement) {
            $statement = trim($statement);
            $lines = array_values(array_filter(array_map('trim', preg_split('/\R/', $statement)), static function ($line) {
                return $line !== '' && !str_starts_with($line, '--');
            }));
            $statement = trim(implode("\n", $lines));
            if ($statement === '' || preg_match('/^(CREATE\s+DATABASE|USE)\b/i', $statement)) {
                continue;
            }
            try {
                $pdo->exec($statement);
            } catch (Throwable $e) {
                // ignore idempotent/seed errors
            }
        }
    }

    public static function getConnection()
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }

        return self::$instance->pdo;
    }
}
