<?php
// actions/proses_kelola_hadiah.php
session_start();
require_once '../config/database.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_SESSION['user_id'])) {
    $action   = $_POST['action'] ?? '';
    $admin_id = $_SESSION['user_id'];

    // 1. PROSES EDIT HADIAH
    if ($action === 'edit') {
        $reward_id       = (int) $_POST['reward_id'];
        $name            = trim($_POST['name']);
        $description     = trim($_POST['description']);
        $points_required = (int) $_POST['points_required'];
        $is_unlimited    = isset($_POST['is_unlimited']) ? 1 : 0;
        $stock           = $is_unlimited ? -1 : max(0, (int) $_POST['stock']);

        if (empty($name) || $points_required <= 0) {
            $_SESSION['reward_error'] = "Nama hadiah dan jumlah poin harus diisi dengan benar.";
            header("Location: ../pages/reward.php");
            exit;
        }

        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare("
                UPDATE rewards 
                SET name = ?, description = ?, points_required = ?, stock = ? 
                WHERE id = ?
            ");
            $stmt->execute([$name, $description, $points_required, $stock, $reward_id]);

            // Catat ke Audit Log
            $stok_label = ($stock === -1) ? 'Tanpa batas' : $stock . ' unit';
            $stmtAudit = $pdo->prepare("INSERT INTO audit_logs (user_id, action, reason) VALUES (?, ?, ?)");
            $stmtAudit->execute([
                $admin_id,
                "Mengubah katalog hadiah: {$name}",
                "Poin: {$points_required} pts | Stok: {$stok_label}"
            ]);

            $pdo->commit();
            $_SESSION['reward_success'] = "Hadiah <b>{$name}</b> berhasil diperbarui!";
        } catch (PDOException $e) {
            $pdo->rollBack();
            $_SESSION['reward_error'] = "Gagal memperbarui hadiah: " . $e->getMessage();
        }

        header("Location: ../pages/reward.php");
        exit;
    }

    // 2. PROSES HAPUS HADIAH
    elseif ($action === 'delete') {
        $reward_id = (int) $_POST['reward_id'];

        $stmtCheck = $pdo->prepare("SELECT name FROM rewards WHERE id = ?");
        $stmtCheck->execute([$reward_id]);
        $reward = $stmtCheck->fetch();

        if (!$reward) {
            $_SESSION['reward_error'] = "Data hadiah tidak ditemukan.";
            header("Location: ../pages/reward.php");
            exit;
        }

        try {
            $pdo->beginTransaction();

            // Cek apakah hadiah ini sudah pernah ditukar di riwayat penukaran
            $stmtUsed = $pdo->prepare("SELECT COUNT(id) AS total FROM reward_redemptions WHERE reward_id = ?");
            $stmtUsed->execute([$reward_id]);
            $used_count = (int) $stmtUsed->fetch()['total'];

            if ($used_count > 0) {
                // Nonaktifkan dari katalog agar riwayat penukaran lama tetap utuh
                $stmtDel = $pdo->prepare("UPDATE rewards SET is_active = 0 WHERE id = ?");
                $stmtDel->execute([$reward_id]);
            } else {
                // Hapus permanen jika belum pernah ada transaksi penukaran
                $stmtDel = $pdo->prepare("DELETE FROM rewards WHERE id = ?");
                $stmtDel->execute([$reward_id]);
            }

            // Catat ke Audit Log
            $stmtAudit = $pdo->prepare("INSERT INTO audit_logs (user_id, action, reason) VALUES (?, ?, ?)");
            $stmtAudit->execute([
                $admin_id,
                "Menghapus hadiah: {$reward['name']}",
                "Penghapusan item dari katalog reward"
            ]);

            $pdo->commit();
            $_SESSION['reward_success'] = "Hadiah <b>{$reward['name']}</b> berhasil dihapus dari katalog.";
        } catch (PDOException $e) {
            $pdo->rollBack();
            $_SESSION['reward_error'] = "Gagal menghapus hadiah: " . $e->getMessage();
        }

        header("Location: ../pages/reward.php");
        exit;
    }
}

header("Location: ../pages/reward.php");
exit;
?>