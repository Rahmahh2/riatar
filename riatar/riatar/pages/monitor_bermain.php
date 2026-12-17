<?php
// pages/monitor_bermain.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once '../config/database.php';

// 1. Proses Aksi Sesi Bermain (Check-Out, Edit Nama Anak, Hapus Log)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_SESSION['user_id'], $_POST['session_action'])) {
    $action     = $_POST['session_action'];
    $session_id = (int) ($_POST['session_id'] ?? 0);

    if ($session_id > 0) {
        try {
            $ps_cols = $pdo->query("SHOW COLUMNS FROM play_sessions")->fetchAll(PDO::FETCH_COLUMN);

            if ($action === 'checkout') {
                if (in_array('check_out_time', $ps_cols)) {
                    $stmt = $pdo->prepare("UPDATE play_sessions SET status = 'SELESAI', check_out_time = NOW() WHERE id = ?");
                } elseif (in_array('end_time', $ps_cols)) {
                    $stmt = $pdo->prepare("UPDATE play_sessions SET status = 'SELESAI', end_time = NOW() WHERE id = ?");
                } else {
                    $stmt = $pdo->prepare("UPDATE play_sessions SET status = 'SELESAI' WHERE id = ?");
                }
                $stmt->execute([$session_id]);
                $_SESSION['monitor_msg'] = "Status anak berhasil diperbarui menjadi <b>Keluar Area (Check-Out)</b>.";

            } elseif ($action === 'edit_child') {
                $new_child = trim($_POST['child_name'] ?? '');
                if ($new_child !== '') {
                    $stmt = $pdo->prepare("UPDATE play_sessions SET child_name = ? WHERE id = ?");
                    $stmt->execute([$new_child, $session_id]);
                    $_SESSION['monitor_msg'] = "Nama anak pada sesi bermain berhasil diperbarui menjadi <b>" . htmlspecialchars($new_child) . "</b>.";
                }

            } elseif ($action === 'delete_session') {
                $stmt = $pdo->prepare("DELETE FROM play_sessions WHERE id = ?");
                $stmt->execute([$session_id]);
                $_SESSION['monitor_msg'] = "Data sesi bermain berhasil dihapus.";
            }
        } catch (Exception $e) {
            $_SESSION['monitor_err'] = "Gagal memproses sesi bermain: " . $e->getMessage();
        }
    }

    header("Location: monitor_bermain.php");
    exit;
}

require_once '../includes/header.php';
require_once '../includes/sidebar.php';

// 2. Ambil Kapasitas Maksimal dari Pengaturan (Default: 30 anak)
$max_capacity = 30;
try {
    $tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
    foreach (['settings', 'pengaturan', 'business_profile', 'profil_usaha'] as $tbl) {
        if (in_array($tbl, $tables)) {
            $row = $pdo->query("SELECT * FROM {$tbl} LIMIT 1")->fetch(PDO::FETCH_ASSOC);
            if ($row) {
                $cap = (int) ($row['max_capacity'] ?? $row['kapasitas_maksimal'] ?? $row['capacity'] ?? 0);
                if ($cap > 0) $max_capacity = $cap;
                break;
            }
        }
    }
} catch (Exception $e) {}

