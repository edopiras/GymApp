<?php
// =============================================
// GymApp - Configurazione Database
// Modifica i valori con le tue credenziali XAMPP
// =============================================

define('DB_HOST', 'localhost');
define('DB_USER', 'root');        // utente MySQL XAMPP default
define('DB_PASS', '');            // password MySQL XAMPP default (vuota)
define('DB_NAME', 'gymapp');
define('DB_CHARSET', 'utf8mb4');

define('APP_NAME', 'GymApp');
define('APP_URL', 'http://localhost/APP_CREAMUSCLE');
define('APP_VERSION', '1.0.0');

// Sessione
define('SESSION_LIFETIME', 86400); // 24 ore

// Sicurezza
define('HASH_ALGO', PASSWORD_BCRYPT);
define('HASH_COST', 12);

// =============================================
// Connessione PDO (Singleton)
// =============================================
class Database {
    private static ?PDO $instance = null;

    public static function getConnection(): PDO {
        if (self::$instance === null) {
            $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ];
            try {
                self::$instance = new PDO($dsn, DB_USER, DB_PASS, $options);
            } catch (PDOException $e) {
                die(json_encode(['error' => 'Connessione database fallita: ' . $e->getMessage()]));
            }
        }
        return self::$instance;
    }
}

// Funzione helper
function db(): PDO {
    return Database::getConnection();
}
