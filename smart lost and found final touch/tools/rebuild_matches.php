<?php
declare(strict_types=1);

/* Rebuild transparent rule-based match suggestions from current item data. */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only');
}

require dirname(__DIR__) . '/config/db.php';
require dirname(__DIR__) . '/models/Match.php';
require dirname(__DIR__) . '/models/Notification.php';
require dirname(__DIR__) . '/core/matching.php';

$ids = db()->query('SELECT item_id FROM ITEMS ORDER BY item_id')->fetchAll(PDO::FETCH_COLUMN);
$total = 0;
foreach ($ids as $id) {
    $total += rebuild_matches_for_item((int) $id);
}

echo 'Rebuilt matches for ' . count($ids) . " items; {$total} pair scores stored.\n";