// 3. Ambil Daftar Anak Sedang Bermain (JOIN members.parent_name)
$active_sessions = $pdo->query("
    SELECT ps.*, 
           m.member_id AS member_code, 
           m.parent_name, 
           m.phone_number,
           p.name AS package_name
    FROM play_sessions ps
    LEFT JOIN members m ON ps.member_id = m.id
    LEFT JOIN packages p ON m.package_id = p.id
    WHERE ps.status = 'BERMAIN'
    ORDER BY ps.check_in_time DESC
")->fetchAll();

$active_count = count($active_sessions);
$cap_percent  = $max_capacity > 0 ? min(100, round(($active_count / $max_capacity) * 100)) : 0;

// 4. Ambil Riwayat Kunjungan Selesai Hari Ini
$ps_cols     = $pdo->query("SHOW COLUMNS FROM play_sessions")->fetchAll(PDO::FETCH_COLUMN);
$out_col_sql = in_array('check_out_time', $ps_cols) ? 'ps.check_out_time' : (in_array('end_time', $ps_cols) ? 'ps.end_time' : 'NULL');

$completed_sessions = $pdo->query("
    SELECT ps.*, 
           {$out_col_sql} AS finished_at,
           m.member_id AS member_code, 
           m.parent_name
    FROM play_sessions ps
    LEFT JOIN members m ON ps.member_id = m.id
    WHERE ps.status = 'SELESAI' 
      AND DATE(ps.check_in_time) = CURDATE()
    ORDER BY ps.id DESC
")->fetchAll();
?>

<style>
    .capacity-banner {
        background: #FFFFFF;
        border: 1px solid #EFEBF7;
        border-radius: 20px;
        padding: 20px 24px;
    }
    .play-session-card {
        background: #FFFFFF;
        border: 1.5px solid #EFEBF7;
        border-left: 4px solid #6A35E8;
        border-radius: 20px;
        padding: 20px;
        height: 100%;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        transition: all 0.2s ease;
    }
    .play-session-card:hover {
        box-shadow: 0 12px 28px rgba(32, 22, 63, 0.08);
    }
    .time-stat-box {
        background: #F8F7FC;
        border-radius: 14px;
        padding: 12px 16px;
    }
    .btn-call-pickup {
        background-color: #F6CD46;
        color: #20163F;
        border: none;
        font-weight: 700;
        border-radius: 999px;
        padding: 10px 16px;
        transition: all 0.18s ease;
    }
    .btn-call-pickup:hover {
        background-color: #eab924;
        color: #20163F;
    }
    .btn-checkout-area {
        background-color: #1E1B2E;
        color: #FFFFFF;
        border: none;
        font-weight: 700;
        border-radius: 999px;
        padding: 10px 16px;
        transition: all 0.18s ease;
    }
    .btn-checkout-area:hover {
        background-color: #2D2844;
        color: #FFFFFF;
    }
</style>

<div id="content">
    <?php if (isset($_SESSION['monitor_msg'])): ?>
        <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm rounded-3 mb-4">
            <i class="bi bi-check-circle-fill me-2"></i> <?= $_SESSION['monitor_msg']; unset($_SESSION['monitor_msg']); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php if (isset($_SESSION['monitor_err'])): ?>
        <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm rounded-3 mb-4">
            <i class="bi bi-exclamation-triangle-fill me-2"></i> <?= $_SESSION['monitor_err']; unset($_SESSION['monitor_err']); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- Banner Notifikasi Panggilan Suara Aktif -->
    <div id="pickupAnnouncementAlert" class="alert border-0 shadow-sm rounded-4 mb-4 d-none align-items-center justify-content-between" style="background: #FEF9C3; color: #713F12; border-left: 5px solid #EAB308 !important;">
        <div class="d-flex align-items-center gap-2.5">
            <i class="bi bi-megaphone-fill fs-4 text-warning"></i>
            <div>
                <div class="fw-bold small">Pengumuman Suara Sedang Diputar</div>
                <div class="small" id="pickupAnnouncementText">-</div>
            </div>
        </div>
        <button type="button" class="btn-close" onclick="document.getElementById('pickupAnnouncementAlert').classList.add('d-none')"></button>
    </div>

    <!-- Header & Kapasitas Area Bermain -->
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
        <div>
            <h3 class="fw-bold mb-1" style="color: #20163F;">Monitor Area Bermain</h3>
            <p class="text-muted mb-0">Pantau anak di dalam wahana secara real-time dan umumkan panggilan penjemputan.</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <button type="button" onclick="tesSuaraSpeaker()" class="btn btn-light border fw-bold rounded-pill px-3.5 py-2 shadow-sm text-dark">
                <i class="bi bi-volume-up-fill text-warning me-1"></i> Tes Suara
            </button>
            <a href="scan_qr.php" class="btn fw-bold rounded-pill px-4 py-2 shadow-sm" style="background-color: #20163F; color: #F6CD46;">
                <i class="bi bi-qr-code-scan me-1"></i> Scan QR Masuk
            </a>
        </div>
    </div>

    <div class="capacity-banner shadow-sm mb-4">
        <div class="row align-items-center g-3">
            <div class="col-md-4">
                <div class="d-flex align-items-baseline gap-2">
                    <h2 class="fw-bold mb-0" style="color: #20163F;"><?= $active_count ?></h2>
                    <span class="text-muted fw-semibold">/ <?= $max_capacity ?> anak (kapasitas ideal)</span>
                </div>
            </div>
            <div class="col-md-5">
                <div class="progress rounded-pill" style="height: 10px; background-color: #EFEBF7;">
                    <div class="progress-bar bg-success" style="width: <?= $cap_percent ?>%;"></div>
                </div>
            </div>
            <div class="col-md-3 text-md-end">
                <span class="text-muted small">Otomatis tercatat saat scan <strong>QR masuk</strong> di pintu.</span>
            </div>
        </div>
    </div>

    <!-- SECTION 1: ANAK SEDANG DI DALAM AREA -->
    <h5 class="fw-bold mb-3" style="color: #20163F;">Anak Sedang di Dalam Area (<?= $active_count ?>)</h5>

    <?php if ($active_count > 0): ?>
        <div class="row g-3 mb-5">
            <?php foreach ($active_sessions as $s): 
                $anak_name   = trim($s['child_name'] ?? '') !== '' ? $s['child_name'] : ($s['parent_name'] ?? 'Ananda');
                $ortu_name   = trim($s['parent_name'] ?? '') !== '' ? $s['parent_name'] : 'Orang Tua Member';
                $member_code = $s['member_code'] ?? '-';
                $pkg_name    = $s['package_name'] ?? 'Member';
                $checkin_ts  = strtotime($s['check_in_time']);
            ?>
            <div class="col-md-6 col-xl-4">
                <div class="play-session-card shadow-sm">
                    <div>
                        <!-- Baris Atas: ID Member & Paket + Tombol Edit/Hapus -->
                        <div class="d-flex justify-content-between align-items-center gap-2 mb-2">
                            <span class="badge bg-light text-dark border rounded-pill px-2.5 py-1 fw-bold font-monospace" style="font-size: 0.72rem;">
                                <?= htmlspecialchars($member_code) ?> &bull; <?= htmlspecialchars($pkg_name) ?>
                            </span>
                            <div class="d-flex align-items-center gap-1">
                                <button type="button" class="btn btn-sm btn-light border rounded-2 text-dark p-1 px-1.5" title="Edit Nama Anak"
                                        data-bs-toggle="modal" data-bs-target="#modalEditAnak<?= $s['id'] ?>">
                                    <i class="bi bi-pencil-square"></i>
                                </button>
                                <form method="POST" action="monitor_bermain.php" class="d-inline" onsubmit="return confirm('Hapus sesi bermain <?= htmlspecialchars(addslashes($anak_name)) ?>?');">
                                    <input type="hidden" name="session_action" value="delete_session">
                                    <input type="hidden" name="session_id" value="<?= $s['id'] ?>">
                                    <button type="submit" class="btn btn-sm border-0 rounded-2 text-danger p-1 px-1.5" style="background: #FEE2E2;" title="Hapus Sesi">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                            </div>
                        </div>

                        <!-- Nama Anak & Nama Orang Tua -->
                        <h4 class="fw-bold text-dark mb-0"><?= htmlspecialchars($anak_name) ?></h4>
                        <div class="text-muted small mb-3">
                            Ortu: <strong class="text-dark"><?= htmlspecialchars($ortu_name) ?></strong>
                        </div>

                        <!-- Kotak Jam Masuk & Lama Bermain -->
                        <div class="time-stat-box mb-3">
                            <div class="row">
                                <div class="col-6">
                                    <div class="text-muted fw-bold" style="font-size: 0.65rem; letter-spacing: 0.5px;">JAM MASUK</div>
                                    <div class="fw-bold text-dark fs-6 mt-0.5"><?= date('H:i', $checkin_ts) ?> WIB</div>
                                </div>
                                <div class="col-6">
                                    <div class="text-muted fw-bold" style="font-size: 0.65rem; letter-spacing: 0.5px;">LAMA BERMAIN</div>
                                    <div class="fw-bold font-monospace fs-6 mt-0.5 live-play-timer" style="color: #20163F;" data-checkin="<?= $checkin_ts ?>">
                                        00 : 00 : 00
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Tombol Panggil Penjemputan & Check-Out -->
                    <div class="d-flex flex-column gap-2">
                        <button type="button" class="btn-call-pickup w-100"
                                onclick="panggilPenjemputan(<?= htmlspecialchars(json_encode($anak_name), ENT_QUOTES) ?>, <?= htmlspecialchars(json_encode($ortu_name), ENT_QUOTES) ?>, <?= htmlspecialchars(json_encode($member_code), ENT_QUOTES) ?>)">
                            <i class="bi bi-megaphone-fill me-1"></i> Panggil Penjemputan
                        </button>

                        <form method="POST" action="monitor_bermain.php" class="m-0">
                            <input type="hidden" name="session_action" value="checkout">
                            <input type="hidden" name="session_id" value="<?= $s['id'] ?>">
                            <button type="submit" class="btn-checkout-area w-100">
                                <i class="bi bi-box-arrow-right me-1"></i> Anak Keluar Area (Check-Out)
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Modal Edit Nama Anak -->
            <div class="modal fade" id="modalEditAnak<?= $s['id'] ?>" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content border-0 rounded-4">
                        <form method="POST" action="monitor_bermain.php">
                            <input type="hidden" name="session_action" value="edit_child">
                            <input type="hidden" name="session_id" value="<?= $s['id'] ?>">
                            <div class="modal-header border-0 pb-0">
                                <h5 class="modal-title fw-bold" style="color: #20163F;">Edit Nama Anak Bermain</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body small">
                                <div class="mb-2 text-muted">Orang Tua: <strong><?= htmlspecialchars($ortu_name) ?></strong> (<?= htmlspecialchars($member_code) ?>)</div>
                                <label class="form-label fw-semibold">Nama Anak *</label>
                                <input type="text" name="child_name" class="form-control bg-light" value="<?= htmlspecialchars($anak_name) ?>" required>
                            </div>
                            <div class="modal-footer border-0 pt-0">
                                <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Batal</button>
                                <button type="submit" class="btn fw-bold rounded-pill px-4" style="background-color: #20163F; color: #F6CD46;">Simpan</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="card border-0 shadow-sm p-5 bg-white text-center text-muted mb-5" style="border-radius: 20px;">
            <i class="bi bi-emoji-smile fs-1 text-warning mb-2"></i>
            <div class="fw-bold text-dark">Belum ada anak di dalam area bermain saat ini.</div>
            <div class="small">Lakukan pemindaian QR pada menu <strong>Scan QR</strong> saat pengunjung masuk.</div>
        </div>
    <?php endif; ?>

    <!-- SECTION 2: RIWAYAT KUNJUNGAN SELESAI HARI INI -->
    <div class="card border-0 shadow-sm p-4 bg-white" style="border-radius: 20px;">
        <h5 class="fw-bold mb-3" style="color: #20163F;">Riwayat Kunjungan Selesai Hari Ini</h5>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 text-nowrap small">
                <thead>
                    <tr class="text-muted">
                        <th>NAMA ANAK</th>
                        <th>ORANG TUA</th>
                        <th>JAM MASUK</th>
                        <th>JAM KELUAR</th>
                        <th>TOTAL DURASI</th>
                        <th class="text-end">AKSI</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($completed_sessions) > 0): ?>
                        <?php foreach ($completed_sessions as $h): 
                            $h_anak = trim($h['child_name'] ?? '') !== '' ? $h['child_name'] : ($h['parent_name'] ?? 'Ananda');
                            $h_ortu = trim($h['parent_name'] ?? '') !== '' ? $h['parent_name'] : 'Member';
                            $t_in   = strtotime($h['check_in_time']);
                            $t_out  = !empty($h['finished_at']) ? strtotime($h['finished_at']) : $t_in;
                            $mins   = max(1, (int) round(($t_out - $t_in) / 60));
                            $dur_str = ($mins >= 60)
                                ? floor($mins / 60) . ' jam ' . ($mins % 60) . ' menit'
                                : $mins . ' menit';
                        ?>
                        <tr>
                            <td class="fw-bold text-dark"><?= htmlspecialchars($h_anak) ?></td>
                            <td>
                                <strong><?= htmlspecialchars($h_ortu) ?></strong>
                                <span class="text-muted">(<?= htmlspecialchars($h['member_code'] ?? '-') ?>)</span>
                            </td>
                            <td><?= date('H:i', $t_in) ?> WIB</td>
                            <td><?= date('H:i', $t_out) ?> WIB</td>
                            <td>
                                <span class="badge bg-primary-subtle text-primary rounded-pill px-3 py-1 fw-semibold"><?= $dur_str ?></span>
                            </td>
                            <td class="text-end">
                                <form method="POST" action="monitor_bermain.php" class="d-inline" onsubmit="return confirm('Hapus riwayat kunjungan ini?');">
                                    <input type="hidden" name="session_action" value="delete_session">
                                    <input type="hidden" name="session_id" value="<?= $h['id'] ?>">
                                    <button type="submit" class="btn btn-sm btn-link text-danger p-0" title="Hapus Riwayat">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" class="text-center py-4 text-muted">Belum ada kunjungan yang selesai hari ini.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
// 1. Timer Real-Time Lama Bermain (HH : MM : SS)
function updateLivePlayTimers() {
    const nowSec = Math.floor(Date.now() / 1000);
    document.querySelectorAll('.live-play-timer').forEach(el => {
        const startSec = parseInt(el.getAttribute('data-checkin'), 10) || nowSec;
        const diff = Math.max(0, nowSec - startSec);
        const hrs  = String(Math.floor(diff / 3600)).padStart(2, '0');
        const mins = String(Math.floor((diff % 3600) / 60)).padStart(2, '0');
        const secs = String(diff % 60).padStart(2, '0');
        el.innerText = `${hrs} : ${mins} : ${secs}`;
    });
}
setInterval(updateLivePlayTimers, 1000);
document.addEventListener('DOMContentLoaded', updateLivePlayTimers);

// 2. Fungsi Umum Pemutar Suara Pengumuman Bahasa Indonesia
function putarPengumumanSuara(teks, infoVisualHtml) {
    const alertBox  = document.getElementById('pickupAnnouncementAlert');
    const alertText = document.getElementById('pickupAnnouncementText');
    if (alertBox && alertText) {
        alertText.innerHTML = infoVisualHtml;
        alertBox.classList.remove('d-none');
        alertBox.classList.add('d-flex');
    }

    if ('speechSynthesis' in window) {
        window.speechSynthesis.cancel();
        const utter = new SpeechSynthesisUtterance(teks);
        utter.lang  = 'id-ID';
        utter.rate  = 0.95;
        utter.pitch = 1.05;

        const voices = window.speechSynthesis.getVoices();
        const indoVoice = voices.find(v => v.lang && v.lang.toLowerCase().includes('id'));
        if (indoVoice) utter.voice = indoVoice;

        window.speechSynthesis.speak(utter);
    } else if (typeof showRiatarToast === 'function') {
        showRiatarToast(teks, 'warning');
    }
}

// 3. Tombol Tes Suara Speaker
function tesSuaraSpeaker() {
    const teksTes = "Tes suara pengeras suara Playground Riatar Palembang. Sistem panggilan penjemputan anak siap digunakan. Terima kasih.";
    putarPengumumanSuara(teksTes, "<strong>Tes Audio Speaker:</strong> Sistem panggilan penjemputan Riatar Playground aktif.");
}

// 4. Panggilan Penjemputan Suara (Menyebut Nama Anak + Nama Orang Tua)
function panggilPenjemputan(childName, parentName, memberCode) {
    const teksPanggilan = `Perhatian. Panggilan penjemputan untuk ananda ${childName}, orang tua atas nama ${parentName}. Silakan menuju ke pintu keluar area bermain. Terima kasih.`;
    const infoHtml = `Ananda <strong>${childName}</strong> &bull; Orang Tua: <strong>${parentName}</strong> (${memberCode})`;
    putarPengumumanSuara(teksPanggilan, infoHtml);
}
</script>

<?php require_once '../includes/footer.php'; ?>