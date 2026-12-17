<?php
// pages/transaksi.php
require_once '../config/database.php';
require_once '../includes/header.php';
require_once '../includes/sidebar.php';

$search        = trim($_GET['q'] ?? '');
$status_filter = trim($_GET['status'] ?? '');
$method_filter = trim($_GET['method'] ?? '');

$where  = ["1=1"];
$params = [];

if ($search !== '') {
    $where[]  = "(t.transaction_code LIKE ? OR m.parent_name LIKE ? OR m.member_id LIKE ?)";
    $like     = "%{$search}%";
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

if ($status_filter !== '') {
    $where[]  = "t.status = ?";
    $params[] = $status_filter;
}

if ($method_filter !== '') {
    $where[]  = "t.payment_method LIKE ?";
    $params[] = "%{$method_filter}%";
}

$where_sql = implode(" AND ", $where);

$stmt = $pdo->prepare("
    SELECT t.*, 
           m.member_id AS member_code, 
           m.parent_name, 
           m.phone_number,
           p.name AS package_name, 
           p.ticket_quota,
           u.name AS cashier_name
    FROM transactions t
    JOIN members m ON t.member_id = m.id
    JOIN packages p ON t.package_id = p.id
    LEFT JOIN users u ON t.user_id = u.id
    WHERE {$where_sql}
    ORDER BY t.created_at DESC
");
$stmt->execute($params);
$transactions = $stmt->fetchAll();

// Statistik Ringkas
$total_lunas   = $pdo->query("SELECT COALESCE(SUM(total_amount), 0) FROM transactions WHERE status = 'LUNAS'")->fetchColumn();
$count_lunas   = $pdo->query("SELECT COUNT(*) FROM transactions WHERE status = 'LUNAS'")->fetchColumn();
$count_pending = $pdo->query("SELECT COUNT(*) FROM transactions WHERE status = 'MENUNGGU'")->fetchColumn();
?>

<style>
    .trx-stat-card {
        background: #FFFFFF;
        border: 1px solid #EFEBF7;
        border-radius: 18px;
        padding: 20px 22px;
        height: 100%;
        display: flex;
        align-items: center;
        justify-content: space-between;
    }
    .trx-stat-icon {
        width: 46px;
        height: 46px;
        border-radius: 14px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.25rem;
        flex-shrink: 0;
    }
    .trx-table th {
        font-size: 0.72rem;
        font-weight: 700;
        letter-spacing: 0.6px;
        color: #64748B;
        background-color: #F8FAFC;
        border-bottom: 1px solid #E2E8F0;
        padding: 13px 16px;
    }
    .trx-table td {
        padding: 14px 16px;
        border-bottom: 1px solid #F1F5F9;
        vertical-align: middle;
    }
    .btn-action-pill {
        height: 30px;
        padding: 0 12px;
        font-size: 0.76rem;
        font-weight: 600;
        border-radius: 999px;
        display: inline-flex;
        align-items: center;
        gap: 5px;
    }
    .btn-action-icon {
        width: 30px;
        height: 30px;
        border-radius: 9px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 0.85rem;
        text-decoration: none;
    }
</style>

<div id="content">
    <?php if (isset($_SESSION['trx_success'])): ?>
        <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm rounded-3 mb-4">
            <i class="bi bi-check-circle-fill me-2"></i> <?= $_SESSION['trx_success']; unset($_SESSION['trx_success']); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    <?php if (isset($_SESSION['trx_error'])): ?>
        <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm rounded-3 mb-4">
            <i class="bi bi-exclamation-triangle-fill me-2"></i> <?= $_SESSION['trx_error']; unset($_SESSION['trx_error']); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- Header Halaman -->
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h3 class="fw-bold mb-1" style="color: #20163F;">Riwayat Transaksi</h3>
            <p class="text-muted mb-0">Kelola pembayaran paket member, konfirmasi pelunasan, dan cetak struk resmi.</p>
        </div>
        <a href="tambah_member.php" class="btn fw-bold rounded-pill px-4 py-2 shadow-sm" style="background-color: #F6CD46; color: #20163F;">
            <i class="bi bi-plus-circle-fill me-1"></i> Transaksi / Member Baru
        </a>
    </div>

    <!-- 3 Kartu Ringkasan (Padding Proporsional & Ikon) -->
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="trx-stat-card shadow-sm">
                <div>
                    <div class="text-muted small fw-semibold mb-1">Total Pendapatan Lunas</div>
                    <h4 class="fw-bold mb-0" style="color: #20163F;">Rp<?= number_format($total_lunas, 0, ',', '.') ?></h4>
                </div>
                <div class="trx-stat-icon" style="background: rgba(106, 53, 232, 0.1); color: #6A35E8;">
                    <i class="bi bi-wallet2"></i>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-4">
            <div class="trx-stat-card shadow-sm">
                <div>
                    <div class="text-muted small fw-semibold mb-1">Transaksi Lunas</div>
                    <h4 class="fw-bold text-success mb-0"><?= $count_lunas ?> <span class="fs-6 fw-normal text-muted">transaksi</span></h4>
                </div>
                <div class="trx-stat-icon bg-success bg-opacity-10 text-success">
                    <i class="bi bi-check-circle-fill"></i>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-4">
            <div class="trx-stat-card shadow-sm">
                <div>
                    <div class="text-muted small fw-semibold mb-1">Menunggu Pembayaran</div>
                    <h4 class="fw-bold text-warning mb-0"><?= $count_pending ?> <span class="fs-6 fw-normal text-muted">transaksi</span></h4>
                </div>
                <div class="trx-stat-icon bg-warning bg-opacity-20 text-dark">
                    <i class="bi bi-hourglass-split"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Bar Filter & Pencarian -->
    <div class="card border-0 shadow-sm p-3 mb-4 bg-white" style="border-radius: 18px;">
        <form method="GET" action="transaksi.php" class="row g-2 align-items-center">
            <div class="col-md-5">
                <div class="input-group">
                    <span class="input-group-text bg-light border-0"><i class="bi bi-search text-muted"></i></span>
                    <input type="text" name="q" class="form-control bg-light border-0" placeholder="Cari kode transaksi, nama member, atau ID..." value="<?= htmlspecialchars($search) ?>">
                </div>
            </div>
            <div class="col-6 col-md-3">
                <select name="status" class="form-select bg-light border-0">
                    <option value="">Semua Status</option>
                    <option value="LUNAS" <?= ($status_filter === 'LUNAS') ? 'selected' : '' ?>>LUNAS</option>
                    <option value="MENUNGGU" <?= ($status_filter === 'MENUNGGU') ? 'selected' : '' ?>>MENUNGGU</option>
                    <option value="BATAL" <?= ($status_filter === 'BATAL') ? 'selected' : '' ?>>BATAL</option>
                </select>
            </div>
            <div class="col-6 col-md-2">
                <select name="method" class="form-select bg-light border-0">
                    <option value="">Semua Metode</option>
                    <option value="Tunai" <?= ($method_filter === 'Tunai') ? 'selected' : '' ?>>Tunai</option>
                    <option value="QRIS" <?= ($method_filter === 'QRIS') ? 'selected' : '' ?>>QRIS</option>
                    <option value="Transfer" <?= ($method_filter === 'Transfer') ? 'selected' : '' ?>>Transfer</option>
                </select>
            </div>
            <div class="col-md-2 d-flex gap-1">
                <button type="submit" class="btn w-100 fw-bold rounded-3" style="background-color: #20163F; color: #F6CD46;">Filter</button>
                <?php if ($search !== '' || $status_filter !== '' || $method_filter !== ''): ?>
                    <a href="transaksi.php" class="btn btn-light border rounded-3" title="Reset Filter"><i class="bi bi-x-lg"></i></a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <!-- Tabel Data Transaksi -->
    <div class="card border-0 shadow-sm bg-white overflow-hidden" style="border-radius: 20px;">
        <div class="table-responsive">
            <table class="table table-hover trx-table mb-0 text-nowrap small">
                <thead>
                    <tr>
                        <th>KODE TRANSAKSI</th>
                        <th>MEMBER</th>
                        <th>PAKET</th>
                        <th>METODE</th>
                        <th>TOTAL</th>
                        <th>STATUS</th>
                        <th class="text-end">AKSI</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($transactions) > 0): ?>
                        <?php foreach ($transactions as $trx): 
                            $st_badge = ($trx['status'] === 'LUNAS') ? 'success' : (($trx['status'] === 'MENUNGGU') ? 'warning text-dark' : 'danger');
                        ?>
                        <tr>
                            <td>
                                <div class="fw-bold text-primary"><?= htmlspecialchars($trx['transaction_code']) ?></div>
                                <div class="text-muted" style="font-size: 0.72rem;"><?= date('d M Y, H:i', strtotime($trx['created_at'])) ?> WIB</div>
                            </td>
                            <td>
                                <div class="fw-bold text-dark"><?= htmlspecialchars($trx['parent_name']) ?></div>
                                <div class="text-muted" style="font-size: 0.72rem;"><?= htmlspecialchars($trx['member_code']) ?></div>
                            </td>
                            <td>
                                <span class="badge bg-light text-dark border fw-semibold"><?= htmlspecialchars($trx['package_name']) ?></span>
                                <span class="text-muted ms-1" style="font-size: 0.72rem;">(+<?= (int)$trx['ticket_quota'] ?> tiket)</span>
                            </td>
                            <td class="text-muted fw-medium"><?= htmlspecialchars($trx['payment_method']) ?></td>
                            <td class="fw-bold text-dark">Rp<?= number_format($trx['total_amount'], 0, ',', '.') ?></td>
                            <td>
                                <span class="badge bg-<?= $st_badge ?> rounded-pill px-3 py-1"><?= htmlspecialchars($trx['status']) ?></span>
                            </td>
                            <td class="text-end">
                                <div class="d-inline-flex align-items-center gap-1.5">
                                    <?php if ($trx['status'] === 'MENUNGGU'): ?>
                                        <form action="../actions/proses_konfirmasi.php" method="POST" class="d-inline" onsubmit="return confirm('Konfirmasi pelunasan transaksi <?= htmlspecialchars($trx['transaction_code']) ?>?');">
                                            <input type="hidden" name="transaction_id" value="<?= $trx['id'] ?>">
                                            <button type="submit" class="btn btn-success btn-action-pill">
                                                <i class="bi bi-check-lg"></i> Lunas
                                            </button>
                                        </form>
                                    <?php endif; ?>

                                    <a href="struk.php?id=<?= $trx['id'] ?>" class="btn btn-action-pill text-decoration-none" style="background-color: #20163F; color: #F6CD46;" title="Cetak atau Kirim Struk">
                                        <i class="bi bi-receipt"></i> Struk
                                    </a>

                                    <button type="button" class="btn btn-light border btn-action-pill text-dark"
                                            data-bs-toggle="modal" data-bs-target="#modalDetailTrx<?= $trx['id'] ?>">
                                        <i class="bi bi-eye"></i> Detail
                                    </button>

                                    <a href="kartu_member.php?q=<?= urlencode($trx['member_code']) ?>" class="btn-action-icon text-primary" style="background: rgba(106,53,232,0.1);" title="Buka Kartu QR Member">
                                        <i class="bi bi-qr-code"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" class="text-center py-5 text-muted">Tidak ada data transaksi yang ditemukan.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Modal Detail Transaksi -->
    <?php foreach ($transactions as $trx): ?>
    <div class="modal fade" id="modalDetailTrx<?= $trx['id'] ?>" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-sm">
            <div class="modal-content border-0 rounded-4">
                <div class="modal-header border-0 pb-0">
                    <div>
                        <h6 class="modal-title fw-bold mb-0" style="color: #20163F;">Rincian Transaksi</h6>
                        <small class="text-primary fw-bold"><?= htmlspecialchars($trx['transaction_code']) ?></small>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body small">
                    <div class="p-3 rounded-3 bg-light d-flex flex-column gap-2">
                        <div class="d-flex justify-content-between">
                            <span class="text-muted">Member</span>
                            <span class="fw-bold text-dark"><?= htmlspecialchars($trx['parent_name']) ?></span>
                        </div>
                        <div class="d-flex justify-content-between">
                            <span class="text-muted">ID Kartu</span>
                            <span class="fw-semibold"><?= htmlspecialchars($trx['member_code']) ?></span>
                        </div>
                        <div class="d-flex justify-content-between">
                            <span class="text-muted">Paket</span>
                            <span class="fw-bold"><?= htmlspecialchars($trx['package_name']) ?> (<?= (int)$trx['ticket_quota'] ?> tiket)</span>
                        </div>
                        <div class="d-flex justify-content-between">
                            <span class="text-muted">Metode</span>
                            <span><?= htmlspecialchars($trx['payment_method']) ?></span>
                        </div>
                        <div class="d-flex justify-content-between">
                            <span class="text-muted">Kasir</span>
                            <span><?= htmlspecialchars($trx['cashier_name'] ?? 'Admin Kasir') ?></span>
                        </div>
                        <div class="d-flex justify-content-between">
                            <span class="text-muted">Waktu</span>
                            <span><?= date('d M Y, H:i', strtotime($trx['created_at'])) ?></span>
                        </div>
                        <hr class="my-1">
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="text-muted fw-semibold">Total Bayar</span>
                            <span class="fw-bold fs-6 text-dark">Rp<?= number_format($trx['total_amount'], 0, ',', '.') ?></span>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <a href="struk.php?id=<?= $trx['id'] ?>" class="btn btn-sm fw-bold w-100 rounded-pill py-2" style="background-color: #20163F; color: #F6CD46;">
                        <i class="bi bi-printer me-1"></i> Buka & Cetak Struk
                    </a>
                </div>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<?php require_once '../includes/footer.php'; ?>