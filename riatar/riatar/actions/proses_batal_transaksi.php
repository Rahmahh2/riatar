<?php
// actions/proses_batal_transaksi.php
session_start();
require_once '../config/database.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_SESSION['user_id'])) {
    // Validasi Hak Akses Super Admin
    if ($_SESSION['role'] !== 'super_admin') {
        die("Akses ditolak! Hanya Super Admin yang berhak melakukan pembatalan transaksi.");
    }

    $transaction_id = $_POST['transaction_id'];
    $reason = trim($_POST['cancellation_reason']);
    $user_id = $_SESSION['user_id'];

    if (empty($reason)) {
        $_SESSION['trx_msg'] = "Alasan pembatalan wajib diisi!";
        header("Location: ../pages/transaksi.php");
        exit;
    }

    // Ambil detail transaksi dan paket
    $stmt = $pdo->prepare("
        SELECT t.*, p.ticket_quota 
        FROM transactions t 
        JOIN packages p ON t.package_id = p.id 
        WHERE t.id = ?
    ");
    $stmt->execute([$transaction_id]);
    $trx = $stmt->fetch();

    if (!$trx || $trx['status'] === 'DIBATALKAN') {
        $_SESSION['trx_msg'] = "Transaksi tidak ditemukan atau sudah dibatalkan.";
        header("Location: ../pages/transaksi.php");
        exit;
    }

    try {
        $pdo->beginTransaction();

        // 1. Update status transaksi menjadi DIBATALKAN
        $stmtCancel = $pdo->prepare("UPDATE transactions SET status = 'DIBATALKAN', cancellation_reason = ? WHERE id = ?");
        $stmtCancel->execute([$reason, $transaction_id]);

        // 2. Jika sebelumnya LUNAS, tarik kembali kuota tiket & poin reward dari member
        if ($trx['status'] === 'LUNAS') {
            $deduct_points = floor($trx['total_amount'] / 10000);
            $stmtMember = $pdo->prepare("
                UPDATE members 
                SET remaining_tickets = GREATEST(0, remaining_tickets - ?),
                    reward_points = GREATEST(0, reward_points - ?)
                WHERE id = ?
            ");
            $stmtMember->execute([$trx['ticket_quota'], $deduct_points, $trx['member_id']]);
        }

        // 3. Catat ke Audit Log
        $aktivitas = "Membatalkan " . $trx['transaction_code'];
        $stmtAudit = $pdo->prepare("INSERT INTO audit_logs (user_id, action, reason) VALUES (?, ?, ?)");
        $stmtAudit->execute([$user_id, $aktivitas, $reason]);

        $pdo->commit();

        $_SESSION['trx_msg'] = "Transaksi <b>{$trx['transaction_code']}</b> berhasil dibatalkan dan telah dicatat ke Audit Log.";
        header("Location: ../pages/transaksi.php");
        exit;

    } catch (PDOException $e) {
        $pdo->rollBack();
        die("Gagal membatalkan transaksi: " . $e->getMessage());
    }
} else {
    header("Location: ../pages/transaksi.php");
    exit;
}
?>