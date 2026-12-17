<?php
// pages/tambah_member.php
require_once '../config/database.php';
require_once '../includes/header.php';
require_once '../includes/sidebar.php';

$packages = $pdo->query("SELECT * FROM packages ORDER BY price ASC")->fetchAll();
$first_days = (int)($packages[0]['active_days'] ?? $packages[0]['validity_days'] ?? $packages[0]['duration_days'] ?? 30);
?>

<style>
    .step-badge {
        width: 26px;
        height: 26px;
        border-radius: 50%;
        background-color: #DC2626;
        color: #FFFFFF;
        font-size: 0.8rem;
        font-weight: 700;
        display: inline-flex;
        align-items: center;
        justify-content: center;
    }
    .package-option {
        cursor: pointer;
        border: 2px solid #EAE6F5;
        border-radius: 18px;
        padding: 20px;
        transition: all 0.2s ease;
        background: #FFFFFF;
        height: 100%;
        position: relative;
    }
    .package-option:hover {
        border-color: #9F7AEA;
        transform: translateY(-2px);
    }
    .package-option.selected {
        border-color: #20163F;
        background: #FCFAFF;
        box-shadow: 0 10px 24px rgba(32, 22, 63, 0.08);
    }
    .method-pill {
        cursor: pointer;
        border: 1.5px solid #E2E8F0;
        border-radius: 12px;
        padding: 11px 14px;
        font-weight: 600;
        font-size: 0.86rem;
        text-align: center;
        transition: all 0.18s ease;
        background: #F8FAFC;
    }
    .method-pill:hover {
        border-color: #20163F;
    }
    .method-pill.active {
        border-color: #20163F;
        background: #20163F;
        color: #F6CD46;
        box-shadow: 0 6px 14px rgba(32, 22, 63, 0.16);
    }
    .summary-card {
        position: sticky;
        top: 24px;
        border-radius: 22px;
        background: #FFFFFF;
        border: 1px solid #EFEBF7;
    }
</style>

