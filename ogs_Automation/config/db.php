<?php
/**
 * OGS Automation System
 * Secure Database Connection (PDO)
 */

$DB_HOST = "localhost";         // Your MySQL host
$DB_NAME = "ogs_system";        // Your database name
$DB_USER = "root";              // Your MySQL username
$DB_PASS = "";                  // Your MySQL password

// ---- OPTIONAL: ENABLE WHEN MOVING TO PRODUCTION ----
// $DB_HOST = "127.0.0.1";
// $DB_NAME = "ogs_system";
// $DB_USER = "ogs_user";
// $DB_PASS = "strong-password-here";

try {
    $pdo = new PDO(
        "mysql:host={$DB_HOST};dbname={$DB_NAME};charset=utf8mb4",
        $DB_USER,
        $DB_PASS,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
} catch (PDOException $e) {

    // Friendly error on production
    if (!empty($_SERVER['HTTP_HOST']) && $_SERVER['HTTP_HOST'] !== 'localhost') {
        die("Database connection error. Please contact ICT.");
    }

    // Detailed error on local machine
    die("Database connection failed: " . $e->getMessage());
}
