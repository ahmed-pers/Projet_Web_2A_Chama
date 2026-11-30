<?php
// Connexion PDO centralisée (patron Singleton), comme vu en cours.
class config
{
    private static $pdo = null;

    public static function getConnexion()
    {
        if (!isset(self::$pdo)) {
            $servername = "localhost";
            $username   = "root";
            $password   = "";          // XAMPP : vide par défaut
            $dbname     = "mybledi";
            try {
                self::$pdo = new PDO(
                    "mysql:host=$servername;dbname=$dbname;charset=utf8mb4",
                    $username,
                    $password
                );
                // Lancer une PDOException à chaque erreur
                self::$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
                // Chaque ligne = tableau associatif indexé par le nom des colonnes
                self::$pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
                // Pas d'echo ici : un affichage avant header() casserait les redirections.
            } catch (Exception $e) {
                error_log($e->getMessage());
                die('Erreur : impossible de se connecter à la base de données.');
            }
        }
        return self::$pdo;
    }
}
