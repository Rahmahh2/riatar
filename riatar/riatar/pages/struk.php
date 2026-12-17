<?php
// pages/struk.php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: auth/login.php");
    exit;
}

// 1. Ambil Profil Usaha dari Pengaturan secara dinamis (aman jika struktur tabel berbeda)
$biz_name    = 'Playground Riatar Palembang';
$biz_phone   = '0821-8474-3266';
$biz_address = 'Jl. Ponorogo 1, Lrg. Mawar 2, Angkatan 66';
$biz_note    = 'Terima kasih sudah bermain di Playground Riatar!';

try {
    $tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
    foreach (['settings', 'pengaturan', 'business_profile', 'profil_usaha'] as $tbl) {
        if (in_array($tbl, $tables)) {
            $row = $pdo->query("SELECT * FROM {$tbl} LIMIT 1")->fetch(PDO::FETCH_ASSOC);
            if ($row) {
                $biz_name    = $row['business_name'] ?? $row['nama_usaha'] ?? $row['site_name'] ?? $biz_name;
                $biz_phone   = $row['phone'] ?? $row['kontak'] ?? $row['contact'] ?? $biz_phone;
                $biz_address = $row['address'] ?? $row['alamat'] ?? $biz_address;
                $biz_note    = $row['receipt_note'] ?? $row['catatan_struk'] ?? $row['footer_note'] ?? $biz_note;
                break;
            }
        }
    }
} catch (Exception $e) {
    // Gunakan nilai default jika query tabel profil tidak tersedia
}

// 2. Ambil Data Transaksi
$trx_id   = (int) ($_GET['id'] ?? 0);
$trx_code = trim($_GET['code'] ?? '');