<div id="content">
    <div class="mb-4">
        <h3 class="fw-bold mb-1" style="color: #20163F;">Pendaftaran Member Baru</h3>
        <p class="text-muted mb-0">Isi data pelanggan, pilih paket bermain, dan catat metode pembayaran.</p>
    </div>

    <?php if (isset($_SESSION['reg_error'])): ?>
        <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm rounded-3 mb-4">
            <i class="bi bi-exclamation-triangle-fill me-2"></i> <?= $_SESSION['reg_error']; unset($_SESSION['reg_error']); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <form action="../actions/proses_pendaftaran.php" method="POST" id="formPendaftaran">
        <div class="row g-4">
            <!-- KOLOM KIRI: FORM DATA, PAKET, & METODE BAYAR -->
            <div class="col-lg-8">
                <!-- Langkah 1: Data Member -->
                <div class="card border-0 shadow-sm p-4 mb-4 bg-white" style="border-radius: 20px;">
                    <div class="d-flex align-items-center gap-2 mb-3">
                        <span class="step-badge">1</span>
                        <h5 class="fw-bold mb-0" style="color: #20163F;">Data member</h5>
                    </div>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Nama penanggung jawab *</label>
                            <input type="text" name="parent_name" id="inputParentName" class="form-control bg-light border-0 py-2.5" placeholder="Contoh: Rina Marlina" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">No. HP (WhatsApp) *</label>
                            <input type="text" name="phone_number" id="inputPhone" class="form-control bg-light border-0 py-2.5" placeholder="08xx-xxxx-xxxx" maxlength="16" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Nama anak <span class="text-muted fw-normal">(opsional)</span></label>
                            <input type="text" name="child_name" id="inputChildName" class="form-control bg-light border-0 py-2.5" placeholder="Nama anak yang bermain">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Email <span class="text-muted fw-normal">(opsional)</span></label>
                            <input type="email" name="email" class="form-control bg-light border-0 py-2.5" placeholder="nama@email.com">
                        </div>
                    </div>
                </div>

                <!-- Langkah 2: Pilih Paket -->
                <div class="card border-0 shadow-sm p-4 mb-4 bg-white" style="border-radius: 20px;">
                    <div class="d-flex align-items-center gap-2 mb-3">
                        <span class="step-badge">2</span>
                        <h5 class="fw-bold mb-0" style="color: #20163F;">Pilih paket</h5>
                    </div>
                    <div class="row g-3">
                        <?php foreach ($packages as $idx => $pkg): 
                            $pkg_days   = (int)($pkg['active_days'] ?? $pkg['validity_days'] ?? $pkg['duration_days'] ?? 30);
                            $per_ticket = $pkg['ticket_quota'] > 0 ? round($pkg['price'] / $pkg['ticket_quota']) : $pkg['price'];
                            $is_first   = ($idx === 0);
                            $badge_bg   = ($idx === 0) ? 'bg-success-subtle text-success' : (($idx === 1) ? 'bg-primary-subtle text-primary' : 'bg-warning-subtle text-dark');
                        ?>
                        <div class="col-md-4">
                            <div class="package-option <?= $is_first ? 'selected' : '' ?>" 
                                 onclick="selectPackage(this, <?= (int)$pkg['id'] ?>, '<?= htmlspecialchars(addslashes($pkg['name'])) ?>', <?= (int)$pkg['price'] ?>, <?= (int)$pkg['ticket_quota'] ?>, <?= $pkg_days ?>)">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <span class="badge <?= $badge_bg ?> fw-bold px-2.5 py-1"><?= htmlspecialchars($pkg['name']) ?></span>
                                    <?php if ($idx === count($packages) - 1): ?>
                                        <span class="badge bg-warning text-dark fw-bold" style="font-size: 0.68rem;">Paling hemat</span>
                                    <?php endif; ?>
                                </div>
                                <h4 class="fw-bold mb-0" style="color: #20163F;">Rp<?= number_format($pkg['price'], 0, ',', '.') ?></h4>
                                <div class="text-muted small mb-3">setara Rp<?= number_format($per_ticket, 0, ',', '.') ?> per tiket</div>
                                <ul class="list-unstyled small text-muted mb-0 d-flex flex-column gap-1.5">
                                    <li><i class="bi bi-check2 text-success me-1 fw-bold"></i> <?= (int)$pkg['ticket_quota'] ?> tiket masuk</li>
                                    <li><i class="bi bi-check2 text-success me-1 fw-bold"></i> Aktif <?= $pkg_days ?> hari</li>
                                    <li><i class="bi bi-check2 text-success me-1 fw-bold"></i> Kartu QR digital</li>
                                </ul>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <input type="hidden" name="package_id" id="selectedPackageId" value="<?= (int)($packages[0]['id'] ?? 1) ?>">
                </div>

                <!-- Langkah 3: Metode & Status Pembayaran -->
                <div class="card border-0 shadow-sm p-4 bg-white" style="border-radius: 20px;">
                    <div class="d-flex align-items-center gap-2 mb-3">
                        <span class="step-badge">3</span>
                        <h5 class="fw-bold mb-0" style="color: #20163F;">Metode & Status Pembayaran</h5>
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-4">
                            <div class="method-pill active" onclick="selectPaymentMethod(this, 'Tunai')">
                                <i class="bi bi-cash-coin me-1"></i> Tunai
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="method-pill" onclick="selectPaymentMethod(this, 'QRIS')">
                                <i class="bi bi-qr-code me-1"></i> QRIS
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="method-pill" onclick="selectPaymentMethod(this, 'Transfer Bank')">
                                <i class="bi bi-bank me-1"></i> Transfer
                            </div>
                        </div>
                    </div>
                    <input type="hidden" name="payment_method" id="selectedPaymentMethod" value="Tunai">

                    <!-- Status Pembayaran Langsung -->
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Status Pembayaran</label>
                        <select name="payment_status" id="selectPaymentStatus" class="form-select bg-light border-0 fw-semibold" onchange="updateSummaryStatus()">
                            <option value="LUNAS" selected>LUNAS — Langsung Aktifkan Kartu Member</option>
                            <option value="MENUNGGU">MENUNGGU — Bayar Nanti / Verifikasi</option>
                        </select>
                    </div>

                    <!-- A. PANEL TUNAI: Kalkulator Kembalian -->
                    <div id="cashCalculatorBox" class="p-3 rounded-3" style="background: #F8FAFC; border: 1px dashed #CBD5E1;">
                        <div class="row g-2 align-items-center">
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold mb-1">Uang Tunai Diterima (Rp)</label>
                                <input type="number" id="cashReceivedInput" class="form-control bg-white fw-bold" placeholder="Contoh: 100000" oninput="calculateChange()">
                                <div class="d-flex gap-1 mt-2">
                                    <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2" onclick="setExactCash()">Uang Pas</button>
                                    <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2" onclick="setCashAmount(100000)">100rb</button>
                                    <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2" onclick="setCashAmount(200000)">200rb</button>
                                    <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2" onclick="setCashAmount(300000)">300rb</button>
                                </div>
                            </div>
                            <div class="col-md-6 text-md-end mt-2 mt-md-0">
                                <div class="text-muted small">Kembalian Pelanggan</div>
                                <div class="fw-bold fs-4 text-success" id="cashChangeDisplay">Rp0</div>
                            </div>
                        </div>
                    </div>

                    <!-- B. PANEL NON-TUNAI (QRIS / Transfer): Catatan Pembukuan Kasir -->
                    <div id="nonCashNoteBox" class="p-3 rounded-3" style="display: none; background: #F8FAFC; border: 1px dashed #CBD5E1;">
                        <div class="d-flex align-items-center gap-2.5 small text-muted">
                            <i class="bi bi-check2-circle text-success fs-5"></i>
                            <div>
                                Pembayaran dilakukan melalui <strong class="text-dark" id="nonCashMethodLabel">QRIS</strong> di meja kasir. Pastikan dana masuk sudah diterima sebelum menyimpan transaksi sebagai <strong class="text-success">LUNAS</strong>.
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- KOLOM KANAN: LIVE SUMMARY STICKY -->
            <div class="col-lg-4">
                <div class="summary-card shadow-sm p-4">
                    <div class="text-muted small fw-bold text-uppercase mb-3" style="letter-spacing: 0.8px;">RINGKASAN PENDAFTARAN</div>

                    <div class="p-3 rounded-3 mb-3" style="background: #F7F5FA;">
                        <div class="small text-muted">Penanggung Jawab</div>
                        <div class="fw-bold text-dark" id="previewParentName">-</div>
                        <div class="small text-muted mt-1" id="previewChildWrap" style="display:none;">
                            Anak: <strong class="text-primary" id="previewChildName"></strong>
                        </div>
                    </div>

                    <div class="d-flex flex-column gap-2.5 small mb-3">
                        <div class="d-flex justify-content-between">
                            <span class="text-muted">Paket</span>
                            <span class="fw-bold text-dark" id="sumPkgName"><?= htmlspecialchars($packages[0]['name'] ?? 'VIP') ?></span>
                        </div>
                        <div class="d-flex justify-content-between">
                            <span class="text-muted">Kuota</span>
                            <span class="fw-bold text-dark" id="sumPkgQuota"><?= (int)($packages[0]['ticket_quota'] ?? 10) ?> tiket</span>
                        </div>
                        <div class="d-flex justify-content-between">
                            <span class="text-muted">Mulai aktif</span>
                            <span class="fw-bold text-dark"><?= date('d M Y') ?></span>
                        </div>
                        <div class="d-flex justify-content-between">
                            <span class="text-muted">Berakhir</span>
                            <span class="fw-bold text-dark" id="sumValidUntil"><?= date('d M Y', strtotime("+{$first_days} days")) ?></span>
                        </div>
                        <div class="d-flex justify-content-between">
                            <span class="text-muted">E-Karcis Reward</span>
                            <span class="fw-bold text-dark">0 karcis (+1/scan)</span>
                        </div>
                        <div class="d-flex justify-content-between">
                            <span class="text-muted">Metode</span>
                            <span class="fw-bold text-dark" id="sumMethod">Tunai</span>
                        </div>
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="text-muted">Status awal</span>
                            <span class="badge bg-success px-2.5 py-1" id="sumStatusBadge">LUNAS</span>
                        </div>
                    </div>

                    <hr class="my-3">

                    <div class="d-flex justify-content-between align-items-baseline mb-3">
                        <span class="text-muted fw-semibold">Total</span>
                        <h3 class="fw-bold mb-0" style="color: #20163F;" id="sumTotalPrice">Rp<?= number_format($packages[0]['price'] ?? 100000, 0, ',', '.') ?></h3>
                    </div>

                    <button type="submit" class="btn w-100 fw-bold py-3 rounded-3 shadow-sm mb-2" style="background-color: #F6CD46; color: #20163F;">
                        Proses transaksi &rarr;
                    </button>

                    <div class="text-muted text-center" style="font-size: 0.74rem;" id="sumFooterNote">
                        <i class="bi bi-check-circle-fill text-success me-1"></i> Kartu QR langsung aktif setelah transaksi disimpan.
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

