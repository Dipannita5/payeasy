<?php
// Update $DB_USER and $DB_PASS here if your MySQL setup is different from XAMPP defaults.
/**
 * PayEasy - Database connection (PDO)
 * Educational demo project — simulated financial data only.
 */

declare(strict_types=1);

$DB_HOST = 'localhost';
$DB_NAME = 'payeasy_db';
$DB_USER = 'root';      // change for your XAMPP/MySQL setup
$DB_PASS = '';          // change for your XAMPP/MySQL setup
$DB_CHARSET = 'utf8mb4';

$dsn = "mysql:host={$DB_HOST};dbname={$DB_NAME};charset={$DB_CHARSET}";

$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $DB_USER, $DB_PASS, $options);
} catch (PDOException $e) {
    // Never leak DB credentials/details to the browser.
    error_log('Database connection failed: ' . $e->getMessage());
    http_response_code(500);
    die('Service temporarily unavailable. Please try again later.');
}