if ($trx_id > 0) {
    $stmt = $pdo->prepare("
        SELECT t.*, 
               m.member_id AS member_code, m.parent_name, m.child_name, m.phone_number, m.remaining_tickets, m.valid_until, m.qr_token,
               p.name AS package_name, p.ticket_quota,
               u.name AS cashier_name
        FROM transactions t
        JOIN members m ON t.member_id = m.id
        JOIN packages p ON t.package_id = p.id
        LEFT JOIN users u ON t.user_id = u.id
        WHERE t.id = ? LIMIT 1
    ");
    $stmt->execute([$trx_id]);
} elseif ($trx_code !== '') {
    $stmt = $pdo->prepare("
        SELECT t.*, 
               m.member_id AS member_code, m.parent_name, m.child_name, m.phone_number, m.remaining_tickets, m.valid_until, m.qr_token,
               p.name AS package_name, p.ticket_quota,
               u.name AS cashier_name
        FROM transactions t
        JOIN members m ON t.member_id = m.id
        JOIN packages p ON t.package_id = p.id
        LEFT JOIN users u ON t.user_id = u.id
        WHERE t.transaction_code = ? LIMIT 1
    ");
    $stmt->execute([$trx_code]);
} else {
    header("Location: transaksi.php");
    exit;
}

$trx = $stmt->fetch();
if (!$trx) {
    header("Location: transaksi.php");
    exit;
}

$protocol    = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? "https://" : "http://";
$base_url    = $protocol . $_SERVER['HTTP_HOST'] . dirname(dirname($_SERVER['PHP_SELF']));
$portal_link = $base_url . "/cek_member.php?token=" . urlencode($trx['qr_token']);

$wa_num = preg_replace('/[^0-9]/', '', $trx['phone_number'] ?? '');
if (substr($wa_num, 0, 1) === '0') $wa_num = '62' . substr($wa_num, 1);

$wa_struk_text = urlencode(
    "*STRUK PEMBAYARAN RESMI*\n" .
    "*" . strtoupper($biz_name) . "*\n" .
    "{$biz_address}\n" .
    "Telp/WA: {$biz_phone}\n" .
    "----------------------------------\n" .
    "No. Struk : *{$trx['transaction_code']}*\n" .
    "Tanggal   : " . date('d M Y, H:i', strtotime($trx['created_at'])) . " WIB\n" .
    "Kasir     : " . ($trx['cashier_name'] ?? 'Admin Kasir') . "\n" .
    "----------------------------------\n" .
    "Member    : *{$trx['parent_name']}* ({$trx['member_code']})\n" .
    "Paket     : *{$trx['package_name']}* (+{$trx['ticket_quota']} tiket)\n" .
    "Metode    : {$trx['payment_method']}\n" .
    "Total     : *Rp" . number_format($trx['total_amount'], 0, ',', '.') . "*\n" .
    "Status    : *{$trx['status']}*\n" .
    "----------------------------------\n" .
    "Sisa Tiket Aktif : *{$trx['remaining_tickets']} tiket*\n" .
    "Berlaku s.d.     : *" . date('d M Y', strtotime($trx['valid_until'])) . "*\n\n" .
    "Cek kartu & kuota bermain secara real-time:\n{$portal_link}\n\n" .
    "_{$biz_note}_"
);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Struk <?= htmlspecialchars($trx['transaction_code']) ?> — <?= htmlspecialchars($biz_name) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body {
            background-color: #F4F2F8;
            font-family: 'Segoe UI', system-ui, sans-serif;
            padding: 30px 15px;
        }
        .receipt-paper {
            max-width: 370px;
            margin: 0 auto;
            background: #FFFFFF;
            border-radius: 18px;
            padding: 26px 22px;
            box-shadow: 0 14px 36px rgba(32, 22, 63, 0.12);
        }
        .receipt-divider {
            border-top: 1.5px dashed #CBD5E1;
            margin: 14px 0;
        }
        .mono-text {
            font-family: 'Courier New', Courier, monospace;
        }
        @media print {
            body {
                background: #FFFFFF !important;
                padding: 0 !important;
            }
            .no-print {
                display: none !important;
            }
            .receipt-paper {
                box-shadow: none !important;
                border-radius: 0 !important;
                max-width: 100% !important;
                width: 58mm;
                padding: 4px !important;
            }
        }
    </style>
</head>
<body>

<div class="no-print text-center mb-3 d-flex justify-content-center gap-2 flex-wrap">
    <a href="transaksi.php" class="btn btn-light border rounded-pill px-3 fw-semibold shadow-sm">
        <i class="bi bi-arrow-left me-1"></i> Kembali
    </a>
    <button type="button" onclick="window.print()" class="btn fw-bold rounded-pill px-4 shadow-sm" style="background-color: #20163F; color: #F6CD46;">
        <i class="bi bi-printer-fill me-1"></i> Cetak Struk
    </button>
    <?php if (!empty($wa_num)): ?>
        <a href="https://wa.me/<?= $wa_num ?>?text=<?= $wa_struk_text ?>" target="_blank" class="btn btn-success fw-bold rounded-pill px-4 shadow-sm">
            <i class="bi bi-whatsapp me-1"></i> Kirim Struk WA
        </a>
    <?php endif; ?>
</div>

<div class="receipt-paper">
    <div class="text-center mb-3">
        <div class="fw-bold fs-5" style="color: #20163F;"><?= htmlspecialchars(strtoupper($biz_name)) ?></div>
        <div class="text-muted" style="font-size: 0.76rem;"><?= htmlspecialchars($biz_address) ?></div>
        <div class="text-muted" style="font-size: 0.74rem;">Telp/WA: <?= htmlspecialchars($biz_phone) ?></div>
        <span class="badge bg-<?= ($trx['status'] === 'LUNAS') ? 'success' : 'warning text-dark' ?> rounded-pill px-3 mt-2">
            <?= htmlspecialchars($trx['status']) ?>
        </span>
    </div>

    <div class="receipt-divider"></div>

    <div class="small d-flex flex-column gap-1.5">
        <div class="d-flex justify-content-between">
            <span class="text-muted">No. Struk</span>
            <span class="fw-bold mono-text text-dark"><?= htmlspecialchars($trx['transaction_code']) ?></span>
        </div>
        <div class="d-flex justify-content-between">
            <span class="text-muted">Waktu</span>
            <span class="text-dark"><?= date('d/m/Y H:i', strtotime($trx['created_at'])) ?></span>
        </div>
        <div class="d-flex justify-content-between">
            <span class="text-muted">Kasir</span>
            <span class="text-dark"><?= htmlspecialchars($trx['cashier_name'] ?? 'Admin Kasir') ?></span>
        </div>
        <div class="d-flex justify-content-between">
            <span class="text-muted">Member</span>
            <span class="fw-semibold text-dark"><?= htmlspecialchars($trx['parent_name']) ?></span>
        </div>
        <div class="d-flex justify-content-between">
            <span class="text-muted">ID Kartu</span>
            <span class="mono-text text-dark"><?= htmlspecialchars($trx['member_code']) ?></span>
        </div>
    </div>

    <div class="receipt-divider"></div>

    <div class="small mb-2">
        <div class="d-flex justify-content-between align-items-center fw-bold text-dark">
            <span>Paket <?= htmlspecialchars($trx['package_name']) ?></span>
            <span>Rp<?= number_format($trx['total_amount'], 0, ',', '.') ?></span>
        </div>
        <div class="text-muted" style="font-size: 0.76rem;">
            Kuota: +<?= (int)$trx['ticket_quota'] ?> tiket masuk wahana
        </div>
    </div>

    <div class="receipt-divider"></div>

    <div class="d-flex justify-content-between align-items-center mb-1">
        <span class="fw-bold text-dark">TOTAL BAYAR</span>
        <span class="fw-bold fs-5" style="color: #20163F;">Rp<?= number_format($trx['total_amount'], 0, ',', '.') ?></span>
    </div>
    <div class="d-flex justify-content-between small text-muted mb-3">
        <span>Metode Pembayaran</span>
        <span class="fw-semibold text-dark"><?= htmlspecialchars($trx['payment_method']) ?></span>
    </div>

    <div class="p-2.5 rounded-3 bg-light text-center small mb-3">
        <div class="text-muted" style="font-size: 0.72rem;">SALDO TIKET SAAT INI</div>
        <div class="fw-bold text-dark"><?= (int)$trx['remaining_tickets'] ?> Tiket &bull; Aktif s.d. <?= date('d M Y', strtotime($trx['valid_until'])) ?></div>
    </div>

    <div class="text-center text-muted" style="font-size: 0.74rem;">
        <?= htmlspecialchars($biz_note) ?><br>
        Simpan struk ini sebagai bukti pembayaran sah.
    </div>
</div>

</body>
</html>