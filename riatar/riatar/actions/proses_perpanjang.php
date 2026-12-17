<?php
// actions/proses_perpanjang.php
session_start();
require_once '../config/database.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_SESSION['user_id'])) {
    $member_db_id = $_POST['member_db_id'];
    $package_id = $_POST['package_id'];
    $ticket_rule = $_POST['ticket_rule'];
    $payment_method = $_POST['payment_method'];
    $user_id = $_SESSION['user_id'];

    // 1. Ambil data member & paket
    $stmtMember = $pdo->prepare("SELECT * FROM members WHERE id = ?");
    $stmtMember->execute([$member_db_id]);
    $member = $stmtMember->fetch();

    $stmtPkg = $pdo->prepare("SELECT * FROM packages WHERE id = ?");
    $stmtPkg->execute([$package_id]);
    $package = $stmtPkg->fetch();

    if (!$member || !$package) {
        die("Data member atau paket tidak valid.");
    }

    // 2. Kalkulasi Sisa Tiket (Digabung vs Hangus)
    if ($ticket_rule === 'gabung' && $member['remaining_tickets'] > 0) {
        $new_tickets = $member['remaining_tickets'] + $package['ticket_quota'];
    } else {
        $new_tickets = $package['ticket_quota'];
    }

    // 3. Kalkulasi Masa Aktif Baru
    $today = date('Y-m-d');
    if ($member['valid_until'] >= $today) {
        // Jika belum kedaluwarsa, tambahkan durasi dari tanggal berakhir lama
        $new_valid_until = date('Y-m-d', strtotime($member['valid_until'] . " + " . $package['active_days'] . " days"));
    } else {
        // Jika sudah kedaluwarsa, hitung mulai hari ini
        $new_valid_until = date('Y-m-d', strtotime($today . " + " . $package['active_days'] . " days"));
    }

    // 4. Pastikan member memiliki QR Token (berguna untuk data dummy lama yang belum punya token)
    $qr_token = !empty($member['qr_token']) ? $member['qr_token'] : bin2hex(random_bytes(16));

    // 5. Hitung Poin Loyalitas (Setiap Rp10.000 = 1 poin)
    $earned_points = floor($package['price'] / 10000);
    $new_points = $member['reward_points'] + $earned_points;

    // 6. Generate Kode Transaksi
    $transaction_code = 'TRX-' . date('Ymd') . '-' . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);

    try {
        $pdo->beginTransaction();

        // Update data member
        $sqlUpdate = "UPDATE members SET 
                        package_id = ?, 
                        remaining_tickets = ?, 
                        valid_until = ?, 
                        reward_points = ?, 
                        qr_token = ? 
                      WHERE id = ?";
        $stmtUpdate = $pdo->prepare($sqlUpdate);
        $stmtUpdate->execute([
            $package_id, $new_tickets, $new_valid_until, $new_points, $qr_token, $member_db_id
        ]);

        // Catat transaksi perpanjangan
        $sqlTrx = "INSERT INTO transactions (transaction_code, member_id, package_id, user_id, payment_method, total_amount, status) 
                   VALUES (?, ?, ?, ?, ?, ?, 'LUNAS')";
        $stmtTrx = $pdo->prepare($sqlTrx);
        $stmtTrx->execute([
            $transaction_code, $member_db_id, $package_id, $user_id, $payment_method, $package['price']
        ]);

        $pdo->commit();

        $_SESSION['success_msg'] = "Membership <b>{$member['parent_name']}</b> berhasil diperpanjang! Saldo tiket kini <b>{$new_tickets} tiket</b> (+{$earned_points} poin reward).";
        header("Location: ../pages/data_member.php");
        exit;

    } catch (PDOException $e) {
        $pdo->rollBack();
        die("Gagal memproses perpanjangan: " . $e->getMessage());
    }
} else {
    header("Location: ../pages/data_member.php");
    exit;
}
?>