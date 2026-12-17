<?php
// pages/data_member.php
require_once '../config/database.php';
require_once '../includes/header.php';
require_once '../includes/sidebar.php';

// Tangkap parameter pencarian dan filter dari URL (GET)
$search = isset($_GET['q']) ? trim($_GET['q']) : '';
$filter_paket = isset($_GET['paket']) ? $_GET['paket'] : 'Semua';
$filter_status = isset($_GET['status']) ? $_GET['status'] : 'Semua';

// Ambil daftar paket untuk dropdown/modal perpanjangan
$stmtPackages = $pdo->query("SELECT * FROM packages WHERE is_active = 1 ORDER BY price ASC");
$packages = $stmtPackages->fetchAll();

// Query dasar data member
$sql = "
    SELECT m.*, p.name as package_name, p.ticket_quota 
    FROM members m 
    JOIN packages p ON m.package_id = p.id 
    WHERE 1=1
";
$params = [];

if ($search !== '') {
    $sql .= " AND (m.parent_name LIKE ? OR m.member_id LIKE ? OR m.phone_number LIKE ? OR m.child_name LIKE ?)";
    $keyword = "%$search%";
    $params[] = $keyword;
    $params[] = $keyword;
    $params[] = $keyword;
    $params[] = $keyword;
}

if ($filter_paket !== 'Semua' && $filter_paket !== '') {
    $sql .= " AND p.name = ?";
    $params[] = $filter_paket;
}

$sql .= " ORDER BY m.created_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$raw_members = $stmt->fetchAll();

// Proses penentuan status dinamis dan filter status
$today = date('Y-m-d');
$members = [];

foreach ($raw_members as $row) {
    $status_text = 'Aktif';
    $status_color = 'success';

    if ($row['remaining_tickets'] <= 0) {
        $status_text = 'Kuota habis';
        $status_color = 'secondary';
    } elseif ($row['valid_until'] < $today) {
        $status_text = 'Kedaluwarsa';
        $status_color = 'danger';
    } else {
        $diff = strtotime($row['valid_until']) - strtotime($today);
        if ($diff >= 0 && $diff <= (7 * 24 * 60 * 60)) {
            $status_text = 'Segera berakhir';
            $status_color = 'warning';
        }
    }

    $row['calc_status'] = $status_text;
    $row['calc_color'] = $status_color;

    if ($filter_status === 'Semua' || $filter_status === $status_text) {
        $members[] = $row;
    }
}
?>

