<?php
// actions/proses_pendaftaran.php
session_start();
require_once '../config/database.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_SESSION['user_id'])) {
    $parent_name    = trim($_POST['parent_name'] ?? '');
    $phone_number   = trim($_POST['phone_number'] ?? '');
    $child_name     = trim($_POST['child_name'] ?? '');
    $email          = trim($_POST['email'] ?? '');
    $package_id     = (int) ($_POST['package_id'] ?? 0);
    $payment_method = trim($_POST['payment_method'] ?? 'Tunai');
    $payment_status = trim($_POST['payment_status'] ?? 'LUNAS');
    $user_id        = (int) $_SESSION['user_id'];

    if ($parent_name === '' || $phone_number === '' || $package_id <= 0) {
        $_SESSION['reg_error'] = "Nama penanggung jawab, nomor HP, dan paket bermain wajib diisi.";
        header("Location: ../pages/tambah_member.php");
        exit;
    }

    // Ambil detail paket dari database
    $stmtPkg = $pdo->prepare("SELECT * FROM packages WHERE id = ? LIMIT 1");
    $stmtPkg->execute([$package_id]);
    $pkg = $stmtPkg->fetch();

    if (!$pkg) {
        $_SESSION['reg_error'] = "Paket bermain yang dipilih tidak valid.";
        header("Location: ../pages/tambah_member.php");
        exit;
    }

    $days_active     = (int) ($pkg['active_days'] ?? $pkg['validity_days'] ?? $pkg['duration_days'] ?? 30);
    $initial_tickets = ($payment_status === 'LUNAS') ? (int) $pkg['ticket_quota'] : 0;
    $total_amount    = (int) $pkg['price'];
    $valid_until     = date('Y-m-d', strtotime("+{$days_active} days"));

    // Karcis Stempel awal = 0 (hanya bertambah +1 saat Scan QR masuk playground)
    $initial_karcis  = 0;

    // Buat Nomor ID Member unik (RTA-XXXXXX)
    do {
        $member_code = 'RTA-' . str_pad((string) random_int(100000, 999999), 6, '0', STR_PAD_LEFT);
        $chk = $pdo->prepare("SELECT COUNT(*) FROM members WHERE member_id = ?");
        $chk->execute([$member_code]);
    } while ((int) $chk->fetchColumn() > 0);

    $qr_token = bin2hex(random_bytes(16));
    $trx_code = 'TRX-' . date('Ymd') . '-' . random_int(1000, 9999);

    try {
        $pdo->beginTransaction();

        // Cek kolom members secara dinamis agar kolom opsional seperti email aman
        $member_cols = $pdo->query("SHOW COLUMNS FROM members")->fetchAll(PDO::FETCH_COLUMN);
        $fields = ['member_id', 'parent_name', 'child_name', 'phone_number', 'package_id', 'remaining_tickets', 'reward_points', 'qr_token', 'valid_until'];
        $values = [$member_code, $parent_name, $child_name, $phone_number, $package_id, $initial_tickets, $initial_karcis, $qr_token, $valid_until];

        if (in_array('email', $member_cols)) {
            $fields[] = 'email';
            $values[] = $email;
        }

        $fields_sql   = implode(', ', $fields);
        $placeholders = implode(', ', array_fill(0, count($fields), '?'));

        $stmtMember = $pdo->prepare("INSERT INTO members ({$fields_sql}) VALUES ({$placeholders})");
        $stmtMember->execute($values);
        $new_member_id = (int) $pdo->lastInsertId();

        // Catat transaksi pembayaran ke tabel transactions
        $stmtTrx = $pdo->prepare("
            INSERT INTO transactions (
                transaction_code, member_id, package_id, user_id, 
                total_amount, payment_method, status, created_at
            ) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())
        ");
        $stmtTrx->execute([
            $trx_code,
            $new_member_id,
            $package_id,
            $user_id,
            $total_amount,
            $payment_method,
            $payment_status
        ]);

        $pdo->commit();

        $_SESSION['trx_success'] = "Member baru <b>" . htmlspecialchars($parent_name) . "</b> (<b>{$member_code}</b>) berhasil didaftarkan! Kode Transaksi: <b>{$trx_code}</b>";
        header("Location: ../pages/kartu_member.php?q=" . urlencode($member_code));
        exit;

    } catch (Exception $e) {
        $pdo->rollBack();
        $_SESSION['reg_error'] = "Gagal memproses pendaftaran: " . $e->getMessage();
        header("Location: ../pages/tambah_member.php");
        exit;
    }
}

header("Location: ../pages/tambah_member.php");
exit;
?>