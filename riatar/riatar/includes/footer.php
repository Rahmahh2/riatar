<!-- includes/footer.php -->
<style>
    /* 1. Animasi Masuk Halaman & Ruang Bawah Ekstra agar Tidak Tertutup Smart Dock */
    #content {
        animation: pageFadeIn 0.3s ease-out both;
        padding-bottom: 90px !important;
    }
    @keyframes pageFadeIn {
        from { opacity: 0; }
        to   { opacity: 1; }
    }

    /* Micro-Interaction Kartu & Tombol */
    .card {
        transition: box-shadow 0.22s ease;
    }
    .card:hover {
        box-shadow: 0 12px 28px rgba(32, 22, 63, 0.08) !important;
    }
    .btn {
        transition: transform 0.14s ease, box-shadow 0.18s ease, background-color 0.18s ease;
    }
    .btn:active {
        transform: scale(0.97);
    }

    /* 2. Modern Toast Notification (Pojok Kanan Atas) */
    .riatar-toast-container {
        position: fixed;
        top: 20px;
        right: 22px;
        z-index: 1080;
        display: flex;
        flex-direction: column;
        gap: 10px;
        max-width: 370px;
        width: calc(100% - 44px);
        pointer-events: none;
    }
    .riatar-toast {
        pointer-events: auto;
        background: rgba(255, 255, 255, 0.96);
        backdrop-filter: blur(12px);
        border-radius: 16px;
        padding: 14px 16px;
        box-shadow: 0 14px 34px rgba(32, 22, 63, 0.18);
        border: 1px solid rgba(32, 22, 63, 0.08);
        display: flex;
        align-items: flex-start;
        gap: 12px;
        position: relative;
        overflow: hidden;
        animation: toastSlideIn 0.35s cubic-bezier(0.22, 1, 0.36, 1) forwards;
    }
    .riatar-toast.hiding {
        animation: toastSlideOut 0.3s ease forwards;
    }
    @keyframes toastSlideIn {
        from { opacity: 0; transform: translateX(35px) scale(0.95); }
        to   { opacity: 1; transform: translateX(0) scale(1); }
    }
    @keyframes toastSlideOut {
        from { opacity: 1; transform: translateX(0); }
        to   { opacity: 0; transform: translateX(35px); }
    }
    .toast-progress {
        position: absolute;
        bottom: 0;
        left: 0;
        height: 3.5px;
        width: 100%;
        animation: toastProgressShrink 4.5s linear forwards;
    }
    @keyframes toastProgressShrink {
        from { width: 100%; }
        to   { width: 0%; }
    }

    /* 3. Floating Smart Dock (z-index di bawah modal Bootstrap 1055) */
    .riatar-smart-dock {
        position: fixed;
        bottom: 18px;
        right: 20px;
        z-index: 1030;
        display: flex;
        align-items: center;
        gap: 6px;
        background: rgba(32, 22, 63, 0.94);
        backdrop-filter: blur(12px);
        padding: 7px 12px;
        border-radius: 50px;
        box-shadow: 0 10px 28px rgba(32, 22, 63, 0.3);
        border: 1px solid rgba(246, 205, 70, 0.32);
    }
    .dock-btn {
        border: none;
        background: rgba(255, 255, 255, 0.1);
        color: #FFFFFF;
        border-radius: 50px;
        padding: 5px 11px;
        font-size: 0.75rem;
        font-weight: 600;
        display: inline-flex;
        align-items: center;
        gap: 5px;
        transition: all 0.18s ease;
        cursor: pointer;
    }
    .dock-btn:hover {
        background: #F6CD46;
        color: #20163F;
    }
    .dock-clock {
        color: #F6CD46;
        font-family: 'Courier New', monospace;
        font-weight: 700;
        font-size: 0.78rem;
        padding: 0 6px;
    }

    /* 4. Tombol Toggle Sidebar Mobile */
    .mobile-nav-fab {
        position: fixed;
        bottom: 18px;
        left: 18px;
        z-index: 1035;
        width: 46px;
        height: 46px;
        border-radius: 50%;
        background: #20163F;
        color: #F6CD46;
        border: 2px solid #F6CD46;
        box-shadow: 0 8px 20px rgba(32, 22, 63, 0.35);
        display: none;
        align-items: center;
        justify-content: center;
        font-size: 1.3rem;
    }
    @media (max-width: 991.98px) {
        .mobile-nav-fab { display: inline-flex; }
        #sidebar {
            position: fixed;
            left: -260px;
            top: 0;
            bottom: 0;
            z-index: 1050;
            transition: left 0.28s ease;
        }
        #sidebar.show-mobile {
            left: 0;
            box-shadow: 10px 0 30px rgba(0,0,0,0.35);
        }
        #content {
            margin-left: 0 !important;
            width: 100% !important;
            padding: 20px 16px 90px !important;
        }
    }

    /* Command Palette Modal (Ctrl+K) */
    .cmd-item {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 10px 14px;
        border-radius: 12px;
        text-decoration: none;
        color: #20163F;
        font-weight: 600;
        font-size: 0.88rem;
        transition: background 0.15s ease;
    }
    .cmd-item:hover {
        background: #F3EEFF;
        color: #5222C8;
    }
