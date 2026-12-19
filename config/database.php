<?php
/**
 * NS Prime Sports - Database Configuration
 * Compatible with PHP 8.1+, MySQL 5.7+, MySQL 8.0+, MariaDB, and cPanel Shared Hosting
 */

// Database Credentials
define('DB_HOST', getenv('DB_HOST') ?: '127.0.0.1');
define('DB_PORT', getenv('DB_PORT') ?: '3306');
define('DB_NAME', getenv('DB_NAME') ?: 'ns_prime_sports');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') ?: 'maharMilan@33221');
define('DB_CHARSET', 'utf8mb4');

/**
 * Get PDO Database Connection
 * Uses singleton pattern to reuse connection across request
 */
function getDB(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $dsn = "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci"
        ];
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            // Log error internally in production
            error_log("Database Connection Error: " . $e->getMessage());
            die("<div style='font-family:sans-serif;padding:30px;background:#121212;color:#fff;border-left:5px solid #E50914;max-width:650px;margin:50px auto;border-radius:8px;'>
                <h2 style='color:#E50914;margin-top:0;'>NS Prime Sports - Database Connection Error</h2>
                <p>Could not connect to the database. Please verify your credentials in <code>config/database.php</code> or ensure MySQL is running.</p>
                <p style='color:#aaa;font-size:13px;'>Error: " . htmlspecialchars($e->getMessage()) . "</p>
            </div>");
        }
    }
    return $pdo;
}
