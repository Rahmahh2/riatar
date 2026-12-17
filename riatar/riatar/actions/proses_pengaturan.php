<?php
// actions/proses_pengaturan.php
session_start();
require_once '../config/database.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_SESSION['user_id']) && $_SESSION['role'] === 'super_admin') {
    $action   = $_POST['action'] ?? '';
    $admin_id = $_SESSION['user_id'];

    try {
        // 1. Simpan Profil Usaha
        if ($action === 'update_profil') {
            $fields = [
                'business_name'    => trim($_POST['business_name']),
                'business_address' => trim($_POST['business_address']),
                'business_phone'   => trim($_POST['business_phone']),
                'receipt_note'     => trim($_POST['receipt_note'])
            ];

            $stmt = $pdo->prepare("REPLACE INTO settings (setting_key, setting_value) VALUES (?, ?)");
            foreach ($fields as $key => $val) {
                $stmt->execute([$key, $val]);
            }

            $_SESSION['set_success'] = "Profil usaha berhasil diperbarui!";
        }

        // 2. Tambah Akun Admin / Kasir / Petugas Pintu
        elseif ($action === 'add_user') {
            $name     = trim($_POST['name']);
            $username = trim($_POST['username']);
            $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
            $role     = $_POST['role'];

            $stmt = $pdo->prepare("INSERT INTO users (name, username, password, role, is_active) VALUES (?, ?, ?, ?, 1)");
            $stmt->execute([$name, $username, $password, $role]);

            $stmtAudit = $pdo->prepare("INSERT INTO audit_logs (user_id, action, reason) VALUES (?, ?, ?)");
            $stmtAudit->execute([$admin_id, "Menambahkan akun baru: {$name} ({$username})", "Penambahan staf peran " . str_replace('_', ' ', $role)]);

            $_SESSION['set_success'] = "Akun <b>{$name}</b> berhasil dibuat!";
        }

        // 3. Ubah Data Akun & Reset Password Opsional
        elseif ($action === 'edit_user') {
            $uid      = (int)$_POST['user_id'];
            $name     = trim($_POST['name']);
            $role     = $_POST['role'];
            $new_pass = $_POST['new_password'] ?? '';

            if (!empty($new_pass)) {
                $hashed = password_hash($new_pass, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("UPDATE users SET name = ?, role = ?, password = ? WHERE id = ?");
                $stmt->execute([$name, $role, $hashed, $uid]);
            } else {
                $stmt = $pdo->prepare("UPDATE users SET name = ?, role = ? WHERE id = ?");
                $stmt->execute([$name, $role, $uid]);
            }

            $stmtAudit = $pdo->prepare("INSERT INTO audit_logs (user_id, action, reason) VALUES (?, ?, ?)");
            $stmtAudit->execute([$admin_id, "Mengubah data akun {$name}", "Pembaruan profil/peran pengguna"]);

            $_SESSION['set_success'] = "Data akun <b>{$name}</b> berhasil diperbarui!";
        }

        // 4. Aktifkan / Nonaktifkan Akun Pegawai
        elseif ($action === 'toggle_user') {
            $uid           = (int)$_POST['user_id'];
            $target_status = (int)$_POST['target_status'];
            $reason        = trim($_POST['reason'] ?? 'Perubahan status keaktifan staf');

            if ($uid === $admin_id) {
                $_SESSION['set_error'] = "Anda tidak dapat menonaktifkan akun Anda sendiri yang sedang login.";
                header("Location: ../pages/pengaturan.php");
                exit;
            }

            $stmtUser = $pdo->prepare("SELECT name FROM users WHERE id = ?");
            $stmtUser->execute([$uid]);
            $targetUser = $stmtUser->fetch();

            $stmt = $pdo->prepare("UPDATE users SET is_active = ? WHERE id = ?");
            $stmt->execute([$target_status, $uid]);

            $status_label = ($target_status === 1) ? 'aktif' : 'nonaktif';
            $stmtAudit = $pdo->prepare("INSERT INTO audit_logs (user_id, action, reason) VALUES (?, ?, ?)");
            $stmtAudit->execute([$admin_id, "Mengubah akun {$targetUser['name']} menjadi {$status_label}", $reason]);

            $_SESSION['set_success'] = "Status akun <b>{$targetUser['name']}</b> diubah menjadi <b>{$status_label}</b>.";
        }

        // 5. Simpan Perubahan Harga & Kuota Paket Membership
        elseif ($action === 'update_packages') {
            $pkg_ids     = $_POST['pkg_id'];
            $prices      = $_POST['price'];
            $quotas      = $_POST['ticket_quota'];
            $active_days = $_POST['active_days'];
            $is_actives  = $_POST['is_active'] ?? [];
            $reason      = trim($_POST['package_reason']);

            $pdo->beginTransaction();

            $stmtPkg = $pdo->prepare("UPDATE packages SET price = ?, ticket_quota = ?, active_days = ?, is_active = ? WHERE id = ?");
            foreach ($pkg_ids as $id) {
                $clean_price = (float) preg_replace('/[^0-9]/', '', $prices[$id]);
                $quota       = (int) $quotas[$id];
                $days        = (int) $active_days[$id];
                $active_flag = isset($is_actives[$id]) ? 1 : 0;

                $stmtPkg->execute([$clean_price, $quota, $days, $active_flag, $id]);
            }

            $stmtAudit = $pdo->prepare("INSERT INTO audit_logs (user_id, action, reason) VALUES (?, ?, ?)");
            $stmtAudit->execute([$admin_id, "Memperbarui konfigurasi paket membership", $reason]);

            $pdo->commit();
            $_SESSION['set_success'] = "Konfigurasi paket membership berhasil disimpan dan dicatat ke Audit Log!";
        }

        // 6. Koreksi Saldo Tiket Member Manual
        elseif ($action === 'koreksi_tiket') {
            $member_id  = (int) $_POST['member_id'];
            $adjustment = (int) $_POST['adjustment'];
            $reason     = trim($_POST['reason']);

            if ($adjustment === 0) {
                $_SESSION['set_error'] = "Jumlah koreksi tiket tidak boleh nol.";
                header("Location: ../pages/pengaturan.php");
                exit;
            }

            $stmtMem = $pdo->prepare("SELECT member_id, parent_name FROM members WHERE id = ?");
            $stmtMem->execute([$member_id]);
            $mem = $stmtMem->fetch();

            $pdo->beginTransaction();

            $stmtUpd = $pdo->prepare("UPDATE members SET remaining_tickets = GREATEST(0, remaining_tickets + ?) WHERE id = ?");
            $stmtUpd->execute([$adjustment, $member_id]);

            $tanda     = ($adjustment > 0) ? "+{$adjustment}" : "{$adjustment}";
            $aktivitas = "Koreksi saldo {$mem['member_id']} ({$tanda} tiket)";
            $stmtAudit = $pdo->prepare("INSERT INTO audit_logs (user_id, action, reason) VALUES (?, ?, ?)");
            $stmtAudit->execute([$admin_id, $aktivitas, $reason]);

            $pdo->commit();
            $_SESSION['set_success'] = "Saldo tiket <b>{$mem['parent_name']} ({$mem['member_id']})</b> berhasil dikoreksi (<b>{$tanda} tiket</b>).";
        }

        // 7. Hapus Satu Baris Audit Log
        elseif ($action === 'delete_audit') {
            $audit_id = (int) $_POST['audit_id'];
            $stmtDel  = $pdo->prepare("DELETE FROM audit_logs WHERE id = ?");
            $stmtDel->execute([$audit_id]);

            $_SESSION['set_success'] = "Satu catatan audit log berhasil dihapus.";
        }

        // 8. Bersihkan Seluruh Riwayat Audit Log
        elseif ($action === 'clear_audit') {
            $clear_reason = trim($_POST['clear_reason'] ?? 'Pembersihan riwayat audit log');

            $pdo->beginTransaction();
            $pdo->exec("DELETE FROM audit_logs");

            // Sisakan 1 catatan bahwa log baru saja dibersihkan
            $stmtAudit = $pdo->prepare("INSERT INTO audit_logs (user_id, action, reason) VALUES (?, ?, ?)");
            $stmtAudit->execute([$admin_id, "Membersihkan seluruh riwayat audit log", $clear_reason]);
            $pdo->commit();

            $_SESSION['set_success'] = "Seluruh riwayat audit log lama berhasil dibersihkan.";
        }

    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $_SESSION['set_error'] = "Terjadi kesalahan: " . $e->getMessage();
    }

    header("Location: ../pages/pengaturan.php#audit");
    exit;
} else {
    header("Location: ../pages/dashboard.php");
    exit;
}
?>