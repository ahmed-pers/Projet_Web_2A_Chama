<?php
declare(strict_types=1);

/*
 * Safe additive migration runner.
 * Tracks applied files in MIGRATIONS and never re-imports schema.sql/database.sql.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only');
}

require dirname(__DIR__) . '/config/db.php';

db()->exec('CREATE TABLE IF NOT EXISTS MIGRATIONS (
    migration VARCHAR(191) NOT NULL PRIMARY KEY,
    applied_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');

$dir = dirname(__DIR__) . '/sql/migrations';
$files = glob($dir . '/*.sql') ?: [];
sort($files, SORT_STRING);

$check = db()->prepare('SELECT 1 FROM MIGRATIONS WHERE migration = :name LIMIT 1');
$mark = db()->prepare('INSERT INTO MIGRATIONS (migration) VALUES (:name)');
$appliedAny = false;

if (!$files) {
    echo "No migrations found.\n";
    exit(0);
}

foreach ($files as $file) {
    $name = basename($file);
    $check->execute(['name' => $name]);
    if ($check->fetchColumn()) {
        echo "skip  {$name}\n";
        continue;
    }

    $sql = (string) file_get_contents($file);
    $sql = preg_replace('/--[^\r\n]*/', '', $sql) ?? $sql;
    $statements = array_values(array_filter(array_map('trim', explode(';', $sql)), 'strlen'));

    try {
        foreach ($statements as $statement) {
            db()->exec($statement);
        }
        $mark->execute(['name' => $name]);
        $appliedAny = true;
        echo "apply {$name}\n";
    } catch (Throwable $e) {
        fwrite(STDERR, "FAIL  {$name}: {$e->getMessage()}\n");
        exit(1);
    }
}

if ($appliedAny && is_file(dirname(__DIR__) . '/core/search.php')) {
    require_once dirname(__DIR__) . '/core/search.php';
    echo 'backfill search_norm: ' . backfill_search_norm() . " items\n";
    echo 'backfill coordinates: ' . backfill_item_coordinates() . " items\n";
}

echo "Migrations complete.\n";
