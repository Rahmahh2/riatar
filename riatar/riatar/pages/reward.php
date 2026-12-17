<?php
// pages/reward.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once '../config/database.php';

// Pastikan tabel riwayat penukaran tersedia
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

// 1. Deteksi otomatis nama tabel & kolom katalog hadiah
$reward_table = 'rewards';
$col_title    = 'name';
$col_points   = 'points_required';
$col_desc     = 'description';
$col_stock    = 'stock';

try {
    $tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
    if (in_array('rewards', $tables)) {
        $reward_table = 'rewards';
    } elseif (in_array('rewards_catalog', $tables)) {
        $reward_table = 'rewards_catalog';
    }

    $cols = $pdo->query("SHOW COLUMNS FROM {$reward_table}")->fetchAll(PDO::FETCH_COLUMN);
    $col_title  = in_array('name', $cols) ? 'name' : (in_array('item_name', $cols) ? 'item_name' : 'nama_hadiah');
    $col_points = in_array('points_required', $cols) ? 'points_required' : (in_array('points', $cols) ? 'points' : 'poin');
    $col_desc   = in_array('description', $cols) ? 'description' : (in_array('deskripsi', $cols) ? 'deskripsi' : '');
    $col_stock  = in_array('stock', $cols) ? 'stock' : (in_array('stok', $cols) ? 'stok' : '');
} catch (Exception $e) {}

// Proses cepat Edit / Hapus Hadiah atau Hapus Log Riwayat
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['quick_action'])) {
    $act = $_POST['quick_action'];
    $rid = (int) ($_POST['reward_id'] ?? 0);

    if ($act === 'delete' && $rid > 0) {
        $pdo->prepare("DELETE FROM {$reward_table} WHERE id = ?")->execute([$rid]);
        $_SESSION['reward_msg'] = "Item hadiah berhasil dihapus dari katalog.";
        header("Location: reward.php");
        exit;
    }

    if ($act === 'edit' && $rid > 0) {
        $new_name = trim($_POST['item_name'] ?? '');
        $new_pts  = max(1, (int) ($_POST['points_required'] ?? 10));
        $new_desc = trim($_POST['description'] ?? '');
        $is_unlim = isset($_POST['unlimited_stock']) && $_POST['unlimited_stock'] === '1';
        $new_stk  = $is_unlim ? null : max(0, (int) ($_POST['stock'] ?? 0));

        if ($col_desc !== '' && $col_stock !== '') {
            $stmtUpd = $pdo->prepare("UPDATE {$reward_table} SET {$col_title} = ?, {$col_points} = ?, {$col_desc} = ?, {$col_stock} = ? WHERE id = ?");
            $stmtUpd->execute([$new_name, $new_pts, $new_desc, $new_stk, $rid]);
        } else {
            $stmtUpd = $pdo->prepare("UPDATE {$reward_table} SET {$col_title} = ?, {$col_points} = ? WHERE id = ?");
            $stmtUpd->execute([$new_name, $new_pts, $rid]);
        }

        $_SESSION['reward_msg'] = "Data hadiah <b>" . htmlspecialchars($new_name) . "</b> berhasil diperbarui.";
        header("Location: reward.php");
        exit;
    }

    if ($act === 'delete_redemption') {
        $red_id = (int) ($_POST['redemption_id'] ?? 0);
        if ($red_id > 0) {
            $pdo->prepare("DELETE FROM reward_redemptions WHERE id = ?")->execute([$red_id]);
            $_SESSION['reward_msg'] = "Catatan riwayat penukaran berhasil dihapus.";
        }
        header("Location: reward.php");
        exit;
    }
}

require_once '../includes/header.php';
require_once '../includes/sidebar.php';

// 2. Ambil Data Katalog Hadiah
$select_desc  = ($col_desc !== '') ? "{$col_desc} AS item_desc" : "'' AS item_desc";
$select_stock = ($col_stock !== '') ? "{$col_stock} AS item_stock" : "NULL AS item_stock";

