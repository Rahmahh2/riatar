<?php
// pages/dashboard.php
require_once '../config/database.php';
require_once '../includes/header.php';
require_once '../includes/sidebar.php';

// 1. Statistik Utama Hari Ini & Bulan Ini
$omzet_hari_ini = $pdo->query("
    SELECT COALESCE(SUM(total_amount), 0) 
    FROM transactions 
    WHERE DATE(created_at) = CURRENT_DATE AND status = 'LUNAS'
")->fetchColumn();

$omzet_bulan_ini = $pdo->query("
    SELECT COALESCE(SUM(total_amount), 0) 
    FROM transactions 
    WHERE MONTH(created_at) = MONTH(CURRENT_DATE) AND YEAR(created_at) = YEAR(CURRENT_DATE) AND status = 'LUNAS'
")->fetchColumn();

$total_member_aktif = $pdo->query("
    SELECT COUNT(*) FROM members WHERE valid_until >= CURRENT_DATE
")->fetchColumn();

$anak_di_area = $pdo->query("
    SELECT COUNT(*) FROM play_sessions WHERE status = 'BERMAIN'
")->fetchColumn();

$kunjungan_hari_ini = $pdo->query("
    SELECT COUNT(*) FROM ticket_logs WHERE DATE(created_at) = CURRENT_DATE AND status = 'BERHASIL'
")->fetchColumn();

// 2. Data Grafik 7 Hari Terakhir (Pendapatan)
$chart_labels  = [];
$chart_revenue = [];

for ($i = 6; $i >= 0; $i--) {
    $date_sql   = date('Y-m-d', strtotime("-$i days"));
    $date_label = date('d M', strtotime("-$i days"));
    $chart_labels[] = $date_label;

    $stmtRev = $pdo->prepare("SELECT COALESCE(SUM(total_amount), 0) FROM transactions WHERE DATE(created_at) = ? AND status = 'LUNAS'");
    $stmtRev->execute([$date_sql]);
    $chart_revenue[] = (int) $stmtRev->fetchColumn();
}

// 3. Radar Perpanjangan Member (Kecualikan yang sudah dihapus/diabaikan kasir)
$dismissed_ids = $_SESSION['dismissed_radar'] ?? [];
$exclude_sql   = "";
if (!empty($dismissed_ids)) {
    $safe_ids = implode(',', array_map('intval', $dismissed_ids));
    $exclude_sql = " AND m.id NOT IN ({$safe_ids}) ";
}

$retention_members = $pdo->query("
    SELECT m.*, p.name AS package_name,
           DATEDIFF(m.valid_until, CURRENT_DATE) AS days_left
    FROM members m
    JOIN packages p ON m.package_id = p.id
    WHERE (m.remaining_tickets <= 2 OR DATEDIFF(m.valid_until, CURRENT_DATE) <= 7)
    {$exclude_sql}
    ORDER BY m.remaining_tickets ASC, m.valid_until ASC
    LIMIT 6
")->fetchAll();

// Daftar semua paket untuk modal perpanjangan cepat
$all_packages = $pdo->query("SELECT * FROM packages ORDER BY price ASC")->fetchAll();

// 4. 5 Transaksi Terbaru
$recent_trx = $pdo->query("
    SELECT t.*, 
           m.parent_name, 
           m.member_id AS member_code, 
           p.name AS package_name,
           p.ticket_quota
    FROM transactions t
    JOIN members m ON t.member_id = m.id
    JOIN packages p ON t.package_id = p.id
    ORDER BY t.created_at DESC
    LIMIT 5
")->fetchAll();

// Sapaan otomatis sesuai jam
$sapaan = 'Selamat Pagi';
$jam = (int) date('H');
if ($jam >= 11 && $jam < 15) $sapaan = 'Selamat Siang';
elseif ($jam >= 15 && $jam < 18) $sapaan = 'Selamat Sore';
elseif ($jam >= 18 || $jam < 4) $sapaan = 'Selamat Malam';
?>

<style>
    .hero-banner {
        background: linear-gradient(135deg, #20163F 0%, #3E218C 60%, #6A35E8 100%);
        border-radius: 22px;
        padding: 26px 28px;
        color: #FFFFFF;
        position: relative;
        overflow: hidden;
        box-shadow: 0 14px 32px rgba(32, 22, 63, 0.22);
    }
    .hero-banner::after {
        content: '';
        position: absolute;
        width: 240px;
        height: 240px;
        border-radius: 50%;
        background: radial-gradient(circle, rgba(246, 205, 70, 0.22) 0%, transparent 70%);
        top: -70px;
        right: -40px;
        pointer-events: none;
    }
    .quick-pill-btn {
        background: rgba(255, 255, 255, 0.14);
        border: 1px solid rgba(255, 255, 255, 0.24);
        color: #FFFFFF;
        border-radius: 12px;
        padding: 9px 15px;
        font-size: 0.82rem;
        font-weight: 600;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 7px;
        transition: all 0.2s ease;
    }
    .quick-pill-btn:hover {
        background: #F6CD46;
        color: #20163F;
        border-color: #F6CD46;
        transform: translateY(-2px);
    }
    .kpi-card {
        border-radius: 18px;
        border: 1px solid #EFEBF7;
        background: #FFFFFF;
        padding: 20px;
        height: 100%;
    }
    .kpi-icon {
        width: 44px;
        height: 44px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.25rem;
    }
</style>

<div id="content">
    <!-- Notifikasi Sukses / Error -->
    <?php if (isset($_SESSION['dash_success'])): ?>
        <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm rounded-3 mb-4">
            <i class="bi bi-check-circle-fill me-2"></i> <?= $_SESSION['dash_success']; unset($_SESSION['dash_success']); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    <?php if (isset($_SESSION['dash_error'])): ?>
        <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm rounded-3 mb-4">
            <i class="bi bi-exclamation-triangle-fill me-2"></i> <?= $_SESSION['dash_error']; unset($_SESSION['dash_error']); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- HERO WELCOME & QUICK ACTION HUB -->
    <div class="hero-banner mb-4">
        <div class="row align-items-center g-3 position-relative" style="z-index: 2;">
            <div class="col-lg-7">
                <span class="badge bg-warning text-dark fw-bold rounded-pill px-3 py-1 mb-2">
                    <i class="bi bi-stars me-1"></i> PLAYGROUND RIATAR PALEMBANG
                </span>
                <h3 class="fw-bold mb-1"><?= $sapaan ?>, <?= htmlspecialchars($_SESSION['name'] ?? 'Admin') ?>!</h3>
                <p class="text-white-50 small mb-3">
                    Ringkasan operasional real-time hari ini, <?= date('d F Y') ?>. Semua transaksi, validasi QR, dan kehadiran area tersinkronisasi otomatis.
                </p>
                <div class="d-flex flex-wrap gap-2">
                    <a href="scan_qr.php" class="quick-pill-btn" style="background: #F6CD46; color: #20163F; border-color: #F6CD46;">
                        <i class="bi bi-qr-code-scan"></i> Scan QR Masuk
                    </a>
                    <a href="tambah_member.php" class="quick-pill-btn">
                        <i class="bi bi-person-plus-fill"></i> Daftar Member
                    </a>
                    <a href="monitor_bermain.php" class="quick-pill-btn">
                        <i class="bi bi-stopwatch-fill"></i> Monitor Area (<?= $anak_di_area ?>)
                    </a>
                    <a href="transaksi.php" class="quick-pill-btn">
                        <i class="bi bi-receipt"></i> Transaksi
                    </a>
                </div>
            </div>
            <div class="col-lg-5 text-lg-end">
                <div class="p-3 rounded-4 d-inline-block text-start" style="background: rgba(255,255,255,0.1); border: 1px solid rgba(255,255,255,0.18); min-width: 240px;">
                    <div class="text-white-50" style="font-size: 0.72rem;">OMZET BULAN INI (<?= strtoupper(date('F')) ?>)</div>
                    <div class="fw-bold fs-4 text-warning">Rp<?= number_format($omzet_bulan_ini, 0, ',', '.') ?></div>
                    <div class="small text-white-50 mt-1">
                        <i class="bi bi-people-fill text-info me-1"></i> <b><?= $total_member_aktif ?></b> Member Aktif Terdaftar
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- 4 KARTU KPI UTAMA -->
    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-xl-3">
            <div class="kpi-card shadow-sm">
                <div class="d-flex justify-content-between align-items-start mb-3">
                    <div class="kpi-icon bg-success bg-opacity-10 text-success"><i class="bi bi-cash-stack"></i></div>
                    <span class="badge bg-success-subtle text-success rounded-pill">Hari Ini</span>
                </div>
                <div class="text-muted small fw-semibold">Pendapatan Masuk</div>
                <h4 class="fw-bold text-dark mb-0 mt-1">Rp<?= number_format($omzet_hari_ini, 0, ',', '.') ?></h4>
            </div>
        </div>

        <div class="col-sm-6 col-xl-3">
            <div class="kpi-card shadow-sm">
                <div class="d-flex justify-content-between align-items-start mb-3">
                    <div class="kpi-icon" style="background: rgba(106, 53, 232, 0.12); color: #6A35E8;"><i class="bi bi-emoji-laughing-fill"></i></div>
                    <span class="badge bg-primary-subtle text-primary rounded-pill">Live Area</span>
                </div>
                <div class="text-muted small fw-semibold">Anak di Dalam Wahana</div>
                <div class="d-flex align-items-baseline gap-2 mt-1">
                    <h4 class="fw-bold text-dark mb-0"><?= $anak_di_area ?></h4>
                    <span class="small text-muted">/ 30 kapasitas</span>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-xl-3">
            <div class="kpi-card shadow-sm">
                <div class="d-flex justify-content-between align-items-start mb-3">
                    <div class="kpi-icon bg-warning bg-opacity-25 text-dark"><i class="bi bi-ticket-perforated-fill"></i></div>
                    <span class="badge bg-warning-subtle text-dark rounded-pill">Scan QR</span>
                </div>
                <div class="text-muted small fw-semibold">Kunjungan Hari Ini</div>
                <h4 class="fw-bold text-dark mb-0 mt-1"><?= $kunjungan_hari_ini ?></h4>
            </div>
        </div>

        <div class="col-sm-6 col-xl-3">
            <div class="kpi-card shadow-sm">
                <div class="d-flex justify-content-between align-items-start mb-3">
                    <div class="kpi-icon bg-info bg-opacity-10 text-info"><i class="bi bi-person-vcard-fill"></i></div>
                    <span class="badge bg-info-subtle text-info rounded-pill">Aktif</span>
                </div>
                <div class="text-muted small fw-semibold">Total Member Aktif</div>
                <h4 class="fw-bold text-dark mb-0 mt-1"><?= $total_member_aktif ?></h4>
            </div>
        </div>
    </div>

    <!-- GRAFIK TREN 7 HARI & RADAR PERPANJANGAN MEMBER -->
    <div class="row g-4 mb-4">
        <div class="col-lg-7">
            <div class="card border-0 shadow-sm p-4 bg-white h-100" style="border-radius: 20px;">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div>
                        <h6 class="fw-bold mb-0" style="color: #20163F;">Tren Pendapatan 7 Hari Terakhir</h6>
                        <small class="text-muted">Grafik performa pemasukan transaksi lunas harian</small>
                    </div>
                    <a href="laporan.php" class="btn btn-sm btn-light rounded-pill px-3 fw-semibold text-primary">Detail Laporan</a>
                </div>
                <div style="height: 260px;">
                    <canvas id="revenueTrendChart"></canvas>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="card border-0 shadow-sm p-4 bg-white h-100" style="border-radius: 20px;">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div>
                        <h6 class="fw-bold mb-0" style="color: #20163F;"><i class="bi bi-broadcast-pin text-danger me-1"></i> Radar Perpanjangan Member</h6>
                        <small class="text-muted">Member tiket &le; 2 atau masa aktif &le; 7 hari</small>
                    </div>
                    <div class="d-flex align-items-center gap-1">
                        <?php if (!empty($dismissed_ids)): ?>
                            <form action="../actions/proses_perpanjang_cepat.php" method="POST" class="d-inline">
                                <input type="hidden" name="action" value="reset_radar">
                                <button type="submit" class="btn btn-sm btn-light border rounded-pill px-2 py-0.5 text-muted" style="font-size: 0.7rem;" title="Tampilkan ulang yang dihapus dari radar">
                                    <i class="bi bi-arrow-counterclockwise"></i>
                                </button>
                            </form>
                        <?php endif; ?>
                        <span class="badge bg-danger-subtle text-danger rounded-pill"><?= count($retention_members) ?> Member</span>
                    </div>
                </div>

                <?php if (count($retention_members) > 0): ?>
                    <div class="d-flex flex-column gap-2.5">
                        <?php foreach ($retention_members as $rm): 
                            $wa_num = preg_replace('/[^0-9]/', '', $rm['phone_number'] ?? '');
                            if (substr($wa_num, 0, 1) === '0') $wa_num = '62' . substr($wa_num, 1);
                            $pesan_promo = urlencode("Halo Kak *{$rm['parent_name']}*, salam ceria dari *Playground Riatar Palembang*! Menginfokan kuota tiket member *{$rm['member_id']}* tinggal *{$rm['remaining_tickets']} tiket* (berlaku s.d. " . date('d M Y', strtotime($rm['valid_until'])) . "). Yuk isi ulang paketnya agar Ananda bisa terus bermain sepuasnya!");
                        ?>
                        <div class="p-3 rounded-3 bg-light border d-flex flex-wrap justify-content-between align-items-center gap-2">
                            <div>
                                <div class="fw-bold text-dark small"><?= htmlspecialchars($rm['parent_name']) ?> <span class="text-muted fw-normal">(<?= htmlspecialchars($rm['member_id']) ?>)</span></div>
                                <div style="font-size: 0.74rem;" class="mt-0.5">
                                    <span class="badge bg-warning text-dark">Sisa <?= (int)$rm['remaining_tickets'] ?> tiket</span>
                                    <span class="text-muted ms-1">Exp: <?= date('d M Y', strtotime($rm['valid_until'])) ?></span>
                                </div>
                            </div>

                            <!-- Aksi: Perpanjang, Ingatkan WA, & Hapus dari Radar -->
                            <div class="d-flex align-items-center gap-1">
                                <button type="button" class="btn btn-sm fw-bold rounded-pill px-2.5 py-1" 
                                        data-bs-toggle="modal" data-bs-target="#modalRadarRenew<?= $rm['id'] ?>"
                                        style="background-color: #20163F; color: #F6CD46; font-size: 0.74rem;" title="Perpanjang Paket">
                                    <i class="bi bi-arrow-repeat"></i> Perpanjang
                                </button>

                                <?php if (!empty($wa_num)): ?>
                                    <a href="https://wa.me/<?= $wa_num ?>?text=<?= $pesan_promo ?>" target="_blank" 
                                       class="btn btn-sm btn-success rounded-pill px-2.5 py-1 fw-semibold" style="font-size: 0.74rem;" title="Kirim WA Pengingat">
                                        <i class="bi bi-whatsapp"></i>
                                    </a>
                                <?php endif; ?>

                                <form action="../actions/proses_perpanjang_cepat.php" method="POST" class="d-inline" onsubmit="return confirm('Hapus <?= addslashes($rm['parent_name']) ?> dari daftar radar ini?');">
                                    <input type="hidden" name="action" value="dismiss_radar">
                                    <input type="hidden" name="member_id" value="<?= $rm['id'] ?>">
                                    <button type="submit" class="btn btn-sm p-1 text-danger" style="background: rgba(220,53,69,0.12); border-radius: 8px; width: 28px; height: 28px;" title="Hapus dari Daftar Radar">
                                        <i class="bi bi-trash3-fill"></i>
                                    </button>
                                </form>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="text-center text-muted my-auto py-4">
                        <i class="bi bi-check-circle text-success fs-2 d-block mb-1"></i>
                        <div class="small fw-semibold text-dark">Daftar radar bersih</div>
                        <div style="font-size: 0.75rem;">Tidak ada member yang perlu ditindaklanjuti saat ini.</div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- MODAL PERPANJANG PAKET DARI RADAR RETENSI -->
    <?php foreach ($retention_members as $rm): ?>
    <div class="modal fade" id="modalRadarRenew<?= $rm['id'] ?>" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 rounded-4">
                <form action="../actions/proses_perpanjang_cepat.php" method="POST">
                    <input type="hidden" name="action" value="renew">
                    <input type="hidden" name="member_id" value="<?= $rm['id'] ?>">
                    <div class="modal-header border-0 pb-0">
                        <div>
                            <h5 class="modal-title fw-bold mb-0" style="color: #20163F;">Perpanjang Paket Member</h5>
                            <small class="text-muted"><?= htmlspecialchars($rm['parent_name']) ?> &middot; <b><?= htmlspecialchars($rm['member_id']) ?></b> (Sisa: <?= (int)$rm['remaining_tickets'] ?> tiket)</small>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Pilih Paket Isi Ulang *</label>
                            <select name="package_id" class="form-select bg-light fw-semibold" required>
                                <?php foreach ($all_packages as $pkg): 
                                    $p_days = (int)($pkg['active_days'] ?? $pkg['validity_days'] ?? $pkg['duration_days'] ?? 30);
                                ?>
                                    <option value="<?= $pkg['id'] ?>" <?= ($pkg['id'] == $rm['package_id']) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($pkg['name']) ?> — Rp<?= number_format($pkg['price'], 0, ',', '.') ?> (+<?= (int)$pkg['ticket_quota'] ?> tiket / <?= $p_days ?> hari)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-2">
                            <label class="form-label small fw-semibold">Metode Pembayaran *</label>
                            <select name="payment_method" class="form-select bg-light" required>
                                <option value="Tunai">Tunai</option>
                                <option value="QRIS">QRIS</option>
                                <option value="Transfer Bank">Transfer Bank</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer border-0 pt-0">
                        <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn fw-bold rounded-pill px-4" style="background-color: #F6CD46; color: #20163F;">Konfirmasi & Tambah Kuota</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <?php endforeach; ?>

    <!-- TABEL TRANSAKSI TERBARU DENGAN AKSI MANAJEMEN -->
    <div class="card border-0 shadow-sm p-4 bg-white" style="border-radius: 20px;">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <div>
                <h6 class="fw-bold mb-0" style="color: #20163F;">Aktivitas Transaksi Terbaru</h6>
                <small class="text-muted">Kelola konfirmasi pelunasan, detail struk, atau pintasan kartu member</small>
            </div>
            <a href="transaksi.php" class="text-decoration-none small fw-bold text-primary">Lihat Semua Transaksi &rarr;</a>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 text-nowrap small">
                <thead>
                    <tr>
                        <th class="py-2.5">KODE</th>
                        <th>MEMBER</th>
                        <th>PAKET</th>
                        <th>METODE</th>
                        <th>TOTAL</th>
                        <th>STATUS</th>
                        <th class="text-end">AKSI</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($recent_trx) > 0): ?>
                        <?php foreach ($recent_trx as $rt): 
                            $st_bg = ($rt['status'] === 'LUNAS') ? 'success' : (($rt['status'] === 'MENUNGGU') ? 'warning text-dark' : 'danger');
                        ?>
                        <tr>
                            <td>
                                <div class="fw-bold text-primary"><?= htmlspecialchars($rt['transaction_code']) ?></div>
                                <div class="text-muted" style="font-size: 0.72rem;"><?= date('d M, H:i', strtotime($rt['created_at'])) ?></div>
                            </td>
                            <td>
                                <div class="fw-semibold text-dark"><?= htmlspecialchars($rt['parent_name']) ?></div>
                                <div class="text-muted" style="font-size: 0.72rem;"><?= htmlspecialchars($rt['member_code']) ?></div>
                            </td>
                            <td><span class="badge bg-light text-dark border"><?= htmlspecialchars($rt['package_name']) ?></span></td>
                            <td class="text-muted"><?= htmlspecialchars($rt['payment_method']) ?></td>
                            <td class="fw-bold">Rp<?= number_format($rt['total_amount'], 0, ',', '.') ?></td>
                            <td><span class="badge bg-<?= $st_bg ?> px-2.5 py-1"><?= htmlspecialchars($rt['status']) ?></span></td>
                            <td class="text-end">
                                <div class="d-inline-flex align-items-center gap-1">
                                    <?php if ($rt['status'] === 'MENUNGGU'): ?>
                                        <form action="../actions/proses_konfirmasi.php" method="POST" class="d-inline" onsubmit="return confirm('Konfirmasi pelunasan transaksi <?= htmlspecialchars($rt['transaction_code']) ?>?');">
                                            <input type="hidden" name="transaction_id" value="<?= $rt['id'] ?>">
                                            <button type="submit" class="btn btn-sm btn-success fw-bold rounded-pill px-2.5 py-1" style="font-size: 0.75rem;">
                                                <i class="bi bi-check-lg"></i> Lunas
                                            </button>
                                        </form>
                                    <?php endif; ?>

                                    <button type="button" class="btn btn-sm btn-light border rounded-pill px-2.5 py-1 fw-semibold" style="font-size: 0.75rem;"
                                            data-bs-toggle="modal" data-bs-target="#modalDashTrx<?= $rt['id'] ?>">
                                        <i class="bi bi-eye"></i> Detail
                                    </button>

                                    <a href="kartu_member.php?q=<?= urlencode($rt['member_code']) ?>" class="btn btn-sm p-1 text-primary" style="background: rgba(106,53,232,0.1); border-radius: 8px; width: 28px; height: 28px;" title="Buka Kartu QR Member">
                                        <i class="bi bi-qr-code"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="7" class="text-center py-4 text-muted">Belum ada transaksi tercatat.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- MODAL DETAIL TRANSAKSI CEPAT -->
    <?php foreach ($recent_trx as $rt): ?>
    <div class="modal fade" id="modalDashTrx<?= $rt['id'] ?>" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-sm">
            <div class="modal-content border-0 rounded-4">
                <div class="modal-header border-0 pb-0">
                    <div>
                        <h6 class="modal-title fw-bold mb-0" style="color: #20163F;">Detail Transaksi</h6>
                        <small class="text-primary fw-bold"><?= htmlspecialchars($rt['transaction_code']) ?></small>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body small">
                    <div class="p-3 rounded-3 bg-light d-flex flex-column gap-2">
                        <div class="d-flex justify-content-between">
                            <span class="text-muted">Member</span>
                            <span class="fw-bold text-dark"><?= htmlspecialchars($rt['parent_name']) ?></span>
                        </div>
                        <div class="d-flex justify-content-between">
                            <span class="text-muted">ID Kartu</span>
                            <span class="fw-semibold"><?= htmlspecialchars($rt['member_code']) ?></span>
                        </div>
                        <div class="d-flex justify-content-between">
                            <span class="text-muted">Paket</span>
                            <span class="fw-bold"><?= htmlspecialchars($rt['package_name']) ?> (<?= (int)$rt['ticket_quota'] ?> tiket)</span>
                        </div>
                        <div class="d-flex justify-content-between">
                            <span class="text-muted">Metode</span>
                            <span><?= htmlspecialchars($rt['payment_method']) ?></span>
                        </div>
                        <div class="d-flex justify-content-between">
                            <span class="text-muted">Waktu</span>
                            <span><?= date('d M Y, H:i', strtotime($rt['created_at'])) ?></span>
                        </div>
                        <hr class="my-1">
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="text-muted fw-semibold">Total Bayar</span>
                            <span class="fw-bold fs-6 text-dark">Rp<?= number_format($rt['total_amount'], 0, ',', '.') ?></span>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <a href="transaksi.php" class="btn btn-sm btn-dark w-100 rounded-pill fw-semibold">Kelola di Halaman Transaksi</a>
                </div>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<!-- Chart.js untuk Grafik Interaktif -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const ctx = document.getElementById('revenueTrendChart');
    if (!ctx) return;

    const chartCtx = ctx.getContext('2d');
    const gradient = chartCtx.createLinearGradient(0, 0, 0, 260);
    gradient.addColorStop(0, 'rgba(106, 53, 232, 0.35)');
    gradient.addColorStop(1, 'rgba(106, 53, 232, 0.0)');

    new Chart(ctx, {
        type: 'line',
        data: {
            labels: <?= json_encode($chart_labels) ?>,
            datasets: [{
                label: 'Pendapatan (Rp)',
                data: <?= json_encode($chart_revenue) ?>,
                borderColor: '#6A35E8',
                backgroundColor: gradient,
                borderWidth: 3,
                pointBackgroundColor: '#F6CD46',
                pointBorderColor: '#20163F',
                pointBorderWidth: 2,
                pointRadius: 5,
                pointHoverRadius: 7,
                fill: true,
                tension: 0.38
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: {
                    backgroundColor: '#20163F',
                    titleColor: '#F6CD46',
                    padding: 12,
                    cornerRadius: 10,
                    callbacks: {
                        label: function(context) {
                            return ' Rp' + Number(context.raw).toLocaleString('id-ID');
                        }
                    }
                }
            },
            scales: {
                x: { grid: { display: false } },
                y: {
                    beginAtZero: true,
                    border: { display: false },
                    ticks: {
                        callback: function(value) {
                            if (value >= 1000000) return 'Rp' + (value / 1000000) + 'jt';
                            if (value >= 1000) return 'Rp' + (value / 1000) + 'rb';
                            return 'Rp' + value;
                        }
                    }
                }
            }
        }
    });
});
</script>

<?php require_once '../includes/footer.php'; ?>