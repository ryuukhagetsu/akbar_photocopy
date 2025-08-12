<?php
/**
 * Database Configuration File
 * Akbar Photocopy - Database Connection
 */

// Database configuration
define('DB_HOST', 'localhost');
define('DB_USERNAME', 'ryuukhagetsu');
define('DB_PASSWORD', 'smileforyou');
define('DB_NAME', 'akbar_photocopy');
define('DB_CHARSET', 'utf8mb4');

class Database {
    private static $instance = null;
    private $connection;
    
    private function __construct() {
        try {
            $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
            
            $options = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4"
            ];
            
            $this->connection = new PDO($dsn, DB_USERNAME, DB_PASSWORD, $options);
            
        } catch (PDOException $e) {
            die("Connection failed: " . $e->getMessage());
        }
    }
    
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new Database();
        }
        return self::$instance;
    }
    
    public function getConnection() {
        return $this->connection;
    }
    
    // Method untuk mencegah cloning
    private function __clone() {}
    
    // Method untuk mencegah unserialization
    public function __wakeup() {
        throw new Exception("Cannot unserialize singleton");
    }
}

// Function helper untuk mendapatkan koneksi database
function getDB() {
    return Database::getInstance()->getConnection();
}

// Test connection (uncomment untuk testing)
/*
try {
    $db = getDB();
    echo "Database connection successful!";
} catch (Exception $e) {
    echo "Database connection failed: " . $e->getMessage();
}
*/
?>