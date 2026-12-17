<?php
// pages/kartu_member.php
require_once '../config/database.php';
require_once '../includes/header.php';
require_once '../includes/sidebar.php';

// Ambil Profil Usaha dari Pengaturan (untuk ditampilkan di bagian belakang kartu)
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
} catch (Exception $e) {
    // Gunakan nilai default jika tabel pengaturan belum tersedia
}

$search = trim($_GET['q'] ?? '');

$members = $pdo->query("
    SELECT m.*, p.name AS package_name, p.ticket_quota 
    FROM members m 
    JOIN packages p ON m.package_id = p.id 
    ORDER BY m.id DESC
")->fetchAll();

// Pilih member aktif yang ditampilkan
$selected_member = $members[0] ?? null;
if ($search !== '' && count($members) > 0) {
    foreach ($members as $m) {
        if (stripos($m['member_id'], $search) !== false || stripos($m['parent_name'], $search) !== false || stripos($m['phone_number'], $search) !== false) {
            $selected_member = $m;
            break;
        }
    }
}

$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? "https://" : "http://";
$base_url = $protocol . $_SERVER['HTTP_HOST'] . dirname(dirname($_SERVER['PHP_SELF']));
?>

<style>
    .card-side-switcher {
        background: #F4F2F8;
        padding: 4px;
        border-radius: 999px;
        display: inline-flex;
        gap: 4px;
        border: 1px solid #E5E0F0;
    }
    .side-tab-btn {
        border: none;
        background: transparent;
        color: #5B5275;
        font-size: 0.78rem;
        font-weight: 700;
        padding: 7px 16px;
        border-radius: 999px;
        transition: all 0.2s ease;
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }
    .side-tab-btn.active {
        background: #20163F;
        color: #F6CD46;
        box-shadow: 0 4px 12px rgba(32, 22, 63, 0.2);
    }
    .digital-member-card {
        width: 100%;
        max-width: 450px;
        min-height: 272px;
        background: linear-gradient(135deg, #1B1138 0%, #3E218C 55%, #6A35E8 100%);
        border-radius: 26px;
        padding: 25px;
        color: #FFFFFF;
        position: relative;
        overflow: hidden;
        box-shadow: 0 20px 44px rgba(32, 22, 63, 0.26);
        border: 1.5px solid rgba(246, 205, 70, 0.45);
        display: flex;
        flex-direction: column;
        justify-content: space-between;
    }
    .digital-member-card::before {
        content: '';
        position: absolute;
        top: -45px;
        right: -45px;
        width: 170px;
        height: 170px;
        border-radius: 50%;
        background: radial-gradient(circle, rgba(246, 205, 70, 0.22) 0%, transparent 70%);
        pointer-events: none;
    }
    .qr-frame {
        background: #FFFFFF;
        padding: 10px;
        border-radius: 16px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        box-shadow: 0 8px 20px rgba(0, 0, 0, 0.2);
    }
    .back-rules-list {
        list-style: none;
        padding: 0;
        margin: 0;
        display: flex;
        flex-direction: column;
        gap: 6px;
    }
    .back-rules-list li {
        display: flex;
        align-items: flex-start;
        gap: 8px;
        font-size: 0.71rem;
        line-height: 1.32;
        color: rgba(255, 255, 255, 0.92);
    }
    .rule-num-badge {
        width: 16px;
        height: 16px;
        border-radius: 50%;
        background: #F6CD46;
        color: #20163F;
        font-weight: 800;
        font-size: 0.62rem;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        margin-top: 1px;
    }
    .back-card-footer {
        margin-top: 10px;
        padding-top: 8px;
        border-top: 1px solid rgba(246, 205, 70, 0.28);
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 8px;
        font-size: 0.63rem;
        color: rgba(255, 255, 255, 0.75);
    }
    .member-list-item {
        cursor: pointer;
        border-radius: 14px;
        padding: 12px 14px;
        border: 1.5px solid #EFEBF7;
        transition: all 0.18s ease;
        text-decoration: none;
        display: flex;
        justify-content: space-between;
        align-items: center;
        background: #FFFFFF;
    }
    .member-list-item:hover, .member-list-item.active {
        border-color: #6A35E8;
        background: #F8F5FF;
    }
</style>

<div id="content">
    <?php if (isset($_SESSION['trx_success'])): ?>
        <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm rounded-3 mb-4">
            <i class="bi bi-check-circle-fill me-2"></i> <?= $_SESSION['trx_success']; unset($_SESSION['trx_success']); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="mb-4">
        <h3 class="fw-bold mb-1" style="color: #20163F;">Kartu Member Digital</h3>
        <p class="text-muted mb-0">Cetak kartu depan & belakang, unduh gambar E-Card, atau kirim link portal mandiri ke WhatsApp orang tua.</p>
    </div>

    <div class="row g-4">
        <!-- KOLOM KIRI: DAFTAR MEMBER -->
        <div class="col-lg-5">
            <div class="card border-0 shadow-sm p-4 bg-white h-100" style="border-radius: 20px;">
                <form method="GET" action="kartu_member.php" class="mb-3">
                    <div class="input-group">
                        <span class="input-group-text bg-light border-0"><i class="bi bi-search text-muted"></i></span>
                        <input type="text" name="q" class="form-control bg-light border-0" placeholder="Cari nama, ID member, atau No. HP..." value="<?= htmlspecialchars($search) ?>">
                    </div>
                </form>

                <div class="d-flex flex-column gap-2" style="max-height: 450px; overflow-y: auto;">
                    <?php foreach ($members as $m): 
                        $is_sel = ($selected_member && $selected_member['id'] == $m['id']);
                    ?>
                    <a href="kartu_member.php?q=<?= urlencode($m['member_id']) ?>" class="member-list-item <?= $is_sel ? 'active' : '' ?>">
                        <div>
                            <div class="fw-bold text-dark small"><?= htmlspecialchars($m['parent_name']) ?></div>
                            <div class="text-muted" style="font-size: 0.74rem;">
                                <?= htmlspecialchars($m['member_id']) ?> &bull; <span class="text-primary fw-semibold"><?= htmlspecialchars($m['package_name']) ?></span>
                            </div>
                        </div>
                        <span class="badge bg-warning text-dark rounded-pill"><?= (int)$m['remaining_tickets'] ?> tiket</span>
                    </a>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <!-- KOLOM KANAN: PREVIEW E-CARD DEPAN & BELAKANG -->
        <div class="col-lg-7">
            <?php if ($selected_member): 
                $portal_link = $base_url . "/cek_member.php?token=" . urlencode($selected_member['qr_token']);
                $wa_num = preg_replace('/[^0-9]/', '', $selected_member['phone_number'] ?? '');
                if (substr($wa_num, 0, 1) === '0') $wa_num = '62' . substr($wa_num, 1);

                $wa_text = urlencode(
                    "Halo Kak *{$selected_member['parent_name']}*! 👋\n\n" .
                    "Berikut adalah *Kartu Member Digital {$biz_name}*:\n" .
                    "• ID Member: *{$selected_member['member_id']}*\n" .
                    "• Paket: *{$selected_member['package_name']}*\n" .
                    "• Sisa Kuota: *{$selected_member['remaining_tickets']} tiket*\n" .
                    "• Berlaku s.d.: *" . date('d M Y', strtotime($selected_member['valid_until'])) . "*\n\n" .
                    "Cek sisa tiket & status bermain anak secara real-time melalui link berikut:\n{$portal_link}"
                );
            ?>
            <div class="card border-0 shadow-sm p-4 bg-white d-flex flex-column align-items-center" style="border-radius: 20px;">
                
                <!-- PENGALIH TAMPILAN DEPAN / BELAKANG -->
                <div class="d-flex align-items-center justify-content-center gap-2 mb-3">
                    <div class="card-side-switcher">
                        <button type="button" id="btnShowFront" class="side-tab-btn active" onclick="switchCardSide('front')">
                            <i class="bi bi-person-vcard-fill"></i> Kartu Depan
                        </button>
                        <button type="button" id="btnShowBack" class="side-tab-btn" onclick="switchCardSide('back')">
                            <i class="bi bi-exclamation-triangle-fill"></i> Kartu Belakang (Aturan)
                        </button>
                    </div>
                </div>

                <!-- SISI 1: KARTU DEPAN (IDENTITAS & QR CODE) -->
                <div class="digital-member-card mb-4" id="cardFrontPreview">
                    <div class="d-flex justify-content-between align-items-start mb-3 position-relative" style="z-index: 2;">
                        <div>
                            <div class="fw-bold text-warning" style="font-size: 0.72rem; letter-spacing: 1.3px;"><?= htmlspecialchars($biz_name) ?></div>
                            <div class="text-white-50" style="font-size: 0.67rem;">OFFICIAL DIGITAL PASS</div>
                        </div>
                        <span class="badge bg-warning text-dark fw-bold px-3 py-1 rounded-pill"><?= htmlspecialchars($selected_member['package_name']) ?></span>
                    </div>

                    <div class="row align-items-center g-3 position-relative" style="z-index: 2;">
                        <div class="col-7">
                            <div class="text-white-50" style="font-size: 0.66rem;">PEMEGANG KARTU</div>
                            <h5 class="fw-bold mb-1 text-truncate"><?= htmlspecialchars($selected_member['parent_name']) ?></h5>
                            <?php if (!empty($selected_member['child_name'])): ?>
                                <div class="small text-warning mb-3">Ananda: <strong><?= htmlspecialchars($selected_member['child_name']) ?></strong></div>
                            <?php else: ?>
                                <div class="mb-3"></div>
                            <?php endif; ?>

                            <div class="mb-2">
                                <div class="text-white-50" style="font-size: 0.64rem;">NOMOR ID MEMBER</div>
                                <div class="fw-bold font-monospace text-warning" style="letter-spacing: 1px;"><?= htmlspecialchars($selected_member['member_id']) ?></div>
                            </div>

                            <div class="d-flex gap-3">
                                <div>
                                    <div class="text-white-50" style="font-size: 0.62rem;">KUOTA</div>
                                    <div class="fw-bold small"><?= (int)$selected_member['remaining_tickets'] ?> Tiket</div>
                                </div>
                                <div>
                                    <div class="text-white-50" style="font-size: 0.62rem;">BERLAKU S/D</div>
                                    <div class="fw-bold small"><?= date('d M Y', strtotime($selected_member['valid_until'])) ?></div>
                                </div>
                            </div>
                        </div>

                        <div class="col-5 text-center">
                            <div class="qr-frame">
                                <canvas id="qrCanvasDirect" width="124" height="124"></canvas>
                            </div>
                            <div class="text-white-50 mt-1.5" style="font-size: 0.62rem;">Scan di Pintu Masuk</div>
                        </div>
                    </div>
                </div>

                <!-- SISI 2: KARTU BELAKANG (PERINGATAN & ATURAN PENGGUNAAN) -->
                <div class="digital-member-card mb-4 d-none" id="cardBackPreview">
                    <div class="d-flex justify-content-between align-items-center mb-2 pb-2 position-relative" style="z-index: 2; border-bottom: 1px solid rgba(246, 205, 70, 0.28);">
                        <div>
                            <div class="fw-bold text-warning" style="font-size: 0.72rem; letter-spacing: 1px;">PERINGATAN & ATURAN PENGGUNAAN</div>
                            <div class="text-white-50" style="font-size: 0.62rem;"><?= htmlspecialchars($biz_name) ?></div>
                        </div>
                        <span class="badge font-monospace px-2.5 py-1 rounded-pill" style="background: rgba(246, 205, 70, 0.16); color: #F6CD46; border: 1px solid rgba(246, 205, 70, 0.4); font-size: 0.66rem;">
                            <?= htmlspecialchars($selected_member['member_id']) ?>
                        </span>
                    </div>

                    <ul class="back-rules-list position-relative" style="z-index: 2;">
                        <li>
                            <span class="rule-num-badge">1</span>
                            <span><strong class="text-warning">Wajib Scan QR:</strong> Tunjukkan & pindai QR kartu di loket sebelum anak memasuki wahana.</span>
                        </li>
                        <li>
                            <span class="rule-num-badge">2</span>
                            <span><strong class="text-warning">Wajib Kaus Kaki:</strong> Anak & pendamping wajib memakai kaus kaki anti-slip di area bermain.</span>
                        </li>
                        <li>
                            <span class="rule-num-badge">3</span>
                            <span><strong class="text-warning">Ketentuan Kuota:</strong> 1 tiket untuk 1 anak; sisa kuota hangus jika masa berlaku berakhir.</span>
                        </li>
                        <li>
                            <span class="rule-num-badge">4</span>
                            <span><strong class="text-warning">Kebersihan & Keamanan:</strong> Dilarang membawa makanan, minuman, atau benda tajam ke dalam area.</span>
                        </li>
                        <li>
                            <span class="rule-num-badge">5</span>
                            <span><strong class="text-warning">Pengawasan Anak:</strong> Orang tua/pendamping wajib mengawasi buah hati selama bermain.</span>
                        </li>
                        <li>
                            <span class="rule-num-badge">6</span>
                            <span><strong class="text-warning">Kartu Hilang/Rusak:</strong> Segera lapor ke kasir untuk pemblokiran & penerbitan ulang kartu.</span>
                        </li>
                    </ul>

                    <div class="back-card-footer position-relative" style="z-index: 2;">
                        <div class="text-truncate" style="max-width: 68%;">
                            <i class="bi bi-geo-alt-fill text-warning me-1"></i><?= htmlspecialchars($biz_address) ?>
                        </div>
                        <div class="fw-bold text-warning text-nowrap">
                            <i class="bi bi-whatsapp me-1"></i><?= htmlspecialchars($biz_phone) ?>
                        </div>
                    </div>
                </div>

                <!-- TOMBOL AKSI KARTU -->
                <div class="d-flex flex-wrap justify-content-center gap-2 w-100">
                    <button type="button" onclick="downloadMemberCard('front')" class="btn fw-bold rounded-pill px-3.5 py-2" style="background-color: #20163F; color: #F6CD46;">
                        <i class="bi bi-download me-1"></i> Unduh Depan (PNG)
                    </button>

                    <button type="button" onclick="downloadMemberCard('back')" class="btn btn-outline-dark fw-bold rounded-pill px-3.5 py-2">
                        <i class="bi bi-card-text me-1"></i> Unduh Belakang (PNG)
                    </button>

                    <?php if (!empty($wa_num)): ?>
                        <a href="https://wa.me/<?= $wa_num ?>?text=<?= $wa_text ?>" target="_blank" class="btn btn-success fw-bold rounded-pill px-3.5 py-2">
                            <i class="bi bi-whatsapp me-1"></i> Kirim ke WA
                        </a>
                    <?php endif; ?>

                    <a href="../cek_member.php?token=<?= urlencode($selected_member['qr_token']) ?>" target="_blank" class="btn btn-light border fw-bold rounded-pill px-3 py-2 text-primary">
                        <i class="bi bi-box-arrow-up-right me-1"></i> Portal Ortu
                    </a>
                </div>
            </div>
            <?php else: ?>
                <div class="card border-0 shadow-sm p-5 bg-white text-center text-muted">Belum ada data member.</div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- QRious (Pure Canvas QR Generator) -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrious/4.0.2/qrious.min.js"></script>
<script>
const memberData = {
    bizName: <?= json_encode($biz_name) ?>,
    bizPhone: <?= json_encode($biz_phone) ?>,
    bizAddress: <?= json_encode($biz_address) ?>,
    parentName: <?= json_encode($selected_member['parent_name'] ?? '') ?>,
    childName: <?= json_encode($selected_member['child_name'] ?? '') ?>,
    memberId: <?= json_encode($selected_member['member_id'] ?? '') ?>,
    packageName: <?= json_encode($selected_member['package_name'] ?? '') ?>,
    tickets: <?= json_encode((int)($selected_member['remaining_tickets'] ?? 0) . ' Tiket') ?>,
    validUntil: <?= json_encode(!empty($selected_member['valid_until']) ? date('d M Y', strtotime($selected_member['valid_until'])) : '') ?>,
    qrToken: <?= json_encode($selected_member['qr_token'] ?? '') ?>
};

document.addEventListener('DOMContentLoaded', function() {
    const canvasEl = document.getElementById('qrCanvasDirect');
    if (canvasEl && typeof QRious === 'function') {
        new QRious({
            element: canvasEl,
            value: memberData.qrToken,
            size: 124,
            foreground: '#20163F',
            background: '#FFFFFF',
            level: 'H'
        });
    }
});

// Pengalih Preview Kartu Depan vs Kartu Belakang
function switchCardSide(side) {
    const frontEl = document.getElementById('cardFrontPreview');
    const backEl  = document.getElementById('cardBackPreview');
    const btnF    = document.getElementById('btnShowFront');
    const btnB    = document.getElementById('btnShowBack');

    if (side === 'back') {
        frontEl.classList.add('d-none');
        backEl.classList.remove('d-none');
        btnF.classList.remove('active');
        btnB.classList.add('active');
    } else {
        backEl.classList.add('d-none');
        frontEl.classList.remove('d-none');
        btnB.classList.remove('active');
        btnF.classList.add('active');
    }
}

function drawRoundRect(ctx, x, y, w, h, r) {
    ctx.beginPath();
    ctx.moveTo(x + r, y);
    ctx.arcTo(x + w, y, x + w, y + h, r);
    ctx.arcTo(x + w, y + h, x, y + h, r);
    ctx.arcTo(x, y + h, x, y, r);
    ctx.arcTo(x, y, x + w, y, r);
    ctx.closePath();
}

function drawCardBase(ctx) {
    drawRoundRect(ctx, 0, 0, 880, 540, 48);
    const grad = ctx.createLinearGradient(0, 0, 880, 540);
    grad.addColorStop(0, '#1B1138');
    grad.addColorStop(0.55, '#3E218C');
    grad.addColorStop(1, '#6A35E8');
    ctx.fillStyle = grad;
    ctx.fill();

    ctx.lineWidth = 4;
    ctx.strokeStyle = 'rgba(246, 205, 70, 0.55)';
    ctx.stroke();

    const glow = ctx.createRadialGradient(820, 40, 10, 820, 40, 260);
    glow.addColorStop(0, 'rgba(246, 205, 70, 0.25)');
    glow.addColorStop(1, 'rgba(246, 205, 70, 0)');
    ctx.fillStyle = glow;
    ctx.fillRect(0, 0, 880, 540);
}

// Render & Unduh Kartu (Depan / Belakang) HD 880x540 PNG
function downloadMemberCard(side = 'front') {
    const exportCanvas = document.createElement('canvas');
    exportCanvas.width = 880;
    exportCanvas.height = 540;
    const ctx = exportCanvas.getContext('2d');

    drawCardBase(ctx);

    if (side === 'front') {
        const qrSourceCanvas = document.getElementById('qrCanvasDirect');
        if (!qrSourceCanvas) return;

        // Header Brand
        ctx.fillStyle = '#F6CD46';
        ctx.font = 'bold 21px sans-serif';
        ctx.fillText(memberData.bizName, 52, 72);

        ctx.fillStyle = 'rgba(255, 255, 255, 0.65)';
        ctx.font = '600 17px sans-serif';
        ctx.fillText('OFFICIAL DIGITAL PASS', 52, 98);

        // Badge Paket
        drawRoundRect(ctx, 695, 44, 132, 44, 22);
        ctx.fillStyle = '#F6CD46';
        ctx.fill();
        ctx.fillStyle = '#20163F';
        ctx.font = 'bold 20px sans-serif';
        ctx.textAlign = 'center';
        ctx.fillText(memberData.packageName, 761, 73);
        ctx.textAlign = 'left';

        // Info Pemegang Kartu
        ctx.fillStyle = 'rgba(255, 255, 255, 0.65)';
        ctx.font = '600 17px sans-serif';
        ctx.fillText('PEMEGANG KARTU', 52, 178);

        ctx.fillStyle = '#FFFFFF';
        ctx.font = 'bold 42px sans-serif';
        ctx.fillText(memberData.parentName, 52, 226);

        if (memberData.childName) {
            ctx.fillStyle = '#F6CD46';
            ctx.font = '600 23px sans-serif';
            ctx.fillText('Ananda: ' + memberData.childName, 52, 264);
        }

        // Nomor ID Member
        ctx.fillStyle = 'rgba(255, 255, 255, 0.65)';
        ctx.font = '600 16px sans-serif';
        ctx.fillText('NOMOR ID MEMBER', 52, 338);

        ctx.fillStyle = '#F6CD46';
        ctx.font = 'bold 30px monospace';
        ctx.fillText(memberData.memberId, 52, 375);

        // Kuota & Berlaku S/D
        ctx.fillStyle = 'rgba(255, 255, 255, 0.65)';
        ctx.font = '600 16px sans-serif';
        ctx.fillText('KUOTA', 52, 436);
        ctx.fillText('BERLAKU S/D', 240, 436);

        ctx.fillStyle = '#FFFFFF';
        ctx.font = 'bold 25px sans-serif';
        ctx.fillText(memberData.tickets, 52, 470);
        ctx.fillText(memberData.validUntil, 240, 470);

        // Kotak Putih & QR Asli
        drawRoundRect(ctx, 560, 165, 268, 268, 28);
        ctx.fillStyle = '#FFFFFF';
        ctx.fill();
        ctx.drawImage(qrSourceCanvas, 582, 187, 224, 224);

        ctx.fillStyle = 'rgba(255, 255, 255, 0.75)';
        ctx.font = '500 17px sans-serif';
        ctx.textAlign = 'center';
        ctx.fillText('Scan di Pintu Masuk', 694, 466);

    } else {
        // SISI BELAKANG: PERINGATAN & ATURAN PENGGUNAAN
        ctx.fillStyle = '#F6CD46';
        ctx.font = 'bold 21px sans-serif';
        ctx.fillText('PERINGATAN & ATURAN PENGGUNAAN', 52, 66);

        ctx.fillStyle = 'rgba(255, 255, 255, 0.68)';
        ctx.font = '600 15px sans-serif';
        ctx.fillText(memberData.bizName + ' • SYARAT & KETENTUAN MEMBER', 52, 92);

        // Pill ID Member di Kanan Atas
        drawRoundRect(ctx, 648, 44, 180, 40, 20);
        ctx.fillStyle = 'rgba(246, 205, 70, 0.18)';
        ctx.fill();
        ctx.lineWidth = 1.5;
        ctx.strokeStyle = 'rgba(246, 205, 70, 0.55)';
        ctx.stroke();

        ctx.fillStyle = '#F6CD46';
        ctx.font = 'bold 18px monospace';
        ctx.textAlign = 'center';
        ctx.fillText(memberData.memberId, 738, 70);
        ctx.textAlign = 'left';

        // Garis Pemisah Emas Tipis
        ctx.beginPath();
        ctx.moveTo(52, 112);
        ctx.lineTo(828, 112);
        ctx.strokeStyle = 'rgba(246, 205, 70, 0.3)';
        ctx.lineWidth = 1.5;
        ctx.stroke();

        const rules = [
            { title: 'Wajib Scan QR:', text: 'Tunjukkan & pindai QR kartu di loket sebelum anak memasuki wahana.' },
            { title: 'Wajib Kaus Kaki:', text: 'Anak & pendamping wajib memakai kaus kaki anti-slip di area bermain.' },
            { title: 'Ketentuan Kuota:', text: '1 tiket untuk 1 anak; sisa kuota hangus jika masa berlaku kartu berakhir.' },
            { title: 'Kebersihan Area:', text: 'Dilarang membawa makanan, minuman, atau benda tajam ke dalam area.' },
            { title: 'Pengawasan Anak:', text: 'Orang tua/pendamping wajib mengawasi buah hati selama bermain.' },
            { title: 'Kartu Hilang:', text: 'Segera lapor ke kasir untuk pemblokiran & penerbitan ulang kartu.' }
        ];

        let startY = 152;
        rules.forEach((rule, idx) => {
            // Lingkaran Nomor Emas
            ctx.beginPath();
            ctx.arc(66, startY - 6, 13, 0, Math.PI * 2);
            ctx.fillStyle = '#F6CD46';
            ctx.fill();

            ctx.fillStyle = '#20163F';
            ctx.font = 'bold 15px sans-serif';
            ctx.textAlign = 'center';
            ctx.fillText(String(idx + 1), 66, startY - 1);
            ctx.textAlign = 'left';

            // Judul Rule (Emas) + Isi Rule (Putih)
            ctx.fillStyle = '#F6CD46';
            ctx.font = 'bold 17px sans-serif';
            ctx.fillText(rule.title, 92, startY);
            const titleWidth = ctx.measureText(rule.title).width;

            ctx.fillStyle = 'rgba(255, 255, 255, 0.92)';
            ctx.font = '500 17px sans-serif';
            ctx.fillText(' ' + rule.text, 92 + titleWidth, startY);

            startY += 49;
        });

        // Garis Footer Belakang
        ctx.beginPath();
        ctx.moveTo(52, 452);
        ctx.lineTo(828, 452);
        ctx.strokeStyle = 'rgba(246, 205, 70, 0.3)';
        ctx.lineWidth = 1.5;
        ctx.stroke();

        ctx.fillStyle = 'rgba(255, 255, 255, 0.78)';
        ctx.font = '500 15px sans-serif';
        ctx.fillText(memberData.bizAddress, 52, 488);

        ctx.fillStyle = '#F6CD46';
        ctx.font = 'bold 16px sans-serif';
        ctx.textAlign = 'right';
        ctx.fillText('WA / Info: ' + memberData.bizPhone, 828, 488);
        ctx.textAlign = 'left';
    }

    const cleanId = memberData.memberId.replace(/[^A-Za-z0-9\-]/g, '') || 'Riatar';
    const fileLabel = (side === 'back') ? 'Belakang' : 'Depan';
    const link = document.createElement('a');
    link.download = 'Kartu_' + fileLabel + '_' + cleanId + '.png';
    link.href = exportCanvas.toDataURL('image/png');
    link.click();

    if (typeof showRiatarToast === 'function') {
        showRiatarToast('Gambar Kartu ' + fileLabel + ' berhasil diunduh!', 'success');
    }
}
</script>

<?php require_once '../includes/footer.php'; ?>