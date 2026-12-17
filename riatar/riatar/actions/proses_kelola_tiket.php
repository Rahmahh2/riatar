<?php
// actions/proses_kelola_tiket.php
session_start();
require_once '../config/database.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_SESSION['user_id'])) {
    $action   = $_POST['action'] ?? '';
    $admin_id = $_SESSION['user_id'];

    // 1. PROSES EDIT LOG TIKET
    if ($action === 'edit') {
        $log_id           = (int) $_POST['log_id'];
        $new_used_tickets = max(0, (int) $_POST['used_tickets']);
        $new_status       = $_POST['status'];
        $new_reason       = trim($_POST['rejection_reason'] ?? '');

        $stmtOld = $pdo->prepare("
            SELECT tl.*, m.parent_name, m.member_id AS member_code
            FROM ticket_logs tl
            JOIN members m ON tl.member_id = m.id
            WHERE tl.id = ?
        ");
        $stmtOld->execute([$log_id]);
        $oldLog = $stmtOld->fetch();

        if (!$oldLog) {
            $_SESSION['tiket_msg'] = "Data log tiket tidak ditemukan.";
            header("Location: ../pages/riwayat_tiket.php");
            exit;
        }

        try {
            $pdo->beginTransaction();

            // Hitung selisih pemakaian tiket efektif untuk menyesuaikan saldo member
            $old_effective = ($oldLog['status'] === 'BERHASIL') ? (int)$oldLog['used_tickets'] : 0;
            $new_effective = ($new_status === 'BERHASIL') ? $new_used_tickets : 0;
            $ticket_diff   = $old_effective - $new_effective; // positif = kembalikan tiket, negatif = kurangi lagi

            if ($ticket_diff !== 0) {
                $pdo->prepare("
                    UPDATE members 
                    SET remaining_tickets = GREATEST(0, remaining_tickets + ?) 
                    WHERE id = ?
                ")->execute([$ticket_diff, $oldLog['member_id']]);
            }

            $reason_val = ($new_status === 'DITOLAK') ? ($new_reason !== '' ? $new_reason : 'Ditolak oleh petugas') : null;
            $tickets_val = ($new_status === 'BERHASIL') ? max(1, $new_used_tickets) : 0;

            $pdo->prepare("
                UPDATE ticket_logs 
                SET used_tickets = ?, status = ?, rejection_reason = ?
                WHERE id = ?
            ")->execute([$tickets_val, $new_status, $reason_val, $log_id]);

            $pdo->prepare("INSERT INTO audit_logs (user_id, action, reason) VALUES (?, ?, ?)")
                ->execute([
                    $admin_id,
                    "Mengubah log tiket {$oldLog['validation_code']} ({$oldLog['parent_name']})",
                    "Status: {$new_status} | Tiket terpakai: {$tickets_val}"
                ]);

            $pdo->commit();
            $_SESSION['tiket_msg'] = "Log tiket <b>{$oldLog['validation_code']}</b> berhasil diperbarui!";
        } catch (PDOException $e) {
            $pdo->rollBack();
            $_SESSION['tiket_msg'] = "Gagal mengubah log tiket: " . $e->getMessage();
        }

        header("Location: ../pages/riwayat_tiket.php");
        exit;
    }

    // 2. PROSES HAPUS LOG TIKET
    elseif ($action === 'delete') {
        $log_id = (int) $_POST['log_id'];

        $stmtCheck = $pdo->prepare("
            SELECT tl.*, m.parent_name, m.member_id AS member_code
            FROM ticket_logs tl
            JOIN members m ON tl.member_id = m.id
            WHERE tl.id = ?
        ");
        $stmtCheck->execute([$log_id]);
        $log = $stmtCheck->fetch();

        if (!$log) {
            $_SESSION['tiket_msg'] = "Data log tiket tidak ditemukan.";
            header("Location: ../pages/riwayat_tiket.php");
            exit;
        }

        try {
            $pdo->beginTransaction();

            // Jika log yang dihapus berstatus BERHASIL, kembalikan saldo tiket ke member
            if ($log['status'] === 'BERHASIL' && (int)$log['used_tickets'] > 0) {
                $pdo->prepare("
                    UPDATE members 
                    SET remaining_tickets = remaining_tickets + ? 
                    WHERE id = ?
                ")->execute([(int)$log['used_tickets'], $log['member_id']]);
            }

            $pdo->prepare("DELETE FROM ticket_logs WHERE id = ?")->execute([$log_id]);

            $pdo->prepare("INSERT INTO audit_logs (user_id, action, reason) VALUES (?, ?, ?)")
                ->execute([
                    $admin_id,
                    "Menghapus log tiket {$log['validation_code']} ({$log['parent_name']})",
                    "Penghapusan log pemindaian (status: {$log['status']})"
                ]);

            $pdo->commit();
            $_SESSION['tiket_msg'] = "Log tiket <b>{$log['validation_code']}</b> berhasil dihapus" . ($log['status'] === 'BERHASIL' ? " & saldo tiket dikembalikan." : ".");
        } catch (PDOException $e) {
            $pdo->rollBack();
            $_SESSION['tiket_msg'] = "Gagal menghapus log tiket: " . $e->getMessage();
        }

        header("Location: ../pages/riwayat_tiket.php");
        exit;
    }
}

header("Location: ../pages/riwayat_tiket.php");
exit;
?>