</style>

<!-- Container Toast Notification Melayang -->
<div class="riatar-toast-container" id="riatarToastContainer"></div>

<!-- Tombol Menu Mobile -->
<button type="button" class="mobile-nav-fab" id="btnMobileSidebar" title="Buka/Tutup Menu">
    <i class="bi bi-list"></i>
</button>

<!-- FLOATING SMART DOCK -->
<div class="riatar-smart-dock d-none d-md-flex">
    <span class="dock-clock" id="riatarLiveClock">--:--:--</span>
    <button type="button" class="dock-btn" id="btnToggleUiSound" onclick="RiatarAudio.toggleMute()" title="Aktifkan/Matikan Efek Suara">
        <i class="bi bi-volume-up-fill" id="iconUiSound"></i>
        <span id="labelUiSound">Suara ON</span>
    </button>
    <button type="button" class="dock-btn" onclick="togglePosFullscreen()" title="Mode Layar Penuh Kasir (POS)">
        <i class="bi bi-arrows-fullscreen" id="iconFullscreen"></i>
    </button>
    <button type="button" class="dock-btn" data-bs-toggle="modal" data-bs-target="#modalCommandPalette" title="Menu Cepat (Ctrl + K)">
        <i class="bi bi-search"></i>
        <span>Cepat <kbd class="bg-dark text-warning ms-1" style="font-size:0.65rem;">Ctrl+K</kbd></span>
    </button>
</div>

<!-- MODAL COMMAND PALETTE (CTRL+K) -->
<div class="modal fade" id="modalCommandPalette" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 rounded-4 shadow-lg overflow-hidden">
            <div class="p-3 border-bottom bg-light d-flex align-items-center gap-2">
                <i class="bi bi-search text-primary fs-5"></i>
                <input type="text" id="cmdSearchInput" class="form-control border-0 bg-transparent shadow-none fw-semibold" placeholder="Ketik nama halaman atau menu..." autocomplete="off">
                <span class="badge bg-secondary-subtle text-secondary">ESC</span>
            </div>
            <div class="modal-body p-2" style="max-height: 330px; overflow-y: auto;" id="cmdList">
                <a href="dashboard.php" class="cmd-item"><span><i class="bi bi-grid-fill me-2 text-primary"></i> Dashboard Utama</span><small class="text-muted">Ringkasan</small></a>
                <a href="tambah_member.php" class="cmd-item"><span><i class="bi bi-person-plus-fill me-2 text-success"></i> Pendaftaran Member Baru</span><small class="text-muted">Kasir</small></a>
                <a href="scan_qr.php" class="cmd-item"><span><i class="bi bi-qr-code-scan me-2 text-warning"></i> Scan QR Pintu Masuk</span><small class="text-muted">Validasi</small></a>
                <a href="monitor_bermain.php" class="cmd-item"><span><i class="bi bi-stopwatch-fill me-2 text-danger"></i> Monitor Area Bermain</span><small class="text-muted">Kehadiran</small></a>
                <a href="data_member.php" class="cmd-item"><span><i class="bi bi-people-fill me-2 text-info"></i> Data Member</span><small class="text-muted">Pelanggan</small></a>
                <a href="transaksi.php" class="cmd-item"><span><i class="bi bi-receipt me-2 text-dark"></i> Riwayat Transaksi</span><small class="text-muted">Keuangan</small></a>
                <a href="kartu_member.php" class="cmd-item"><span><i class="bi bi-credit-card-2-front-fill me-2 text-primary"></i> Kartu Member Digital</span><small class="text-muted">Cetak / WA</small></a>
                <a href="reward.php" class="cmd-item"><span><i class="bi bi-star-fill me-2 text-warning"></i> Katalog Reward & Poin</span><small class="text-muted">Loyalitas</small></a>
                <a href="laporan.php" class="cmd-item"><span><i class="bi bi-pie-chart-fill me-2 text-success"></i> Laporan & Analitik</span><small class="text-muted">Rekap</small></a>
                <a href="pengaturan.php" class="cmd-item"><span><i class="bi bi-gear-fill me-2 text-secondary"></i> Pengaturan & Audit Log</span><small class="text-muted">Super Admin</small></a>
            </div>
        </div>
    </div>
