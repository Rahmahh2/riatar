<?php
// cek_member.php (Portal Mandiri Orang Tua - Tanpa Login)
require_once 'config/database.php';

// 1. Ambil Profil Usaha dari Pengaturan
$biz_name    = 'RIATAR PLAYGROUND PALEMBANG';
$biz_phone   = '0821-8474-3266';
$biz_address = 'Jl. Ponorogo 1, Lrg. Mawar 2, Angkatan 66, Palembang';

try {
    $tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
    foreach (['settings', 'pengaturan', 'business_profile', 'profil_usaha'] as $tbl) {
        if (in_array($tbl, $tables)) {
            $row = $pdo->query("SELECT * FROM {$tbl} LIMIT 1")->fetch(PDO::FETCH_ASSOC);
            if ($row) {
                $biz_name    = strtoupper($row['business_name'] ?? $row['nama_usaha'] ?? $row['site_name'] ?? $biz_name);
                $biz_phone   = $row['phone'] ?? $row['kontak'] ?? $row['contact'] ?? $biz_phone;
                $biz_address = $row['address'] ?? $row['alamat'] ?? $biz_address;
                break;
            }
        }
    }
} catch (Exception $e) {}

$token     = trim($_GET['token'] ?? '');
$search_id = trim($_GET['id'] ?? '');
$member    = null;

