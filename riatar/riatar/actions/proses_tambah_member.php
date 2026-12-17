<?php
// actions/proses_tambah_member.php
session_start();
require_once '../config/database.php';

$back_url = $_SERVER['HTTP_REFERER'] ?? '../pages/pendaftaran.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_SESSION['user_id'])) {
    $parent_name    = trim($_POST['parent_name'] ?? $_POST['nama_ortu'] ?? '');
    $child_name     = trim($_POST['child_name'] ?? $_POST['nama_anak'] ?? '');
    $phone_number   = trim($_POST['phone_number'] ?? $_POST['no_hp'] ?? $_POST['phone'] ?? '');
    $package_id     = (int) ($_POST['package_id'] ?? 0);
    $payment_method = trim($_POST['payment_method'] ?? 'Tunai');
    $payment_status = trim($_POST['payment_status'] ?? $_POST['status'] ?? 'LUNAS');
    $user_id        = (int) $_SESSION['user_id'];

    if ($parent_name === '' || $package_id <= 0) {
        $_SESSION['error'] = "Nama orang tua dan pilihan paket wajib diisi.";
        header("Location: " . $back_url);
        exit;
    }

    // Ambil detail paket yang dipilih
    $stmtPkg = $pdo->prepare("SELECT * FROM packages WHERE id = ? LIMIT 1");
    $stmtPkg->execute([$package_id]);
    $pkg = $stmtPkg->fetch();

    if (!$pkg) {
        $_SESSION['error'] = "Paket membership yang dipilih tidak ditemukan.";
        header("Location: " . $back_url);
        exit;
    }

    // Hitung kuota tiket, harga, dan masa berlaku kartu
    $days_active     = (int) ($pkg['active_days'] ?? $pkg['validity_days'] ?? $pkg['duration_days'] ?? 30);
    $quota_tickets   = ($payment_status === 'LUNAS') ? (int) $pkg['ticket_quota'] : 0;
    $price           = (int) $pkg['price'];
    $valid_until     = date('Y-m-d', strtotime("+{$days_active} days"));

    // Karcis Stempel awal = 0 (hanya bertambah +1 setiap kali Scan QR masuk playground)
    $initial_karcis  = 0;

    // Generate Nomor ID Member unik (format: RTA-XXXXXX)
    do {
        $member_code = 'RTA-' . str_pad((string) random_int(100000, 999999), 6, '0', STR_PAD_LEFT);
        $chk = $pdo->prepare("SELECT COUNT(*) FROM members WHERE member_id = ?");
        $chk->execute([$member_code]);
    } while ((int) $chk->fetchColumn() > 0);

    // Generate QR Token unik untuk pemindaian & Portal Orang Tua
    $qr_token = bin2hex(random_bytes(16));
    $trx_code = 'TRX-' . date('Ymd') . '-' . random_int(1000, 9999);

    try {
        $pdo->beginTransaction();

        // 1. Simpan data member baru (dengan saldo karcis awal 0)
        $stmtMember = $pdo->prepare("
            INSERT INTO members (
                member_id, parent_name, child_name, phone_number, 
                package_id, remaining_tickets, reward_points, qr_token, valid_until
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmtMember->execute([
            $member_code,
            $parent_name,
            $child_name,
            $phone_number,
            $package_id,
            $quota_tickets,
            $initial_karcis,
            $qr_token,
            $valid_until
        ]);

        $new_member_db_id = (int) $pdo->lastInsertId();

        // 2. Catat transaksi pendaftaran ke laporan keuangan
        $stmtTrx = $pdo->prepare("
            INSERT INTO transactions (
                transaction_code, member_id, package_id, user_id, 
                total_amount, payment_method, status, created_at
            ) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())
        ");
        $stmtTrx->execute([
            $trx_code,
            $new_member_db_id,
            $package_id,
            $user_id,
            $price,
            $payment_method,
            $payment_status
        ]);

        $pdo->commit();

        $_SESSION['trx_success'] = "Member baru <b>" . htmlspecialchars($parent_name) . "</b> (<b>{$member_code}</b>) berhasil didaftarkan pada paket <b>{$pkg['name']}</b>! Kode Transaksi: <b>{$trx_code}</b>";
        header("Location: ../pages/kartu_member.php?q=" . urlencode($member_code));
        exit;

    } catch (Exception $e) {
        $pdo->rollBack();
        $_SESSION['error'] = "Gagal mendaftarkan member baru: " . $e->getMessage();
        header("Location: " . $back_url);
        exit;
    }
}

header("Location: " . $back_url);
exit;
?>