<?php

/**
 * This class opens ONE connection to the database with PDO and gives it
 * back every time a Model needs it (so we don't open 10 connections).
 * PDO is required by the teacher for every request to the database.
 *
 * This project uses Oracle, through PHP's "pdo_oci" driver.
 */
class Database
{
    private static ?PDO $pdo = null;

    public static function getConnection(): PDO
    {
        if (self::$pdo === null) {
            require_once __DIR__ . '/config.php';

            // "oci:dbname=//host:port/service_name" avoids needing a tnsnames.ora file
            $dsn = 'oci:dbname=//' . DB_HOST . ':' . DB_PORT . '/' . DB_SERVICE . ';charset=UTF8';

            self::$pdo = new PDO($dsn, DB_USER, DB_PASS, [
                // if a query fails, PDO throws an exception instead of staying silent
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                // fetch() gives an associative array ($row['nom']) instead of a numbered one
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                // IMPORTANT for Oracle: without this, Oracle gives back column names in
                // UPPERCASE (e.g. $row['NOM'] instead of $row['nom']), and every page in
                // this project reads lowercase keys like $row['nom'].
                PDO::ATTR_CASE => PDO::CASE_LOWER,
            ]);
        }

        return self::$pdo;
    }
}
