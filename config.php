<?php
session_start();

// --- DATABASE CONFIGURATION ---
$db_host = '127.0.0.1';
$db_name = 'adept_play';
$db_user = 'root';
$db_pass = 'root'; // Your DB password

// --- DATABASE CONNECTION (PDO) ---
try {
    $pdo = new PDO("mysql:host=$db_host;dbname=$db_name;charset=utf8mb4", $db_user, $db_pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    // On connection error, show a generic error message
    die("Error: Could not connect to the database. Please check your configuration.");
}

// --- GLOBAL VARIABLES & FUNCTIONS ---
define('BASE_URL', '/'); // Adjust if your app is in a subfolder e.g. /adept-play/
?>