<script>
let currentPackagePrice = <?= (int)($packages[0]['price'] ?? 100000) ?>;

function selectPackage(el, id, name, price, quota, days) {
    document.querySelectorAll('.package-option').forEach(opt => opt.classList.remove('selected'));
    el.classList.add('selected');

    currentPackagePrice = price;
    document.getElementById('selectedPackageId').value = id;
    document.getElementById('sumPkgName').innerText = name;
    document.getElementById('sumPkgQuota').innerText = quota + ' tiket';
    document.getElementById('sumTotalPrice').innerText = 'Rp' + Number(price).toLocaleString('id-ID');

    const expDate = new Date();
    expDate.setDate(expDate.getDate() + days);
    document.getElementById('sumValidUntil').innerText = expDate.toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' });

    calculateChange();
}

function selectPaymentMethod(el, method) {
    document.querySelectorAll('.method-pill').forEach(p => p.classList.remove('active'));
    el.classList.add('active');
    document.getElementById('selectedPaymentMethod').value = method;
    document.getElementById('sumMethod').innerText = method;

    if (method === 'Tunai') {
        document.getElementById('cashCalculatorBox').style.display = 'block';
        document.getElementById('nonCashNoteBox').style.display = 'none';
    } else {
        document.getElementById('cashCalculatorBox').style.display = 'none';
        document.getElementById('nonCashNoteBox').style.display = 'block';
        document.getElementById('nonCashMethodLabel').innerText = method;
    }
}

