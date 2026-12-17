<?php
// actions/proses_sesi_bermain.php
session_start();
require_once '../config/database.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_SESSION['user_id'])) {
    $action   = $_POST['action'] ?? '';
    $staff_id = $_SESSION['user_id'];

    // 1. CHECK-IN MANUAL (JIKA ADA ANAK TAMBAHAN / PENDAMPING)
    if ($action === 'checkin') {
        $member_id    = (int) $_POST['member_id'];
        $custom_child = trim($_POST['child_name'] ?? '');

        $stmtMem = $pdo->prepare("SELECT * FROM members WHERE id = ?");
        $stmtMem->execute([$member_id]);
        $mem = $stmtMem->fetch();

        if (!$mem) {
            $_SESSION['play_error'] = "Data member tidak ditemukan.";
            header("Location: ../pages/monitor_bermain.php");
            exit;
        }

        $child_label = $custom_child !== '' ? $custom_child : (!empty($mem['child_name']) ? $mem['child_name'] : 'Ananda ' . $mem['parent_name']);

        $pdo->prepare("
            INSERT INTO play_sessions (member_id, child_name, parent_name, phone_number, duration_minutes, check_in_time, expected_end_time, status, checked_in_by)
            VALUES (?, ?, ?, ?, 0, NOW(), DATE_ADD(NOW(), INTERVAL 12 HOUR), 'BERMAIN', ?)
        ")->execute([
            $member_id,
            $child_label,
            $mem['parent_name'],
            $mem['phone_number'],
            $staff_id
        ]);

        $_SESSION['play_success'] = "<b>{$child_label}</b> berhasil dicatat masuk ke dalam area bermain.";
        header("Location: ../pages/monitor_bermain.php");
        exit;
    }

    // 2. EDIT NAMA ANAK DI AREA
    elseif ($action === 'edit') {
        $session_id = (int) $_POST['session_id'];
        $child_name = trim($_POST['child_name']);

        if ($child_name === '') {
            $_SESSION['play_error'] = "Nama panggilan anak tidak boleh kosong.";
            header("Location: ../pages/monitor_bermain.php");
            exit;
        }

        $pdo->prepare("UPDATE play_sessions SET child_name = ? WHERE id = ? AND status = 'BERMAIN'")
            ->execute([$child_name, $session_id]);

        $_SESSION['play_success'] = "Nama anak di area bermain diperbarui menjadi <b>{$child_name}</b>.";
        header("Location: ../pages/monitor_bermain.php");
        exit;
    }

    // 3. CHECK-OUT (ANAK KELUAR / PULANG BERSAMA ORANG TUA)
    elseif ($action === 'checkout') {
        $session_id = (int) $_POST['session_id'];

        $pdo->prepare("
            UPDATE play_sessions 
            SET status = 'SELESAI', 
                check_out_time = NOW(),
                duration_minutes = TIMESTAMPDIFF(MINUTE, check_in_time, NOW())
            WHERE id = ?
        ")->execute([$session_id]);

        $_SESSION['play_success'] = "Anak tercatat telah keluar dari area bermain (Check-Out berhasil).";
        header("Location: ../pages/monitor_bermain.php");
        exit;
    }

    // 4. HAPUS CATATAN SESI
    elseif ($action === 'delete') {
        $session_id = (int) $_POST['session_id'];
        $pdo->prepare("DELETE FROM play_sessions WHERE id = ?")->execute([$session_id]);

        $_SESSION['play_success'] = "Catatan kehadiran area berhasil dihapus.";
        header("Location: ../pages/monitor_bermain.php");
        exit;
    }
}

header("Location: ../pages/monitor_bermain.php");
exit;
?>