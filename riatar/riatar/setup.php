<?php
// setup.php
require_once 'config/database.php';

$name = 'Admin Kasir';
$username = 'admin.kasir';
// Enkripsi password 'admin123'
$password = password_hash('admin123', PASSWORD_DEFAULT); 
$role = 'super_admin';

try {
    $stmt = $pdo->prepare("INSERT INTO users (name, username, password, role) VALUES (?, ?, ?, ?)");
    $stmt->execute([$name, $username, $password, $role]);
    echo "Akun berhasil dibuat! Username: <b>admin.kasir</b> | Password: <b>admin123</b><br>";
    echo "Silakan hapus file setup.php ini untuk keamanan.";
} catch(PDOException $e) {
    echo "Gagal/Akun sudah ada: " . $e->getMessage();
}
?>