if ($token !== '') {
    $stmt = $pdo->prepare("
        SELECT m.*, p.name AS package_name, p.ticket_quota 
        FROM members m 
        JOIN packages p ON m.package_id = p.id 
        WHERE m.qr_token = ? LIMIT 1
    ");
    $stmt->execute([$token]);
    $member = $stmt->fetch();
} elseif ($search_id !== '') {
    $stmt = $pdo->prepare("
        SELECT m.*, p.name AS package_name, p.ticket_quota 
        FROM members m 
        JOIN packages p ON m.package_id = p.id 
        WHERE m.member_id = ? LIMIT 1
    ");
    $stmt->execute([strtoupper($search_id)]);
    $member = $stmt->fetch();
}

// Data tambahan jika member ditemukan
$active_session = null;
$visit_logs     = [];
$rewards_list   = [];

if ($member) {
    // Cek apakah anak sedang berada di dalam area bermain saat ini
    try {
        $stmtPlay = $pdo->prepare("
            SELECT * FROM play_sessions 
            WHERE member_id = ? AND status = 'BERMAIN' 
            ORDER BY id DESC LIMIT 1
        ");
        $stmtPlay->execute([$member['id']]);
        $active_session = $stmtPlay->fetch();
    } catch (Exception $e) {}

    // Ambil 5 riwayat stempel / kunjungan terakhir
    try {
        $stmtLogs = $pdo->prepare("
            SELECT * FROM ticket_logs 
            WHERE member_id = ? AND status = 'BERHASIL' 
            ORDER BY created_at DESC LIMIT 5
        ");
        $stmtLogs->execute([$member['id']]);
        $visit_logs = $stmtLogs->fetchAll();
    } catch (Exception $e) {}

    // Ambil katalog hadiah secara fleksibel dari tabel reward yang tersedia
    try {
        $tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
        foreach (['rewards', 'rewards_catalog', 'hadiah'] as $rtbl) {
            if (in_array($rtbl, $tables)) {
                $rcols    = $pdo->query("SHOW COLUMNS FROM {$rtbl}")->fetchAll(PDO::FETCH_COLUMN);
                $col_name = in_array('name', $rcols) ? 'name' : (in_array('item_name', $rcols) ? 'item_name' : 'nama_hadiah');
                $col_pts  = in_array('points_required', $rcols) ? 'points_required' : (in_array('points', $rcols) ? 'points' : 'poin');
                $col_desc = in_array('description', $rcols) ? 'description' : (in_array('deskripsi', $rcols) ? 'deskripsi' : "''");
                $col_stk  = in_array('stock', $rcols) ? 'stock' : (in_array('stok', $rcols) ? 'stok' : '99');

                $raw_rewards = $pdo->query("
                    SELECT {$col_name} AS title, {$col_pts} AS target_karcis, {$col_desc} AS info, {$col_stk} AS stok 
                    FROM {$rtbl} 
                    ORDER BY {$col_pts} ASC
                ")->fetchAll();

                foreach ($raw_rewards as $rw) {
                    $rewards_list[] = $rw;
                }
                break;
            }
        }
    } catch (Exception $e) {}
}

$wa_admin = preg_replace('/[^0-9]/', '', $biz_phone);
if (substr($wa_admin, 0, 1) === '0') $wa_admin = '62' . substr($wa_admin, 1);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kartu & Karcis Reward — <?= htmlspecialchars($biz_name) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body {
            background: #F4F2F8;
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
            color: #1E1B2E;
            padding: 18px 14px 40px;
        }
        .portal-container {
            max-width: 460px;
            margin: 0 auto;
        }
        .pass-header-card {
            background: linear-gradient(135deg, #1B1138 0%, #3E218C 58%, #6A35E8 100%);
            border-radius: 24px;
            padding: 22px;
            color: #FFFFFF;
            box-shadow: 0 16px 36px rgba(32, 22, 63, 0.22);
            border: 1.5px solid rgba(246, 205, 70, 0.45);
            position: relative;
            overflow: hidden;
        }
        .pass-header-card::after {
            content: '';
            position: absolute;
            top: -40px;
            right: -40px;
            width: 140px;
            height: 140px;
            border-radius: 50%;
            background: radial-gradient(circle, rgba(246, 205, 70, 0.24) 0%, transparent 70%);
        }
        .section-card {
            background: #FFFFFF;
            border-radius: 22px;
            padding: 20px;
            border: 1px solid #EFEBF7;
            box-shadow: 0 6px 20px rgba(32, 22, 63, 0.05);
        }
        .stamp-grid {
            display: grid;
            grid-template-columns: repeat(5, 1fr);
            gap: 10px;
        }
        .stamp-slot {
            aspect-ratio: 1 / 1;
            border-radius: 16px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            font-weight: 800;
            font-size: 0.78rem;
            transition: all 0.2s ease;
        }
        .stamp-slot.filled {
            background: linear-gradient(135deg, #20163F 0%, #4C28A8 100%);
            color: #F6CD46;
            border: 2px solid #F6CD46;
            box-shadow: 0 6px 14px rgba(32, 22, 63, 0.18);
        }
        .stamp-slot.empty {
            background: #F8F7FC;
            color: #94A3B8;
            border: 2px dashed #CBD5E1;
        }
        .live-dot {
            width: 9px;
            height: 9px;
            background: #22C55E;
            border-radius: 50%;
            display: inline-block;
            box-shadow: 0 0 0 4px rgba(34, 197, 94, 0.25);
        }
    </style>
</head>
<body>

<div class="portal-container">
    <!-- Brand Bar Atas -->
    <div class="text-center mb-3">
        <div class="fw-bold" style="color: #20163F; font-size: 0.95rem; letter-spacing: 0.5px;">
            <i class="bi bi-stars text-warning me-1"></i><?= htmlspecialchars($biz_name) ?>
        </div>
        <div class="text-muted" style="font-size: 0.74rem;">Portal Cek Kuota &amp; E-Karcis Reward Member</div>
    </div>

    <?php if (!$member): ?>
        <!-- Form Pencarian ID Jika Dibuka Tanpa Token -->
        <div class="section-card text-center py-4">
            <div class="mb-3">
                <span class="d-inline-flex align-items-center justify-content-center rounded-circle" style="width: 56px; height: 56px; background: #F4F0FF; color: #3E218C;">
                    <i class="bi bi-person-badge-fill fs-3"></i>
                </span>
            </div>
            <h5 class="fw-bold mb-1" style="color: #20163F;">Cek Kartu &amp; Karcis Reward</h5>
            <p class="small text-muted mb-3">Masukkan Nomor ID Member Anda (contoh: <strong>RTA-481659</strong>) untuk melihat sisa kuota dan stempel hadiah.</p>
            <form method="GET" action="cek_member.php" class="d-flex gap-2">
                <input type="text" name="id" class="form-control form-control-lg bg-light border-0 text-uppercase fw-bold" placeholder="RTA-XXXXXX" required>
                <button type="submit" class="btn fw-bold px-4 rounded-3" style="background-color: #20163F; color: #F6CD46;">Cek</button>
            </form>
        </div>
    <?php else: 
        $karcis       = (int) $member['reward_points'];
        $sisa_tiket   = (int) $member['remaining_tickets'];
        $is_expired   = ($member['valid_until'] < date('Y-m-d'));
        $filled_count = min(10, $karcis);
        $sisa_target  = max(0, 10 - $karcis);

        $wa_claim_text = urlencode(
            "Halo Admin *{$biz_name}*! 👋\n" .
            "Saya ingin menanyakan / menukar *E-Karcis Reward* member:\n" .
            "• Nama: *{$member['parent_name']}*\n" .
            "• ID Kartu: *{$member['member_id']}*\n" .
            "• Karcis Terkumpul: *{$karcis} Karcis*"
        );
    ?>

        <!-- 1. KARTU IDENTITAS MEMBER -->
        <div class="pass-header-card mb-3">
            <div class="d-flex justify-content-between align-items-center mb-2 position-relative" style="z-index: 2;">
                <span class="badge bg-warning text-dark fw-bold rounded-pill px-3"><?= htmlspecialchars($member['package_name']) ?></span>
                <span class="badge bg-<?= $is_expired ? 'danger' : 'success' ?> rounded-pill px-2.5">
                    <?= $is_expired ? 'Masa Aktif Habis' : 'Kartu Aktif' ?>
                </span>
            </div>

            <h4 class="fw-bold mb-0 position-relative" style="z-index: 2;"><?= htmlspecialchars($member['parent_name']) ?></h4>
            <?php if (!empty($member['child_name'])): ?>
                <div class="small text-warning mb-2 position-relative" style="z-index: 2;">Ananda: <strong><?= htmlspecialchars($member['child_name']) ?></strong></div>
            <?php endif; ?>

            <div class="font-monospace small text-white-50 mb-3 position-relative" style="z-index: 2;">
                ID Kartu: <strong class="text-warning"><?= htmlspecialchars($member['member_id']) ?></strong>
            </div>

            <div class="row g-2 position-relative" style="z-index: 2;">
                <div class="col-6">
                    <div class="p-2.5 rounded-3" style="background: rgba(255,255,255,0.12);">
                        <div class="text-white-50" style="font-size: 0.68rem;">SISA KUOTA TIKET</div>
                        <div class="fw-bold fs-5 text-white"><?= $sisa_tiket ?> <span class="fs-6 fw-normal">Tiket</span></div>
                    </div>
                </div>
                <div class="col-6">
                    <div class="p-2.5 rounded-3" style="background: rgba(255,255,255,0.12);">
                        <div class="text-white-50" style="font-size: 0.68rem;">BERLAKU S/D</div>
                        <div class="fw-bold fs-6 text-white mt-1"><?= date('d M Y', strtotime($member['valid_until'])) ?></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- STATUS REAL-TIME JIKA ANAK SEDANG BERMAIN -->
        <?php if ($active_session): ?>
        <div class="alert border-0 rounded-4 shadow-sm d-flex align-items-center gap-3 mb-3" style="background: #ECFDF5; color: #065F46;">
            <span class="live-dot flex-shrink-0"></span>
            <div class="small">
                <div class="fw-bold">Ananda Sedang Bermain di Wahana</div>
                <div>Masuk pukul <strong><?= date('H:i', strtotime($active_session['check_in_time'])) ?> WIB</strong> (Mode Bermain Sepuasnya)</div>
            </div>
        </div>
        <?php endif; ?>

        <!-- 2. KARTU STEMPEL REWARD DIGITAL (10 KOTAK) -->
        <div class="section-card mb-3">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <div>
                    <h6 class="fw-bold mb-0" style="color: #20163F;"><i class="bi bi-ticket-perforated-fill text-warning me-1"></i> E-Karcis Stempel Reward</h6>
                    <div class="text-muted" style="font-size: 0.73rem;">1x scan masuk wahana = otomatis +1 Karcis Stempel</div>
                </div>
                <span class="badge rounded-pill px-3 py-1.5 fw-bold" style="background: #20163F; color: #F6CD46; font-size: 0.85rem;">
                    <?= $karcis ?> / 10
                </span>
            </div>

            <?php if ($karcis >= 10): ?>
                <div class="p-2.5 rounded-3 mb-3 small fw-semibold text-center" style="background: #FEF9C3; color: #854D0E; border: 1px solid #FDE047;">
                    🎉 <strong>Selamat!</strong> Karcis Anda sudah mencapai <strong><?= $karcis ?> karcis</strong>. Tunjukkan layar ini ke kasir untuk menukar hadiah!
                </div>
            <?php else: ?>
                <div class="p-2 rounded-3 mb-3 small text-center bg-light text-muted">
                    Kumpulkan <strong class="text-dark"><?= $sisa_target ?> karcis lagi</strong> untuk mencapai target penuh 10 stempel!
                </div>
            <?php endif; ?>

            <!-- 10 Kotak Stempel Visual -->
            <div class="stamp-grid mb-2">
                <?php for ($i = 1; $i <= 10; $i++): 
                    $is_filled = ($i <= $filled_count);
                ?>
                    <div class="stamp-slot <?= $is_filled ? 'filled' : 'empty' ?>">
                        <?php if ($is_filled): ?>
                            <i class="bi bi-star-fill fs-5 mb-0.5"></i>
                            <span style="font-size: 0.62rem;">#<?= $i ?></span>
                        <?php else: ?>
                            <span><?= $i ?></span>
                        <?php endif; ?>
                    </div>
                <?php endfor; ?>
            </div>

            <?php if ($karcis > 10): ?>
                <div class="text-center text-success fw-semibold" style="font-size: 0.74rem;">
                    +<?= ($karcis - 10) ?> karcis ekstra tersimpan di saldo Anda
                </div>
            <?php endif; ?>
        </div>

        <!-- 3. DAFTAR HADIAH YANG BISA DITUKARKAN DI KASIR -->
        <?php if (count($rewards_list) > 0): ?>
        <div class="section-card mb-3">
            <h6 class="fw-bold mb-1" style="color: #20163F;"><i class="bi bi-gift-fill text-primary me-1"></i> Pilihan Hadiah Penukaran</h6>
            <p class="text-muted mb-3" style="font-size: 0.73rem;">Tukarkan karcis yang terkumpul langsung di loket kasir Riatar Playground.</p>

            <div class="d-flex flex-column gap-2">
                <?php foreach ($rewards_list as $rw): 
                    $target = max(1, (int)$rw['target_karcis']);
                    $can_redeem = ($karcis >= $target);
                    $kurang_rw = max(0, $target - $karcis);
                ?>
                <div class="p-2.5 rounded-3 border d-flex justify-content-between align-items-center gap-2" style="background: <?= $can_redeem ? '#F8F5FF' : '#FFFFFF' ?>; border-color: <?= $can_redeem ? '#6A35E8' : '#E2E8F0' ?> !important;">
                    <div>
                        <div class="fw-bold small text-dark"><?= htmlspecialchars($rw['title']) ?></div>
                        <div class="text-muted" style="font-size: 0.71rem;">Target: <strong><?= $target ?> Karcis</strong></div>
                    </div>
                    <?php if ($can_redeem): ?>
                        <span class="badge rounded-pill px-2.5 py-1.5 text-nowrap" style="background: #20163F; color: #F6CD46; font-size: 0.7rem;">
                            <i class="bi bi-check-circle-fill me-1"></i>Siap Ditukar!
                        </span>
                    <?php else: ?>
                        <span class="badge bg-light text-muted border rounded-pill px-2.5 py-1.5 text-nowrap" style="font-size: 0.7rem;">
                            Kurang <?= $kurang_rw ?> karcis
                        </span>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- 4. RIWAYAT STEMPEL KUNJUNGAN TERAKHIR -->
        <div class="section-card mb-3">
            <h6 class="fw-bold mb-2" style="color: #20163F;"><i class="bi bi-clock-history text-secondary me-1"></i> Riwayat Masuk &amp; Stempel Terakhir</h6>
            <?php if (count($visit_logs) > 0): ?>
                <div class="d-flex flex-column gap-2">
                    <?php foreach ($visit_logs as $lg): ?>
                    <div class="d-flex justify-content-between align-items-center py-1.5 border-bottom small">
                        <div>
                            <div class="fw-semibold text-dark"><?= date('d M Y, H:i', strtotime($lg['created_at'])) ?> WIB</div>
                            <div class="text-muted" style="font-size: 0.71rem;">Check-in Wahana Bermain</div>
                        </div>
                        <span class="badge bg-warning-subtle text-dark border border-warning rounded-pill px-2.5">+1 Karcis</span>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="text-muted small text-center py-2">Belum ada riwayat kunjungan tercatat.</div>
            <?php endif; ?>
        </div>

        <!-- Tombol Hubungi Kasir via WhatsApp -->
        <?php if (!empty($wa_admin)): ?>
        <a href="https://wa.me/<?= $wa_admin ?>?text=<?= $wa_claim_text ?>" target="_blank" class="btn btn-success w-100 fw-bold rounded-pill py-2.5 shadow-sm">
            <i class="bi bi-whatsapp me-1"></i> Klaim Hadiah / Hubungi Kasir WA
        </a>
        <?php endif; ?>

    <?php endif; ?>

    <div class="text-center text-muted mt-4" style="font-size: 0.7rem;">
        <?= htmlspecialchars($biz_address) ?>
    </div>
</div>

</body>
</html>