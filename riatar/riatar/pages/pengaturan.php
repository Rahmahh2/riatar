<?php
// pages/pengaturan.php
require_once '../config/database.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION['user_id'])) {
    header("Location: auth/login.php");
    exit;
}
if ($_SESSION['role'] !== 'super_admin') {
    echo "<script>alert('Akses Ditolak! Hanya Super Admin yang dapat membuka Pengaturan.'); window.location.href='dashboard.php';</script>";
    exit;
}

// Ambil Riwayat Audit Log
$audit_logs = $pdo->query("
    SELECT a.*, u.name AS admin_name, u.username AS admin_username, u.role AS admin_role
    FROM audit_logs a 
    JOIN users u ON a.user_id = u.id 
    ORDER BY a.created_at DESC LIMIT 25
")->fetchAll();

// Fitur Ekspor Excel untuk Audit Log
if (isset($_GET['export']) && $_GET['export'] === 'audit_excel') {
    header("Content-Type: application/vnd.ms-excel");
    header("Content-Disposition: attachment; filename=Audit_Log_Riatar_" . date('Ymd_His') . ".xls");
    echo "<h3>Jejak Audit Log - Playground Riatar Palembang</h3>";
    echo "<table border='1'>
            <thead>
                <tr style='background-color:#20163F; color:#FFFFFF;'>
                    <th>Waktu</th>
                    <th>Admin</th>
                    <th>Peran</th>
                    <th>Aktivitas</th>
                    <th>Alasan</th>
                </tr>
            </thead>
            <tbody>";
    foreach ($audit_logs as $al) {
        $role_lbl = ucwords(str_replace('_', ' ', $al['admin_role']));
        echo "<tr>
                <td>{$al['created_at']}</td>
                <td>{$al['admin_name']} ({$al['admin_username']})</td>
                <td>{$role_lbl}</td>
                <td>{$al['action']}</td>
                <td>{$al['reason']}</td>
              </tr>";
    }
    echo "</tbody></table>";
    exit;
}

require_once '../includes/header.php';
require_once '../includes/sidebar.php';

// 1. Ambil Profil Usaha dari tabel settings
$settings = $pdo->query("SELECT setting_key, setting_value FROM settings")->fetchAll(PDO::FETCH_KEY_PAIR);

// 2. Ambil Daftar Akun Pegawai
$users = $pdo->query("SELECT * FROM users ORDER BY role ASC, name ASC")->fetchAll();

// 3. Ambil Daftar Paket Membership
$packages = $pdo->query("SELECT * FROM packages ORDER BY price ASC")->fetchAll();

// 4. Ambil Daftar Member untuk Koreksi Saldo Tiket
$members_list = $pdo->query("SELECT id, member_id, parent_name, remaining_tickets FROM members ORDER BY parent_name ASC")->fetchAll();
?>

<div id="content">
    <div class="mb-4">
        <div class="d-flex align-items-center gap-2 mb-1">
            <h3 class="fw-bold mb-0" style="color: #20163F;">Pengaturan</h3>
            <span class="badge bg-danger rounded-pill px-2">Khusus Super Admin</span>
        </div>
        <p class="text-muted mb-0">Profil usaha, akun admin, paket, koreksi tiket, audit log, dan backup database.</p>
    </div>

    <!-- Notifikasi Sukses / Error -->
    <?php if (isset($_SESSION['set_success'])): ?>
        <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm rounded-3 mb-4" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i> <?= $_SESSION['set_success']; unset($_SESSION['set_success']); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php if (isset($_SESSION['set_error'])): ?>
        <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm rounded-3 mb-4" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2"></i> <?= $_SESSION['set_error']; unset($_SESSION['set_error']); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- Navigasi Jangkar -->
    <div class="card border-0 shadow-sm p-3 mb-4 rounded-4 bg-white">
        <div class="d-flex flex-wrap gap-3 small fw-semibold">
            <a href="#profil" class="text-decoration-none text-primary">Profil usaha</a>
            <a href="#akun" class="text-decoration-none text-muted">Akun admin & peran</a>
            <a href="#paket" class="text-decoration-none text-muted">Paket membership</a>
            <a href="#koreksi" class="text-decoration-none text-muted">Koreksi tiket</a>
            <a href="#audit" class="text-decoration-none text-muted">Audit log</a>
            <a href="#backup" class="text-decoration-none text-muted">Backup database</a>
        </div>
    </div>

    <div class="row g-4">
        <!-- KOLOM KIRI -->
        <div class="col-lg-8">
            
            <!-- 1. Profil Usaha -->
            <div id="profil" class="card border-0 shadow-sm p-4 rounded-4 mb-4 bg-white">
                <h5 class="fw-bold mb-1" style="color: #20163F;">Profil usaha</h5>
                <p class="text-muted small mb-4">Tampil di kartu member dan bukti transaksi.</p>
                
                <form action="../actions/proses_pengaturan.php" method="POST">
                    <input type="hidden" name="action" value="update_profil">
                    <div class="row g-3">
                        <div class="col-md-2 text-center">
                            <div class="bg-warning text-dark fw-bold rounded d-inline-flex justify-content-center align-items-center fs-3 shadow-sm" style="width: 64px; height: 64px;">R</div>
                            <div class="small mt-2 text-muted" style="font-size: 0.7rem;">Logo Utama</div>
                        </div>
                        <div class="col-md-10">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold">Nama usaha</label>
                                    <input type="text" name="business_name" class="form-control bg-light" value="<?= htmlspecialchars($settings['business_name'] ?? 'Playground Riatar Palembang') ?>" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold">Kontak</label>
                                    <input type="text" name="business_phone" class="form-control bg-light" value="<?= htmlspecialchars($settings['business_phone'] ?? '0821-8474-3266') ?>" required>
                                </div>
                                <div class="col-12">
                                    <label class="form-label small fw-semibold">Alamat</label>
                                    <input type="text" name="business_address" class="form-control bg-light" value="<?= htmlspecialchars($settings['business_address'] ?? 'Jl. Ponorogo 1, Lrg. Mawar 2, Angkatan 66') ?>" required>
                                </div>
                                <div class="col-12">
                                    <label class="form-label small fw-semibold">Catatan di bukti transaksi</label>
                                    <input type="text" name="receipt_note" class="form-control bg-light" value="<?= htmlspecialchars($settings['receipt_note'] ?? 'Terima kasih sudah bermain di Playground Riatar!') ?>" required>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="text-end mt-3">
                        <button type="submit" class="btn btn-dark btn-sm px-4 rounded-pill fw-semibold">Simpan profil</button>
                    </div>
                </form>
            </div>

            <!-- 2. Akun Admin dan Peran -->
            <div id="akun" class="card border-0 shadow-sm p-4 rounded-4 mb-4 bg-white">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <h5 class="fw-bold mb-0" style="color: #20163F;">Akun admin dan peran</h5>
                    <button type="button" class="btn btn-sm fw-bold rounded-pill px-3" data-bs-toggle="modal" data-bs-target="#modalTambahAkun" style="background-color: #F6CD46; color: #20163F;">
                        + Tambah akun
                    </button>
                </div>
                <p class="text-muted small mb-3">Password disimpan terenkripsi (hash), tidak pernah terlihat.</p>
                
                <div class="table-responsive mb-4">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="small text-muted" style="background-color: #F8F9FA;">
                            <tr>
                                <th class="py-2">NAMA</th>
                                <th>USERNAME</th>
                                <th>PERAN</th>
                                <th>STATUS</th>
                                <th class="text-end">AKSI</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($users as $u): ?>
                            <tr>
                                <td class="fw-bold text-dark"><?= htmlspecialchars($u['name']) ?></td>
                                <td class="text-muted"><?= htmlspecialchars($u['username']) ?></td>
                                <td><span class="badge bg-light text-dark border"><?= ucwords(str_replace('_', ' ', $u['role'])) ?></span></td>
                                <td>
                                    <?php if ($u['is_active']): ?>
                                        <span class="text-success small fw-bold"><i class="bi bi-check-circle-fill me-1"></i> Aktif</span>
                                    <?php else: ?>
                                        <span class="text-danger small fw-bold"><i class="bi bi-x-circle-fill me-1"></i> Nonaktif</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end">
                                    <button type="button" class="btn btn-sm text-primary fw-semibold p-1" data-bs-toggle="modal" data-bs-target="#modalEditAkun<?= $u['id'] ?>">Ubah</button>
                                    
                                    <?php if ($u['id'] !== $_SESSION['user_id']): ?>
                                        <form action="../actions/proses_pengaturan.php" method="POST" class="d-inline" onsubmit="return confirm('Ubah status keaktifan akun <?= htmlspecialchars($u['name']) ?>?');">
                                            <input type="hidden" name="action" value="toggle_user">
                                            <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                                            <input type="hidden" name="target_status" value="<?= $u['is_active'] ? 0 : 1 ?>">
                                            <input type="hidden" name="reason" value="<?= $u['is_active'] ? 'Penonaktifan akun staf' : 'Pengaktifan kembali akun staf' ?>">
                                            <button type="submit" class="btn btn-sm <?= $u['is_active'] ? 'text-danger' : 'text-success' ?> fw-semibold p-1">
                                                <?= $u['is_active'] ? 'Nonaktifkan' : 'Aktifkan' ?>
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Tabel Matriks Hak Akses per Peran -->
                <h6 class="fw-bold small text-muted mb-2">Hak akses per peran</h6>
                <div class="table-responsive">
                    <table class="table table-sm table-bordered small text-center mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="text-start">Fitur</th>
                                <th>Super Admin</th>
                                <th>Admin/Kasir</th>
                                <th>Petugas Pintu</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr><td class="text-start">Pendaftaran dan pembayaran</td><td class="text-success fw-bold">Ya</td><td class="text-success fw-bold">Ya</td><td class="text-muted">Tidak</td></tr>
                            <tr><td class="text-start">Scan QR dan gunakan tiket</td><td class="text-success fw-bold">Ya</td><td class="text-success fw-bold">Ya</td><td class="text-success fw-bold">Ya</td></tr>
                            <tr><td class="text-start">Ubah paket, harga, kuota</td><td class="text-success fw-bold">Ya</td><td class="text-muted">Tidak</td><td class="text-muted">Tidak</td></tr>
                            <tr><td class="text-start">Refund dan koreksi saldo</td><td class="text-success fw-bold">Ya</td><td class="text-muted">Tidak</td><td class="text-muted">Tidak</td></tr>
                            <tr><td class="text-start">Pengaturan & Backup</td><td class="text-success fw-bold">Ya</td><td class="text-muted">Tidak</td><td class="text-muted">Tidak</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- 3. Paket Membership -->
            <div id="paket" class="card border-0 shadow-sm p-4 rounded-4 mb-4 bg-white">
                <h5 class="fw-bold mb-1" style="color: #20163F;">Paket membership</h5>
                <p class="text-muted small mb-4">Perubahan harga atau kuota tidak mengubah transaksi lama. Setiap perubahan tercatat di audit log.</p>
                
                <form action="../actions/proses_pengaturan.php" method="POST">
                    <input type="hidden" name="action" value="update_packages">
                    <div class="row g-3 mb-3">
                        <?php foreach ($packages as $pkg): ?>
                        <div class="col-md-4">
                            <input type="hidden" name="pkg_id[]" value="<?= $pkg['id'] ?>">
                            <div class="border rounded-4 p-3 h-100 bg-light">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <span class="fw-bold" style="color: #20163F;"><?= htmlspecialchars($pkg['name']) ?></span>
                                    <div class="form-check form-switch m-0">
                                        <input class="form-check-input" type="checkbox" name="is_active[<?= $pkg['id'] ?>]" value="1" <?= $pkg['is_active'] ? 'checked' : '' ?>>
                                    </div>
                                </div>
                                <div class="mb-2">
                                    <label class="form-label text-muted mb-0" style="font-size: 0.7rem;">Harga (Rp)</label>
                                    <input type="number" name="price[<?= $pkg['id'] ?>]" class="form-control form-control-sm fw-bold" value="<?= (int)$pkg['price'] ?>" required>
                                </div>
                                <div class="row g-2">
                                    <div class="col-6">
                                        <label class="form-label text-muted mb-0" style="font-size: 0.7rem;">Kuota (tiket)</label>
                                        <input type="number" name="ticket_quota[<?= $pkg['id'] ?>]" class="form-control form-control-sm" value="<?= $pkg['ticket_quota'] ?>" required>
                                    </div>
                                    <div class="col-6">
                                        <label class="form-label text-muted mb-0" style="font-size: 0.7rem;">Masa aktif (hari)</label>
                                        <input type="number" name="active_days[<?= $pkg['id'] ?>]" class="form-control form-control-sm" value="<?= $pkg['active_days'] ?>" required>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <div class="row g-2 align-items-center">
                        <div class="col-md-8">
                            <input type="text" name="package_reason" class="form-control form-control-sm bg-light" placeholder="Alasan perubahan paket (wajib dicatat di audit log)..." required>
                        </div>
                        <div class="col-md-4 text-end">
                            <button type="submit" class="btn btn-dark btn-sm w-100 rounded-pill fw-semibold py-2">Simpan paket</button>
                        </div>
                    </div>
                </form>
            </div>

            <!-- 4. Audit Log Live dengan Kolom Aksi -->
            <div id="audit" class="card border-0 shadow-sm p-4 rounded-4 bg-white">
                <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
                    <div>
                        <h5 class="fw-bold mb-1" style="color: #20163F;">Audit log</h5>
                        <p class="text-muted small mb-0">Jejak perubahan penting: pembatalan transaksi, koreksi saldo, dan perubahan paket.</p>
                    </div>
                    <div class="d-flex gap-2">
                        <a href="?export=audit_excel" class="btn btn-sm btn-outline-success fw-semibold rounded-pill px-3">
                            <i class="bi bi-file-earmark-excel me-1"></i> Ekspor
                        </a>
                        <button type="button" class="btn btn-sm btn-outline-danger fw-semibold rounded-pill px-3" data-bs-toggle="modal" data-bs-target="#modalClearAudit">
                            <i class="bi bi-trash3 me-1"></i> Bersihkan Log
                        </button>
                    </div>
                </div>
                
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 small">
                        <thead class="text-muted" style="background-color: #F8F9FA;">
                            <tr>
                                <th class="py-2">WAKTU</th>
                                <th>ADMIN</th>
                                <th>AKTIVITAS</th>
                                <th>ALASAN</th>
                                <th class="text-end">AKSI</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (count($audit_logs) > 0): ?>
                                <?php foreach ($audit_logs as $log): ?>
                                <tr>
                                    <td class="text-muted text-nowrap"><?= date('d M H:i', strtotime($log['created_at'])) ?></td>
                                    <td class="fw-semibold text-dark"><?= htmlspecialchars($log['admin_name']) ?></td>
                                    <td class="fw-bold text-primary"><?= htmlspecialchars($log['action']) ?></td>
                                    <td class="text-muted"><?= htmlspecialchars($log['reason']) ?></td>
                                    <td class="text-end text-nowrap">
                                        <div class="d-inline-flex align-items-center gap-1">
                                            <button type="button" class="btn btn-sm p-1 text-dark" 
                                                    data-bs-toggle="modal" data-bs-target="#modalDetailAudit<?= $log['id'] ?>" 
                                                    title="Lihat Detail Log" style="background: rgba(32, 22, 63, 0.08); border-radius: 6px; width: 28px; height: 28px;">
                                                <i class="bi bi-eye-fill"></i>
                                            </button>
                                            <form action="../actions/proses_pengaturan.php" method="POST" class="d-inline" onsubmit="return confirm('Hapus catatan audit log ini?');">
                                                <input type="hidden" name="action" value="delete_audit">
                                                <input type="hidden" name="audit_id" value="<?= $log['id'] ?>">
                                                <button type="submit" class="btn btn-sm p-1 text-danger" 
                                                        title="Hapus Log" style="background: rgba(220, 53, 69, 0.1); border-radius: 6px; width: 28px; height: 28px;">
                                                    <i class="bi bi-trash3-fill"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5" class="text-center py-4 text-muted">Belum ada catatan aktivitas di audit log.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        </div>

        <!-- KOLOM KANAN -->
        <div class="col-lg-4">
            
            <!-- Koreksi Saldo Tiket Manual -->
            <div id="koreksi" class="card border-0 shadow-sm p-4 rounded-4 mb-4 bg-white">
                <h5 class="fw-bold mb-1" style="color: #20163F;">Koreksi saldo tiket</h5>
                <p class="text-muted small mb-3">Gunakan jika terjadi kesalahan pemindaian di pintu masuk. Tercatat otomatis di audit log.</p>
                
                <form action="../actions/proses_pengaturan.php" method="POST">
                    <input type="hidden" name="action" value="koreksi_tiket">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Pilih Member</label>
                        <select name="member_id" class="form-select form-select-sm bg-light" required>
                            <option value="">-- Pilih Member --</option>
                            <?php foreach ($members_list as $m): ?>
                                <option value="<?= $m['id'] ?>"><?= htmlspecialchars($m['member_id']) ?> - <?= htmlspecialchars($m['parent_name']) ?> (Sisa: <?= $m['remaining_tickets'] ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Penyesuaian Tiket (+/-)</label>
                        <input type="number" name="adjustment" class="form-control form-control-sm bg-light" placeholder="Contoh: 1 atau -1" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Alasan Koreksi (Wajib)</label>
                        <input type="text" name="reason" class="form-control form-control-sm bg-light" placeholder="Contoh: Salah scan di pintu" required>
                    </div>
                    <button type="submit" class="btn btn-outline-dark btn-sm w-100 fw-bold rounded-pill py-2">Terapkan Koreksi</button>
                </form>
            </div>

            <!-- Backup Database -->
            <div id="backup" class="card border-0 shadow-sm p-4 rounded-4" style="background-color: #F8F9FA;">
                <h5 class="fw-bold mb-1" style="color: #20163F;">Backup database</h5>
                <p class="text-muted small mb-3">Ekspor seluruh struktur dan data transaksi `db_riatar` ke file `.sql`.</p>
                
                <div class="d-grid gap-2 mb-3">
                    <a href="../actions/backup_db.php" class="btn btn-warning fw-bold py-2">
                        <i class="bi bi-cloud-arrow-down-fill me-2"></i> Backup sekarang (.sql)
                    </a>
                </div>

                <div class="p-3 bg-white rounded-3 border small text-muted">
                    <i class="bi bi-shield-check text-success me-1"></i> File backup mencakup seluruh tabel operasional (`members`, `transactions`, `ticket_logs`, `rewards`, dan `audit_logs`). Simpan file `.sql` di penyimpanan eksternal secara berkala.
                </div>
            </div>

        </div>
    </div>

    <!-- KUMPULAN MODAL EDIT AKUN -->
    <?php foreach ($users as $u): ?>
    <div class="modal fade" id="modalEditAkun<?= $u['id'] ?>" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 rounded-4">
                <form action="../actions/proses_pengaturan.php" method="POST">
                    <input type="hidden" name="action" value="edit_user">
                    <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                    <div class="modal-header border-0 pb-0">
                        <h5 class="modal-title fw-bold">Ubah Akun: <?= htmlspecialchars($u['username']) ?></h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Nama Lengkap</label>
                            <input type="text" name="name" class="form-control bg-light" value="<?= htmlspecialchars($u['name']) ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Peran (Role)</label>
                            <select name="role" class="form-select bg-light">
                                <option value="super_admin" <?= ($u['role'] == 'super_admin') ? 'selected' : '' ?>>Super Admin</option>
                                <option value="admin_kasir" <?= ($u['role'] == 'admin_kasir') ? 'selected' : '' ?>>Admin / Kasir</option>
                                <option value="petugas_pintu" <?= ($u['role'] == 'petugas_pintu') ? 'selected' : '' ?>>Petugas Pintu</option>
                            </select>
                        </div>
                        <div class="mb-2">
                            <label class="form-label small fw-semibold">Password Baru (Kosongkan jika tidak diubah)</label>
                            <input type="password" name="new_password" class="form-control bg-light" placeholder="Masukkan password baru...">
                        </div>
                    </div>
                    <div class="modal-footer border-0 pt-0">
                        <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-dark rounded-pill px-4">Simpan Perubahan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <?php endforeach; ?>

    <!-- KUMPULAN MODAL DETAIL AUDIT LOG -->
    <?php foreach ($audit_logs as $log): ?>
    <div class="modal fade" id="modalDetailAudit<?= $log['id'] ?>" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 rounded-4">
                <div class="modal-header border-0 pb-0">
                    <div>
                        <h5 class="modal-title fw-bold mb-0" style="color: #20163F;">Rincian Jejak Audit</h5>
                        <small class="text-muted">ID Log #<?= $log['id'] ?></small>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="bg-light p-3 rounded-3 small">
                        <div class="d-flex justify-content-between py-2 border-bottom">
                            <span class="text-muted">Waktu Kejadian</span>
                            <span class="fw-bold text-dark"><?= date('d F Y, H:i:s', strtotime($log['created_at'])) ?> WIB</span>
                        </div>
                        <div class="d-flex justify-content-between py-2 border-bottom">
                            <span class="text-muted">Admin Pelaku</span>
                            <span class="fw-bold text-dark"><?= htmlspecialchars($log['admin_name']) ?> (@<?= htmlspecialchars($log['admin_username']) ?>)</span>
                        </div>
                        <div class="d-flex justify-content-between py-2 border-bottom">
                            <span class="text-muted">Peran</span>
                            <span class="badge bg-white text-dark border"><?= ucwords(str_replace('_', ' ', $log['admin_role'])) ?></span>
                        </div>
                        <div class="py-2 border-bottom">
                            <div class="text-muted mb-1">Aktivitas Tercatat</div>
                            <div class="fw-bold text-primary"><?= htmlspecialchars($log['action']) ?></div>
                        </div>
                        <div class="pt-2">
                            <div class="text-muted mb-1">Alasan / Keterangan</div>
                            <div class="text-dark"><?= htmlspecialchars($log['reason']) ?></div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-dark btn-sm rounded-pill px-4" data-bs-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>
    <?php endforeach; ?>

    <!-- MODAL BERSIHKAN SELURUH AUDIT LOG -->
    <div class="modal fade" id="modalClearAudit" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 rounded-4">
                <form action="../actions/proses_pengaturan.php" method="POST">
                    <input type="hidden" name="action" value="clear_audit">
                    <div class="modal-header border-0 pb-0">
                        <h5 class="modal-title fw-bold text-danger"><i class="bi bi-exclamation-triangle-fill me-2"></i>Bersihkan Audit Log</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <p class="small text-muted mb-3">
                            Tindakan ini akan menghapus seluruh riwayat audit log lama. Disarankan untuk menekan tombol <b>Ekspor</b> terlebih dahulu sebagai arsip sebelum membersihkan log.
                        </p>
                        <div class="mb-2">
                            <label class="form-label small fw-semibold">Alasan Pembersihan Log *</label>
                            <input type="text" name="clear_reason" class="form-control bg-light" placeholder="Contoh: Reset data uji coba sebelum operasional" required>
                        </div>
                    </div>
                    <div class="modal-footer border-0 pt-0">
                        <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-danger fw-bold rounded-pill px-4">Ya, Bersihkan Semua</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- MODAL TAMBAH AKUN BARU -->
    <div class="modal fade" id="modalTambahAkun" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 rounded-4">
                <form action="../actions/proses_pengaturan.php" method="POST">
                    <input type="hidden" name="action" value="add_user">
                    <div class="modal-header border-0 pb-0">
                        <h5 class="modal-title fw-bold" style="color: #20163F;">Tambah Akun Staf Baru</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Nama Lengkap *</label>
                            <input type="text" name="name" class="form-control bg-light" placeholder="Contoh: Nadia Putri" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Username Login *</label>
                            <input type="text" name="username" class="form-control bg-light" placeholder="Contoh: nadia" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Password Awal *</label>
                            <input type="password" name="password" class="form-control bg-light" placeholder="Minimal 6 karakter" required>
                        </div>
                        <div class="mb-2">
                            <label class="form-label small fw-semibold">Peran (Role) *</label>
                            <select name="role" class="form-select bg-light" required>
                                <option value="admin_kasir">Admin / Kasir (Pendaftaran, Transaksi, Scan QR)</option>
                                <option value="petugas_pintu">Petugas Pintu (Hanya Scan QR & Riwayat Tiket)</option>
                                <option value="super_admin">Super Admin (Akses Penuh)</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer border-0 pt-0">
                        <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn fw-bold rounded-pill px-4" style="background-color: #F6CD46; color: #20163F;">Buat Akun</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>