$rewards = $pdo->query("
    SELECT id, {$col_title} AS item_name, {$col_points} AS req_karcis, {$select_desc}, {$select_stock}
    FROM {$reward_table}
    ORDER BY {$col_points} ASC, id ASC
")->fetchAll();

// 3. Ambil Daftar Member & Statistik KPI
$members = $pdo->query("
    SELECT m.id, m.member_id, m.parent_name, m.child_name, m.reward_points, p.name AS package_name
    FROM members m
    LEFT JOIN packages p ON m.package_id = p.id
    ORDER BY m.reward_points DESC, m.parent_name ASC
")->fetchAll();

$total_karcis_beredar = 0;
foreach ($members as $m) {
    $total_karcis_beredar += (int) $m['reward_points'];
}

$stok_menipis = 0;
foreach ($rewards as $rw) {
    if ($rw['item_stock'] !== null && (int)$rw['item_stock'] <= 3) {
        $stok_menipis++;
    }
}

// 4. Deteksi Kolom Tabel reward_redemptions & Ambil Riwayat Lengkap
$red_cols = $pdo->query("SHOW COLUMNS FROM reward_redemptions")->fetchAll(PDO::FETCH_COLUMN);
$r_pts_col  = in_array('points_spent', $red_cols) ? 'rr.points_spent' : (in_array('points_used', $red_cols) ? 'rr.points_used' : (in_array('points', $red_cols) ? 'rr.points' : '0'));
$r_date_col = in_array('created_at', $red_cols) ? 'rr.created_at' : (in_array('redeemed_at', $red_cols) ? 'rr.redeemed_at' : 'NOW()');
$r_user_col = in_array('user_id', $red_cols) ? 'rr.user_id' : (in_array('admin_id', $red_cols) ? 'rr.admin_id' : 'NULL');
$r_snap_sql = in_array('reward_name_snapshot', $red_cols)
    ? "COALESCE(NULLIF(rr.reward_name_snapshot, ''), r.{$col_title}, 'Hadiah Reward')"
    : "COALESCE(r.{$col_title}, 'Hadiah Reward')";

$karcis_ditukar_bulan_ini = 0;
$penukaran_bulan_ini      = 0;

if (in_array('created_at', $red_cols) || in_array('redeemed_at', $red_cols)) {
    $statRed = $pdo->query("
        SELECT COALESCE(SUM({$r_pts_col}), 0) AS total_pts, COUNT(*) AS total_trx
        FROM reward_redemptions rr
        WHERE MONTH({$r_date_col}) = MONTH(CURDATE()) AND YEAR({$r_date_col}) = YEAR(CURDATE())
    ")->fetch();
    $karcis_ditukar_bulan_ini = (int) ($statRed['total_pts'] ?? 0);
    $penukaran_bulan_ini      = (int) ($statRed['total_trx'] ?? 0);
}

$redemption_history = $pdo->query("
    SELECT rr.id,
           {$r_pts_col} AS spent_karcis,
           {$r_date_col} AS redeemed_time,
           {$r_snap_sql} AS reward_title,
           m.member_id AS member_code,
           m.parent_name,
           m.child_name,
           p.name AS package_name,
           u.name AS cashier_name
    FROM reward_redemptions rr
    LEFT JOIN members m ON rr.member_id = m.id
    LEFT JOIN packages p ON m.package_id = p.id
    LEFT JOIN {$reward_table} r ON rr.reward_id = r.id
    LEFT JOIN users u ON {$r_user_col} = u.id
    ORDER BY rr.id DESC
")->fetchAll();

// Hitung ringkasan per member penerima reward
$member_recipients = [];
foreach ($redemption_history as $rh) {
    $mcode = $rh['member_code'] ?? 'UNKNOWN';
    if (!isset($member_recipients[$mcode])) {
        $member_recipients[$mcode] = [
            'member_code' => $mcode,
            'parent_name' => $rh['parent_name'] ?? 'Member Dihapus',
            'total_gift'  => 0,
            'total_karcis'=> 0,
            'last_reward' => $rh['reward_title']
        ];
    }
    $member_recipients[$mcode]['total_gift']++;
    $member_recipients[$mcode]['total_karcis'] += (int) $rh['spent_karcis'];
}

$top_members = array_slice($members, 0, 6);
?>

<style>
    .kpi-reward-card {
        background: #FFFFFF;
        border: 1px solid #EFEBF7;
        border-radius: 18px;
        padding: 18px 20px;
        height: 100%;
    }
    .catalog-item-card {
        background: #FFFFFF;
        border: 1.5px solid #EFEBF7;
        border-radius: 20px;
        padding: 20px;
        height: 100%;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        transition: all 0.2s ease;
    }
    .catalog-item-card:hover {
        border-color: #6A35E8;
        box-shadow: 0 10px 26px rgba(32, 22, 63, 0.08);
    }
    .avatar-circle-sm {
        width: 38px;
        height: 38px;
        border-radius: 50%;
        background: #EDE9FE;
        color: #5B21B6;
        font-weight: 800;
        font-size: 0.78rem;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }
    .recipient-pill {
        background: #FAF8FF;
        border: 1px solid #DDD6FE;
        border-radius: 14px;
        padding: 10px 14px;
        display: inline-flex;
        align-items: center;
        gap: 10px;
    }
    .mini-stamp-grid {
        display: grid;
        grid-template-columns: repeat(5, 1fr);
        gap: 8px;
    }
    .mini-stamp-box {
        aspect-ratio: 1 / 1;
        border-radius: 12px;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        font-weight: 800;
        font-size: 0.75rem;
    }
    .mini-stamp-box.filled {
        background: linear-gradient(135deg, #20163F 0%, #4C28A8 100%);
        color: #F6CD46;
        border: 1.5px solid #F6CD46;
    }
    .mini-stamp-box.empty {
        background: #F8FAFC;
        color: #94A3B8;
        border: 1.5px dashed #CBD5E1;
    }
</style>

<div id="content">
    <?php if (isset($_SESSION['reward_msg'])): ?>
        <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm rounded-3 mb-4">
            <i class="bi bi-check-circle-fill me-2"></i> <?= $_SESSION['reward_msg']; unset($_SESSION['reward_msg']); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    <?php if (isset($_SESSION['reward_err'])): ?>
        <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm rounded-3 mb-4">
            <i class="bi bi-exclamation-triangle-fill me-2"></i> <?= $_SESSION['reward_err']; unset($_SESSION['reward_err']); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- Header Halaman -->
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h3 class="fw-bold mb-1" style="color: #20163F;">Reward &amp; E-Karcis Stempel</h3>
            <p class="text-muted mb-0">Program loyalitas kunjungan: 1x scan QR masuk wahana = otomatis <strong>+1 Karcis Stempel</strong> (kumpulkan 10 karcis untuk hadiah utama).</p>
        </div>
        <button type="button" class="btn fw-bold rounded-pill px-4 py-2 shadow-sm" style="background-color: #F6CD46; color: #20163F;" data-bs-toggle="modal" data-bs-target="#modalTambahHadiah">
            <i class="bi bi-plus-lg me-1"></i> Tambah hadiah
        </button>
    </div>

    <!-- 4 Kartu KPI Ringkasan -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-xl-3">
            <div class="kpi-reward-card shadow-sm">
                <div class="text-muted small fw-semibold mb-1">Karcis beredar</div>
                <h3 class="fw-bold text-dark mb-0"><?= $total_karcis_beredar ?></h3>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="kpi-reward-card shadow-sm">
                <div class="text-muted small fw-semibold mb-1">Karcis ditukar bulan ini</div>
                <h3 class="fw-bold text-primary mb-0"><?= $karcis_ditukar_bulan_ini ?></h3>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="kpi-reward-card shadow-sm">
                <div class="text-muted small fw-semibold mb-1">Penukaran bulan ini</div>
                <h3 class="fw-bold text-success mb-0"><?= $penukaran_bulan_ini ?></h3>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="kpi-reward-card shadow-sm">
                <div class="text-muted small fw-semibold mb-1">Hadiah stok menipis</div>
                <h3 class="fw-bold text-warning mb-0"><?= $stok_menipis ?></h3>
            </div>
        </div>
    </div>

    <div class="row g-4 mb-4">
        <!-- KOLOM KIRI: KATALOG HADIAH -->
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm p-4 bg-white h-100" style="border-radius: 22px;">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="fw-bold mb-0" style="color: #20163F;">Katalog hadiah</h5>
                    <span class="badge bg-success-subtle text-success rounded-pill px-3 py-1.5 fw-semibold">Program E-Karcis aktif</span>
                </div>

                <div class="row g-3">
                    <?php if (count($rewards) > 0): ?>
                        <?php foreach ($rewards as $rw): 
                            $is_unlim = ($rw['item_stock'] === null || (int)$rw['item_stock'] < 0);
                            $stk_val  = (int) ($rw['item_stock'] ?? 0);
                        ?>
                        <div class="col-md-6">
                            <div class="catalog-item-card">
                                <div>
                                    <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                        <h6 class="fw-bold text-dark fs-5 mb-0"><?= htmlspecialchars($rw['item_name']) ?></h6>
                                        <div class="d-flex align-items-center gap-1 flex-shrink-0">
                                            <button type="button" class="btn btn-sm btn-light border rounded-2 text-primary p-1 px-1.5" title="Edit Hadiah"
                                                    data-bs-toggle="modal" data-bs-target="#modalEditHadiah<?= $rw['id'] ?>">
                                                <i class="bi bi-pencil-square"></i>
                                            </button>
                                            <form method="POST" action="reward.php" class="d-inline" onsubmit="return confirm('Hapus hadiah <?= htmlspecialchars(addslashes($rw['item_name'])) ?> dari katalog?');">
                                                <input type="hidden" name="quick_action" value="delete">
                                                <input type="hidden" name="reward_id" value="<?= $rw['id'] ?>">
                                                <button type="submit" class="btn btn-sm btn-light border rounded-2 text-danger p-1 px-1.5" title="Hapus Hadiah">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                    <p class="small text-muted mb-3">
                                        <?= htmlspecialchars($rw['item_desc'] !== '' ? $rw['item_desc'] : 'Tukarkan karcis kunjungan Anda di loket kasir Riatar Playground.') ?>
                                    </p>
                                </div>

                                <div>
                                    <div class="text-end mb-2">
                                        <span class="fw-bold fs-6" style="color: #D97706;">
                                            <i class="bi bi-ticket-perforated-fill me-1"></i><?= (int)$rw['req_karcis'] ?> karcis
                                        </span>
                                    </div>
                                    <div class="d-flex justify-content-between align-items-center pt-2 border-top">
                                        <?php if ($is_unlim): ?>
                                            <span class="badge bg-success-subtle text-success rounded-pill px-2.5 py-1">Tanpa batas</span>
                                        <?php else: ?>
                                            <span class="badge bg-light text-dark border rounded-pill px-2.5 py-1">Stok <?= $stk_val ?></span>
                                        <?php endif; ?>

                                        <button type="button" class="btn btn-sm fw-bold rounded-pill px-3.5 py-1.5"
                                                style="background-color: #1E1B2E; color: #FFFFFF;"
                                                onclick="openRedeemModal(<?= $rw['id'] ?>, '<?= htmlspecialchars(addslashes($rw['item_name'])) ?>', <?= (int)$rw['req_karcis'] ?>)">
                                            Tukarkan
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Modal Edit Hadiah -->
                        <div class="modal fade" id="modalEditHadiah<?= $rw['id'] ?>" tabindex="-1" aria-hidden="true">
                            <div class="modal-dialog modal-dialog-centered">
                                <div class="modal-content border-0 rounded-4">
                                    <form method="POST" action="reward.php">
                                        <input type="hidden" name="quick_action" value="edit">
                                        <input type="hidden" name="reward_id" value="<?= $rw['id'] ?>">
                                        <div class="modal-header border-0 pb-0">
                                            <h5 class="modal-title fw-bold" style="color: #20163F;">Edit Item Hadiah</h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                        </div>
                                        <div class="modal-body small">
                                            <div class="mb-3">
                                                <label class="form-label fw-semibold">Nama Hadiah *</label>
                                                <input type="text" name="item_name" class="form-control bg-light" value="<?= htmlspecialchars($rw['item_name']) ?>" required>
                                            </div>
                                            <div class="row g-2 mb-3">
                                                <div class="col-6">
                                                    <label class="form-label fw-semibold">Target Karcis Stempel *</label>
                                                    <input type="number" name="points_required" class="form-control bg-light fw-bold" min="1" value="<?= (int)$rw['req_karcis'] ?>" required>
                                                </div>
                                                <div class="col-6">
                                                    <label class="form-label fw-semibold">Stok Tersedia</label>
                                                    <input type="number" name="stock" class="form-control bg-light" min="0" value="<?= $is_unlim ? 10 : $stk_val ?>">
                                                </div>
                                            </div>
                                            <div class="form-check mb-3">
                                                <input class="form-check-input" type="checkbox" name="unlimited_stock" value="1" id="unlimCheck<?= $rw['id'] ?>" <?= $is_unlim ? 'checked' : '' ?>>
                                                <label class="form-check-label" for="unlimCheck<?= $rw['id'] ?>">Stok tanpa batas (Unlimited)</label>
                                            </div>
                                            <div>
                                                <label class="form-label fw-semibold">Deskripsi Singkat</label>
                                                <textarea name="description" class="form-control bg-light" rows="2"><?= htmlspecialchars($rw['item_desc']) ?></textarea>
                                            </div>
                                        </div>
                                        <div class="modal-footer border-0 pt-0">
                                            <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Batal</button>
                                            <button type="submit" class="btn fw-bold rounded-pill px-4" style="background-color: #20163F; color: #F6CD46;">Simpan Perubahan</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="col-12 text-center py-5 text-muted">Belum ada item hadiah di katalog. Klik <strong>+ Tambah hadiah</strong> untuk memulai.</div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- KOLOM KANAN: KARCIS TERATAS -->
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm p-4 bg-white h-100" style="border-radius: 22px;">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="fw-bold mb-0" style="color: #20163F;">Karcis teratas</h5>
                    <span class="text-muted small">Target 10x</span>
                </div>

                <div class="d-flex flex-column gap-3">
                    <?php if (count($top_members) > 0): ?>
                        <?php $rank = 1; foreach ($top_members as $tm): 
                            $words = preg_split('/\s+/', trim($tm['parent_name']));
                            $initials = strtoupper(substr($words[0] ?? 'M', 0, 1) . substr($words[1] ?? ($words[0] ?? 'B'), 1, 1));
                            if (strlen($initials) < 2) $initials = strtoupper(substr($tm['parent_name'], 0, 2));
                            $kc = (int) $tm['reward_points'];
                        ?>
                        <div class="d-flex align-items-center justify-content-between pb-2.5 border-bottom">
                            <div class="d-flex align-items-center gap-2.5 overflow-hidden">
                                <span class="text-muted fw-bold small" style="width: 14px;"><?= $rank++ ?></span>
                                <div class="avatar-circle-sm"><?= htmlspecialchars($initials) ?></div>
                                <div class="text-truncate">
                                    <div class="fw-bold text-dark small text-truncate"><?= htmlspecialchars($tm['parent_name']) ?></div>
                                    <span class="badge bg-light text-muted border" style="font-size: 0.65rem;"><?= htmlspecialchars($tm['package_name'] ?? 'Member') ?></span>
                                </div>
                            </div>
                            <div class="text-end flex-shrink-0 ms-2">
                                <span class="fw-bold small" style="color: #D97706;"><?= $kc ?> karcis</span>
                                <?php if ($kc >= 10): ?>
                                    <div class="text-success fw-bold" style="font-size: 0.65rem;">Siap Tukar!</div>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="text-center text-muted small py-4">Belum ada data member.</div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- ========================================================================= -->
    <!-- SECTION BARU: RIWAYAT PENUKARAN & DAFTAR MEMBER PENERIMA REWARD           -->
    <!-- ========================================================================= -->
    <div class="card border-0 shadow-sm p-4 bg-white" style="border-radius: 22px;">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
            <div>
                <h5 class="fw-bold mb-1" style="color: #20163F;">
                    <i class="bi bi-gift-fill text-warning me-1"></i> Riwayat Penukaran &amp; Member Penerima Reward
                </h5>
                <p class="text-muted small mb-0">
                    Total <strong><?= count($redemption_history) ?> kali</strong> penukaran hadiah oleh <strong><?= count($member_recipients) ?> member</strong>.
                </p>
            </div>
            <div style="min-width: 260px;">
                <input type="text" id="searchRedemptionInput" class="form-control bg-light border-0 rounded-pill px-3.5 py-2 small"
                       placeholder="Cari nama member, ID, atau hadiah..." oninput="filterRedemptionTable()">
            </div>
        </div>

        <!-- Ringkasan Kartu Member yang Sudah Pernah Dapat Reward -->
        <?php if (count($member_recipients) > 0): ?>
        <div class="mb-3">
            <div class="small fw-semibold text-muted mb-2">Member Penerima Hadiah:</div>
            <div class="d-flex flex-wrap gap-2">
                <?php foreach ($member_recipients as $rec): ?>
                <div class="recipient-pill">
                    <div>
                        <div class="fw-bold text-dark small"><?= htmlspecialchars($rec['parent_name']) ?> <span class="text-muted fw-normal">(<?= htmlspecialchars($rec['member_code']) ?>)</span></div>
                        <div class="text-muted" style="font-size: 0.72rem;">
                            Dapat <strong class="text-primary"><?= $rec['total_gift'] ?>x reward</strong> &bull; Total tukar <strong><?= $rec['total_karcis'] ?> karcis</strong>
                        </div>
                    </div>
                    <span class="badge rounded-pill px-2.5 py-1" style="background: #20163F; color: #F6CD46; font-size: 0.7rem;">
                        <?= $rec['total_gift'] ?>x
                    </span>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- Tabel Log Penukaran Lengkap -->
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 text-nowrap small" id="redemptionHistoryTable">
                <thead>
                    <tr class="text-muted">
                        <th>NO</th>
                        <th>WAKTU PENUKARAN</th>
                        <th>MEMBER PENERIMA</th>
                        <th>HADIAH DITERIMA</th>
                        <th>KARCIS DIPOTONG</th>
                        <th>KASIR</th>
                        <th class="text-end">AKSI</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($redemption_history) > 0): ?>
                        <?php $no_r = 1; foreach ($redemption_history as $rh): ?>
                        <tr>
                            <td class="text-muted fw-semibold"><?= $no_r++ ?></td>
                            <td><?= date('d M Y, H:i', strtotime($rh['redeemed_time'])) ?> WIB</td>
                            <td>
                                <strong class="text-dark"><?= htmlspecialchars($rh['parent_name'] ?? 'Member') ?></strong>
                                <span class="badge bg-light text-dark border font-monospace ms-1"><?= htmlspecialchars($rh['member_code'] ?? '-') ?></span>
                            </td>
                            <td>
                                <span class="fw-bold text-primary"><i class="bi bi-award-fill text-warning me-1"></i><?= htmlspecialchars($rh['reward_title']) ?></span>
                            </td>
                            <td>
                                <span class="badge bg-warning-subtle text-dark border border-warning rounded-pill px-2.5 py-1 fw-bold">
                                    -<?= (int)$rh['spent_karcis'] ?> Karcis
                                </span>
                            </td>
                            <td class="text-muted"><?= htmlspecialchars($rh['cashier_name'] ?? 'Admin Kasir') ?></td>
                            <td class="text-end">
                                <form method="POST" action="reward.php" class="d-inline" onsubmit="return confirm('Hapus catatan riwayat penukaran ini?');">
                                    <input type="hidden" name="quick_action" value="delete_redemption">
                                    <input type="hidden" name="redemption_id" value="<?= $rh['id'] ?>">
                                    <button type="submit" class="btn btn-sm btn-link text-danger p-0" title="Hapus Riwayat">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" class="text-center py-4 text-muted">
                                Belum ada riwayat penukaran reward yang tercatat. Klik tombol <strong>Tukarkan</strong> pada katalog di atas saat member menukar karcis.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- MODAL TAMBAH HADIAH BARU -->
    <div class="modal fade" id="modalTambahHadiah" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 rounded-4">
                <form action="../actions/proses_tambah_hadiah.php" method="POST">
                    <div class="modal-header border-0 pb-0">
                        <h5 class="modal-title fw-bold" style="color: #20163F;">Tambah Hadiah Katalog</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body small">
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Nama Hadiah *</label>
                            <input type="text" name="name" class="form-control bg-light" placeholder="Contoh: Gratis 1 Tiket Bermain" required>
                        </div>
                        <div class="row g-2 mb-3">
                            <div class="col-6">
                                <label class="form-label fw-semibold">Jumlah Karcis Dibutuhkan *</label>
                                <input type="number" name="points_required" class="form-control bg-light fw-bold" min="1" value="10" required>
                            </div>
                            <div class="col-6">
                                <label class="form-label fw-semibold">Stok Hadiah</label>
                                <input type="number" name="stock" class="form-control bg-light" min="0" value="20">
                            </div>
                        </div>
                        <div>
                            <label class="form-label fw-semibold">Deskripsi Hadiah</label>
                            <textarea name="description" class="form-control bg-light" rows="2" placeholder="Keterangan syarat penukaran hadiah..."></textarea>
                        </div>
                    </div>
                    <div class="modal-footer border-0 pt-0">
                        <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn fw-bold rounded-pill px-4" style="background-color: #F6CD46; color: #20163F;">Simpan Hadiah</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- MODAL TUKARKAN KARCIS DENGAN PREVIEW 10 STEMPEL -->
    <div class="modal fade" id="modalTukarKarcis" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 rounded-4">
                <form action="../actions/proses_tukar_reward.php" method="POST">
                    <input type="hidden" name="reward_id" id="redeemRewardId" value="">
                    <div class="modal-header border-0 pb-0">
                        <div>
                            <h5 class="modal-title fw-bold" style="color: #20163F;">Tukarkan Karcis Stempel</h5>
                            <small class="text-muted">Hadiah: <strong id="redeemRewardTitle" class="text-primary">-</strong> (<span id="redeemRewardCost">0</span> karcis)</small>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body small">
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Pilih Member *</label>
                            <select name="member_id" id="redeemMemberSelect" class="form-select bg-light fw-semibold" required onchange="updateModalStampPreview()">
                                <option value="" data-karcis="0">-- Pilih Nama / ID Member --</option>
                                <?php foreach ($members as $m): ?>
                                    <option value="<?= $m['id'] ?>" data-karcis="<?= (int)$m['reward_points'] ?>">
                                        <?= htmlspecialchars($m['parent_name']) ?> (<?= htmlspecialchars($m['member_id']) ?>) — [<?= (int)$m['reward_points'] ?> Karcis]
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <!-- Pratinjau Kartu Stempel 10 Slot Milik Member -->
                        <div class="p-3 rounded-4 bg-light border mb-2">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="fw-bold text-dark">Kartu Stempel Digital Member</span>
                                <span class="badge rounded-pill px-2.5" style="background: #20163F; color: #F6CD46;" id="modalStampCounter">0 / 10</span>
                            </div>
                            <div class="mini-stamp-grid mb-2" id="modalStampGrid">
                                <?php for ($s = 1; $s <= 10; $s++): ?>
                                    <div class="mini-stamp-box empty"><?= $s ?></div>
                                <?php endfor; ?>
                            </div>
                            <div id="modalStampStatusText" class="text-center text-muted" style="font-size: 0.74rem;">
                                Pilih member di atas untuk melihat jumlah karcis stempelnya.
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer border-0 pt-0">
                        <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" id="btnConfirmRedeem" class="btn fw-bold rounded-pill px-4" style="background-color: #20163F; color: #F6CD46;">
                            Konfirmasi Tukar Hadiah &rarr;
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
let currentRequiredKarcis = 0;

function openRedeemModal(rewardId, title, reqKarcis) {
    currentRequiredKarcis = parseInt(reqKarcis) || 0;
    document.getElementById('redeemRewardId').value = rewardId;
    document.getElementById('redeemRewardTitle').innerText = title;
    document.getElementById('redeemRewardCost').innerText = currentRequiredKarcis;
    document.getElementById('redeemMemberSelect').value = '';
    updateModalStampPreview();

    const modalEl = document.getElementById('modalTukarKarcis');
    if (modalEl && typeof bootstrap !== 'undefined') {
        new bootstrap.Modal(modalEl).show();
    }
}

function updateModalStampPreview() {
    const sel = document.getElementById('redeemMemberSelect');
    const opt = sel.options[sel.selectedIndex];
    const karcis = parseInt(opt.getAttribute('data-karcis')) || 0;

    document.getElementById('modalStampCounter').innerText = karcis + ' / 10';

    const grid = document.getElementById('modalStampGrid');
    let html = '';
    for (let i = 1; i <= 10; i++) {
        if (i <= karcis) {
            html += `<div class="mini-stamp-box filled"><i class="bi bi-star-fill"></i><span style="font-size:0.6rem;">#${i}</span></div>`;
        } else {
            html += `<div class="mini-stamp-box empty">${i}</div>`;
        }
    }
    grid.innerHTML = html;

    const statusEl = document.getElementById('modalStampStatusText');
    const btnEl = document.getElementById('btnConfirmRedeem');

    if (!sel.value) {
        statusEl.className = 'text-center text-muted';
        statusEl.innerText = 'Pilih member di atas untuk melihat jumlah karcis stempelnya.';
        btnEl.disabled = false;
    } else if (karcis >= currentRequiredKarcis) {
        const sisa = karcis - currentRequiredKarcis;
        statusEl.className = 'text-center text-success fw-bold';
        statusEl.innerText = `✓ Karcis mencukupi! Sisa setelah penukaran: ${sisa} karcis.`;
        btnEl.disabled = false;
    } else {
        const kurang = currentRequiredKarcis - karcis;
        statusEl.className = 'text-center text-danger fw-bold';
        statusEl.innerText = `✕ Karcis belum cukup (kurang ${kurang} karcis lagi).`;
        btnEl.disabled = true;
    }
}

function filterRedemptionTable() {
    const keyword = document.getElementById('searchRedemptionInput').value.toLowerCase().trim();
    const table   = document.getElementById('redemptionHistoryTable');
    if (!table) return;
    const rows = table.querySelectorAll('tbody tr');
    rows.forEach(row => {
        if (row.cells.length < 2) return;
        const text = row.innerText.toLowerCase();
        row.style.display = text.includes(keyword) ? '' : 'none';
    });
}
</script>

<?php require_once '../includes/footer.php'; ?>