<?php
// actions/proses_transaksi.php
session_start();
require_once '../config/database.php';

$back_url = $_SERVER['HTTP_REFERER'] ?? '../pages/transaksi.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_SESSION['user_id'])) {
    $member_raw     = trim($_POST['member_id'] ?? '');
    $package_id     = (int) ($_POST['package_id'] ?? 0);
    $payment_method = trim($_POST['payment_method'] ?? 'Tunai');
    $status         = trim($_POST['status'] ?? $_POST['payment_status'] ?? 'LUNAS');
    $user_id        = (int) $_SESSION['user_id'];

    if ($member_raw === '' || $package_id <= 0) {
        $_SESSION['trx_error'] = "Pilih member dan paket terlebih dahulu.";
        header("Location: " . $back_url);
        exit;
    }

    // Cari member berdasarkan ID numerik atau kode RTA-XXXXXX
    $stmtM = $pdo->prepare("SELECT * FROM members WHERE id = ? OR member_id = ? LIMIT 1");
    $stmtM->execute([$member_raw, $member_raw]);
    $member = $stmtM->fetch();

    $stmtP = $pdo->prepare("SELECT * FROM packages WHERE id = ? LIMIT 1");
    $stmtP->execute([$package_id]);
    $pkg = $stmtP->fetch();

    if (!$member || !$pkg) {
        $_SESSION['trx_error'] = "Data member atau paket tidak ditemukan.";
        header("Location: " . $back_url);
        exit;
    }

    $days_active  = (int) ($pkg['active_days'] ?? $pkg['validity_days'] ?? $pkg['duration_days'] ?? 30);
    $add_tickets  = ($status === 'LUNAS') ? (int) $pkg['ticket_quota'] : 0;
    $total_amount = (int) $pkg['price'];
    $trx_code     = 'TRX-' . date('Ymd') . '-' . random_int(1000, 9999);

    // Perpanjang masa aktif dari tanggal berlaku terakhir (jika masih aktif) atau dari hari ini
    $base_date = (!empty($member['valid_until']) && $member['valid_until'] >= date('Y-m-d'))
        ? $member['valid_until']
        : date('Y-m-d');
    $new_valid_until = ($status === 'LUNAS')
        ? date('Y-m-d', strtotime($base_date . " +{$days_active} days"))
        : $member['valid_until'];

    try {
        $pdo->beginTransaction();

        // 1. Catat transaksi baru
        $stmtTrx = $pdo->prepare("
            INSERT INTO transactions (
                transaction_code, member_id, package_id, user_id, 
                total_amount, payment_method, status, created_at
            ) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())
        ");
        $stmtTrx->execute([
            $trx_code,
            $member['id'],
            $package_id,
            $user_id,
            $total_amount,
            $payment_method,
            $status
        ]);

        // 2. Tambah kuota tiket member (reward_points tidak diubah agar murni +1 per Scan QR)
        if ($status === 'LUNAS') {
            $new_tickets = (int) $member['remaining_tickets'] + $add_tickets;
            $stmtUpd = $pdo->prepare("
                UPDATE members 
                SET package_id = ?, remaining_tickets = ?, valid_until = ? 
                WHERE id = ?
            ");
            $stmtUpd->execute([
                $package_id,
                $new_tickets,
                $new_valid_until,
                $member['id']
            ]);
        }

        $pdo->commit();

        $_SESSION['trx_success'] = "Transaksi <b>{$trx_code}</b> atas nama <b>" . htmlspecialchars($member['parent_name']) . "</b> berhasil disimpan! (+{$add_tickets} tiket)";
        header("Location: ../pages/transaksi.php");
        exit;

    } catch (Exception $e) {
        $pdo->rollBack();
        $_SESSION['trx_error'] = "Gagal memproses transaksi: " . $e->getMessage();
        header("Location: " . $back_url);
        exit;
    }
}

header("Location: " . $back_url);
exit;
?>