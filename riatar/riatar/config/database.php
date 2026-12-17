<?php
// config/database.php

// Set zona waktu default ke WIB (Palembang / Asia/Jakarta)
date_default_timezone_set('Asia/Jakarta');

$host     = 'localhost';
$dbname   = 'db_riatar';
$username = 'root';
$password = ''; // Default XAMPP kosong

try {
    $pdo = new PDO(
        "mysql:host={$host};dbname={$dbname};charset=utf8mb4",
        $username,
        $password,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );

    // Sinkronkan zona waktu sesi MySQL ke +07:00 (WIB)
    $pdo->exec("SET time_zone = '+07:00'");

} catch (PDOException $e) {
    die("Koneksi ke database <b>{$dbname}</b> gagal: " . $e->getMessage());
}
?>