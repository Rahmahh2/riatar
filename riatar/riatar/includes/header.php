<?php
// includes/header.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION['user_id'])) {
    header("Location: auth/login.php");
    exit;
}
$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Riatar Playground Palembang — Smart POS & Membership</title>

    <!-- Bootstrap 5.3 & Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">

    <!-- Google Fonts: Plus Jakarta Sans -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        :root {
            --riatar-dark: #20163F;
            --riatar-dark-deep: #150E2B;
            --riatar-royal: #6A35E8;
            --riatar-gold: #F6CD46;
            --riatar-bg: #F6F4FA;
            --riatar-border: #EAE6F3;
        }

        * {
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, sans-serif;
            box-sizing: border-box;
        }

        html, body {
            background-color: var(--riatar-bg);
            background-image:
                radial-gradient(at 100% 0%, rgba(106, 53, 232, 0.06) 0px, transparent 50%),
                radial-gradient(at 0% 100%, rgba(246, 205, 70, 0.08) 0px, transparent 50%);
            color: #1E1B2E;
            margin: 0;
            padding: 0;
            min-height: 100vh;
            overflow-x: hidden;
        }

        /* Custom Scrollbar Modern */
        ::-webkit-scrollbar {
            width: 7px;
            height: 7px;
        }
        ::-webkit-scrollbar-track {
            background: #F0EDF7;
        }
        ::-webkit-scrollbar-thumb {
            background: #C7BFE0;
            border-radius: 50px;
        }
        ::-webkit-scrollbar-thumb:hover {
            background: var(--riatar-royal);
        }

        /* Sidebar Fixed Kiri */
        #sidebar {
            width: 240px !important;
            min-width: 240px !important;
            max-width: 240px !important;
            height: 100vh !important;
            background: linear-gradient(180deg, var(--riatar-dark) 0%, var(--riatar-dark-deep) 100%) !important;
            color: #FFFFFF;
            position: fixed !important;
            top: 0 !important;
            left: 0 !important;
            z-index: 1040;
            display: flex;
            flex-direction: column;
            padding: 22px 16px;
            overflow-y: auto;
            box-shadow: 4px 0 24px rgba(21, 14, 43, 0.16);
        }

        #sidebar .nav-link {
            color: rgba(255, 255, 255, 0.75);
            font-weight: 600;
            font-size: 0.88rem;
            padding: 11px 15px;
            border-radius: 13px;
            margin-bottom: 4px;
            display: flex;
            align-items: center;
            gap: 12px;
            transition: all 0.2s cubic-bezier(0.22, 1, 0.36, 1);
            text-decoration: none;
        }

        #sidebar .nav-link:hover {
            color: #FFFFFF;
            background: rgba(255, 255, 255, 0.08);
            transform: translateX(3px);
        }

        #sidebar .nav-link.active {
            background: var(--riatar-gold) !important;
            color: var(--riatar-dark) !important;
            font-weight: 700;
            box-shadow: 0 6px 18px rgba(246, 205, 70, 0.28);
        }

        /* Area Konten Utama di Sebelah Kanan Sidebar */
        #content {
            margin-left: 240px !important;
            width: calc(100% - 240px) !important;
            padding: 24px 30px 95px !important;
            min-height: 100vh;
            position: relative !important;
            top: 0 !important;
            display: block !important;
            opacity: 1 !important;
            visibility: visible !important;
        }

        @media (max-width: 991.98px) {
            #sidebar {
                left: -250px !important;
                transition: left 0.28s ease;
            }
            #sidebar.show-mobile {
                left: 0 !important;
            }
            #content {
                margin-left: 0 !important;
                width: 100% !important;
                padding: 20px 16px 95px !important;
            }
        }

        /* Top Utility Bar Modern di Setiap Halaman */
        .riatar-topbar {
            background: rgba(255, 255, 255, 0.9);
            backdrop-filter: blur(12px);
            border: 1px solid #EAE6F3;
            border-radius: 16px;
            padding: 10px 18px;
            margin-bottom: 22px;
            box-shadow: 0 4px 16px rgba(32, 22, 63, 0.04);
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
        }

        .status-dot-live {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background-color: #10B981;
            display: inline-block;
            box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.2);
            animation: pulseDot 2s infinite;
        }
        @keyframes pulseDot {
            0%, 100% { transform: scale(1); opacity: 1; }
            50% { transform: scale(1.25); opacity: 0.75; }
        }

        /* Card & Surface Modern */
        .card {
            border: 1px solid var(--riatar-border) !important;
            border-radius: 18px;
            box-shadow: 0 4px 20px rgba(32, 22, 63, 0.035) !important;
        }

        /* Form Inputs & Select Modern */
        .form-control, .form-select {
            border-radius: 12px;
            border: 1.5px solid #E6E2F0;
            font-size: 0.9rem;
            transition: border-color 0.18s ease, box-shadow 0.18s ease, background-color 0.18s ease;
        }
        .form-control:focus, .form-select:focus {
            border-color: var(--riatar-royal);
            box-shadow: 0 0 0 3.5px rgba(106, 53, 232, 0.14);
            background-color: #FFFFFF !important;
        }

        /* Tabel Modern */
        .table thead th {
            font-size: 0.74rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.6px;
            color: #7A758E;
            border-bottom: 1.5px solid #ECE8F5;
            background-color: #FAF9FD !important;
        }
        .table tbody tr {
            transition: background-color 0.15s ease;
        }
        .table-hover tbody tr:hover {
            background-color: #F7F4FD !important;
        }
        .table td {
            border-bottom-color: #F2EFF9;
        }

        /* Badge & Modal Polish */
        .badge {
            font-weight: 600;
            letter-spacing: 0.2px;
        }
        .modal-content {
            border-radius: 22px !important;
            border: 1px solid var(--riatar-border) !important;
            box-shadow: 0 24px 54px rgba(21, 14, 43, 0.25) !important;
        }
    </style>
</head>
<body>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const contentEl = document.getElementById('content');
    if (contentEl && !document.querySelector('.riatar-topbar')) {
        const topbar = document.createElement('div');
        topbar.className = 'riatar-topbar';
        topbar.innerHTML = `
            <div class="d-flex align-items-center gap-2 small">
                <span class="status-dot-live"></span>
                <span class="fw-bold text-dark">Sistem Operasional Aktif</span>
                <span class="text-muted d-none d-sm-inline">&bull; Playground Riatar Palembang</span>
            </div>
            <div class="d-flex align-items-center gap-2">
                <a href="scan_qr.php" class="btn btn-sm rounded-pill px-3 fw-bold" style="background: rgba(106,53,232,0.1); color: #6A35E8; font-size: 0.78rem;">
                    <i class="bi bi-qr-code-scan me-1"></i> Scan QR
                </a>
                <a href="monitor_bermain.php" class="btn btn-sm rounded-pill px-3 fw-bold" style="background: rgba(246,205,70,0.25); color: #20163F; font-size: 0.78rem;">
                    <i class="bi bi-stopwatch me-1"></i> Area Bermain
                </a>
                <div class="vr mx-1 d-none d-md-block"></div>
                <span class="small fw-semibold text-muted d-none d-md-inline">
                    <i class="bi bi-person-circle text-dark me-1"></i><?= htmlspecialchars($_SESSION['name'] ?? 'Kasir') ?>
                </span>
            </div>
        `;
        contentEl.insertBefore(topbar, contentEl.firstChild);
    }
});
</script>