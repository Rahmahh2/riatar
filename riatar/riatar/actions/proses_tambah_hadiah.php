<?php
// actions/proses_tambah_hadiah.php
session_start();
require_once '../config/database.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_SESSION['user_id'])) {
    $name = trim($_POST['name']);
    $description = trim($_POST['description']);
    $points_required = (int) $_POST['points_required'];
    $is_unlimited = isset($_POST['is_unlimited']) ? 1 : 0;
    $stock = $is_unlimited ? -1 : (int) $_POST['stock'];

    try {
        $stmt = $pdo->prepare("INSERT INTO rewards (name, description, points_required, stock) VALUES (?, ?, ?, ?)");
        $stmt->execute([$name, $description, $points_required, $stock]);

        $_SESSION['reward_success'] = "Hadiah <b>{$name}</b> berhasil ditambahkan ke katalog!";
    } catch (PDOException $e) {
        $_SESSION['reward_error'] = "Gagal menambahkan hadiah: " . $e->getMessage();
    }

    header("Location: ../pages/reward.php");
    exit;
} else {
    header("Location: ../pages/reward.php");
    exit;
}
?>