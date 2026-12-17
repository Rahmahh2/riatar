<?php
// pages/auth/login.php
session_start();
require_once '../../config/database.php';

// Jika sudah login, langsung arahkan ke dashboard
if (isset($_SESSION['user_id'])) {
    header("Location: ../dashboard.php");
    exit;
}

$error_msg = '';

// Proses Login
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $error_msg = "Username dan password wajib diisi.";
    } else {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? LIMIT 1");
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            if ((int)$user['is_active'] !== 1) {
                $error_msg = "Akun Anda berstatus nonaktif. Hubungi Super Admin.";
            } else {
                $_SESSION['user_id']  = $user['id'];
                $_SESSION['name']     = $user['name'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['role']     = $user['role'];

                header("Location: ../dashboard.php");
                exit;
            }
        } else {
            $error_msg = "Username atau password tidak sesuai.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk - Playground Riatar Palembang</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --riatar-dark: #20163F;
            --riatar-purple: #6A35E8;
            --riatar-gold: #F6CD46;
            --riatar-cream: #FAF7F2;
        }
        * {
            font-family: 'Plus Jakarta Sans', sans-serif;
        }
        body {
            min-height: 100vh;
            margin: 0;
            background: radial-gradient(circle at top left, #2E1F5E 0%, #150E2B 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            overflow-x: hidden;
        }

        /* Kartu Utama Split-Screen */
        .login-shell {
            width: 100%;
            max-width: 980px;
            background: #FFFFFF;
            border-radius: 28px;
            overflow: hidden;
            box-shadow: 0 25px 60px rgba(0, 0, 0, 0.45);
            display: flex;
            flex-wrap: wrap;
        }

        /* Sisi Kiri: Brand & Visual Dinamis */
        .brand-side {
            flex: 1 1 44%;
            background: linear-gradient(145deg, #20163F 0%, #3A227A 55%, #552BC2 100%);
            color: #FFFFFF;
            padding: 44px 40px;
            position: relative;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            overflow: hidden;
        }

        /* Elemen Geometris Melayang */
        .orb {
            position: absolute;
            border-radius: 50%;
            pointer-events: none;
            animation: floatOrb 7s ease-in-out infinite;
        }
        .orb-1 {
            width: 210px;
            height: 210px;
            background: radial-gradient(circle, rgba(246, 205, 70, 0.25) 0%, transparent 70%);
            top: -50px;
            right: -50px;
        }
        .orb-2 {
            width: 180px;
            height: 180px;
            background: radial-gradient(circle, rgba(139, 92, 246, 0.35) 0%, transparent 70%);
            bottom: -40px;
            left: -40px;
            animation-delay: 2.5s;
        }
        .orb-ring {
            position: absolute;
            width: 120px;
            height: 120px;
            border: 14px solid rgba(246, 205, 70, 0.14);
            border-radius: 50%;
            bottom: 85px;
            right: -35px;
            pointer-events: none;
        }
        @keyframes floatOrb {
            0%, 100% { transform: translateY(0) scale(1); }
            50% { transform: translateY(-14px) scale(1.04); }
        }

        .logo-badge {
            width: 44px;
            height: 44px;
            border-radius: 13px;
            background-color: var(--riatar-gold);
            color: var(--riatar-dark);
            font-weight: 800;
            font-size: 1.35rem;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 6px 16px rgba(246, 205, 70, 0.35);
        }

        .feature-pill {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(8px);
            border: 1px solid rgba(255, 255, 255, 0.15);
            border-radius: 14px;
            padding: 12px 15px;
            font-size: 0.82rem;
        }

        /* Sisi Kanan: Form Interaktif */
        .form-side {
            flex: 1 1 56%;
            background-color: #FFFFFF;
            padding: 44px 48px;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .input-modern {
            background-color: #F6F7FB;
            border: 1.5px solid #E5E7EB;
            border-radius: 12px;
            padding: 12px 14px;
            font-size: 0.94rem;
            transition: all 0.2s ease;
        }
        .input-modern:focus {
            background-color: #FFFFFF;
            border-color: var(--riatar-purple);
            box-shadow: 0 0 0 4px rgba(106, 53, 232, 0.12);
        }

        .input-group-modern {
            position: relative;
        }
        .input-icon-left {
            position: absolute;
            left: 14px;
            top: 50%;
            transform: translateY(-50%);
            color: #9CA3AF;
            z-index: 4;
        }
        .input-with-icon {
            padding-left: 40px;
            padding-right: 42px;
        }
        .btn-toggle-pass {
            position: absolute;
            right: 10px;
            top: 50%;
            transform: translateY(-50%);
            border: none;
            background: transparent;
            color: #6B7280;
            z-index: 4;
            padding: 4px 8px;
        }
        .btn-toggle-pass:hover {
            color: var(--riatar-dark);
        }

        .btn-riatar-submit {
            background: linear-gradient(135deg, #20163F 0%, #46259C 100%);
            color: #FFFFFF;
            border: none;
            border-radius: 12px;
            padding: 13px;
            font-weight: 700;
            font-size: 0.96rem;
            letter-spacing: 0.3px;
            transition: all 0.25s ease;
            box-shadow: 0 8px 20px rgba(32, 22, 63, 0.22);
        }
        .btn-riatar-submit:hover {
            background: linear-gradient(135deg, #2C1E57 0%, #5B32C7 100%);
            color: var(--riatar-gold);
            transform: translateY(-2px);
            box-shadow: 0 12px 24px rgba(32, 22, 63, 0.3);
        }

        .role-chip {
            border: 1px solid #E5E7EB;
            background: #FAF8F5;
            border-radius: 50px;
            padding: 4px 12px;
            font-size: 0.74rem;
            font-weight: 600;
            color: #4B5563;
            cursor: pointer;
            transition: all 0.18s ease;
        }
        .role-chip:hover {
            border-color: var(--riatar-purple);
            background: #F3EEFF;
            color: var(--riatar-dark);
        }

        @media (max-width: 768px) {
            .brand-side { padding: 32px 28px; }
            .form-side { padding: 34px 26px; }
        }
    </style>
</head>
<body>

    <div class="login-shell">
        <!-- PANEL KIRI: IDENTITAS VISUAL & STATUS SISTEM -->
        <div class="brand-side">
            <div class="orb orb-1"></div>
            <div class="orb orb-2"></div>
            <div class="orb-ring"></div>

            <!-- Header Brand -->
            <div class="position-relative" style="z-index: 2;">
                <div class="d-flex align-items-center gap-3 mb-4">
                    <div class="logo-badge">R</div>
                    <div>
                        <div class="fw-bold fs-5 lh-1">Riatar</div>
                        <div class="text-white-50 small">Playground Palembang</div>
                    </div>
                </div>

                <span class="badge rounded-pill px-3 py-1 mb-3 fw-semibold" style="background: rgba(246, 205, 70, 0.18); color: #F6CD46; border: 1px solid rgba(246, 205, 70, 0.35);">
                    <i class="bi bi-stars me-1"></i> Sistem Membership & POS
                </span>

                <h2 class="fw-bold mb-3" style="line-height: 1.25;">
                    Kelola Tiket & Member Lebih Cepat dalam Satu Pintu.
                </h2>
                <p class="text-white-50 small mb-0" style="line-height: 1.6;">
                    Pantau transaksi kasir, pemindaian QR pintu masuk, kuota tiket, hingga program poin loyalitas pelanggan secara real-time.
                </p>
            </div>

            <!-- Info Operasional Bawah -->
            <div class="position-relative mt-4 pt-3" style="z-index: 2;">
                <div class="feature-pill d-flex align-items-center gap-3">
                    <div class="rounded-circle bg-success d-flex align-items-center justify-content-center flex-shrink-0" style="width: 34px; height: 34px;">
                        <i class="bi bi-qr-code-scan text-white"></i>
                    </div>
                    <div>
                        <div class="fw-bold text-white" style="font-size: 0.8rem;">Validasi QR Instan & Aman</div>
                        <div class="text-white-50" style="font-size: 0.72rem;">Mendukung kamera webcam & barcode scanner.</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- PANEL KANAN: FORM LOGIN -->
        <div class="form-side">
            <div class="mb-4">
                <div class="small fw-bold text-uppercase mb-1" style="color: #6A35E8; letter-spacing: 0.8px;" id="greetingText">
                    Selamat Datang
                </div>
                <h3 class="fw-bold mb-1" style="color: #20163F;">Masuk ke Dashboard</h3>
                <p class="text-muted small mb-0">Gunakan akun Super Admin, Admin/Kasir, atau Petugas Pintu.</p>
            </div>

            <!-- Alert Error jika gagal login -->
            <?php if ($error_msg !== ''): ?>
                <div class="alert alert-danger border-0 rounded-3 py-2 px-3 small d-flex align-items-center gap-2 mb-3">
                    <i class="bi bi-exclamation-circle-fill fs-5"></i>
                    <div><?= htmlspecialchars($error_msg) ?></div>
                </div>
            <?php endif; ?>

            <form method="POST" action="" id="loginForm">
                <!-- Input Username -->
                <div class="mb-3">
                    <label class="form-label small fw-bold text-dark">Username</label>
                    <div class="input-group-modern">
                        <i class="bi bi-person input-icon-left"></i>
                        <input type="text" name="username" id="usernameInput" class="form-control input-modern input-with-icon" placeholder="Masukkan username Anda" required autofocus autocomplete="username">
                    </div>
                </div>

                <!-- Input Password dengan Toggle Mata -->
                <div class="mb-3">
                    <div class="d-flex justify-content-between align-items-center">
                        <label class="form-label small fw-bold text-dark mb-1">Password</label>
                        <a href="#" class="small text-decoration-none fw-semibold" style="color: #6A35E8;" data-bs-toggle="modal" data-bs-target="#modalLupaPass">
                            Lupa password?
                        </a>
                    </div>
                    <div class="input-group-modern">
                        <i class="bi bi-lock input-icon-left"></i>
                        <input type="password" name="password" id="passwordInput" class="form-control input-modern input-with-icon" placeholder="Masukkan password" required autocomplete="current-password">
                        <button type="button" class="btn-toggle-pass" id="togglePassBtn" title="Lihat/Sembunyikan Password">
                            <i class="bi bi-eye" id="togglePassIcon"></i>
                        </button>
                    </div>
                </div>

                <!-- Ingat Perangkat -->
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="rememberMe" checked>
                        <label class="form-check-label small text-muted" for="rememberMe">
                            Ingat sesi di perangkat ini
                        </label>
                    </div>
                </div>

                <!-- Tombol Masuk -->
                <button type="submit" class="btn btn-riatar-submit w-100 mb-3" id="btnLoginSubmit">
                    Masuk ke Sistem <i class="bi bi-arrow-right ms-1"></i>
                </button>
            </form>

            <!-- Info Hak Akses & Shortcut Demo -->
            <div class="p-3 rounded-3 mt-1" style="background-color: #FFFBEB; border: 1px solid #FDE68A;">
                <div class="d-flex align-items-start gap-2 small text-dark mb-2">
                    <i class="bi bi-shield-lock-fill text-warning mt-1"></i>
                    <span style="font-size: 0.78rem;">Akun staf dikelola oleh <strong>Super Admin</strong>. Tampilan menu otomatis menyesuaikan hak akses peran Anda.</span>
                </div>
                <div class="d-flex flex-wrap align-items-center gap-1 pt-2 border-top border-warning-subtle">
                    <span class="text-muted me-1" style="font-size: 0.7rem;">Isi cepat:</span>
                    <button type="button" class="role-chip" onclick="fillDemo('admin', 'admin123')">Super Admin</button>
                    <button type="button" class="role-chip" onclick="fillDemo('kasir', 'kasir123')">Kasir</button>
                    <button type="button" class="role-chip" onclick="fillDemo('pintu', 'pintu123')">Petugas Pintu</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Bantuan Lupa Password -->
    <div class="modal fade" id="modalLupaPass" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-sm">
            <div class="modal-content border-0 rounded-4 p-2">
                <div class="modal-header border-0 pb-0">
                    <h6 class="modal-title fw-bold" style="color: #20163F;">Bantuan Reset Password</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body small text-muted">
                    Demi keamanan data transaksi, reset password staf dilakukan melalui akun <strong>Super Admin</strong> pada menu <strong>Pengaturan &rarr; Akun admin & peran</strong>.
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-sm btn-dark w-100 rounded-pill" data-bs-dismiss="modal">Mengerti</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // 1. Sapaan Dinamis Berdasarkan Jam Lokal
        (function() {
            const jam = new Date().getHours();
            let sapa = "Selamat Datang";
            if (jam >= 4 && jam < 11) sapa = "Selamat Pagi";
            else if (jam >= 11 && jam < 15) sapa = "Selamat Siang";
            else if (jam >= 15 && jam < 18) sapa = "Selamat Sore";
            else sapa = "Selamat Malam";
            document.getElementById('greetingText').innerText = sapa + "!";
        })();

        // 2. Toggle Lihat / Sembunyikan Password
        document.getElementById('togglePassBtn').addEventListener('click', function() {
            const passInput = document.getElementById('passwordInput');
            const icon = document.getElementById('togglePassIcon');
            if (passInput.type === 'password') {
                passInput.type = 'text';
                icon.className = 'bi bi-eye-slash';
            } else {
                passInput.type = 'password';
                icon.className = 'bi bi-eye';
            }
        });

        // 3. Fungsi Isi Cepat Akun Demo
        function fillDemo(user, pass) {
            document.getElementById('usernameInput').value = user;
            document.getElementById('passwordInput').value = pass;
            document.getElementById('usernameInput').focus();
        }

        // 4. Efek Loading saat Tombol Submit Ditekan
        document.getElementById('loginForm').addEventListener('submit', function() {
            const btn = document.getElementById('btnLoginSubmit');
            btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Memverifikasi...';
            btn.disabled = true;
        });
    </script>
</body>
</html>