</div>

<!-- Bootstrap JS & Canvas Confetti -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/canvas-confetti@1.6.0/dist/confetti.browser.min.js"></script>

<script>
// 1. Mesin Efek Suara Sintesis (Web Audio API)
const RiatarAudio = (function() {
    let ctx = null;
    let isMuted = localStorage.getItem('riatar_sound_muted') === '1';

    function getCtx() {
        if (!ctx) {
            const AudioCtx = window.AudioContext || window.webkitAudioContext;
            if (AudioCtx) ctx = new AudioCtx();
        }
        if (ctx && ctx.state === 'suspended') ctx.resume();
        return ctx;
    }

    function playTone(freq, type, duration, offset = 0, gainVal = 0.08) {
        if (isMuted) return;
        const audio = getCtx();
        if (!audio) return;

        const osc = audio.createOscillator();
        const gain = audio.createGain();
        osc.type = type;
        osc.frequency.setValueAtTime(freq, audio.currentTime + offset);

        gain.gain.setValueAtTime(gainVal, audio.currentTime + offset);
        gain.gain.exponentialRampToValueAtTime(0.0001, audio.currentTime + offset + duration);

        osc.connect(gain);
        gain.connect(audio.destination);
        osc.start(audio.currentTime + offset);
        osc.stop(audio.currentTime + offset + duration);
    }

    function updateDockUI() {
        const icon = document.getElementById('iconUiSound');
        const label = document.getElementById('labelUiSound');
        if (!icon || !label) return;
        if (isMuted) {
            icon.className = 'bi bi-volume-mute-fill text-danger';
            label.innerText = 'Suara OFF';
        } else {
            icon.className = 'bi bi-volume-up-fill text-warning';
            label.innerText = 'Suara ON';
        }
    }

    return {
        click: () => playTone(620, 'sine', 0.05, 0, 0.035),
        success: () => {
            playTone(523.25, 'triangle', 0.14, 0, 0.09);
            playTone(659.25, 'triangle', 0.14, 0.09, 0.09);
            playTone(783.99, 'triangle', 0.24, 0.18, 0.1);
        },
        error: () => {
            playTone(240, 'sawtooth', 0.16, 0, 0.07);
            playTone(185, 'sawtooth', 0.22, 0.14, 0.07);
        },
        toggleMute: () => {
            isMuted = !isMuted;
            localStorage.setItem('riatar_sound_muted', isMuted ? '1' : '0');
            updateDockUI();
            if (!isMuted) RiatarAudio.success();
        },
        init: () => {
            updateDockUI();
            document.addEventListener('click', (e) => {
                if (e.target.closest('.btn, .nav-link, .cmd-item')) RiatarAudio.click();
            });
        }
    };
})();

// 2. Fungsi Toast Melayang Modern
function showRiatarToast(htmlMessage, type = 'success') {
    const container = document.getElementById('riatarToastContainer');
    if (!container) return;

    const isErr = (type === 'danger' || type === 'error');
    const isWarn = (type === 'warning');
    const iconClass = isErr ? 'bi-x-circle-fill text-danger' : (isWarn ? 'bi-exclamation-triangle-fill text-warning' : 'bi-check-circle-fill text-success');
    const barColor = isErr ? '#EF4444' : (isWarn ? '#F59E0B' : '#10B981');
    const titleText = isErr ? 'Perhatian' : (isWarn ? 'Informasi' : 'Berhasil');

    const toast = document.createElement('div');
    toast.className = 'riatar-toast';
    toast.innerHTML = `
        <i class="bi ${iconClass} fs-4 mt-1 flex-shrink-0"></i>
        <div class="flex-grow-1 small">
            <div class="fw-bold text-dark">${titleText}</div>
            <div class="text-muted" style="line-height: 1.4;">${htmlMessage}</div>
        </div>
        <button type="button" class="btn-close btn-sm" aria-label="Close"></button>
        <div class="toast-progress" style="background-color: ${barColor};"></div>
    `;

    container.appendChild(toast);

    const closeToast = () => {
        toast.classList.add('hiding');
        setTimeout(() => toast.remove(), 280);
    };
    toast.querySelector('.btn-close').addEventListener('click', closeToast);
    setTimeout(closeToast, 4500);
}

