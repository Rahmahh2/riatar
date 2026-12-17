<?php
// pages/cetak_bukti.php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['user_id']) || !isset($_GET['id'])) {
    header("Location: transaksi.php");
    exit;
}

$stmt = $pdo->prepare("
    SELECT t.*, 
           m.parent_name, m.member_id AS member_code, m.phone_number, m.valid_until,
           p.name AS package_name, p.ticket_quota,
           u.name AS kasir_name
    FROM transactions t
    JOIN members m ON t.member_id = m.id
    JOIN packages p ON t.package_id = p.id
    JOIN users u ON t.user_id = u.id
    WHERE t.id = ?
");
$stmt->execute([$_GET['id']]);
$trx = $stmt->fetch();

if (!$trx) {
    die("Bukti transaksi tidak ditemukan.");
}

// Format nomor HP Indonesia (08xxx -> 628xxx) untuk link WhatsApp
$hp_bersih = preg_replace('/[^0-9]/', '', $trx['phone_number']);
if (substr($hp_bersih, 0, 1) === '0') {
    $hp_bersih = '62' . substr($hp_bersih, 1);
}

$pesan_wa = urlencode(
    "*BUKTI TRANSAKSI - PLAYGROUND RIATAR PALEMBANG*\n\n" .
    "Kode: *{$trx['transaction_code']}*\n" .
    "Status: *{$trx['status']}*\n" .
    "Member: *{$trx['parent_name']}* ({$trx['member_code']})\n" .
    "Paket: *{$trx['package_name']} ({$trx['ticket_quota']} tiket)*\n" .
    "Berlaku s.d.: *" . date('d M Y', strtotime($trx['valid_until'])) . "*\n" .
    "Total Bayar: *Rp" . number_format($trx['total_amount'], 0, ',', '.') . "* ({$trx['payment_method']})\n\n" .
    "Terima kasih sudah bermain di Playground Riatar!"
);
$wa_link = "https://wa.me/{$hp_bersih}?text={$pesan_wa}";
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Bukti Transaksi - <?= htmlspecialchars($trx['transaction_code']) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <style>
        body { background-color: #F4F5F7; font-family: 'Segoe UI', Tahoma, sans-serif; }
        .receipt-card { max-width: 440px; margin: 40px auto; border-radius: 20px; border: none; box-shadow: 0 8px 24px rgba(0,0,0,0.06); }
        @media print {
            body { background-color: #FFFFFF; }
            .receipt-card { box-shadow: none; margin: 0; max-width: 100%; }
            .no-print { display: none !important; }
        }
    </style>
</head>
<body>

<div class="container">
    <div class="card receipt-card p-4 bg-white">
        <!-- Header Toko -->
        <div class="d-flex justify-content-between align-items-start border-bottom pb-3 mb-3">
            <div>
                <div class="d-flex align-items-center gap-2 mb-1">
                    <span class="bg-warning text-dark fw-bold rounded px-2 py-0">R</span>
                    <span class="fw-bold" style="color: #20163F;">Playground Riatar Palembang</span>
                </div>
                <div class="text-muted" style="font-size: 0.75rem;">Jl. Ponorogo 1, Lrg. Mawar 2, Angkatan 66<br>Kontak: 0821-8474-3266</div>
            </div>
            <span class="badge bg-<?= ($trx['status'] == 'LUNAS') ? 'success' : 'danger' ?> px-3 py-2 rounded-pill">
                <?= htmlspecialchars($trx['status']) ?>
            </span>
        </div>

        <h6 class="fw-bold text-center text-uppercase text-muted mb-3" style="letter-spacing: 1px;">Bukti Transaksi</h6>

        <!-- Rincian -->
        <div class="small mb-4">
            <div class="d-flex justify-content-between py-2 border-bottom">
                <span class="text-muted">Kode</span>
                <span class="fw-bold text-dark"><?= htmlspecialchars($trx['transaction_code']) ?></span>
            </div>
            <div class="d-flex justify-content-between py-2 border-bottom">
                <span class="text-muted">Tanggal</span>
                <span class="fw-semibold text-dark"><?= date('d M Y, H:i', strtotime($trx['created_at'])) ?></span>
            </div>
            <div class="d-flex justify-content-between py-2 border-bottom">
                <span class="text-muted">Member</span>
                <span class="fw-bold text-dark"><?= htmlspecialchars($trx['parent_name']) ?> (<?= htmlspecialchars($trx['member_code']) ?>)</span>
            </div>
            <div class="d-flex justify-content-between py-2 border-bottom">
                <span class="text-muted">Paket</span>
                <span class="fw-semibold text-dark"><?= htmlspecialchars($trx['package_name']) ?> (<?= $trx['ticket_quota'] ?> tiket)</span>
            </div>
            <div class="d-flex justify-content-between py-2 border-bottom">
                <span class="text-muted">Masa aktif</span>
                <span class="fw-semibold text-dark">s.d. <?= date('d M Y', strtotime($trx['valid_until'])) ?></span>
            </div>
            <div class="d-flex justify-content-between py-2 border-bottom">
                <span class="text-muted">Metode</span>
                <span class="fw-semibold text-dark"><?= htmlspecialchars($trx['payment_method']) ?></span>
            </div>
            <div class="d-flex justify-content-between py-3 fs-5">
                <span class="fw-bold text-dark">Pembayaran</span>
                <span class="fw-bold text-success">Rp<?= number_format($trx['total_amount'], 0, ',', '.') ?></span>
            </div>
        </div>

        <div class="text-center text-muted small fst-italic mb-4">
            "Terima kasih sudah bermain di Playground Riatar!"
        </div>

        <!-- Tombol Aksi (Tersembunyi saat dicetak) -->
        <div class="d-grid gap-2 no-print">
            <button onclick="window.print()" class="btn btn-dark fw-bold py-2 rounded-3">
                <i class="bi bi-printer-fill me-2"></i> Cetak bukti / Simpan PDF
            </button>
            <a href="<?= $wa_link ?>" target="_blank" class="btn btn-success fw-bold py-2 rounded-3">
                <i class="bi bi-whatsapp me-2"></i> Kirim ke HP member
            </a>
            <a href="transaksi.php" class="btn btn-light text-muted fw-semibold py-2 rounded-3">
                &larr; Kembali ke Transaksi
            </a>
        </div>
    </div>
</div>

</body>
</html>