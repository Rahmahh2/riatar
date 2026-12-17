<?php
// actions/auth_process.php
session_start();
require_once '../config/database.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $password = $_POST['password'];

    // Cari user berdasarkan username dan pastikan statusnya aktif
    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? AND is_active = 1");
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    // Verifikasi password hash
    if ($user && password_verify($password, $user['password'])) {
        // Jika benar, simpan sesi
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['name'] = $user['name'];
        $_SESSION['role'] = $user['role'];
        
        // Arahkan ke dashboard
        header("Location: ../pages/dashboard.php");
        exit;
    } else {
        // Jika salah, kembalikan ke login dengan pesan error
        $_SESSION['error'] = "Username atau password salah!";
        header("Location: ../pages/auth/login.php");
        exit;
    }
} else {
    // Cegah akses langsung ke file ini via URL
    header("Location: ../pages/auth/login.php");
    exit;
}
?>