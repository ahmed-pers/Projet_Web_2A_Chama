<?php
declare(strict_types=1);

/*
 * Database configuration.
 * Production: set DB_HOST, DB_PORT, DB_NAME, DB_USER and DB_PASS as environment
 * variables and use a dedicated least-privilege MySQL account (never root).
 * Local XAMPP defaults keep the existing demo database working unchanged.
 */

return [
    'host' => (string) (getenv('DB_HOST') ?: '127.0.0.1'),
    'port' => (string) (getenv('DB_PORT') ?: '3306'),
    'name' => (string) (getenv('DB_NAME') ?: 'lost_and_found'),
    'user' => (string) (getenv('DB_USER') ?: 'root'),
    'pass' => (string) (getenv('DB_PASS') !== false ? getenv('DB_PASS') : ''),
];
