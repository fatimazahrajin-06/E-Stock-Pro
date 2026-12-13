<?php
// FICHIER MODELE : copiez-le en config/database.php
// puis remplacez User et Password par vos identifiants MySQL.

class ConnexionBDD{
    // parametres de connexion
    private const HOST = 'localhost';
    private const Db_NAME = 'gestion_stock_db';
    private const User = 'votre_utilisateur_mysql';      // <-- a modifier
    private const Password = 'votre_mot_de_passe_mysql'; // <-- a modifier
    private const CHARSET = 'utf8mb4';
    // l'unique connexion
    private static ?PDO $instance = null;
    // Interdit "new ConnexionBDD()" depuis l'exterieur
    private function __construct() {}
    // interdit le clonage de l'objet
    private function __clone() {}

    public static function getInstance(): PDO
    {
        if (self::$instance === null) {
            $dsn = 'mysql:host=' . self::HOST . ';dbname=' . self::Db_NAME . ';charset=' . self::CHARSET;

            $options = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ];

            try {
                self::$instance = new PDO($dsn, self::User, self::Password, $options);
            } catch (PDOException $e) {
                error_log('connexion BDD impossible : ' . $e->getMessage());
                http_response_code(500);
                exit('Erreur technique : connexion a la base de donnees impossible.');
            }
        }
        return self::$instance;
    }
}

// echappe une valeur avant affichage dans le HTML (protection XSS)
function e(?string $val): string
{
    return htmlspecialchars($val ?? '', ENT_QUOTES, 'UTF-8');
}