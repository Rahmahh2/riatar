<?php
// actions/proses_perpanjang_cepat.php
session_start();
require_once '../config/database.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_SESSION['user_id'])) {
    $action = $_POST['action'] ?? 'renew';

    // 1. AKSI HAPUS / SEMBUNYIKAN MEMBER DARI RADAR DASHBOARD
    if ($action === 'dismiss_radar') {
        $member_db_id = (int) ($_POST['member_id'] ?? 0);
        if (!isset($_SESSION['dismissed_radar'])) {
            $_SESSION['dismissed_radar'] = [];
        }
        if ($member_db_id > 0 && !in_array($member_db_id, $_SESSION['dismissed_radar'])) {
            $_SESSION['dismissed_radar'][] = $member_db_id;
        }
        $_SESSION['dash_success'] = "Member berhasil dihapus dari daftar Radar Perpanjangan.";
        header("Location: ../pages/dashboard.php");
        exit;
    }

    // 2. AKSI TAMPILKAN ULANG SEMUA RADAR YANG DIHAPUS
    if ($action === 'reset_radar') {
        unset($_SESSION['dismissed_radar']);
        $_SESSION['dash_success'] = "Daftar Radar Perpanjangan berhasil dimuat ulang.";
        header("Location: ../pages/dashboard.php");
        exit;
    }

    // 3. AKSI PERPANJANG / TOP-UP PAKET CEPAT
    $member_db_id   = (int) ($_POST['member_id'] ?? 0);
    $package_id     = (int) ($_POST['package_id'] ?? 0);
    $payment_method = trim($_POST['payment_method'] ?? 'Tunai');
    $user_id        = $_SESSION['user_id'];

    $stmtMem = $pdo->prepare("SELECT * FROM members WHERE id = ?");
    $stmtMem->execute([$member_db_id]);
    $member = $stmtMem->fetch();

    $stmtPkg = $pdo->prepare("SELECT * FROM packages WHERE id = ?");
    $stmtPkg->execute([$package_id]);
    $pkg = $stmtPkg->fetch();

    if (!$member || !$pkg) {
        $_SESSION['dash_error'] = "Data member atau paket tidak valid.";
        header("Location: ../pages/dashboard.php");
        exit;
    }

    try {
        $pdo->beginTransaction();

        $pkg_days      = (int)($pkg['active_days'] ?? $pkg['validity_days'] ?? $pkg['duration_days'] ?? 30);
        $added_tickets = (int) $pkg['ticket_quota'];
        $added_points  = (int) floor($pkg['price'] / 10000);
        $trx_code      = 'TRX-' . date('ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(2)), 0, 4));

        $base_date = ($member['valid_until'] >= date('Y-m-d')) ? $member['valid_until'] : date('Y-m-d');
        $new_valid_until = date('Y-m-d', strtotime($base_date . " +{$pkg_days} days"));

        $pdo->prepare("
            UPDATE members 
            SET package_id = ?,
                remaining_tickets = remaining_tickets + ?,
                valid_until = ?,
                reward_points = reward_points + ?
            WHERE id = ?
        ")->execute([
            $package_id,
            $added_tickets,
            $new_valid_until,
            $added_points,
            $member_db_id
        ]);

        $pdo->prepare("
            INSERT INTO transactions (transaction_code, member_id, package_id, user_id, total_amount, payment_method, status)
            VALUES (?, ?, ?, ?, ?, ?, 'LUNAS')
        ")->execute([
            $trx_code,
            $member_db_id,
            $package_id,
            $user_id,
            $pkg['price'],
            $payment_method
        ]);

        $pdo->commit();
        $_SESSION['dash_success'] = "Perpanjangan paket <b>{$pkg['name']}</b> untuk <b>{$member['parent_name']}</b> <b>LUNAS</b>! (+{$added_tickets} tiket & +{$added_points} poin)";
    } catch (PDOException $e) {
        $pdo->rollBack();
        $_SESSION['dash_error'] = "Gagal memproses perpanjangan: " . $e->getMessage();
    }

    header("Location: ../pages/dashboard.php");
    exit;
}

header("Location: ../pages/dashboard.php");
exit;
?>