<?php
// pages/laporan.php
require_once '../config/database.php';
require_once '../includes/header.php';
require_once '../includes/sidebar.php';

// 1. Ambil Profil Usaha dari Pengaturan untuk Kop Laporan Formal & Excel
$biz_name    = 'PLAYGROUND RIATAR PALEMBANG';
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
} catch (Exception $e) {
    // Gunakan default jika tabel pengaturan belum tersedia
}

$start_date    = $_GET['start_date'] ?? date('Y-m-01');
$end_date      = $_GET['end_date'] ?? date('Y-m-d');
$package_id    = trim($_GET['package_id'] ?? '');
$cashier_id    = trim($_GET['cashier_id'] ?? '');
$status_filter = $_GET['status'] ?? 'LUNAS';

$packages_list = $pdo->query("SELECT id, name FROM packages ORDER BY price ASC")->fetchAll();
$cashiers_list = $pdo->query("SELECT id, name FROM users ORDER BY name ASC")->fetchAll();

// Bangun filter dinamis
$where  = ["DATE(t.created_at) BETWEEN ? AND ?"];
$params = [$start_date, $end_date];

if ($package_id !== '') {
    $where[]  = "t.package_id = ?";
    $params[] = (int) $package_id;
}
if ($cashier_id !== '') {
    $where[]  = "t.user_id = ?";
    $params[] = (int) $cashier_id;
}
if ($status_filter !== '') {
    $where[]  = "t.status = ?";
    $params[] = $status_filter;
}

$where_sql = implode(" AND ", $where);

