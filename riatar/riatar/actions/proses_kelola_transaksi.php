<?php
// actions/proses_kelola_transaksi.php
session_start();
require_once '../config/database.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_SESSION['user_id'])) {
    $action   = $_POST['action'] ?? '';
    $admin_id = $_SESSION['user_id'];

    // 1. PROSES EDIT TRANSAKSI
    if ($action === 'edit') {
        $trx_id         = (int) $_POST['transaction_id'];
        $new_package_id = (int) $_POST['package_id'];
        $new_method     = $_POST['payment_method'];
        $new_status     = $_POST['status'];

        // Ambil data transaksi lama beserta info paket lama
        $stmtOld = $pdo->prepare("
            SELECT t.*, p.ticket_quota AS old_quota, p.price AS old_price, m.parent_name, m.member_id AS member_code
            FROM transactions t
            JOIN packages p ON t.package_id = p.id
            JOIN members m ON t.member_id = m.id
            WHERE t.id = ?
        ");
        $stmtOld->execute([$trx_id]);
        $oldTrx = $stmtOld->fetch();

        // Ambil info paket baru
        $stmtNewPkg = $pdo->prepare("SELECT * FROM packages WHERE id = ?");
        $stmtNewPkg->execute([$new_package_id]);
        $newPkg = $stmtNewPkg->fetch();

        if (!$oldTrx || !$newPkg) {
            $_SESSION['trx_msg'] = "Data transaksi atau paket tidak valid.";
            header("Location: ../pages/transaksi.php");
            exit;
        }

        try {
            $pdo->beginTransaction();

            // Hitung selisih kuota tiket & poin jika status berubah atau paket berubah
            $old_effective_quota  = ($oldTrx['status'] === 'LUNAS') ? (int)$oldTrx['old_quota'] : 0;
            $new_effective_quota  = ($new_status === 'LUNAS') ? (int)$newPkg['ticket_quota'] : 0;
            $ticket_diff          = $new_effective_quota - $old_effective_quota;

            $old_effective_points = ($oldTrx['status'] === 'LUNAS') ? floor($oldTrx['total_amount'] / 10000) : 0;
            $new_effective_points = ($new_status === 'LUNAS') ? floor($newPkg['price'] / 10000) : 0;
            $points_diff          = $new_effective_points - $old_effective_points;

            // Update data transaksi
            $stmtUpdTrx = $pdo->prepare("
                UPDATE transactions 
                SET package_id = ?, payment_method = ?, total_amount = ?, status = ?
                WHERE id = ?
            ");
            $stmtUpdTrx->execute([$new_package_id, $new_method, $newPkg['price'], $new_status, $trx_id]);

            // Sesuaikan kuota tiket, paket aktif, dan poin member jika ada selisih
            if ($ticket_diff !== 0 || $points_diff !== 0 || (int)$oldTrx['package_id'] !== $new_package_id) {
                $stmtUpdMem = $pdo->prepare("
                    UPDATE members 
                    SET package_id = ?,
                        remaining_tickets = GREATEST(0, remaining_tickets + ?),
                        reward_points = GREATEST(0, reward_points + ?)
                    WHERE id = ?
                ");
                $stmtUpdMem->execute([$new_package_id, $ticket_diff, $points_diff, $oldTrx['member_id']]);
            }

            // Catat ke Audit Log
            $stmtAudit = $pdo->prepare("INSERT INTO audit_logs (user_id, action, reason) VALUES (?, ?, ?)");
            $stmtAudit->execute([
                $admin_id,
                "Mengubah transaksi {$oldTrx['transaction_code']}",
                "Paket: {$newPkg['name']} | Metode: {$new_method} | Status: {$new_status}"
            ]);

            $pdo->commit();
            $_SESSION['trx_msg'] = "Transaksi <b>{$oldTrx['transaction_code']}</b> berhasil diperbarui!";
        } catch (PDOException $e) {
            $pdo->rollBack();
            $_SESSION['trx_msg'] = "Gagal mengubah transaksi: " . $e->getMessage();
        }

        header("Location: ../pages/transaksi.php");
        exit;
    }

    // 2. PROSES HAPUS TRANSAKSI
    elseif ($action === 'delete') {
        $trx_id = (int) $_POST['transaction_id'];

        $stmtCheck = $pdo->prepare("
            SELECT t.*, p.ticket_quota, m.parent_name, m.member_id AS member_code
            FROM transactions t
            JOIN packages p ON t.package_id = p.id
            JOIN members m ON t.member_id = m.id
            WHERE t.id = ?
        ");
        $stmtCheck->execute([$trx_id]);
        $trx = $stmtCheck->fetch();

        if (!$trx) {
            $_SESSION['trx_msg'] = "Data transaksi tidak ditemukan.";
            header("Location: ../pages/transaksi.php");
            exit;
        }

        try {
            $pdo->beginTransaction();

            // Jika transaksi berstatus LUNAS, tarik kembali kuota tiket & poinnya dari member
            if ($trx['status'] === 'LUNAS') {
                $points_to_deduct = floor($trx['total_amount'] / 10000);
                $stmtDeduct = $pdo->prepare("
                    UPDATE members 
                    SET remaining_tickets = GREATEST(0, remaining_tickets - ?),
                        reward_points = GREATEST(0, reward_points - ?)
                    WHERE id = ?
                ");
                $stmtDeduct->execute([$trx['ticket_quota'], $points_to_deduct, $trx['member_id']]);
            }

            // Hapus baris transaksi
            $stmtDel = $pdo->prepare("DELETE FROM transactions WHERE id = ?");
            $stmtDel->execute([$trx_id]);

            // Catat ke Audit Log
            $stmtAudit = $pdo->prepare("INSERT INTO audit_logs (user_id, action, reason) VALUES (?, ?, ?)");
            $stmtAudit->execute([
                $admin_id,
                "Menghapus transaksi {$trx['transaction_code']} ({$trx['parent_name']})",
                "Penghapusan data transaksi (status sebelumnya: {$trx['status']})"
            ]);

            $pdo->commit();
            $_SESSION['trx_msg'] = "Transaksi <b>{$trx['transaction_code']}</b> berhasil dihapus.";
        } catch (PDOException $e) {
            $pdo->rollBack();
            $_SESSION['trx_msg'] = "Gagal menghapus transaksi: " . $e->getMessage();
        }

        header("Location: ../pages/transaksi.php");
        exit;
    }
}

header("Location: ../pages/transaksi.php");
exit;
?>