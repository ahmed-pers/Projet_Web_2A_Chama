<?php

class Database
{
    private static ?PDO $pdo = null;

    public static function getConnection(): PDO
    {
        if (self::$pdo === null) {
            require_once __DIR__ . '/config.php';

            $options = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ];

            try {
                self::$pdo = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4', DB_USER, DB_PASS, $options);
            } catch (PDOException $e) {
                if ($e->getCode() === '1049' || str_contains($e->getMessage(), 'Unknown database')) {
                    $serverPdo = new PDO('mysql:host=' . DB_HOST . ';charset=utf8mb4', DB_USER, DB_PASS, $options);
                    $serverPdo->exec('CREATE DATABASE IF NOT EXISTS `' . DB_NAME . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci');
                    self::$pdo = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4', DB_USER, DB_PASS, $options);
                    self::importSchema(self::$pdo);
                } else {
                    throw $e;
                }
            }

            // Import schema if tables are missing.
            try {
                $hasTable = self::$pdo->query("SHOW TABLES LIKE 'ville'")->fetchColumn();
                if (!$hasTable) {
                    self::importSchema(self::$pdo);
                }
            } catch (Throwable $e) {
                // ignore
            }
        }

        return self::$pdo;
    }

    private static function importSchema(PDO $pdo): void
    {
        $file = __DIR__ . '/../smart_vet.sql';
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
                // ignore
            }
        }
    }
}
