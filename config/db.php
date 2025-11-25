<?php
// config/db.php - Database connection setup

// Change these values for a real deployment
define('DB_HOST', 'localhost');
define('DB_NAME', 'project_archive');
define('DB_USER', 'root');
define('DB_PASS', '');

$pdo = null;

try {
    $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4";
    $options = [
        PDO::ATTR_ERRMODE             => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE  => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES    => false,
    ];
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
} catch (\PDOException $e) {
    // In a production environment, only log the error.
    // For development, we display a fatal error message.
    error_log("Database connection failed: " . $e->getMessage());
    die("<h1>Database Connection Error</h1><p>Check your <code>config/db.php</code> settings and ensure the database and tables are created using <code>setup.sql</code>.</p>");
}

// Log level set for debugging PDO issues
// $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_WARNING);