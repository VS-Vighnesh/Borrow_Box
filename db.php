<?php
/**
 * Database Connection File
 * File: db.php
 * Location: Project Root
 */

// Enable error reporting for debugging (disable in production)
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Database configuration
$host = "localhost";    // Database host (usually localhost)
$user = "root";         // Database username (default: root for XAMPP)
$pass = "";             // Database password (default: empty for XAMPP)
$db   = "borrowbox";    // Database name

// Create connection
$conn = mysqli_connect($host, $user, $pass, $db);

// Check connection
if (!$conn) {
    die("
        <h1>Database Connection Failed</h1>
        <p>Error: " . mysqli_connect_error() . "</p>
        <p><strong>Troubleshooting Steps:</strong></p>
        <ol>
            <li>Make sure MySQL is running in XAMPP Control Panel</li>
            <li>Verify database name is 'borrowbox'</li>
            <li>Check username is 'root' and password is empty (for XAMPP)</li>
            <li>Make sure you ran the database.sql script in phpMyAdmin</li>
        </ol>
    ");
}

// Set charset to UTF-8
mysqli_set_charset($conn, "utf8mb4");

// Optional: Uncomment to verify connection
// echo "Connected successfully to database: " . $db;
?>