<div id="content">
    <!-- Header Halaman -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="fw-bold mb-1" style="color: #20163F;">Data Member</h3>
            <p class="text-muted mb-0">Database pelanggan, perpanjangan, edit, & kelola membership</p>
        </div>
        <a href="tambah_member.php" class="btn fw-bold px-3 py-2 shadow-sm" style="background-color: #F6CD46; color: #20163F; border-radius: 10px;">
            + Member baru
        </a>
    </div>

    <!-- Notifikasi Sukses / Error -->
    <?php if (isset($_SESSION['success_msg'])): ?>
        <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm rounded-3 mb-4" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i> <?= $_SESSION['success_msg']; unset($_SESSION['success_msg']); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php if (isset($_SESSION['error_msg'])): ?>
        <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm rounded-3 mb-4" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2"></i> <?= $_SESSION['error_msg']; unset($_SESSION['error_msg']); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- Bilah Pencarian & Filter -->
    <div class="card border-0 shadow-sm p-3 mb-4" style="border-radius: 16px;">
        <form method="GET" action="data_member.php" class="row g-3 align-items-center">
            <div class="col-md-4">
                <div class="input-group">
                    <span class="input-group-text bg-light border-0"><i class="bi bi-search text-muted"></i></span>
                    <input type="text" name="q" class="form-control bg-light border-0" placeholder="Cari nama, anak, ID, atau no. HP..." value="<?= htmlspecialchars($search) ?>">
                </div>
            </div>

            <div class="col-md-5">
                <div class="d-flex flex-wrap gap-1">
                    <?php 
                    $opsi_paket = ['Semua', 'VIP', 'VVIP', 'VVIP+'];
                    foreach ($opsi_paket as $op): 
                        $is_active_pill = ($filter_paket === $op);
                    ?>
                        <button type="submit" name="paket" value="<?= $op ?>" 
                            class="btn btn-sm rounded-pill px-3 fw-semibold <?= $is_active_pill ? 'text-white' : 'btn-light text-muted' ?>"
                            style="<?= $is_active_pill ? 'background-color: #20163F;' : '' ?>">
                            <?= $op ?>
                        </button>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="col-md-3">
                <select name="status" class="form-select bg-light border-0 fw-medium" onchange="this.form.submit()">
                    <option value="Semua" <?= ($filter_status === 'Semua') ? 'selected' : '' ?>>Semua status</option>
                    <option value="Aktif" <?= ($filter_status === 'Aktif') ? 'selected' : '' ?>>Aktif</option>
                    <option value="Segera berakhir" <?= ($filter_status === 'Segera berakhir') ? 'selected' : '' ?>>Segera berakhir</option>
                    <option value="Kuota habis" <?= ($filter_status === 'Kuota habis') ? 'selected' : '' ?>>Kuota habis</option>
                    <option value="Kedaluwarsa" <?= ($filter_status === 'Kedaluwarsa') ? 'selected' : '' ?>>Kedaluwarsa</option>
                </select>
            </div>
        </form>
    </div>

    <!-- Tabel Data Member -->
    <div class="card border-0 shadow-sm p-4" style="border-radius: 16px;">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 text-nowrap">
                <thead style="background-color: #F8F9FA; color: #858585; font-size: 0.85rem; letter-spacing: 0.5px;">
                    <tr>
                        <th class="py-3">MEMBER</th>
                        <th>NO. HP</th>
                        <th>PAKET</th>
                        <th>SISA TIKET</th>
                        <th>BERLAKU S.D.</th>
                        <th>STATUS</th>
                        <th class="text-end">AKSI & KARTU</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($members) > 0): ?>
                        <?php foreach ($members as $row): 
                            $inisial = strtoupper(substr($row['parent_name'], 0, 2));
                            $persen_tiket = ($row['ticket_quota'] > 0) ? min(100, round(($row['remaining_tickets'] / $row['ticket_quota']) * 100)) : 0;
                            $qr_url = !empty($row['qr_token']) ? "https://api.qrserver.com/v1/create-qr-code/?size=180x180&data=" . urlencode($row['qr_token']) : "";
                        ?>
                        <tr>
                            <td class="py-3">
                                <div class="d-flex align-items-center gap-3">
                                    <div class="rounded-circle d-flex justify-content-center align-items-center fw-bold text-white flex-shrink-0" style="width: 40px; height: 40px; background-color: #6A4BC4; font-size: 0.85rem;">
                                        <?= $inisial ?>
                                    </div>
                                    <div>
                                        <div class="fw-bold" style="color: #20163F;">
                                            <?= htmlspecialchars($row['parent_name']) ?>
                                            <?php if (!empty($row['child_name'])): ?>
                                                <span class="text-muted fw-normal small">(Anak: <?= htmlspecialchars($row['child_name']) ?>)</span>
                                            <?php endif; ?>
                                        </div>
                                        <div class="small fw-semibold" style="color: #A8A1C9;"><?= htmlspecialchars($row['member_id']) ?></div>
                                    </div>
                                </div>
                            </td>
                            <td class="text-muted fw-medium"><?= htmlspecialchars($row['phone_number']) ?></td>
                            <td><span class="badge bg-light text-dark border px-2 py-1"><?= htmlspecialchars($row['package_name']) ?></span></td>
                            <td style="width: 140px;">
                                <div class="d-flex justify-content-between small mb-1">
                                    <span class="fw-bold text-dark"><?= $row['remaining_tickets'] ?></span>
                                    <span class="text-muted">/ <?= $row['ticket_quota'] ?></span>
                                </div>
                                <div class="progress" style="height: 6px;">
                                    <div class="progress-bar bg-<?= $row['calc_color'] ?>" style="width: <?= $persen_tiket ?>%;"></div>
                                </div>
                            </td>
                            <td class="text-muted fw-medium"><?= date('d M Y', strtotime($row['valid_until'])) ?></td>
                            <td>
                                <span class="badge bg-<?= $row['calc_color'] ?>-subtle text-<?= $row['calc_color'] ?> border border-<?= $row['calc_color'] ?>-subtle px-3 py-2 rounded-pill">
                                    <?= $row['calc_status'] ?>
                                </span>
                            </td>
                            <td class="text-end">
                                <div class="d-inline-flex align-items-center gap-1">
                                    <!-- Tombol Perpanjang Paket -->
                                    <button type="button" class="btn btn-sm btn-outline-warning text-dark fw-semibold" 
                                            data-bs-toggle="modal" data-bs-target="#modalPerpanjang<?= $row['id'] ?>" title="Perpanjang Membership">
                                        <i class="bi bi-arrow-repeat"></i> Perpanjang
                                    </button>

                                    <!-- Tombol Lihat Kartu QR -->
                                    <button type="button" class="btn btn-sm text-primary" 
                                            data-bs-toggle="modal" data-bs-target="#modalQR<?= $row['id'] ?>" 
                                            title="Lihat Kartu QR" style="background: rgba(13, 110, 253, 0.1); border-radius: 8px;">
                                        <i class="bi bi-qr-code fw-bold"></i>
                                    </button>

                                    <!-- Tombol Edit Member -->
                                    <button type="button" class="btn btn-sm text-dark" 
                                            data-bs-toggle="modal" data-bs-target="#modalEditMember<?= $row['id'] ?>" 
                                            title="Edit Data Member" style="background: rgba(32, 22, 63, 0.08); border-radius: 8px;">
                                        <i class="bi bi-pencil-square"></i>
                                    </button>

                                    <!-- Tombol Hapus Member (Khusus Super Admin) -->
                                    <?php if ($_SESSION['role'] === 'super_admin'): ?>
                                    <button type="button" class="btn btn-sm text-danger" 
                                            data-bs-toggle="modal" data-bs-target="#modalHapusMember<?= $row['id'] ?>" 
                                            title="Hapus Member" style="background: rgba(220, 53, 69, 0.1); border-radius: 8px;">
                                        <i class="bi bi-trash3-fill"></i>
                                    </button>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>

                        <!-- MODAL 1: LIHAT KARTU QR -->
                        <div class="modal fade" id="modalQR<?= $row['id'] ?>" tabindex="-1" aria-hidden="true">
                            <div class="modal-dialog modal-dialog-centered modal-sm">
                                <div class="modal-content border-0 rounded-4 overflow-hidden">
                                    <div class="modal-header border-0 text-white" style="background-color: #20163F;">
                                        <h6 class="modal-title fw-bold">Kartu Digital <?= htmlspecialchars($row['package_name']) ?></h6>
                                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                    </div>
                                    <div class="modal-body text-center p-4">
                                        <h5 class="fw-bold mb-0"><?= htmlspecialchars($row['parent_name']) ?></h5>
                                        <div class="text-muted small mb-3"><?= htmlspecialchars($row['member_id']) ?></div>
                                        
                                        <?php if ($qr_url): ?>
                                            <div class="p-2 border rounded-3 d-inline-block mb-3 bg-white shadow-sm">
                                                <img src="<?= $qr_url ?>" alt="QR Code" class="img-fluid">
                                            </div>
                                        <?php else: ?>
                                            <div class="alert alert-warning small">Token QR belum dibuat. Silakan perpanjang paket untuk menerbitkan QR baru.</div>
                                        <?php endif; ?>

                                        <div class="d-flex justify-content-around bg-light p-2 rounded-3 small">
                                            <div><span class="text-muted d-block">Sisa Tiket</span><strong><?= $row['remaining_tickets'] ?></strong></div>
                                            <div><span class="text-muted d-block">Berlaku s.d.</span><strong><?= date('d M Y', strtotime($row['valid_until'])) ?></strong></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- MODAL 2: PERPANJANG MEMBERSHIP -->
                        <div class="modal fade" id="modalPerpanjang<?= $row['id'] ?>" tabindex="-1" aria-hidden="true">
                            <div class="modal-dialog modal-dialog-centered">
                                <div class="modal-content border-0 rounded-4">
                                    <form action="../actions/proses_perpanjang.php" method="POST">
                                        <div class="modal-header border-0 pb-0">
                                            <h5 class="modal-title fw-bold" style="color: #20163F;">Perpanjang Membership</h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                        </div>
                                        <div class="modal-body text-wrap">
                                            <input type="hidden" name="member_db_id" value="<?= $row['id'] ?>">
                                            
                                            <div class="p-3 bg-light rounded-3 mb-3">
                                                <div class="fw-bold text-dark"><?= htmlspecialchars($row['parent_name']) ?> (<?= htmlspecialchars($row['member_id']) ?>)</div>
                                                <div class="small text-muted">Sisa tiket saat ini: <b><?= $row['remaining_tickets'] ?> tiket</b> | Berakhir: <b><?= date('d M Y', strtotime($row['valid_until'])) ?></b></div>
                                            </div>

                                            <div class="mb-3">
                                                <label class="form-label small fw-semibold">Pilih Paket Perpanjangan</label>
                                                <select name="package_id" class="form-select" required>
                                                    <?php foreach ($packages as $pkg): ?>
                                                        <option value="<?= $pkg['id'] ?>" <?= ($pkg['id'] == $row['package_id']) ? 'selected' : '' ?>>
                                                            <?= htmlspecialchars($pkg['name']) ?> - Rp<?= number_format($pkg['price'], 0, ',', '.') ?> (<?= $pkg['ticket_quota'] ?> tiket / <?= $pkg['active_days'] ?> hari)
                                                        </option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>

                                            <div class="mb-3">
                                                <label class="form-label small fw-semibold">Aturan Sisa Tiket Lama</label>
                                                <select name="ticket_rule" class="form-select">
                                                    <option value="gabung">Digabung (Sisa tiket lama + kuota paket baru)</option>
                                                    <option value="hangus">Hangus (Reset sesuai kuota paket baru)</option>
                                                </select>
                                            </div>

                                            <div class="mb-3">
                                                <label class="form-label small fw-semibold">Metode Pembayaran</label>
                                                <select name="payment_method" class="form-select" required>
                                                    <option value="QRIS">QRIS</option>
                                                    <option value="Tunai">Tunai</option>
                                                    <option value="Transfer">Transfer</option>
                                                </select>
                                            </div>
                                        </div>
                                        <div class="modal-footer border-0 pt-0">
                                            <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Batal</button>
                                            <button type="submit" class="btn fw-bold rounded-pill px-4" style="background-color: #F6CD46; color: #20163F;">Proses Perpanjangan</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>

                        <!-- MODAL 3: EDIT DATA MEMBER -->
                        <div class="modal fade" id="modalEditMember<?= $row['id'] ?>" tabindex="-1" aria-hidden="true">
                            <div class="modal-dialog modal-dialog-centered">
                                <div class="modal-content border-0 rounded-4">
                                    <form action="../actions/proses_member.php" method="POST">
                                        <input type="hidden" name="action" value="edit">
                                        <input type="hidden" name="member_db_id" value="<?= $row['id'] ?>">

                                        <div class="modal-header border-0 pb-0">
                                            <div>
                                                <h5 class="modal-title fw-bold mb-0" style="color: #20163F;">Edit Data Member</h5>
                                                <small class="text-muted fw-semibold"><?= htmlspecialchars($row['member_id']) ?></small>
                                            </div>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                        </div>
                                        <div class="modal-body text-wrap">
                                            <div class="mb-3">
                                                <label class="form-label small fw-semibold">Nama Penanggung Jawab *</label>
                                                <input type="text" name="parent_name" class="form-control bg-light" value="<?= htmlspecialchars($row['parent_name']) ?>" required>
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label small fw-semibold">Nama Anak (Opsional)</label>
                                                <input type="text" name="child_name" class="form-control bg-light" value="<?= htmlspecialchars($row['child_name'] ?? '') ?>" placeholder="Nama anak yang bermain">
                                            </div>
                                            <div class="row g-3 mb-3">
                                                <div class="col-md-6">
                                                    <label class="form-label small fw-semibold">No. HP *</label>
                                                    <input type="text" name="phone_number" class="form-control bg-light" value="<?= htmlspecialchars($row['phone_number']) ?>" required>
                                                </div>
                                                <div class="col-md-6">
                                                    <label class="form-label small fw-semibold">Email (Opsional)</label>
                                                    <input type="email" name="email" class="form-control bg-light" value="<?= htmlspecialchars($row['email'] ?? '') ?>" placeholder="nama@email.com">
                                                </div>
                                            </div>

                                            <?php if ($_SESSION['role'] === 'super_admin'): ?>
                                            <div class="mb-2">
                                                <label class="form-label small fw-semibold">Masa Berlaku s.d. (Khusus Super Admin)</label>
                                                <input type="date" name="valid_until" class="form-control bg-light" value="<?= htmlspecialchars($row['valid_until']) ?>" required>
                                            </div>
                                            <?php endif; ?>
                                        </div>
                                        <div class="modal-footer border-0 pt-0">
                                            <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Batal</button>
                                            <button type="submit" class="btn fw-bold rounded-pill px-4" style="background-color: #20163F; color: #FFFFFF;">Simpan Perubahan</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>

                        <!-- MODAL 4: HAPUS DATA MEMBER (KHUSUS SUPER ADMIN) -->
                        <?php if ($_SESSION['role'] === 'super_admin'): ?>
                        <div class="modal fade" id="modalHapusMember<?= $row['id'] ?>" tabindex="-1" aria-hidden="true">
                            <div class="modal-dialog modal-dialog-centered">
                                <div class="modal-content border-0 rounded-4">
                                    <form action="../actions/proses_member.php" method="POST">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="member_db_id" value="<?= $row['id'] ?>">

                                        <div class="modal-header border-0 pb-0">
                                            <h5 class="modal-title fw-bold text-danger"><i class="bi bi-exclamation-triangle-fill me-2"></i>Hapus Member</h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                        </div>
                                        <div class="modal-body text-wrap">
                                            <p class="small text-muted mb-3">
                                                Anda akan menghapus permanen member <b><?= htmlspecialchars($row['parent_name']) ?> (<?= htmlspecialchars($row['member_id']) ?>)</b> beserta seluruh riwayat tiket dan transaksinya. Tindakan ini tidak dapat dibatalkan.
                                            </p>
                                            <div class="mb-2">
                                                <label class="form-label small fw-semibold">Alasan Penghapusan (Wajib tercatat di Audit Log) *</label>
                                                <input type="text" name="delete_reason" class="form-control bg-light" placeholder="Contoh: Data ganda / salah input pendaftaran" required>
                                            </div>
                                        </div>
                                        <div class="modal-footer border-0 pt-0">
                                            <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Batal</button>
                                            <button type="submit" class="btn btn-danger fw-bold rounded-pill px-4">Ya, Hapus Permanen</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                        <?php endif; ?>

                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" class="text-center py-5 text-muted">
                                <i class="bi bi-search fs-3 d-block mb-2 opacity-50"></i>
                                Tidak ada data member yang sesuai dengan filter pencarian.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <div class="mt-3 text-muted small">
            Menampilkan <b><?= count($members) ?></b> data member
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>