// 2. Ambil Data Transaksi Terfilter
$stmtTrx = $pdo->prepare("
    SELECT t.*, 
           m.member_id AS member_code, m.parent_name, 
           p.name AS package_name, p.ticket_quota,
           u.name AS cashier_name
    FROM transactions t
    JOIN members m ON t.member_id = m.id
    JOIN packages p ON t.package_id = p.id
    LEFT JOIN users u ON t.user_id = u.id
    WHERE {$where_sql}
    ORDER BY t.created_at DESC
");
$stmtTrx->execute($params);
$report_rows = $stmtTrx->fetchAll();

// 3. Kalkulasi KPI Utama & Rekap Setoran Kasir (Tunai vs QRIS vs Transfer)
$total_pendapatan    = 0;
$total_tiket_terjual = 0;
$rekap_tunai         = 0;
$rekap_qris          = 0;
$rekap_transfer      = 0;

foreach ($report_rows as $r) {
    $amt = (int) $r['total_amount'];
    $total_pendapatan += $amt;
    $total_tiket_terjual += (int) $r['ticket_quota'];

    $m_lower = strtolower($r['payment_method']);
    if (strpos($m_lower, 'tunai') !== false) {
        $rekap_tunai += $amt;
    } elseif (strpos($m_lower, 'qris') !== false) {
        $rekap_qris += $amt;
    } else {
        $rekap_transfer += $amt;
    }
}

// 4. Tiket Terpakai pada rentang tanggal yang sama
$stmtUsed = $pdo->prepare("
    SELECT COALESCE(SUM(used_tickets), 0) 
    FROM ticket_logs 
    WHERE DATE(created_at) BETWEEN ? AND ? AND status = 'BERHASIL'
");
$stmtUsed->execute([$start_date, $end_date]);
$tiket_terpakai = (int) $stmtUsed->fetchColumn();

// 5. Pendapatan Harian untuk Grafik
$stmtDaily = $pdo->prepare("
    SELECT DATE(t.created_at) AS tgl, COALESCE(SUM(t.total_amount), 0) AS total
    FROM transactions t
    WHERE {$where_sql}
    GROUP BY DATE(t.created_at)
    ORDER BY tgl ASC
");
$stmtDaily->execute($params);
$daily_rows = $stmtDaily->fetchAll();

$daily_labels = [];
$daily_totals = [];
foreach ($daily_rows as $dr) {
    $daily_labels[] = date('d M', strtotime($dr['tgl']));
    $daily_totals[] = (int) $dr['total'];
}

// 6. Pendapatan Per Paket
$pkg_breakdown = [];
foreach ($packages_list as $pl) {
    $pkg_breakdown[$pl['name']] = 0;
}
foreach ($report_rows as $r) {
    $p_name = $r['package_name'];
    if (!isset($pkg_breakdown[$p_name])) $pkg_breakdown[$p_name] = 0;
    $pkg_breakdown[$p_name] += (int) $r['total_amount'];
}

// 7. Analitik Jam Tersibuk (Peak Hours dari Scan Masuk)
$stmtPeak = $pdo->prepare("
    SELECT HOUR(created_at) AS jam, COUNT(*) AS jumlah
    FROM ticket_logs
    WHERE DATE(created_at) BETWEEN ? AND ? AND status = 'BERHASIL'
    GROUP BY HOUR(created_at)
    ORDER BY jam ASC
");
$stmtPeak->execute([$start_date, $end_date]);
$peak_rows = $stmtPeak->fetchAll();

$peak_labels = [];
$peak_counts = [];
foreach ($peak_rows as $pr) {
    $peak_labels[] = str_pad($pr['jam'], 2, '0', STR_PAD_LEFT) . ':00';
    $peak_counts[] = (int) $pr['jumlah'];
}

// Format tanggal Indonesia untuk kop, Excel, & tanda tangan cetak
$bulan_indo = [
    1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
    5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
    9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
];
$tgl_cetak_indo = date('d') . ' ' . $bulan_indo[(int)date('n')] . ' ' . date('Y');
$tgl_awal_indo  = date('d', strtotime($start_date)) . ' ' . $bulan_indo[(int)date('n', strtotime($start_date))] . ' ' . date('Y', strtotime($start_date));
$tgl_akhir_indo = date('d', strtotime($end_date)) . ' ' . $bulan_indo[(int)date('n', strtotime($end_date))] . ' ' . date('Y', strtotime($end_date));
$no_dokumen     = 'LAP-KEU/' . date('Ym', strtotime($end_date)) . '/' . str_pad(count($report_rows), 3, '0', STR_PAD_LEFT);
?>

<style>
    .report-kpi-primary {
        background: linear-gradient(135deg, #20163F 0%, #3E218C 100%);
        color: #FFFFFF;
        border-radius: 20px;
        padding: 22px;
    }
    .report-kpi-card {
        background: #FFFFFF;
        border: 1px solid #EFEBF7;
        border-radius: 20px;
        padding: 22px;
    }
    .shift-box {
        background: #F8FAFC;
        border: 1px solid #E2E8F0;
        border-radius: 16px;
        padding: 16px 18px;
    }

    /* Sembunyikan Layout Cetak Formal saat tampil di layar */
    .print-formal-wrapper {
        display: none;
    }

    /* ISOLASI PENUH UNTUK CETAK / PDF FORMAL */
    @media print {
        @page {
            size: A4 portrait;
            margin: 0;
        }
        html, body {
            background: #FFFFFF !important;
            margin: 0 !important;
            padding: 0 !important;
            width: 100% !important;
            height: auto !important;
            overflow: visible !important;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }
        body * {
            visibility: hidden !important;
        }
        .print-formal-wrapper,
        .print-formal-wrapper * {
            visibility: visible !important;
        }
        .print-formal-wrapper {
            display: block !important;
            position: absolute !important;
            left: 0 !important;
            top: 0 !important;
            width: 100% !important;
            padding: 14mm 15mm !important;
            margin: 0 !important;
            background: #FFFFFF !important;
            color: #000000 !important;
            font-family: 'Segoe UI', Arial, sans-serif !important;
            box-sizing: border-box !important;
        }
        .formal-kop {
            text-align: center;
            padding-bottom: 10px;
            border-bottom: 3px double #000000;
            margin-bottom: 14px;
        }
        .formal-kop-brand {
            font-size: 15pt;
            font-weight: 800;
            letter-spacing: 0.8px;
            color: #000000;
            margin: 0 0 2px 0;
        }
        .formal-kop-addr {
            font-size: 8.5pt;
            color: #222222;
            margin: 0;
        }
        .formal-doc-header {
            text-align: center;
            margin-bottom: 12px;
        }
        .formal-doc-title {
            font-size: 11.5pt;
            font-weight: 800;
            letter-spacing: 0.5px;
            text-decoration: underline;
            margin-bottom: 3px;
        }
        .formal-doc-period {
            font-size: 9pt;
            color: #222222;
        }
        .formal-meta-bar {
            display: flex;
            justify-content: space-between;
            font-size: 8.2pt;
            margin-bottom: 8px;
            color: #222222;
        }
        .formal-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 16px;
            font-size: 8.3pt;
        }
        .formal-table th {
            border: 1px solid #000000;
            padding: 7px 6px;
            text-align: center;
            font-weight: 800;
            font-size: 7.6pt;
            letter-spacing: 0.3px;
            text-transform: uppercase;
            background-color: #F3F4F6 !important;
            color: #000000 !important;
        }
        .formal-table td {
            border: 1px solid #000000;
            padding: 6px 7px;
            vertical-align: middle;
            color: #000000 !important;
        }
        .formal-table tr {
            page-break-inside: avoid;
        }
        .formal-table tfoot td {
            border: 1px solid #000000;
            padding: 6px 8px;
            font-size: 8.4pt;
        }
        .formal-grand-total td {
            background-color: #F3F4F6 !important;
            font-weight: 800 !important;
            font-size: 9pt !important;
            padding: 8px 8px !important;
        }
        .col-nowrap {
            white-space: nowrap !important;
        }
        .formal-signatures {
            display: flex;
            justify-content: space-between;
            margin-top: 26px;
            padding: 0 20px;
            page-break-inside: avoid;
            font-size: 9pt;
        }
        .sig-box {
            text-align: center;
            width: 210px;
        }
        .sig-space {
            height: 62px;
        }
        .sig-name {
            font-weight: 700;
            text-decoration: underline;
        }
    }
</style>

<div id="content">
    <!-- ========================================================= -->
    <!-- BAGIAN 1: TAMPILAN LAYAR (DASHBOARD ANALITIK & FILTER)    -->
    <!-- ========================================================= -->
    <div class="screen-only-view">
        <!-- Header & Tombol Ekspor -->
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
            <div>
                <h3 class="fw-bold mb-1" style="color: #20163F;">Laporan & Rekap Kasir</h3>
                <p class="text-muted mb-0">
                    Analisis usaha Playground Riatar Palembang (<?= date('d M Y', strtotime($start_date)) ?> – <?= date('d M Y', strtotime($end_date)) ?>)
                </p>
            </div>

            <div class="d-flex flex-wrap gap-2 no-print">
                <button type="button" onclick="window.print()" class="btn fw-bold rounded-pill px-3.5 py-2 shadow-sm" style="background-color: #20163F; color: #F6CD46;">
                    <i class="bi bi-printer-fill me-1"></i> Cetak Tutup Kasir / PDF
                </button>
                <button type="button" onclick="exportReportExcel()" class="btn btn-light border fw-bold rounded-pill px-3.5 py-2 text-success shadow-sm">
                    <i class="bi bi-file-earmark-excel-fill me-1"></i> Ekspor Excel (.XLSX)
                </button>
            </div>
        </div>

        <!-- Bar Filter Laporan -->
        <div class="card border-0 shadow-sm p-3 mb-4 bg-white no-print" style="border-radius: 18px;">
            <form method="GET" action="laporan.php" class="row g-2 align-items-end">
                <div class="col-6 col-md-2">
                    <label class="form-label small text-muted fw-semibold mb-1">Dari tanggal</label>
                    <input type="date" name="start_date" class="form-control bg-light border-0" value="<?= htmlspecialchars($start_date) ?>">
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small text-muted fw-semibold mb-1">Sampai tanggal</label>
                    <input type="date" name="end_date" class="form-control bg-light border-0" value="<?= htmlspecialchars($end_date) ?>">
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small text-muted fw-semibold mb-1">Paket</label>
                    <select name="package_id" class="form-select bg-light border-0">
                        <option value="">Semua paket</option>
                        <?php foreach ($packages_list as $pl): ?>
                            <option value="<?= $pl['id'] ?>" <?= ($package_id == $pl['id']) ? 'selected' : '' ?>><?= htmlspecialchars($pl['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small text-muted fw-semibold mb-1">Admin / Kasir</label>
                    <select name="cashier_id" class="form-select bg-light border-0">
                        <option value="">Semua admin</option>
                        <?php foreach ($cashiers_list as $cl): ?>
                            <option value="<?= $cl['id'] ?>" <?= ($cashier_id == $cl['id']) ? 'selected' : '' ?>><?= htmlspecialchars($cl['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small text-muted fw-semibold mb-1">Status</label>
                    <select name="status" class="form-select bg-light border-0">
                        <option value="LUNAS" <?= ($status_filter === 'LUNAS') ? 'selected' : '' ?>>LUNAS (Berhasil)</option>
                        <option value="MENUNGGU" <?= ($status_filter === 'MENUNGGU') ? 'selected' : '' ?>>MENUNGGU</option>
                        <option value="" <?= ($status_filter === '') ? 'selected' : '' ?>>Semua Status</option>
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <button type="submit" class="btn w-100 fw-bold rounded-3 py-2" style="background-color: #20163F; color: #F6CD46;">Terapkan</button>
                </div>
            </form>
        </div>

        <!-- 4 Kartu KPI Utama -->
        <div class="row g-3 mb-4">
            <div class="col-sm-6 col-xl-3">
                <div class="report-kpi-primary shadow-sm h-100">
                    <div class="text-white-50 small fw-semibold mb-1">Total pendapatan</div>
                    <h3 class="fw-bold mb-1">Rp<?= number_format($total_pendapatan, 0, ',', '.') ?></h3>
                    <div class="text-warning small"><?= date('d M', strtotime($start_date)) ?> – <?= date('d M Y', strtotime($end_date)) ?></div>
                </div>
            </div>
            <div class="col-sm-6 col-xl-3">
                <div class="report-kpi-card shadow-sm h-100">
                    <div class="text-muted small fw-semibold mb-1">Jumlah transaksi</div>
                    <h3 class="fw-bold text-dark mb-0"><?= count($report_rows) ?></h3>
                </div>
            </div>
            <div class="col-sm-6 col-xl-3">
                <div class="report-kpi-card shadow-sm h-100">
                    <div class="text-muted small fw-semibold mb-1">Tiket terjual</div>
                    <h3 class="fw-bold text-dark mb-0"><?= $total_tiket_terjual ?></h3>
                </div>
            </div>
            <div class="col-sm-6 col-xl-3">
                <div class="report-kpi-card shadow-sm h-100">
                    <div class="text-muted small fw-semibold mb-1">Tiket terpakai</div>
                    <h3 class="fw-bold text-dark mb-0"><?= $tiket_terpakai ?></h3>
                </div>
            </div>
        </div>

        <!-- REKAP SETORAN KASIR / TUTUP SHIFT -->
        <div class="card border-0 shadow-sm p-4 mb-4 bg-white" style="border-radius: 20px;">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <div>
                    <h6 class="fw-bold mb-0" style="color: #20163F;"><i class="bi bi-safe2-fill text-primary me-1"></i> Rekap Setoran Kasir (Rincian Metode Bayar)</h6>
                    <small class="text-muted">Cocokkan total uang fisik laci kasir dengan mutasi non-tunai</small>
                </div>
                <span class="badge bg-primary-subtle text-primary rounded-pill px-3">Shift Closing Ready</span>
            </div>
            <div class="row g-3">
                <div class="col-md-4">
                    <div class="shift-box d-flex justify-content-between align-items-center">
                        <div>
                            <div class="text-muted small fw-semibold">Uang Fisik Tunai (Laci)</div>
                            <h5 class="fw-bold text-success mb-0 mt-1">Rp<?= number_format($rekap_tunai, 0, ',', '.') ?></h5>
                        </div>
                        <i class="bi bi-cash-coin fs-2 text-success opacity-50"></i>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="shift-box d-flex justify-content-between align-items-center">
                        <div>
                            <div class="text-muted small fw-semibold">Pembayaran QRIS</div>
                            <h5 class="fw-bold text-primary mb-0 mt-1">Rp<?= number_format($rekap_qris, 0, ',', '.') ?></h5>
                        </div>
                        <i class="bi bi-qr-code fs-2 text-primary opacity-50"></i>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="shift-box d-flex justify-content-between align-items-center">
                        <div>
                            <div class="text-muted small fw-semibold">Transfer Bank</div>
                            <h5 class="fw-bold text-dark mb-0 mt-1">Rp<?= number_format($rekap_transfer, 0, ',', '.') ?></h5>
                        </div>
                        <i class="bi bi-bank fs-2 text-secondary opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- GRAFIK PENDAPATAN HARIAN & RINCIAN PER PAKET -->
        <div class="row g-4 mb-4">
            <div class="col-lg-7">
                <div class="card border-0 shadow-sm p-4 bg-white h-100" style="border-radius: 20px;">
                    <h6 class="fw-bold mb-3" style="color: #20163F;">Pendapatan harian</h6>
                    <div style="height: 230px;">
                        <canvas id="dailyRevenueChart"></canvas>
                    </div>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="card border-0 shadow-sm p-4 bg-white h-100" style="border-radius: 20px;">
                    <h6 class="fw-bold mb-3" style="color: #20163F;">Pendapatan per paket</h6>
                    <div class="d-flex flex-column gap-3 my-auto">
                        <?php foreach ($pkg_breakdown as $pkg_name => $pkg_sum): 
                            $pct = $total_pendapatan > 0 ? round(($pkg_sum / $total_pendapatan) * 100) : 0;
                        ?>
                        <div>
                            <div class="d-flex justify-content-between small mb-1">
                                <span class="fw-bold text-dark"><?= htmlspecialchars($pkg_name) ?></span>
                                <span class="fw-bold text-dark">Rp<?= number_format($pkg_sum, 0, ',', '.') ?> <span class="text-muted fw-normal">(<?= $pct ?>%)</span></span>
                            </div>
                            <div class="progress rounded-pill" style="height: 10px; background-color: #EFEBF7;">
                                <div class="progress-bar" style="width: <?= $pct ?>%; background-color: #20163F;"></div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- ANALITIK JAM TERSIBUK (PEAK HOURS) -->
        <div class="card border-0 shadow-sm p-4 mb-4 bg-white" style="border-radius: 20px;">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <div>
                    <h6 class="fw-bold mb-0" style="color: #20163F;">Analitik Jam Tersibuk Pengunjung (Peak Hours)</h6>
                    <small class="text-muted">Distribusi waktu masuk pengunjung berdasarkan riwayat scan QR</small>
                </div>
            </div>
            <?php if (count($peak_labels) > 0): ?>
                <div style="height: 190px;">
                    <canvas id="peakHoursChart"></canvas>
                </div>
            <?php else: ?>
                <div class="text-center text-muted small py-3">Belum ada data kunjungan masuk pada periode tanggal ini.</div>
            <?php endif; ?>
        </div>

        <!-- TABEL RINCIAN TRANSAKSI DI LAYAR -->
        <div class="card border-0 shadow-sm p-4 bg-white" style="border-radius: 20px;">
            <h6 class="fw-bold mb-3" style="color: #20163F;">Rincian Transaksi Periode Terpilih</h6>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 text-nowrap small" id="reportDataTable">
                    <thead>
                        <tr>
                            <th>KODE</th>
                            <th>TANGGAL</th>
                            <th>MEMBER</th>
                            <th>PAKET</th>
                            <th>METODE</th>
                            <th>KASIR</th>
                            <th class="text-end">TOTAL</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($report_rows) > 0): ?>
                            <?php foreach ($report_rows as $row): ?>
                            <tr>
                                <td class="fw-bold text-primary"><?= htmlspecialchars($row['transaction_code']) ?></td>
                                <td><?= date('d/m/Y H:i', strtotime($row['created_at'])) ?></td>
                                <td><?= htmlspecialchars($row['parent_name']) ?> (<?= htmlspecialchars($row['member_code']) ?>)</td>
                                <td><?= htmlspecialchars($row['package_name']) ?></td>
                                <td><?= htmlspecialchars($row['payment_method']) ?></td>
                                <td><?= htmlspecialchars($row['cashier_name'] ?? 'Admin Kasir') ?></td>
                                <td class="text-end fw-bold">Rp<?= number_format($row['total_amount'], 0, ',', '.') ?></td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="7" class="text-center py-4 text-muted">Tidak ada transaksi pada periode ini.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- ========================================================= -->
    <!-- BAGIAN 2: LAYOUT DOKUMEN FORMAL (HANYA MUNCUL SAAT CETAK) -->
    <!-- ========================================================= -->
    <div class="print-formal-wrapper">
        <!-- Kop Surat Resmi Garis Ganda -->
        <div class="formal-kop">
            <div class="formal-kop-brand"><?= htmlspecialchars($biz_name) ?></div>
            <div class="formal-kop-addr"><?= htmlspecialchars($biz_address) ?> &bull; Telp/WA: <?= htmlspecialchars($biz_phone) ?></div>
        </div>

        <!-- Judul Laporan Resmi -->
        <div class="formal-doc-header">
            <div class="formal-doc-title">LAPORAN REKAPITULASI TRANSAKSI KEUANGAN</div>
            <div class="formal-doc-period">Periode: <?= $tgl_awal_indo ?> s/d <?= $tgl_akhir_indo ?></div>
        </div>

        <!-- Bar Metadata Dokumen -->
        <div class="formal-meta-bar">
            <div>No. Dokumen: <strong><?= $no_dokumen ?></strong></div>
            <div>Status Filter: <strong><?= $status_filter !== '' ? htmlspecialchars($status_filter) : 'SEMUA STATUS' ?></strong></div>
            <div>Dicetak: <strong><?= $tgl_cetak_indo ?>, <?= date('H:i') ?> WIB</strong></div>
        </div>

        <!-- Tabel Rekapitulasi Formal Berbingkai Penuh -->
        <table class="formal-table">
            <thead>
                <tr>
                    <th style="width: 4%;">NO</th>
                    <th style="width: 19%;">KODE TRANSAKSI</th>
                    <th style="width: 13%;">TANGGAL &amp; WAKTU</th>
                    <th style="width: 26%;">MEMBER</th>
                    <th style="width: 8%;">PAKET</th>
                    <th style="width: 9%;">METODE</th>
                    <th style="width: 13%;">TOTAL</th>
                    <th style="width: 8%;">STATUS</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($report_rows) > 0): ?>
                    <?php $no = 1; foreach ($report_rows as $row): ?>
                    <tr>
                        <td style="text-align: center;"><?= $no++ ?></td>
                        <td style="font-weight: 700;" class="col-nowrap"><?= htmlspecialchars($row['transaction_code']) ?></td>
                        <td style="text-align: center;" class="col-nowrap">
                            <?= date('d/m/Y', strtotime($row['created_at'])) ?><br>
                            <span style="font-size: 7.5pt;"><?= date('H:i', strtotime($row['created_at'])) ?> WIB</span>
                        </td>
                        <td><?= htmlspecialchars($row['parent_name']) ?> (<?= htmlspecialchars($row['member_code']) ?>)</td>
                        <td style="text-align: center;"><?= htmlspecialchars($row['package_name']) ?></td>
                        <td style="text-align: center;"><?= htmlspecialchars($row['payment_method']) ?></td>
                        <td style="text-align: right; font-weight: 700;" class="col-nowrap">
                            Rp <?= number_format($row['total_amount'], 0, ',', '.') ?>
                        </td>
                        <td style="text-align: center; font-size: 7.5pt; font-weight: 600; text-transform: uppercase;">
                            <?= htmlspecialchars($row['status']) ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="8" style="text-align: center; padding: 18px;">Tidak ada data transaksi pada periode ini.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="6" style="text-align: right; color: #333333;">Subtotal Pembayaran Tunai (Laci Kasir)</td>
                    <td style="text-align: right; font-weight: 600;" class="col-nowrap">Rp <?= number_format($rekap_tunai, 0, ',', '.') ?></td>
                    <td></td>
                </tr>
                <tr>
                    <td colspan="6" style="text-align: right; color: #333333;">Subtotal Pembayaran QRIS</td>
                    <td style="text-align: right; font-weight: 600;" class="col-nowrap">Rp <?= number_format($rekap_qris, 0, ',', '.') ?></td>
                    <td></td>
                </tr>
                <tr>
                    <td colspan="6" style="text-align: right; color: #333333;">Subtotal Transfer Bank</td>
                    <td style="text-align: right; font-weight: 600;" class="col-nowrap">Rp <?= number_format($rekap_transfer, 0, ',', '.') ?></td>
                    <td></td>
                </tr>
                <tr class="formal-grand-total">
                    <td colspan="6" style="text-align: right;">TOTAL KESELURUHAN PENDAPATAN</td>
                    <td style="text-align: right;" class="col-nowrap">Rp <?= number_format($total_pendapatan, 0, ',', '.') ?></td>
                    <td style="text-align: center; font-size: 7.5pt;"><?= count($report_rows) ?> TRX</td>
                </tr>
            </tfoot>
        </table>

        <!-- Blok Pengesahan / Tanda Tangan Formal -->
        <div class="formal-signatures">
            <div class="sig-box">
                <div>Mengetahui,</div>
                <div style="font-weight: 700;">Pimpinan / Manajer</div>
                <div class="sig-space"></div>
                <div class="sig-name">( _______________________ )</div>
            </div>
            <div class="sig-box">
                <div>Palembang, <?= $tgl_cetak_indo ?></div>
                <div style="font-weight: 700;">Admin / Kasir</div>
                <div class="sig-space"></div>
                <div class="sig-name"><?= htmlspecialchars($_SESSION['name'] ?? 'Admin Kasir') ?></div>
            </div>
        </div>
    </div>
</div>

<!-- Chart.js & XLSX-JS-Style (Excel Asli dengan Styling Tabel) -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/xlsx-js-style@1.2.0/dist/xlsx.bundle.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // 1. Grafik Pendapatan Harian
    const dailyCtx = document.getElementById('dailyRevenueChart');
    if (dailyCtx) {
        new Chart(dailyCtx, {
            type: 'bar',
            data: {
                labels: <?= json_encode($daily_labels) ?>,
                datasets: [{
                    label: 'Pendapatan (Rp)',
                    data: <?= json_encode($daily_totals) ?>,
                    backgroundColor: '#20163F',
                    borderRadius: 10,
                    maxBarThickness: 54
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    x: { grid: { display: false } },
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: val => val >= 1000 ? 'Rp' + (val / 1000) + 'k' : 'Rp' + val
                        }
                    }
                }
            }
        });
    }

    // 2. Grafik Jam Tersibuk (Peak Hours)
    const peakCtx = document.getElementById('peakHoursChart');
    if (peakCtx) {
        new Chart(peakCtx, {
            type: 'line',
            data: {
                labels: <?= json_encode($peak_labels) ?>,
                datasets: [{
                    label: 'Jumlah Anak Masuk',
                    data: <?= json_encode($peak_counts) ?>,
                    borderColor: '#6A35E8',
                    backgroundColor: 'rgba(106, 53, 232, 0.14)',
                    borderWidth: 3,
                    pointBackgroundColor: '#F6CD46',
                    pointRadius: 5,
                    fill: true,
                    tension: 0.35
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    x: { grid: { display: false } },
                    y: { beginAtZero: true, ticks: { stepSize: 1 } }
                }
            }
        });
    }
});

// Data Terstruktur untuk Ekspor Excel (.XLSX)
const excelReportData = {
    bizName: <?= json_encode($biz_name) ?>,
    bizSub: <?= json_encode($biz_address . ' • Telp/WA: ' . $biz_phone) ?>,
    periodText: <?= json_encode('Periode: ' . $tgl_awal_indo . ' s/d ' . $tgl_akhir_indo) ?>,
    fileName: <?= json_encode('Laporan_Keuangan_Riatar_' . $start_date . '_sd_' . $end_date . '.xlsx') ?>,
    rekapTunai: <?= (int)$rekap_tunai ?>,
    rekapQris: <?= (int)$rekap_qris ?>,
    rekapTransfer: <?= (int)$rekap_transfer ?>,
    totalPendapatan: <?= (int)$total_pendapatan ?>,
    rows: <?= json_encode(array_map(function($r) {
        return [
            'code'    => $r['transaction_code'],
            'date'    => date('d/m/Y H:i', strtotime($r['created_at'])) . ' WIB',
            'member'  => $r['parent_name'] . ' (' . $r['member_code'] . ')',
            'package' => $r['package_name'],
            'method'  => $r['payment_method'],
            'cashier' => $r['cashier_name'] ?? 'Admin Kasir',
            'amount'  => (int)$r['total_amount'],
            'status'  => strtoupper($r['status'])
        ];
    }, $report_rows)) ?>
};

function exportReportExcel() {
    // Fallback otomatis jika komputer sedang offline (tanpa internet)
    if (typeof XLSX === 'undefined') {
        let lines = ['sep=;'];
        lines.push('NO;KODE TRANSAKSI;TANGGAL & WAKTU;MEMBER;PAKET;METODE;KASIR;TOTAL;STATUS');
        excelReportData.rows.forEach((r, i) => {
            lines.push([i + 1, r.code, r.date, r.member, r.package, r.method, r.cashier, r.amount, r.status].join(';'));
        });
        const blob = new Blob(["\uFEFF" + lines.join('\n')], { type: 'text/csv;charset=utf-8;' });
        const a = document.createElement('a');
        a.href = URL.createObjectURL(blob);
        a.download = excelReportData.fileName.replace('.xlsx', '.csv');
        a.click();
        return;
    }

    const wb = XLSX.utils.book_new();
    const borderThin = {
        top: { style: "thin", color: { rgb: "CBD5E1" } },
        bottom: { style: "thin", color: { rgb: "CBD5E1" } },
        left: { style: "thin", color: { rgb: "CBD5E1" } },
        right: { style: "thin", color: { rgb: "CBD5E1" } }
    };
    const borderDark = {
        top: { style: "thin", color: { rgb: "1E293B" } },
        bottom: { style: "thin", color: { rgb: "1E293B" } },
        left: { style: "thin", color: { rgb: "1E293B" } },
        right: { style: "thin", color: { rgb: "1E293B" } }
    };

    const wsData = [];

    // Baris 1-4: Kop Laporan Formal
    wsData.push([{ v: excelReportData.bizName, s: { font: { bold: true, sz: 14, color: { rgb: "20163F" } }, alignment: { horizontal: "center", vertical: "center" } } }]);
    wsData.push([{ v: excelReportData.bizSub, s: { font: { sz: 9, color: { rgb: "475569" } }, alignment: { horizontal: "center", vertical: "center" } } }]);
    wsData.push([{ v: "LAPORAN REKAPITULASI TRANSAKSI KEUANGAN", s: { font: { bold: true, sz: 11, underline: true, color: { rgb: "0F172A" } }, alignment: { horizontal: "center", vertical: "center" } } }]);
    wsData.push([{ v: excelReportData.periodText, s: { font: { sz: 10, color: { rgb: "334155" } }, alignment: { horizontal: "center", vertical: "center" } } }]);
    wsData.push([]); // Baris 5: Spasi kosong

    // Baris 6: Header Tabel (Ungu Gelap + Teks Emas)
    const headers = ["NO", "KODE TRANSAKSI", "TANGGAL & WAKTU", "MEMBER", "PAKET", "METODE", "KASIR", "TOTAL", "STATUS"];
    const headerStyle = {
        font: { bold: true, sz: 10, color: { rgb: "F6CD46" } },
        fill: { fgColor: { rgb: "20163F" } },
        alignment: { horizontal: "center", vertical: "center" },
        border: borderDark
    };
    wsData.push(headers.map(h => ({ v: h, s: headerStyle })));

    // Isi Data Transaksi
    if (excelReportData.rows.length > 0) {
        excelReportData.rows.forEach((r, idx) => {
            const zebraFill = (idx % 2 === 1) ? { fgColor: { rgb: "F8FAFC" } } : { fgColor: { rgb: "FFFFFF" } };
            wsData.push([
                { v: idx + 1, t: "n", s: { alignment: { horizontal: "center", vertical: "center" }, fill: zebraFill, border: borderThin } },
                { v: r.code, s: { font: { bold: true, color: { rgb: "1E293B" } }, alignment: { horizontal: "left", vertical: "center" }, fill: zebraFill, border: borderThin } },
                { v: r.date, s: { alignment: { horizontal: "center", vertical: "center" }, fill: zebraFill, border: borderThin } },
                { v: r.member, s: { alignment: { horizontal: "left", vertical: "center" }, fill: zebraFill, border: borderThin } },
                { v: r.package, s: { alignment: { horizontal: "center", vertical: "center" }, fill: zebraFill, border: borderThin } },
                { v: r.method, s: { alignment: { horizontal: "center", vertical: "center" }, fill: zebraFill, border: borderThin } },
                { v: r.cashier, s: { alignment: { horizontal: "center", vertical: "center" }, fill: zebraFill, border: borderThin } },
                { v: r.amount, t: "n", z: '"Rp "#,##0', s: { font: { bold: true }, alignment: { horizontal: "right", vertical: "center" }, fill: zebraFill, border: borderThin } },
                { v: r.status, s: { font: { bold: true, color: { rgb: r.status === "LUNAS" ? "15803D" : "B45309" } }, alignment: { horizontal: "center", vertical: "center" }, fill: zebraFill, border: borderThin } }
            ]);
        });
    } else {
        wsData.push([{ v: "Tidak ada data transaksi pada periode ini.", s: { alignment: { horizontal: "center" }, border: borderThin } }]);
    }

    const firstSummaryRowIdx = wsData.length;

    // Baris Rekap Subtotal Metode Bayar & Total Keseluruhan
    const addSummaryRow = (label, amount, isGrandTotal = false, rightBadge = "") => {
        const bg = isGrandTotal ? { fgColor: { rgb: "FEF9C3" } } : { fgColor: { rgb: "F8FAFC" } };
        const fontStyle = { bold: isGrandTotal, sz: isGrandTotal ? 11 : 10, color: { rgb: "0F172A" } };
        const bdr = isGrandTotal ? borderDark : borderThin;

        const rowCells = [
            { v: label, s: { font: fontStyle, fill: bg, alignment: { horizontal: "right", vertical: "center" }, border: bdr } },
            { v: "", s: { fill: bg, border: bdr } },
            { v: "", s: { fill: bg, border: bdr } },
            { v: "", s: { fill: bg, border: bdr } },
            { v: "", s: { fill: bg, border: bdr } },
            { v: "", s: { fill: bg, border: bdr } },
            { v: "", s: { fill: bg, border: bdr } },
            { v: amount, t: "n", z: '"Rp "#,##0', s: { font: { bold: true, sz: isGrandTotal ? 11 : 10 }, fill: bg, alignment: { horizontal: "right", vertical: "center" }, border: bdr } },
            { v: rightBadge, s: { font: { bold: true, sz: 9 }, fill: bg, alignment: { horizontal: "center", vertical: "center" }, border: bdr } }
        ];
        wsData.push(rowCells);
    };

    addSummaryRow("Subtotal Pembayaran Tunai (Laci Kasir)", excelReportData.rekapTunai, false);
    addSummaryRow("Subtotal Pembayaran QRIS", excelReportData.rekapQris, false);
    addSummaryRow("Subtotal Transfer Bank", excelReportData.rekapTransfer, false);
    addSummaryRow("TOTAL KESELURUHAN PENDAPATAN", excelReportData.totalPendapatan, true, excelReportData.rows.length + " TRX");

    const ws = XLSX.utils.aoa_to_sheet(wsData);

    // Penggabungan Sel (Merge Cells) untuk Kop & Label Subtotal
    ws["!merges"] = [
        { s: { r: 0, c: 0 }, e: { r: 0, c: 8 } },
        { s: { r: 1, c: 0 }, e: { r: 1, c: 8 } },
        { s: { r: 2, c: 0 }, e: { r: 2, c: 8 } },
        { s: { r: 3, c: 0 }, e: { r: 3, c: 8 } },
        { s: { r: firstSummaryRowIdx, c: 0 }, e: { r: firstSummaryRowIdx, c: 6 } },
        { s: { r: firstSummaryRowIdx + 1, c: 0 }, e: { r: firstSummaryRowIdx + 1, c: 6 } },
        { s: { r: firstSummaryRowIdx + 2, c: 0 }, e: { r: firstSummaryRowIdx + 2, c: 6 } },
        { s: { r: firstSummaryRowIdx + 3, c: 0 }, e: { r: firstSummaryRowIdx + 3, c: 6 } }
    ];

    // Atur Lebar Tiap Kolom agar Tidak Terpotong
    ws["!cols"] = [
        { wch: 6 },   // NO
        { wch: 22 },  // KODE TRANSAKSI
        { wch: 22 },  // TANGGAL & WAKTU
        { wch: 30 },  // MEMBER
        { wch: 11 },  // PAKET
        { wch: 13 },  // METODE
        { wch: 16 },  // KASIR
        { wch: 18 },  // TOTAL
        { wch: 12 }   // STATUS
    ];

    // Atur Tinggi Baris Header & Total
    ws["!rows"] = [
        { hpt: 24 },
        { hpt: 18 },
        { hpt: 22 },
        { hpt: 18 },
        { hpt: 10 },
        { hpt: 26 }
    ];

    XLSX.utils.book_append_sheet(wb, ws, "Laporan Keuangan");
    XLSX.writeFile(wb, excelReportData.fileName);
}
</script>

<?php require_once '../includes/footer.php'; ?>