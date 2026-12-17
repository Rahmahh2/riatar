<?php
// pages/riwayat_tiket.php
require_once '../config/database.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION['user_id'])) {
    header("Location: auth/login.php");
    exit;
}

// Tangkap filter pencarian
$search        = trim($_GET['q'] ?? '');
$filter_status = $_GET['status'] ?? 'Semua';

$sql = "
    SELECT tl.*, 
           m.parent_name AS member_name, 
           m.member_id AS member_code, 
           u.name AS petugas_name
    FROM ticket_logs tl
    JOIN members m ON tl.member_id = m.id
    JOIN users u ON tl.user_id = u.id
    WHERE 1=1
";
$params = [];

if ($search !== '') {
    $sql .= " AND (tl.validation_code LIKE ? OR m.parent_name LIKE ? OR m.member_id LIKE ?)";
    $kw = "%{$search}%";
    $params[] = $kw;
    $params[] = $kw;
    $params[] = $kw;
}

if ($filter_status !== 'Semua' && $filter_status !== '') {
    $sql .= " AND tl.status = ?";
    $params[] = $filter_status;
}

$sql .= " ORDER BY tl.created_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$ticket_logs = $stmt->fetchAll();

// Fitur Ekspor Excel (.xls)
if (isset($_GET['export']) && $_GET['export'] === 'excel') {
    header("Content-Type: application/vnd.ms-excel");
    header("Content-Disposition: attachment; filename=Riwayat_Tiket_Riatar_" . date('Ymd_His') . ".xls");
    echo "<table border='1'>
            <tr>
                <th>Kode Validasi</th>
                <th>Waktu</th>
                <th>ID Member</th>
                <th>Nama Member</th>
                <th>Tiket Terpakai</th>
                <th>Status</th>
                <th>Keterangan</th>
                <th>Petugas</th>
            </tr>";
    foreach ($ticket_logs as $tl) {
        echo "<tr>
                <td>{$tl['validation_code']}</td>
                <td>{$tl['created_at']}</td>
                <td>{$tl['member_code']}</td>
                <td>{$tl['member_name']}</td>
                <td>{$tl['used_tickets']}</td>
                <td>{$tl['status']}</td>
                <td>" . ($tl['rejection_reason'] ?? 'Valid') . "</td>
                <td>{$tl['petugas_name']}</td>
              </tr>";
    }
    echo "</table>";
    exit;
}

require_once '../includes/header.php';
require_once '../includes/sidebar.php';

// Statistik Kartu Atas
$tiket_hari_ini    = (int) $pdo->query("SELECT COALESCE(SUM(used_tickets), 0) FROM ticket_logs WHERE DATE(created_at) = CURRENT_DATE AND status = 'BERHASIL'")->fetchColumn();
$total_tiket_all   = (int) $pdo->query("SELECT COALESCE(SUM(used_tickets), 0) FROM ticket_logs WHERE status = 'BERHASIL'")->fetchColumn();
$berhasil_hari_ini = (int) $pdo->query("SELECT COUNT(*) FROM ticket_logs WHERE DATE(created_at) = CURRENT_DATE AND status = 'BERHASIL'")->fetchColumn();
$berhasil_all      = (int) $pdo->query("SELECT COUNT(*) FROM ticket_logs WHERE status = 'BERHASIL'")->fetchColumn();
$ditolak_hari_ini  = (int) $pdo->query("SELECT COUNT(*) FROM ticket_logs WHERE DATE(created_at) = CURRENT_DATE AND status = 'DITOLAK'")->fetchColumn();
$ditolak_all       = (int) $pdo->query("SELECT COUNT(*) FROM ticket_logs WHERE status = 'DITOLAK'")->fetchColumn();

// Data Grafik 7 Hari Terakhir
$hari_indo = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
$bar_labels = [];
$bar_values = [];
for ($i = 6; $i >= 0; $i--) {
    $ts = strtotime("-{$i} days");
    $d_sql = date('Y-m-d', $ts);
    $bar_labels[] = ($i === 0) ? 'Hari ini' : $hari_indo[(int)date('w', $ts)];

    $stBar = $pdo->prepare("SELECT COALESCE(SUM(used_tickets), 0) FROM ticket_logs WHERE DATE(created_at) = ? AND status = 'BERHASIL'");
    $stBar->execute([$d_sql]);
    $bar_values[] = (int) $stBar->fetchColumn();
}

