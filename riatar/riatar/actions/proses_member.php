<?php
// actions/proses_member.php
session_start();
require_once '../config/database.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_SESSION['user_id'])) {
    $action   = $_POST['action'] ?? '';
    $admin_id = $_SESSION['user_id'];
    $role     = $_SESSION['role'] ?? '';

    // 1. PROSES EDIT DATA MEMBER
    if ($action === 'edit') {
        $id           = (int) $_POST['member_db_id'];
        $parent_name  = trim($_POST['parent_name']);
        $child_name   = !empty($_POST['child_name']) ? trim($_POST['child_name']) : null;
        $phone_number = trim($_POST['phone_number']);
        $email        = !empty($_POST['email']) ? trim($_POST['email']) : null;

        // Ambil data lama untuk catatan audit
        $stmtOld = $pdo->prepare("SELECT member_id, parent_name, valid_until FROM members WHERE id = ?");
        $stmtOld->execute([$id]);
        $oldMember = $stmtOld->fetch();

        if (!$oldMember) {
            $_SESSION['error_msg'] = "Data member tidak ditemukan.";
            header("Location: ../pages/data_member.php");
            exit;
        }

        // Super Admin juga dapat menyesuaikan tanggal masa berlaku jika diperlukan
        $valid_until = ($role === 'super_admin' && !empty($_POST['valid_until'])) 
            ? $_POST['valid_until'] 
            : $oldMember['valid_until'];

        try {
            $pdo->beginTransaction();

            $sql = "UPDATE members SET 
                        parent_name = ?, 
                        child_name = ?, 
                        phone_number = ?, 
                        email = ?, 
                        valid_until = ? 
                    WHERE id = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$parent_name, $child_name, $phone_number, $email, $valid_until, $id]);

            // Catat ke Audit Log
            $aktivitas = "Mengubah data member {$oldMember['member_id']} ({$parent_name})";
            $stmtAudit = $pdo->prepare("INSERT INTO audit_logs (user_id, action, reason) VALUES (?, ?, ?)");
            $stmtAudit->execute([$admin_id, $aktivitas, "Pembaruan biodata / masa aktif pelanggan"]);

            $pdo->commit();

            $_SESSION['success_msg'] = "Data member <b>{$parent_name} ({$oldMember['member_id']})</b> berhasil diperbarui!";
        } catch (PDOException $e) {
            $pdo->rollBack();
            $_SESSION['error_msg'] = "Gagal memperbarui data member: " . $e->getMessage();
        }

        header("Location: ../pages/data_member.php");
        exit;
    }

    // 2. PROSES HAPUS DATA MEMBER (Khusus Super Admin)
    elseif ($action === 'delete') {
        if ($role !== 'super_admin') {
            $_SESSION['error_msg'] = "Akses ditolak! Hanya Super Admin yang dapat menghapus data member.";
            header("Location: ../pages/data_member.php");
            exit;
        }

        $id     = (int) $_POST['member_db_id'];
        $reason = trim($_POST['delete_reason'] ?? 'Penghapusan data member oleh Super Admin');

        $stmtTarget = $pdo->prepare("SELECT member_id, parent_name FROM members WHERE id = ?");
        $stmtTarget->execute([$id]);
        $target = $stmtTarget->fetch();

        if (!$target) {
            $_SESSION['error_msg'] = "Data member sudah tidak ada.";
            header("Location: ../pages/data_member.php");
            exit;
        }

        try {
            $pdo->beginTransaction();

            // Hapus riwayat transaksi terkait terlebih dahulu agar tidak terblokir Foreign Key
            $stmtDelTrx = $pdo->prepare("DELETE FROM transactions WHERE member_id = ?");
            $stmtDelTrx->execute([$id]);

            // Hapus data member (ticket_logs & reward_redemptions otomatis terhapus via ON DELETE CASCADE)
            $stmtDelMember = $pdo->prepare("DELETE FROM members WHERE id = ?");
            $stmtDelMember->execute([$id]);

            // Catat penghapusan permanen ke Audit Log
            $aktivitas = "Menghapus member {$target['member_id']} ({$target['parent_name']})";
            $stmtAudit = $pdo->prepare("INSERT INTO audit_logs (user_id, action, reason) VALUES (?, ?, ?)");
            $stmtAudit->execute([$admin_id, $aktivitas, $reason]);

            $pdo->commit();

            $_SESSION['success_msg'] = "Member <b>{$target['parent_name']} ({$target['member_id']})</b> berhasil dihapus secara permanen.";
        } catch (PDOException $e) {
            $pdo->rollBack();
            $_SESSION['error_msg'] = "Gagal menghapus member: " . $e->getMessage();
        }

        header("Location: ../pages/data_member.php");
        exit;
    }
}

header("Location: ../pages/data_member.php");
exit;
?>