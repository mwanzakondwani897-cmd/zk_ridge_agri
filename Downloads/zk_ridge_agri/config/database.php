<?php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'zk_ridge_agri');

function getDB(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        try {
            // First connect without DB name to ensure database exists
            $pdo_init = new PDO(
                "mysql:host=" . DB_HOST . ";charset=utf8mb4",
                DB_USER, DB_PASS,
                [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
            );
            $pdo_init->exec("CREATE DATABASE IF NOT EXISTS `" . DB_NAME . "`");
            
            // Connect to actual DB
            $pdo = new PDO(
                "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
                DB_USER, DB_PASS,
                [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false
                ]
            );
            
            // Set timezone
            $pdo->exec("SET SESSION time_zone = '+02:00'");
        } catch (PDOException $e) {
            die('DB connection failed: ' . $e->getMessage());
        }
    }
    return $pdo;
}