// 3. Mode Layar Penuh (Fullscreen POS)
function togglePosFullscreen() {
    if (!document.fullscreenElement) {
        document.documentElement.requestFullscreen().catch(() => {});
    } else {
        document.exitFullscreen().catch(() => {});
    }
}

document.addEventListener('DOMContentLoaded', function() {
    // Pindahkan semua Bootstrap Modal ke body agar tidak pernah tertutup backdrop gelap
    document.querySelectorAll('.modal').forEach(modalEl => {
        document.body.appendChild(modalEl);
    });

    RiatarAudio.init();

    // Konversi alert PHP standar menjadi Toast Melayang + Efek Suara & Konfeti
    document.querySelectorAll('#content > .alert').forEach(alertEl => {
        const isDanger = alertEl.classList.contains('alert-danger');
        const isSuccess = alertEl.classList.contains('alert-success');
        const clone = alertEl.cloneNode(true);
        clone.querySelectorAll('.btn-close, i.bi').forEach(el => el.remove());
        const cleanMsg = clone.innerHTML.trim();

        if (cleanMsg) {
            showRiatarToast(cleanMsg, isDanger ? 'danger' : (isSuccess ? 'success' : 'warning'));
            if (isDanger) {
                setTimeout(() => RiatarAudio.error(), 180);
            } else {
                setTimeout(() => RiatarAudio.success(), 180);
                if ((cleanMsg.includes('LUNAS') || cleanMsg.includes('ditukarkan')) && typeof confetti === 'function') {
                    confetti({ particleCount: 55, spread: 65, origin: { y: 0.7 }, colors: ['#20163F', '#6A35E8', '#F6CD46', '#10B981'] });
                }
            }
        }
    });

    // Live Clock
    function updateDockClock() {
        const el = document.getElementById('riatarLiveClock');
        if (!el) return;
        el.innerText = new Date().toLocaleTimeString('id-ID', { hour12: false }) + ' WIB';
    }
    setInterval(updateDockClock, 1000);
    updateDockClock();

    // Toggle Sidebar Mobile
    const btnMobile = document.getElementById('btnMobileSidebar');
    const sidebarEl = document.getElementById('sidebar');
    if (btnMobile && sidebarEl) {
        btnMobile.addEventListener('click', () => sidebarEl.classList.toggle('show-mobile'));
    }

    // Command Palette (Ctrl + K)
    const cmdModalEl = document.getElementById('modalCommandPalette');
    const cmdInput = document.getElementById('cmdSearchInput');
    if (cmdModalEl && cmdInput) {
        const cmdModal = new bootstrap.Modal(cmdModalEl);
        document.addEventListener('keydown', function(e) {
            if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
                e.preventDefault();
                cmdModal.toggle();
            }
        });
        cmdModalEl.addEventListener('shown.bs.modal', () => {
            cmdInput.value = '';
            cmdInput.focus();
            document.querySelectorAll('#cmdList .cmd-item').forEach(item => item.style.display = 'flex');
        });
        cmdInput.addEventListener('input', function() {
            const q = this.value.toLowerCase();
            document.querySelectorAll('#cmdList .cmd-item').forEach(item => {
                item.style.display = item.innerText.toLowerCase().includes(q) ? 'flex' : 'none';
            });
        });
    }

    // Animasi Counter Angka pada Kartu Statistik
    document.querySelectorAll('h2.fw-bold, h3.fw-bold, h4.fw-bold').forEach(el => {
        const raw = el.innerText.trim();
        if (/^\d+$/.test(raw)) {
            const target = parseInt(raw, 10);
            if (target > 0 && target <= 100000) {
                let current = 0;
                const step = Math.max(1, Math.ceil(target / 20));
                const timer = setInterval(() => {
                    current += step;
                    if (current >= target) {
                        el.innerText = target.toLocaleString('id-ID');
                        clearInterval(timer);
                    } else {
                        el.innerText = current.toLocaleString('id-ID');
                    }
                }, 22);
            }
        }
    });
});
</script>
</body>
</html>