<?php
// actions/konfirmasi_lunas.php
session_start();
require_once '../config/database.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_SESSION['user_id'])) {
    $transaction_id = (int) $_POST['transaction_id'];
    $payment_method = $_POST['payment_method'] ?? '';
    $user_id        = $_SESSION['user_id'];

    // Ambil detail transaksi, member, dan paket
    $stmt = $pdo->prepare("
        SELECT t.*, p.ticket_quota, p.active_days, m.parent_name, m.member_id AS member_code
        FROM transactions t
        JOIN packages p ON t.package_id = p.id
        JOIN members m ON t.member_id = m.id
        WHERE t.id = ?
    ");
    $stmt->execute([$transaction_id]);
    $trx = $stmt->fetch();

    if (!$trx || $trx['status'] !== 'MENUNGGU') {
        $_SESSION['trx_msg'] = "Transaksi tidak valid atau sudah lunas sebelumnya.";
        header("Location: ../pages/transaksi.php");
        exit;
    }

    $final_method   = !empty($payment_method) ? $payment_method : $trx['payment_method'];
    $earned_points  = floor($trx['total_amount'] / 10000);
    $new_valid_date = date('Y-m-d', strtotime("+{$trx['active_days']} days"));

    try {
        $pdo->beginTransaction();

        // 1. Ubah status transaksi menjadi LUNAS
        $stmtUpdTrx = $pdo->prepare("UPDATE transactions SET status = 'LUNAS', payment_method = ? WHERE id = ?");
        $stmtUpdTrx->execute([$final_method, $transaction_id]);

        // 2. Aktifkan kuota tiket, masa berlaku, dan poin reward member
        $stmtUpdMem = $pdo->prepare("
            UPDATE members 
            SET remaining_tickets = remaining_tickets + ?,
                valid_until = ?,
                reward_points = reward_points + ?
            WHERE id = ?
        ");
        $stmtUpdMem->execute([$trx['ticket_quota'], $new_valid_date, $earned_points, $trx['member_id']]);

        // 3. Catat ke Audit Log
        $aktivitas = "Konfirmasi lunas {$trx['transaction_code']} ({$final_method})";
        $stmtAudit = $pdo->prepare("INSERT INTO audit_logs (user_id, action, reason) VALUES (?, ?, ?)");
        $stmtAudit->execute([$user_id, $aktivitas, "Pelunasan & aktivasi {$trx['ticket_quota']} tiket untuk {$trx['parent_name']}"]);

        $pdo->commit();

        $_SESSION['trx_msg'] = "Pembayaran <b>{$trx['transaction_code']}</b> dikonfirmasi <b>LUNAS</b>! Kuota <b>{$trx['ticket_quota']} tiket</b> untuk <b>{$trx['parent_name']}</b> kini sudah aktif.";
    } catch (PDOException $e) {
        $pdo->rollBack();
        $_SESSION['trx_msg'] = "Gagal mengonfirmasi pelunasan: " . $e->getMessage();
    }

    header("Location: ../pages/transaksi.php");
    exit;
}

header("Location: ../pages/transaksi.php");
exit;
?>