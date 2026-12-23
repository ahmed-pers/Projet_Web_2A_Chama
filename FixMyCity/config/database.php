<?php
/**
 * config/database.php
 * Secure PDO database connection (Singleton)
 */
class Database
{
    private static $pdo = null;

    public static function getConnexion()
    {
        if (!isset(self::$pdo)) {
            $host = 'localhost';
            $dbName = 'fixmycity';
            $user = 'root';
            $pass = '';
            $options = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ];

            try {
                self::$pdo = new PDO("mysql:host=$host;dbname=$dbName;charset=utf8mb4", $user, $pass, $options);
            } catch (PDOException $e) {
                // If the database does not exist yet, create it and retry.
                if ($e->getCode() === '1049' || str_contains($e->getMessage(), 'Unknown database')) {
                    $serverPdo = new PDO("mysql:host=$host;charset=utf8mb4", $user, $pass, $options);
                    $serverPdo->exec("CREATE DATABASE IF NOT EXISTS `$dbName` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
                    self::$pdo = new PDO("mysql:host=$host;dbname=$dbName;charset=utf8mb4", $user, $pass, $options);
                } else {
                    die('Erreur: ' . $e->getMessage());
                }
            }

            self::ensureSchema(self::$pdo);
            self::ensureTransportData(self::$pdo);
        }
        return self::$pdo;
    }

    private static function ensureTransportData(PDO $pdo): void
    {
        // Create transport_shop and seed default shops/vehicles on existing databases as well.
        self::importSqlFile($pdo, __DIR__ . '/../../transport/config/schema.sql');
        self::importSqlFile($pdo, __DIR__ . '/../../transport/config/transport-seed.sql');
    }

    private static function ensureSchema(PDO $pdo): void
    {
        try {
            $hasUsers = $pdo->query("SHOW TABLES LIKE 'users'")->fetchColumn();
        } catch (Throwable $e) {
            $hasUsers = false;
        }

        // Auto-import core schemas on a fresh database so the app works out of the box.
        if (!$hasUsers) {
            $schemaFiles = [
                __DIR__ . '/fixmycity.sql',
                __DIR__ . '/../../lost-and-found/config/lost_and_found.sql',
                __DIR__ . '/../../transport/config/schema.sql',
                __DIR__ . '/../../transport/config/transport-seed.sql',
                __DIR__ . '/../../transport/config/rental-migration.sql',
                __DIR__ . '/../../transport/config/rental-payment-migration.sql',
                __DIR__ . '/../../transport/config/vehicle-coordinates-migration.sql',
            ];
            foreach ($schemaFiles as $file) {
                self::importSqlFile($pdo, $file);
            }
        }
    }

    private static function importSqlFile(PDO $pdo, string $file): void
    {
        if (!is_file($file)) {
            return;
        }
        $sql = file_get_contents($file);
        if ($sql === false || trim($sql) === '') {
            return;
        }
        // Remove UTF-8 BOM and split into statements.
        $sql = preg_replace('/^\xEF\xBB\xBF/', '', $sql);
        $statements = preg_split('/;\s*[\r\n]+/', $sql);
        foreach ($statements as $statement) {
            $statement = trim($statement);
            if ($statement === '' || str_starts_with($statement, '--') || str_starts_with($statement, '/*')) {
                // Strip leading comment lines.
                $lines = array_filter(array_map('trim', preg_split('/\R/', $statement)), static function ($line) {
                    return $line !== '' && !str_starts_with($line, '--');
                });
                $statement = trim(implode("\n", $lines));
            }
            if ($statement === '') {
                continue;
            }
            // Skip CREATE/USE DATABASE when we're already connected to the target DB.
            if (preg_match('/^(CREATE\s+DATABASE|USE)\b/i', $statement)) {
                continue;
            }
            try {
                $pdo->exec($statement);
            } catch (Throwable $e) {
                // Ignore "already exists" / duplicate seed errors to keep bootstrap idempotent.
            }
        }
    }
}
