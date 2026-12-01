<?php

/**
 * This class opens ONE connection to the database with PDO and gives it
 * back every time a Model needs it (so we don't open 10 connections).
 * PDO is required by the teacher for every request to the database.
 */
class Database
{
    private static ?PDO $pdo = null;

    public static function getConnection(): PDO
    {
        if (self::$pdo === null) {
            require_once __DIR__ . '/config.php';

            $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';

            self::$pdo = new PDO($dsn, DB_USER, DB_PASS, [
                // if a query fails, PDO throws an exception instead of staying silent
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                // fetch() gives an associative array ($row['nom']) instead of a numbered one
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]);
        }

        return self::$pdo;
    }
}
