<?php

class Database
{
    private static ?PDO $pdo = null;

    public static function getConnection(): PDO
    {
        if (self::$pdo === null) {
            require_once __DIR__ . '/config.php';

            $dsn = 'oci:dbname=//' . DB_HOST . ':' . DB_PORT . '/' . DB_SERVICE . ';charset=UTF8';

            self::$pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_CASE => PDO::CASE_LOWER,
            ]);
        }

        return self::$pdo;
    }
}
