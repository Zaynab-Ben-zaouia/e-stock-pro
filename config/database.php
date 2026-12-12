<?php
// Connexion unique à la base de données (modèle Singleton)
class ConnexionBDD
{
    // Garde la connexion une fois créée
    private static ?PDO $instance = null;

    // Constructeur privé : on interdit "new ConnexionBDD()"
    private function __construct() {}

    public static function getInstance(): PDO
    {
        // On se connecte seulement la première fois
        if (self::$instance === null) {
            $dsn = 'mysql:host=127.0.0.1;dbname=gestion_stock_db;charset=utf8mb4';
            $options = [
                // Les erreurs SQL deviennent des exceptions
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                // Les résultats sont des tableaux associatifs
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                // Vraies requêtes préparées de MySQL
                PDO::ATTR_EMULATE_PREPARES => false,
            ];

            try {
                self::$instance = new PDO($dsn, 'root', '', $options);
            } catch (PDOException $e) {
                // On n'affiche pas les détails techniques au visiteur
                die('Erreur de connexion à la base de données.');
            }
        }

        return self::$instance;
    }
}

// Protège l'affichage contre les failles XSS
function e(?string $val): string
{
    return htmlspecialchars($val ?? '', ENT_QUOTES, 'UTF-8');
}
