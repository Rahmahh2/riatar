<?php
// pages/scan_qr.php
require_once '../config/database.php';
require_once '../includes/header.php';
require_once '../includes/sidebar.php';

// Ambil daftar member aktif untuk simulasi testing cepat
$test_members = $pdo->query("
    SELECT m.parent_name, m.member_id, m.qr_token, m.remaining_tickets, p.name AS package_name
    FROM members m
    JOIN packages p ON m.package_id = p.id
    WHERE m.qr_token IS NOT NULL
    ORDER BY m.created_at DESC LIMIT 4
")->fetchAll();

// Ambil 3 log pemindaian terakhir hari ini untuk monitor cepat petugas pintu
$recent_scans = $pdo->query("
    SELECT tl.*, m.parent_name, m.member_id AS member_code
    FROM ticket_logs tl
    JOIN members m ON tl.member_id = m.id
    ORDER BY tl.created_at DESC LIMIT 3
")->fetchAll();

$has_success = isset($_SESSION['scan_success']);
$has_error   = isset($_SESSION['scan_error']);
?>

<style>
    /* Bingkai Scanner Modern Sesuai Desain UI */
    .scanner-box {
        background-color: #20163F;
        border-radius: 24px;
        box-shadow: 0 12px 32px rgba(32, 22, 63, 0.22);
        position: relative;
        overflow: hidden;
    }
    .scanner-frame {
        position: relative;
        width: 240px;
        height: 240px;
        margin: 0 auto;
        border-radius: 20px;
        background: rgba(255, 255, 255, 0.04);
        display: flex;
        align-items: center;
        justify-content: center;
        overflow: hidden;
    }
    /* Sudut Kuning Khas Desain Riatar */
    .corner { position: absolute; width: 34px; height: 34px; border-color: #F6CD46; border-style: solid; z-index: 10; pointer-events: none; }
    .corner-tl { top: 14px; left: 14px; border-width: 4px 0 0 4px; border-top-left-radius: 12px; }
    .corner-tr { top: 14px; right: 14px; border-width: 4px 4px 0 0; border-top-right-radius: 12px; }
    .corner-bl { bottom: 14px; left: 14px; border-width: 0 0 4px 4px; border-bottom-left-radius: 12px; }
    .corner-br { bottom: 14px; right: 14px; border-width: 0 4px 4px 0; border-bottom-right-radius: 12px; }

    /* Garis Laser Merah Animasi */
    .laser-line {
        position: absolute;
        left: 20px;
        right: 20px;
        height: 3px;
        background: linear-gradient(90deg, transparent, #FF4D6D, transparent);
        box-shadow: 0 0 12px #FF4D6D;
        z-index: 10;
        pointer-events: none;
        animation: scanAnim 2.2s infinite ease-in-out;
    }
    @keyframes scanAnim {
        0%, 100% { top: 24px; }
        50% { top: 210px; }
    }
    #reader video {
        object-fit: cover !important;
        border-radius: 16px;
    }
</style>

<div id="content">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
        <div>
            <h3 class="fw-bold mb-1" style="color: #20163F;">Scan QR Pintu Masuk</h3>
            <p class="text-muted mb-0">Arahkan kamera ke QR kartu member atau gunakan alat pemindai barcode.</p>
        </div>
        <span class="badge rounded-pill px-3 py-2 fw-bold" style="background-color: #F6CD46; color: #20163F;">
            <i class="bi bi-door-open-fill me-1"></i> Pintu masuk aktif
        </span>
    </div>

    <div class="row g-4 justify-content-center">
        <!-- KOLOM UTAMA: SCANNER & INPUT -->
        <div class="col-lg-6">
            
            <!-- Notifikasi Hasil Scan -->
            <?php if ($has_error): ?>
                <div class="alert border-0 rounded-4 shadow-sm p-3 mb-4 d-flex align-items-center gap-3" style="background-color: #FEE2E2; color: #991B1B;">
                    <div class="bg-danger text-white rounded-circle d-flex align-items-center justify-content-center flex-shrink-0" style="width: 42px; height: 42px;">
                        <i class="bi bi-x-lg fs-5"></i>
                    </div>
                    <div>
                        <div class="fw-bold">Akses Ditolak!</div>
                        <div class="small"><?= $_SESSION['scan_error']; unset($_SESSION['scan_error']); ?></div>
                    </div>
                </div>
            <?php endif; ?>

            <?php if ($has_success): ?>
                <div class="alert border-0 rounded-4 shadow-sm p-3 mb-4 d-flex align-items-center gap-3 text-white" style="background-color: #0F766E;">
                    <div class="bg-white text-success rounded-circle d-flex align-items-center justify-content-center flex-shrink-0" style="width: 42px; height: 42px;">
                        <i class="bi bi-check-lg fs-5 fw-bold"></i>
                    </div>
                    <div>
                        <div class="fw-bold">Kartu Valid!</div>
                        <div class="small"><?= $_SESSION['scan_success']; unset($_SESSION['scan_success']); ?></div>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Kotak Pemindai -->
            <div class="card border-0 p-4 p-md-5 text-center scanner-box">
                <!-- Area Kamera / Bingkai QR -->
                <div class="scanner-frame mb-3">
                    <div class="corner corner-tl"></div>
                    <div class="corner corner-tr"></div>
                    <div class="corner corner-bl"></div>
                    <div class="corner corner-br"></div>
                    <div class="laser-line"></div>

                    <!-- Placeholder Ikon saat kamera mati -->
                    <div id="cameraPlaceholder" class="text-center p-3">
                        <i class="bi bi-qr-code-scan text-white opacity-50" style="font-size: 4.5rem;"></i>
                        <div class="small text-white-50 mt-2">Kamera siap digunakan</div>
                    </div>

                    <!-- Container Webcam Live -->
                    <div id="reader" style="width: 100%; height: 100%; display: none;"></div>
                </div>

                <!-- Tombol Kontrol Kamera -->
                <div class="mb-4">
                    <button type="button" id="btnToggleCamera" class="btn btn-sm rounded-pill px-4 py-2 fw-bold" style="background-color: rgba(246, 205, 70, 0.15); color: #F6CD46; border: 1px solid #F6CD46;">
                        <i class="bi bi-camera-video-fill me-1"></i> Nyalakan Kamera QR
                    </button>
                    <div id="cameraStatus" class="small text-white-50 mt-2"></div>
                </div>

                <!-- Form Input Token (Untuk Barcode Scanner Fisik atau Paste Manual) -->
                <form id="scanForm" action="../actions/proses_scan.php" method="POST">
                    <div class="input-group shadow-sm rounded-pill overflow-hidden">
                        <input type="text" id="qrTokenInput" name="qr_token" class="form-control px-4 py-3 border-0" placeholder="Scan atau ketik token kartu..." required autofocus autocomplete="off">
                        <button class="btn btn-warning px-4 fw-bold" type="submit">Validasi</button>
                    </div>
                </form>

                <!-- Simulasi Klik Cepat Member -->
                <?php if (count($test_members) > 0): ?>
                <div class="text-start mt-4 p-3 rounded-4" style="background: rgba(255,255,255,0.08); border: 1px dashed rgba(255,255,255,0.25);">
                    <div class="small text-warning fw-bold mb-2"><i class="bi bi-lightning-charge-fill"></i> Simulasi Scan 1-Klik (Testing):</div>
                    <div class="d-flex flex-wrap gap-2">
                        <?php foreach ($test_members as $tm): ?>
                            <button type="button" onclick="quickScan('<?= htmlspecialchars($tm['qr_token']) ?>')" class="btn btn-sm btn-light rounded-pill px-3 fw-semibold" style="font-size: 0.75rem;">
                                <?= htmlspecialchars($tm['parent_name']) ?> (<?= $tm['remaining_tickets'] ?> tiket)
                            </button>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- KOLOM KANAN: MONITOR AKTIVITAS PINTU TERBARU -->
        <div class="col-lg-5">
            <div class="card border-0 shadow-sm p-4 rounded-4 bg-white">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h6 class="fw-bold mb-0" style="color: #20163F;">Aktivitas pintu terakhir</h6>
                    <a href="riwayat_tiket.php" class="text-decoration-none small fw-bold" style="color: #6236D6;">Semua log &rarr;</a>
                </div>

                <div class="d-flex flex-column gap-2">
                    <?php if (count($recent_scans) > 0): ?>
                        <?php foreach ($recent_scans as $rs): 
                            $ok = ($rs['status'] === 'BERHASIL');
                        ?>
                        <div class="p-3 rounded-3 d-flex justify-content-between align-items-center" style="background-color: #FAF8F5;">
                            <div>
                                <div class="fw-bold text-dark small"><?= htmlspecialchars($rs['parent_name']) ?> <span class="text-muted fw-normal">(<?= $rs['member_code'] ?>)</span></div>
                                <div class="small <?= $ok ? 'text-success' : 'text-danger' ?>">
                                    <?= $ok ? "Masuk valid (-{$rs['used_tickets']} tiket) &middot; {$rs['validation_code']}" : htmlspecialchars($rs['rejection_reason']) ?>
                                </div>
                            </div>
                            <span class="badge bg-white text-muted border small"><?= date('H:i', strtotime($rs['created_at'])) ?></span>
                        </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="text-center py-4 text-muted small">Belum ada aktivitas pemindaian hari ini.</div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Library HTML5-QRCode untuk Kamera Browser -->
<script src="https://unpkg.com/html5-qrcode" type="text/javascript"></script>
<script>
// 1. Efek Suara Beep Otomatis Menggunakan Web Audio API
function playBeep(type) {
    try {
        const audioCtx = new (window.AudioContext || window.webkitAudioContext)();
        const oscillator = audioCtx.createOscillator();
        const gainNode = audioCtx.createGain();
        oscillator.connect(gainNode);
        gainNode.connect(audioCtx.destination);

        if (type === 'success') {
            oscillator.type = 'sine';
            oscillator.frequency.setValueAtTime(880, audioCtx.currentTime); // Nada tinggi cerah
            oscillator.frequency.setValueAtTime(1174.66, audioCtx.currentTime + 0.1);
            gainNode.gain.setValueAtTime(0.2, audioCtx.currentTime);
            oscillator.start();
            oscillator.stop(audioCtx.currentTime + 0.25);
        } else {
            oscillator.type = 'sawtooth';
            oscillator.frequency.setValueAtTime(220, audioCtx.currentTime); // Nada rendah peringatan
            gainNode.gain.setValueAtTime(0.25, audioCtx.currentTime);
            oscillator.start();
            oscillator.stop(audioCtx.currentTime + 0.4);
        }
    } catch (e) {}
}

<?php if ($has_success): ?>
    playBeep('success');
<?php elseif ($has_error): ?>
    playBeep('error');
<?php endif; ?>

// 2. Fungsi Simulasi Klik Cepat
function quickScan(token) {
    document.getElementById('qrTokenInput').value = token;
    document.getElementById('scanForm').submit();
}

// 3. Kontrol Kamera Webcam Live
let html5QrCode = null;
let isScanning = false;

const btnToggle = document.getElementById('btnToggleCamera');
const placeholder = document.getElementById('cameraPlaceholder');
const readerDiv = document.getElementById('reader');
const statusText = document.getElementById('cameraStatus');

btnToggle.addEventListener('click', async function() {
    if (!isScanning) {
        try {
            placeholder.style.display = 'none';
            readerDiv.style.display = 'block';
            statusText.innerText = 'Meminta izin akses kamera...';

            html5QrCode = new Html5Qrcode("reader");
            await html5QrCode.start(
                { facingMode: "environment" },
                { fps: 10, qrbox: { width: 180, height: 180 } },
                (decodedText) => {
                    // Saat QR terbaca oleh kamera, langsung isi form & kirim ke server
                    html5QrCode.stop().then(() => {
                        document.getElementById('qrTokenInput').value = decodedText;
                        document.getElementById('scanForm').submit();
                    });
                },
                (errorMessage) => {}
            );

            isScanning = true;
            btnToggle.innerHTML = '<i class="bi bi-stop-circle-fill me-1"></i> Matikan Kamera';
            btnToggle.style.backgroundColor = '#DC2626';
            btnToggle.style.color = '#FFFFFF';
            btnToggle.style.borderColor = '#DC2626';
            statusText.innerText = 'Arahkan QR Code kartu member ke kotak kamera';
        } catch (err) {
            placeholder.style.display = 'block';
            readerDiv.style.display = 'none';
            statusText.innerText = 'Kamera tidak tersedia atau izin ditolak browser.';
        }
    } else {
        if (html5QrCode) {
            await html5QrCode.stop();
        }
        isScanning = false;
        readerDiv.style.display = 'none';
        placeholder.style.display = 'block';
        btnToggle.innerHTML = '<i class="bi bi-camera-video-fill me-1"></i> Nyalakan Kamera QR';
        btnToggle.style.backgroundColor = 'rgba(246, 205, 70, 0.15)';
        btnToggle.style.color = '#F6CD46';
        btnToggle.style.borderColor = '#F6CD46';
        statusText.innerText = '';
    }
});
</script>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Jika hasil scan menampilkan status valid/sukses, ucapkan selamat datang
    const validAlert = document.querySelector('.alert-success');
    if (validAlert && 'speechSynthesis' in window) {
        setTimeout(() => {
            const u = new SpeechSynthesisUtterance("Tiket valid. Selamat bermain di Playground Riatar!");
            u.lang = 'id-ID';
            u.rate = 1.05;
            window.speechSynthesis.speak(u);
        }, 350);
    }
});
</script>

<?php require_once '../includes/footer.php'; ?>