// Daftar Scan Ditolak Terbaru
$rejected_logs = $pdo->query("
    SELECT tl.*, m.parent_name AS member_name, m.member_id AS member_code, u.name AS petugas_name
    FROM ticket_logs tl
    JOIN members m ON tl.member_id = m.id
    JOIN users u ON tl.user_id = u.id
    WHERE tl.status = 'DITOLAK'
    ORDER BY tl.created_at DESC LIMIT 5
")->fetchAll();
?>

<div id="content">
    <!-- Header -->
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h3 class="fw-bold mb-1" style="color: #20163F;">Riwayat Tiket</h3>
            <p class="text-muted mb-0">Audit penggunaan tiket dan log pemindaian pintu masuk.</p>
        </div>
        <a href="?<?= http_build_query(array_merge($_GET, ['export' => 'excel'])) ?>" class="btn fw-bold px-3 py-2 shadow-sm bg-white" style="color: #20163F; border: 1px solid #e0e0e0; border-radius: 10px;">
            <i class="bi bi-file-earmark-spreadsheet text-success me-1"></i> Ekspor Excel
        </a>
    </div>

    <?php if (isset($_SESSION['tiket_msg'])): ?>
        <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm rounded-3 mb-4">
            <i class="bi bi-info-circle-fill me-2"></i> <?= $_SESSION['tiket_msg']; unset($_SESSION['tiket_msg']); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- 3 Kartu Statistik Utama -->
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card border-0 shadow-sm p-4 text-center bg-white" style="border-radius: 18px;">
                <div class="text-muted small fw-semibold mb-1">Tiket terpakai hari ini</div>
                <h2 class="fw-bold mb-1" style="color: #20163F;"><?= $tiket_hari_ini ?></h2>
                <div class="small text-muted">Total keseluruhan: <b><?= $total_tiket_all ?> tiket</b></div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm p-4 text-center bg-white" style="border-radius: 18px;">
                <div class="text-muted small fw-semibold mb-1">Kunjungan berhasil</div>
                <h2 class="fw-bold text-success mb-1"><?= $berhasil_hari_ini ?></h2>
                <div class="small text-muted">Total keseluruhan: <b><?= $berhasil_all ?>x</b></div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm p-4 text-center" style="border-radius: 18px; background-color: #FDF2F2;">
                <div class="text-muted small fw-semibold mb-1">Scan ditolak</div>
                <h2 class="fw-bold text-danger mb-1"><?= $ditolak_hari_ini ?></h2>
                <div class="small text-muted">Total keseluruhan: <b><?= $ditolak_all ?>x</b></div>
            </div>
        </div>
    </div>

    <!-- Grafik Bar 7 Hari & Panel Scan Ditolak -->
    <div class="row g-4 mb-4">
        <div class="col-lg-7">
            <div class="card border-0 shadow-sm p-4 bg-white h-100" style="border-radius: 18px;">
                <div class="d-flex justify-content-between align-items-start mb-3">
                    <div>
                        <h6 class="fw-bold mb-0" style="color: #20163F;">Tiket terpakai per hari</h6>
                        <small class="text-muted">Statistik kunjungan berhasil 7 hari terakhir</small>
                    </div>
                    <span class="badge bg-light text-dark border rounded-pill px-3 py-1">7 hari</span>
                </div>
                <div style="height: 220px;">
                    <canvas id="ticketBarChart"></canvas>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="card border-0 shadow-sm p-4 bg-white h-100" style="border-radius: 18px;">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h6 class="fw-bold text-danger mb-0"><i class="bi bi-shield-x me-1"></i> Scan ditolak</h6>
                    <span class="badge bg-danger-subtle text-danger rounded-pill px-2.5 py-1">Saldo tidak berubah</span>
                </div>

                <?php if (count($rejected_logs) > 0): ?>
                    <div class="d-flex flex-column gap-2">
                        <?php foreach ($rejected_logs as $rj): ?>
                        <div class="p-3 rounded-3" style="background-color: #FDF6F6; border: 1px solid #FADBD8;">
                            <div class="d-flex justify-content-between align-items-start mb-1">
                                <div>
                                    <strong class="text-dark small"><?= htmlspecialchars($rj['member_name']) ?></strong>
                                    <span class="text-muted small">(<?= htmlspecialchars($rj['member_code']) ?>)</span>
                                </div>
                                <div class="d-flex align-items-center gap-1">
                                    <span class="text-muted me-1" style="font-size: 0.72rem;"><?= date('d M, H:i', strtotime($rj['created_at'])) ?></span>
                                    <button type="button" class="btn btn-sm p-0 text-dark" data-bs-toggle="modal" data-bs-target="#modalEditLog<?= $rj['id'] ?>" title="Edit Log" style="width: 24px; height: 24px; background: rgba(32,22,63,0.08); border-radius: 6px;">
                                        <i class="bi bi-pencil-square" style="font-size: 0.75rem;"></i>
                                    </button>
                                    <button type="button" class="btn btn-sm p-0 text-danger" data-bs-toggle="modal" data-bs-target="#modalHapusLog<?= $rj['id'] ?>" title="Hapus Log" style="width: 24px; height: 24px; background: rgba(220,53,69,0.12); border-radius: 6px;">
                                        <i class="bi bi-trash3-fill" style="font-size: 0.75rem;"></i>
                                    </button>
                                </div>
                            </div>
                            <div class="d-flex justify-content-between align-items-center mt-1">
                                <span class="text-danger small fw-semibold"><?= htmlspecialchars($rj['rejection_reason'] ?? 'Ditolak sistem') ?></span>
                                <span class="badge bg-white text-muted border" style="font-size: 0.68rem;">Petugas: <?= htmlspecialchars($rj['petugas_name']) ?></span>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="text-center text-muted my-auto py-4 small">Tidak ada log pemindaian yang ditolak.</div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Tabel Log Pemakaian Tiket Lengkap dengan Aksi Edit & Hapus -->
    <div class="card border-0 shadow-sm p-4 bg-white" style="border-radius: 18px;">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <h6 class="fw-bold mb-0" style="color: #20163F;">Semua Log Pemakaian & Validasi Tiket</h6>
            <form method="GET" action="riwayat_tiket.php" class="d-flex gap-2">
                <input type="text" name="q" class="form-control form-control-sm bg-light border-0" placeholder="Cari member / kode..." value="<?= htmlspecialchars($search) ?>">
                <select name="status" class="form-select form-select-sm bg-light border-0" onchange="this.form.submit()">
                    <option value="Semua" <?= ($filter_status === 'Semua') ? 'selected' : '' ?>>Semua status</option>
                    <option value="BERHASIL" <?= ($filter_status === 'BERHASIL') ? 'selected' : '' ?>>BERHASIL</option>
                    <option value="DITOLAK" <?= ($filter_status === 'DITOLAK') ? 'selected' : '' ?>>DITOLAK</option>
                </select>
            </form>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 text-nowrap small">
                <thead style="background-color: #F8F9FA; color: #858585;">
                    <tr>
                        <th class="py-3">KODE / WAKTU</th>
                        <th>MEMBER</th>
                        <th>TIKET TERPAKAI</th>
                        <th>STATUS</th>
                        <th>KETERANGAN</th>
                        <th>PETUGAS</th>
                        <th class="text-end">AKSI</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($ticket_logs) > 0): ?>
                        <?php foreach ($ticket_logs as $row): 
                            $is_ok = ($row['status'] === 'BERHASIL');
                        ?>
                        <tr>
                            <td class="py-2.5">
                                <div class="fw-bold text-primary"><?= htmlspecialchars($row['validation_code']) ?></div>
                                <div class="text-muted" style="font-size: 0.75rem;"><?= date('d M Y H:i', strtotime($row['created_at'])) ?></div>
                            </td>
                            <td>
                                <div class="fw-bold text-dark"><?= htmlspecialchars($row['member_name']) ?></div>
                                <div class="text-muted" style="font-size: 0.75rem;"><?= htmlspecialchars($row['member_code']) ?></div>
                            </td>
                            <td>
                                <span class="badge bg-light text-dark border"><?= (int)$row['used_tickets'] ?> tiket</span>
                            </td>
                            <td>
                                <span class="badge bg-<?= $is_ok ? 'success' : 'danger' ?> px-2.5 py-1">
                                    <?= htmlspecialchars($row['status']) ?>
                                </span>
                            </td>
                            <td class="text-muted">
                                <?= $is_ok ? '<span class="text-success">Valid masuk wahana</span>' : htmlspecialchars($row['rejection_reason'] ?? '-') ?>
                            </td>
                            <td class="text-muted"><?= htmlspecialchars($row['petugas_name']) ?></td>
                            <td class="text-end">
                                <div class="d-inline-flex gap-1">
                                    <button type="button" class="btn btn-sm p-1 text-dark" 
                                            data-bs-toggle="modal" data-bs-target="#modalEditLog<?= $row['id'] ?>" 
                                            title="Edit Log Tiket" style="background: rgba(32, 22, 63, 0.08); border-radius: 8px; width: 30px; height: 30px;">
                                        <i class="bi bi-pencil-square"></i>
                                    </button>
                                    <button type="button" class="btn btn-sm p-1 text-danger" 
                                            data-bs-toggle="modal" data-bs-target="#modalHapusLog<?= $row['id'] ?>" 
                                            title="Hapus Log Tiket" style="background: rgba(220, 53, 69, 0.1); border-radius: 8px; width: 30px; height: 30px;">
                                        <i class="bi bi-trash3-fill"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="7" class="text-center py-4 text-muted">Belum ada riwayat pemindaian tiket.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- KUMPULAN MODAL EDIT & HAPUS LOG TIKET -->
    <?php foreach ($ticket_logs as $row): ?>
        <!-- Modal Edit -->
        <div class="modal fade" id="modalEditLog<?= $row['id'] ?>" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content border-0 rounded-4">
                    <form action="../actions/proses_kelola_tiket.php" method="POST">
                        <input type="hidden" name="action" value="edit">
                        <input type="hidden" name="log_id" value="<?= $row['id'] ?>">

                        <div class="modal-header border-0 pb-0">
                            <div>
                                <h5 class="modal-title fw-bold mb-0" style="color: #20163F;">Edit Log Tiket</h5>
                                <small class="text-muted"><?= htmlspecialchars($row['validation_code']) ?> &middot; <?= htmlspecialchars($row['member_name']) ?></small>
                            </div>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body">
                            <div class="row g-3 mb-3">
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold">Status Validasi</label>
                                    <select name="status" class="form-select bg-light" required>
                                        <option value="BERHASIL" <?= ($row['status'] === 'BERHASIL') ? 'selected' : '' ?>>BERHASIL</option>
                                        <option value="DITOLAK" <?= ($row['status'] === 'DITOLAK') ? 'selected' : '' ?>>DITOLAK</option>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold">Jumlah Tiket Terpakai</label>
                                    <input type="number" name="used_tickets" class="form-control bg-light" min="0" value="<?= (int)$row['used_tickets'] ?>" required>
                                </div>
                            </div>
                            <div class="mb-2">
                                <label class="form-label small fw-semibold">Alasan Penolakan (Jika status DITOLAK)</label>
                                <input type="text" name="rejection_reason" class="form-control bg-light" value="<?= htmlspecialchars($row['rejection_reason'] ?? '') ?>" placeholder="Contoh: Kuota tiket sudah habis">
                            </div>
                            <div class="small text-muted mt-2">
                                <i class="bi bi-info-circle me-1"></i> Saldo tiket member akan otomatis disesuaikan jika jumlah tiket terpakai atau status berubah.
                            </div>
                        </div>
                        <div class="modal-footer border-0 pt-0">
                            <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Batal</button>
                            <button type="submit" class="btn fw-bold rounded-pill px-4" style="background-color: #20163F; color: #FFFFFF;">Simpan Perubahan</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Modal Hapus -->
        <div class="modal fade" id="modalHapusLog<?= $row['id'] ?>" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content border-0 rounded-4">
                    <form action="../actions/proses_kelola_tiket.php" method="POST">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="log_id" value="<?= $row['id'] ?>">

                        <div class="modal-header border-0 pb-0">
                            <h5 class="modal-title fw-bold text-danger"><i class="bi bi-exclamation-triangle-fill me-2"></i>Hapus Log Tiket</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body">
                            <p class="small text-muted mb-2">
                                Yakin ingin menghapus catatan validasi <b><?= htmlspecialchars($row['validation_code']) ?></b> milik <b><?= htmlspecialchars($row['member_name']) ?></b>?
                            </p>
                            <?php if ($row['status'] === 'BERHASIL' && (int)$row['used_tickets'] > 0): ?>
                                <div class="alert alert-warning py-2 px-3 small mb-0 border-0">
                                    <i class="bi bi-arrow-counterclockwise me-1"></i> Karena statusnya <b>BERHASIL</b>, penghapusan ini otomatis mengembalikan <b>+<?= (int)$row['used_tickets'] ?> tiket</b> ke saldo member.
                                </div>
                            <?php endif; ?>
                        </div>
                        <div class="modal-footer border-0 pt-2">
                            <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Batal</button>
                            <button type="submit" class="btn btn-danger fw-bold rounded-pill px-4">Ya, Hapus Log</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const ctx = document.getElementById('ticketBarChart');
    if (!ctx) return;

    const values = <?= json_encode($bar_values) ?>;
    const bgColors = values.map((_, idx) => idx === values.length - 1 ? '#20163F' : '#D6C8F7');

    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: <?= json_encode($bar_labels) ?>,
            datasets: [{
                label: 'Tiket Terpakai',
                data: values,
                backgroundColor: bgColors,
                borderRadius: { topLeft: 10, topRight: 10 },
                barThickness: 26
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
                x: { grid: { display: false }, border: { display: false } },
                y: { beginAtZero: true, ticks: { stepSize: 1 }, border: { display: false } }
            }
        }
    });
});
</script>

<?php require_once '../includes/footer.php'; ?>