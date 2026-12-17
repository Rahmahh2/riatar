<?php
// actions/proses_scan.php
session_start();
require_once '../config/database.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_SESSION['user_id'])) {
    $qr_input   = trim($_POST['qr_token'] ?? '');
    $child_name = trim($_POST['child_name'] ?? '');
    $force_scan = isset($_POST['force_scan']) && $_POST['force_scan'] === '1';
    $user_id    = (int) $_SESSION['user_id'];

    if ($qr_input === '') {
        $_SESSION['scan_error'] = "Kode QR atau ID Member tidak boleh kosong.";
        header("Location: ../pages/scan_qr.php");
        exit;
    }

    // Cari member berdasarkan qr_token atau member_id (RTA-XXXXXX)
    $stmt = $pdo->prepare("
        SELECT m.*, p.name AS package_name 
        FROM members m 
        JOIN packages p ON m.package_id = p.id 
        WHERE m.qr_token = ? OR m.member_id = ? 
        LIMIT 1
    ");
    $stmt->execute([$qr_input, $qr_input]);
    $member = $stmt->fetch();

    if (!$member) {
        $_SESSION['scan_error'] = "Kartu Member tidak ditemukan di sistem (<b>" . htmlspecialchars($qr_input) . "</b>).";
        header("Location: ../pages/scan_qr.php");
        exit;
    }

    // 1. Cek Masa Berlaku Kartu
    if ($member['valid_until'] < date('Y-m-d')) {
        $_SESSION['scan_error'] = "Masa aktif kartu <b>{$member['parent_name']}</b> ({$member['member_id']}) telah berakhir pada " . date('d M Y', strtotime($member['valid_until'])) . ".";
        header("Location: ../pages/scan_qr.php");
        exit;
    }

    // 2. Cek Sisa Kuota Tiket
    if ((int)$member['remaining_tickets'] <= 0) {
        $_SESSION['scan_error'] = "Sisa tiket <b>{$member['parent_name']}</b> ({$member['member_id']}) sudah habis (0 tiket). Silakan lakukan perpanjangan paket.";
        header("Location: ../pages/scan_qr.php");
        exit;
    }

    // 3. Proteksi Anti-Double Tap (Cegah pemotongan ganda dalam 30 detik)
    if (!$force_scan) {
        $stmtDup = $pdo->prepare("
            SELECT TIMESTAMPDIFF(SECOND, created_at, NOW()) AS diff_sec 
            FROM ticket_logs 
            WHERE member_id = ? AND status = 'BERHASIL' 
            ORDER BY created_at DESC LIMIT 1
        ");
        $stmtDup->execute([$member['id']]);
        $last_scan = $stmtDup->fetch();

        if ($last_scan && (int)$last_scan['diff_sec'] < 30) {
            $sisa_detik = 30 - (int)$last_scan['diff_sec'];
            $_SESSION['scan_warning'] = "<b>Proteksi Double-Tap Aktif:</b> Kartu <b>{$member['parent_name']}</b> baru saja dipindai. Tunggu <b>{$sisa_detik} detik</b> agar kuota tidak terpotong ganda.";
            header("Location: ../pages/scan_qr.php");
            exit;
        }
    }

    try {
        $pdo->beginTransaction();

        // Potong 1 tiket & tambah +1 Karcis Stempel Reward
        $new_tickets = (int)$member['remaining_tickets'] - 1;
        $new_karcis  = (int)$member['reward_points'] + 1;

        $pdo->prepare("UPDATE members SET remaining_tickets = ?, reward_points = ? WHERE id = ?")
            ->execute([$new_tickets, $new_karcis, $member['id']]);

        // Catat ke riwayat tiket lengkap dengan validation_code unik
        $log_cols      = $pdo->query("SHOW COLUMNS FROM ticket_logs")->fetchAll(PDO::FETCH_COLUMN);
        $insert_fields = ['member_id', 'used_tickets', 'status'];
        $insert_values = [$member['id'], 1, 'BERHASIL'];

        if (in_array('user_id', $log_cols)) {
            $insert_fields[] = 'user_id';
            $insert_values[] = $user_id;
        }
        if (in_array('validation_code', $log_cols)) {
            $insert_fields[] = 'validation_code';
            $insert_values[] = 'VAL-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
        }
        if (in_array('notes', $log_cols)) {
            $insert_fields[] = 'notes';
            $insert_values[] = 'Scan masuk wahana (+1 Karcis Stempel)';
        } elseif (in_array('keterangan', $log_cols)) {
            $insert_fields[] = 'keterangan';
            $insert_values[] = 'Scan masuk wahana (+1 Karcis Stempel)';
        }

        $fields_sql   = implode(', ', $insert_fields);
        $placeholders = implode(', ', array_fill(0, count($insert_fields), '?'));

        if (in_array('created_at', $log_cols)) {
            $fields_sql   .= ', created_at';
            $placeholders .= ', NOW()';
        }

        $stmtLog = $pdo->prepare("INSERT INTO ticket_logs ({$fields_sql}) VALUES ({$placeholders})");
        $stmtLog->execute($insert_values);

        // Masukkan ke Monitor Bermain (Mode Bebas Sepuasnya)
        $nama_anak = $child_name !== '' ? $child_name : ($member['child_name'] ?: $member['parent_name']);
        $pdo->prepare("
            INSERT INTO play_sessions (member_id, child_name, check_in_time, status) 
            VALUES (?, ?, NOW(), 'BERMAIN')
        ")->execute([$member['id'], $nama_anak]);

        $pdo->commit();

        // Informasi khusus kasir saat stempel mencapai target 10
        if ($new_karcis >= 10) {
            $info_karcis = "<div class='mt-2 p-2 rounded-3 bg-warning text-dark fw-bold small'><i class='bi bi-gift-fill me-1'></i> Karcis Stempel sudah {$new_karcis}/10! Informasikan ke orang tua bahwa hadiah sudah bisa ditukar di kasir.</div>";
        } else {
            $kurang = 10 - $new_karcis;
            $info_karcis = "<div class='mt-1 small'>Karcis Stempel: <b>{$new_karcis}/10</b> (kurang {$kurang}x kunjungan lagi untuk hadiah penuh)</div>";
        }

        $_SESSION['scan_success'] = "Selamat Bermain, <b>{$nama_anak}</b>! ({$member['member_id']}) &bull; Sisa Kuota: <b>{$new_tickets} tiket</b>{$info_karcis}";
        header("Location: ../pages/scan_qr.php");
        exit;

    } catch (Exception $e) {
        $pdo->rollBack();
        $_SESSION['scan_error'] = "Terjadi kesalahan sistem saat memproses tiket: " . $e->getMessage();
        header("Location: ../pages/scan_qr.php");
        exit;
    }
}

header("Location: ../pages/scan_qr.php");
exit;
?>