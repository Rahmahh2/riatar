<?php
// includes/sidebar.php
$current_page = basename($_SERVER['PHP_SELF']);
$user_role    = $_SESSION['role'] ?? 'Kasir';
$user_name    = $_SESSION['name'] ?? 'Admin Kasir';

$words = explode(' ', trim($user_name));
$initials = strtoupper(substr($words[0], 0, 1) . (isset($words[1]) ? substr($words[1], 0, 1) : ''));
?>

<style>
    /* Brand Header Mewah & Anti-Terpotong */
    .riatar-brand-box {
        flex-shrink: 0;
        min-height: 76px;
        background: linear-gradient(135deg, rgba(255, 255, 255, 0.09) 0%, rgba(106, 53, 232, 0.22) 100%);
        border: 1px solid rgba(246, 205, 70, 0.3);
        border-radius: 18px;
        padding: 14px;
        margin-bottom: 18px;
        display: flex;
        align-items: center;
        gap: 12px;
        text-decoration: none;
        position: relative;
        overflow: hidden;
        transition: all 0.25s ease;
    }
    .riatar-brand-box:hover {
        border-color: rgba(246, 205, 70, 0.65);
        transform: translateY(-1px);
        box-shadow: 0 8px 20px rgba(0, 0, 0, 0.28);
    }
    .riatar-brand-box::before {
        content: '';
        position: absolute;
        top: -22px;
        right: -22px;
        width: 72px;
        height: 72px;
        border-radius: 50%;
        background: radial-gradient(circle, rgba(246, 205, 70, 0.25) 0%, transparent 70%);
        pointer-events: none;
    }
    .brand-emblem {
        width: 46px;
        height: 46px;
        border-radius: 14px;
        background: linear-gradient(135deg, #F6CD46 0%, #F59E0B 100%);
        color: #20163F;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        box-shadow: 0 6px 16px rgba(246, 205, 70, 0.35);
        transition: transform 0.25s ease;
    }
    .riatar-brand-box:hover .brand-emblem {
        transform: rotate(-5deg) scale(1.05);
    }
    .brand-text-wrap {
        display: flex;
        flex-direction: column;
        justify-content: center;
        min-width: 0;
    }
    .brand-title {
        font-size: 1.15rem;
        font-weight: 800;
        letter-spacing: 0.8px;
        color: #FFFFFF;
        line-height: 1.15;
        display: flex;
        align-items: center;
        gap: 5px;
    }
    .brand-dot {
        width: 6px;
        height: 6px;
        border-radius: 50%;
        background-color: #F6CD46;
        display: inline-block;
    }
    .brand-sub {
        font-size: 0.67rem;
        font-weight: 700;
        letter-spacing: 1.3px;
        color: #F6CD46;
        text-transform: uppercase;
        line-height: 1.2;
        margin-top: 2px;
    }
    .brand-city {
        font-size: 0.65rem;
        color: rgba(255, 255, 255, 0.65);
        font-weight: 500;
        line-height: 1.2;
        margin-top: 2px;
    }
    .sidebar-section-label {
        flex-shrink: 0;
        font-size: 0.67rem;
        font-weight: 700;
        letter-spacing: 1.2px;
        color: rgba(255, 255, 255, 0.42);
        text-transform: uppercase;
        padding: 0 12px;
        margin: 10px 0 6px;
    }
    .scan-highlight-link {
        border: 1px solid rgba(246, 205, 70, 0.35);
        background: rgba(246, 205, 70, 0.06);
        margin-top: 6px;
    }
    .user-profile-pill {
        flex-shrink: 0;
        margin-top: auto;
        background: rgba(255, 255, 255, 0.06);
        border: 1px solid rgba(255, 255, 255, 0.08);
        border-radius: 14px;
        padding: 10px 12px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
    }
</style>

<div id="sidebar">
    <!-- LOGO & BRAND IDENTITY PREMIUM -->
    <a href="dashboard.php" class="riatar-brand-box">
        <div class="brand-emblem">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                <path d="M3 17L4.8 7.5L9.5 11.5L12 5.5L14.5 11.5L19.2 7.5L21 17H3Z" fill="#20163F" stroke="#20163F" stroke-width="1.6" stroke-linejoin="round"/>
                <rect x="3" y="18.5" width="18" height="2.2" rx="1.1" fill="#20163F"/>
                <circle cx="12" cy="3" r="1.3" fill="#20163F"/>
            </svg>
        </div>
        <div class="brand-text-wrap">
            <div class="brand-title">RIATAR <span class="brand-dot"></span></div>
            <div class="brand-sub">Playground</div>
            <div class="brand-city"><i class="bi bi-geo-alt-fill text-warning me-1" style="font-size: 0.6rem;"></i>Palembang</div>
        </div>
    </a>

    <!-- MENU OPERASIONAL -->
    <div class="sidebar-section-label">Operasional</div>

    <a href="dashboard.php" class="nav-link <?= ($current_page === 'dashboard.php') ? 'active' : '' ?>">
        <i class="bi bi-grid-fill"></i>
        <span>Dashboard</span>
    </a>

    <a href="tambah_member.php" class="nav-link <?= ($current_page === 'tambah_member.php') ? 'active' : '' ?>">
        <i class="bi bi-plus-circle-fill"></i>
        <span>Pendaftaran</span>
    </a>

    <a href="data_member.php" class="nav-link <?= ($current_page === 'data_member.php') ? 'active' : '' ?>">
        <i class="bi bi-people-fill"></i>
        <span>Data Member</span>
    </a>

    <a href="transaksi.php" class="nav-link <?= ($current_page === 'transaksi.php') ? 'active' : '' ?>">
        <i class="bi bi-receipt"></i>
        <span>Transaksi</span>
    </a>

    <a href="kartu_member.php" class="nav-link <?= ($current_page === 'kartu_member.php') ? 'active' : '' ?>">
        <i class="bi bi-credit-card-2-front-fill"></i>
        <span>Kartu Member</span>
    </a>

    <a href="scan_qr.php" class="nav-link scan-highlight-link <?= ($current_page === 'scan_qr.php') ? 'active' : '' ?>">
        <i class="bi bi-qr-code-scan text-warning"></i>
        <span>Scan QR</span>
    </a>

    <a href="monitor_bermain.php" class="nav-link <?= ($current_page === 'monitor_bermain.php') ? 'active' : '' ?>">
        <i class="bi bi-stopwatch"></i>
        <span>Monitor Bermain</span>
    </a>

    <a href="riwayat_tiket.php" class="nav-link <?= ($current_page === 'riwayat_tiket.php') ? 'active' : '' ?>">
        <i class="bi bi-clock-history"></i>
        <span>Riwayat Tiket</span>
    </a>

    <!-- MENU MANAJEMEN -->
    <div class="sidebar-section-label">Manajemen</div>

    <a href="reward.php" class="nav-link <?= ($current_page === 'reward.php') ? 'active' : '' ?>">
        <i class="bi bi-star-fill"></i>
        <span>Reward</span>
    </a>

    <a href="laporan.php" class="nav-link <?= ($current_page === 'laporan.php') ? 'active' : '' ?>">
        <i class="bi bi-pie-chart-fill"></i>
        <span>Laporan</span>
    </a>

    <?php if (in_array(strtolower(trim($user_role)), ['super_admin', 'super admin', 'admin'])): ?>
    <a href="pengaturan.php" class="nav-link <?= ($current_page === 'pengaturan.php') ? 'active' : '' ?>">
        <i class="bi bi-gear-fill"></i>
        <span>Pengaturan</span>
    </a>
    <?php endif; ?>

    <!-- PROFIL PETUGAS & LOGOUT -->
    <div class="user-profile-pill mt-4">
        <div class="d-flex align-items-center gap-2 overflow-hidden">
            <div class="rounded-circle d-flex align-items-center justify-content-center fw-bold flex-shrink-0" 
                 style="width: 34px; height: 34px; background: rgba(255,255,255,0.14); color: #F6CD46; font-size: 0.78rem;">
                <?= htmlspecialchars($initials ?: 'AD') ?>
            </div>
            <div class="text-truncate">
                <div class="fw-bold text-white text-truncate" style="font-size: 0.78rem;"><?= htmlspecialchars($user_name) ?></div>
                <div class="text-white-50 text-truncate" style="font-size: 0.66rem;"><?= htmlspecialchars($user_role) ?></div>
            </div>
        </div>
        <a href="auth/logout.php" class="btn btn-sm p-1.5 text-danger" title="Keluar / Logout" onclick="return confirm('Keluar dari aplikasi?');" style="background: rgba(220,53,69,0.15); border-radius: 9px;">
            <i class="bi bi-box-arrow-right"></i>
        </a>
    </div>
</div>