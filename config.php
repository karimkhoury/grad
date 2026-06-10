<?php
// config.php - Secure Database Connection Interface
define('DB_HOST', 'localhost');
define('DB_USER', 'karim_admin');
define('DB_PASS', 'Secure_Flashing_Token_2026!');
define('DB_NAME', 'karim_mobile_db');

try {
    // Initialize PDO connection instance with security flags enabled
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4", DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false, // Enforces native SQL injection protection
    ]);
} catch (PDOException $e) {
    // Terminate connection failures silently to hide system directory paths from attackers
    die("System Infrastructure Error: Contact your server administrator.");
}
?>