<?php
// Database configuration for XAMPP/MySQL
$host = 'localhost';
$port = '3306';
$dbname = 'iwd_db';
$username = 'root';
$password = '';

// Use MySQL for XAMPP
$dsn = "mysql:host=$host;port=$port;dbname=$dbname;charset=utf8mb4";

try {
    $pdo = new PDO($dsn, $username, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4"
    ]);
} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}
?>