function updateSummaryStatus() {
    const status = document.getElementById('selectPaymentStatus').value;
    const badge  = document.getElementById('sumStatusBadge');
    const note   = document.getElementById('sumFooterNote');
    if (status === 'LUNAS') {
        badge.className = 'badge bg-success px-2.5 py-1';
        badge.innerText = 'LUNAS';
        note.innerHTML = '<i class="bi bi-check-circle-fill text-success me-1"></i> Kartu QR langsung aktif setelah transaksi disimpan.';
    } else {
        badge.className = 'badge bg-warning text-dark px-2.5 py-1';
        badge.innerText = 'MENUNGGU';
        note.innerHTML = '<i class="bi bi-info-circle me-1"></i> Membership baru aktif setelah pembayaran dikonfirmasi.';
    }
}

function setExactCash() {
    document.getElementById('cashReceivedInput').value = currentPackagePrice;
    calculateChange();
}

function setCashAmount(val) {
    document.getElementById('cashReceivedInput').value = val;
    calculateChange();
}

function calculateChange() {
    const received = parseInt(document.getElementById('cashReceivedInput').value || '0', 10);
    const display  = document.getElementById('cashChangeDisplay');
    if (!received) {
        display.className = 'fw-bold fs-4 text-success';
        display.innerText = 'Rp0';
        return;
    }
    const diff = received - currentPackagePrice;
    if (diff < 0) {
        display.className = 'fw-bold fs-4 text-danger';
        display.innerText = 'Kurang Rp' + Math.abs(diff).toLocaleString('id-ID');
    } else {
        display.className = 'fw-bold fs-4 text-success';
        display.innerText = 'Rp' + diff.toLocaleString('id-ID');
    }
}

// Auto-format Nomor HP (08xx-xxxx-xxxx)
document.getElementById('inputPhone').addEventListener('input', function() {
    let digits = this.value.replace(/\D/g, '');
    if (digits.length > 4 && digits.length <= 8) {
        this.value = digits.slice(0, 4) + '-' + digits.slice(4);
    } else if (digits.length > 8) {
        this.value = digits.slice(0, 4) + '-' + digits.slice(4, 8) + '-' + digits.slice(8, 13);
    } else {
        this.value = digits;
    }
});

// Live Preview Nama Pelanggan
document.getElementById('inputParentName').addEventListener('input', function() {
    document.getElementById('previewParentName').innerText = this.value.trim() || '-';
});
document.getElementById('inputChildName').addEventListener('input', function() {
    const val = this.value.trim();
    const wrap = document.getElementById('previewChildWrap');
    if (val) {
        wrap.style.display = 'block';
        document.getElementById('previewChildName').innerText = val;
    } else {
        wrap.style.display = 'none';
    }
});
</script>

<?php require_once '../includes/footer.php'; ?>