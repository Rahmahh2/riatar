<?php
// actions/proses_tukar_reward.php
session_start();
require_once '../config/database.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_SESSION['user_id'])) {
    $member_id = (int) ($_POST['member_id'] ?? 0);
    $reward_id = (int) ($_POST['reward_id'] ?? 0);
    $user_id   = (int)$_SESSION['user_id'];

    // Pastikan tabel reward_redemptions tersedia sebelum transaksi dimulai
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS reward_redemptions (
            id INT AUTO_INCREMENT PRIMARY KEY,
            member_id INT NOT NULL,
            reward_id INT NOT NULL,
            user_id INT DEFAULT NULL,
            points_spent INT NOT NULL DEFAULT 0,
            reward_name_snapshot VARCHAR(150) DEFAULT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )
    ");

    // Deteksi tabel & kolom katalog hadiah yang aktif
    $tables       =$pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
    $reward_table = in_array('rewards',$tables) ? 'rewards' : 'rewards_catalog';
    $cols         =$pdo->query("SHOW COLUMNS FROM {$reward_table}")->fetchAll(PDO::FETCH_COLUMN);
    $col_title    = in_array('name',$cols) ? 'name' : 'item_name';
    $col_points   = in_array('points_required',$cols) ? 'points_required' : 'points';
    $col_stock    = in_array('stock',$cols) ? 'stock' : '';

    $stmtM =$pdo->prepare("SELECT * FROM members WHERE id = ?");
    $stmtM->execute([$member_id]);
    $member =$stmtM->fetch();

    $stmtR = $pdo->prepare("SELECT * FROM {$reward_table} WHERE id = ?");
    $stmtR->execute([$reward_id]);
    $reward =$stmtR->fetch();

    if (!$member || !$reward) {$_SESSION['reward_err'] = "Data member atau hadiah tidak valid.";
        header("Location: ../pages/reward.php");
        exit;
    }

    $current_karcis  = (int)$member['reward_points'];
    $required_karcis = (int)$reward[$col_points];$reward_name     = $reward[$col_title];

    if ($current_karcis < $required_karcis) {$_SESSION['reward_err'] = "Karcis Stempel <b>{$member['parent_name']}</b> belum mencukupi! (Terkumpul: {$current_karcis}, Butuh: {$required_karcis} karcis).";
        header("Location: ../pages/reward.php");
        exit;
    }

    if ($col_stock !== '' &&$reward[$col_stock] !== null && (int)$reward[$col_stock] <= 0) {$_SESSION['reward_err'] = "Stok hadiah <b>{$reward_name}</b> sudah habis.";
        header("Location: ../pages/reward.php");
        exit;
    }

    try {
        $pdo->beginTransaction();

        // 1. Potong karcis stempel member
        $new_karcis = $current_karcis -$required_karcis;
        $pdo->prepare("UPDATE members SET reward_points = ? WHERE id = ?")->execute([$new_karcis,$member_id]);

        // 2. Kurangi stok hadiah jika bukan tanpa batas
        if ($col_stock !== '' && $reward[$col_stock] !== null) {
            $pdo->prepare("UPDATE {$reward_table} SET {$col_stock} = {$col_stock} - 1 WHERE id = ?")->execute([$reward_id]);
        }

        // 3. Catat ke riwayat penukaran sesuai kolom yang tersedia
        $red_cols   =$pdo->query("SHOW COLUMNS FROM reward_redemptions")->fetchAll(PDO::FETCH_COLUMN);
        $ins_fields = ['member_id', 'reward_id'];$ins_values = [$member_id,$reward_id];

        if (in_array('user_id', $red_cols)) {$ins_fields[] = 'user_id';
            $ins_values[] =$user_id;
        } elseif (in_array('admin_id', $red_cols)) {$ins_fields[] = 'admin_id';
            $ins_values[] =$user_id;
        }

        if (in_array('points_spent', $red_cols)) {$ins_fields[] = 'points_spent';
            $ins_values[] =$required_karcis;
        } elseif (in_array('points_used', $red_cols)) {$ins_fields[] = 'points_used';
            $ins_values[] =$required_karcis;
        } elseif (in_array('points', $red_cols)) {$ins_fields[] = 'points';
            $ins_values[] =$required_karcis;
        }

        if (in_array('reward_name_snapshot', $red_cols)) {$ins_fields[] = 'reward_name_snapshot';
            $ins_values[] =$reward_name;
        }

        $fields_sql   = implode(', ',$ins_fields);
        $placeholders = implode(', ', array_fill(0, count($ins_fields), '?'));

        if (in_array('created_at', $red_cols)) {
            $fields_sql   .= ', created_at';$placeholders .= ', NOW()';
        } elseif (in_array('redeemed_at', $red_cols)) {
            $fields_sql   .= ', redeemed_at';$placeholders .= ', NOW()';
        }

        $pdo->prepare("INSERT INTO reward_redemptions ({$fields_sql}) VALUES ({$placeholders})")->execute($ins_values);

        $pdo->commit();

        $_SESSION['reward_msg'] = "Penukaran berhasil! Hadiah <b>{$reward_name}</b> diberikan kepada <b>{$member['parent_name']}</b> (Potong {$required_karcis} karcis, sisa {$new_karcis} karcis).";
        header("Location: ../pages/reward.php");
        exit;

    } catch (Exception $e) {
        $pdo->rollBack();$_SESSION['reward_err'] = "Gagal memproses penukaran: " . $e->getMessage();
        header("Location: ../pages/reward.php");
        exit;
    }
}

header("Location: ../pages/reward.php");
exit;
?>