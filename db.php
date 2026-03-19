<?php
// ============================================================
// VITE & GOURMAND — Connexion à la base de données
// config/db.php
// IMPORTANT : Ce fichier est dans .gitignore — ne jamais
// versionner les identifiants de connexion !
// ============================================================

define('DB_HOST', 'localhost');
define('DB_NAME', 'vite_gourmand');
define('DB_USER', 'root');        // Changer en production
define('DB_PASS', '');            // Changer en production
define('DB_CHARSET', 'utf8mb4');

/**
 * Retourne une instance PDO (connexion à la BDD).
 * Utilise le pattern Singleton pour n'ouvrir qu'une seule connexion.
 */
function getDB(): PDO {
    static $pdo = null;

    if ($pdo === null) {
        $dsn = sprintf(
            'mysql:host=%s;dbname=%s;charset=%s',
            DB_HOST, DB_NAME, DB_CHARSET
        );

        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];

        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            // En production : logger l'erreur, ne jamais afficher les détails
            error_log('Erreur BDD : ' . $e->getMessage());
            http_response_code(500);
            die('Service temporairement indisponible. Veuillez réessayer plus tard.');
        }
    }

    return $pdo;
}
