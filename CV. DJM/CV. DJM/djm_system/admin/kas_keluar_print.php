<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

$pdo = getDB();
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

$stmt = $pdo->prepare('SELECT vkk.*, u.name as dibuat_oleh FROM voucher_kas_keluar vkk JOIN users u ON vkk.created_by = u.id WHERE vkk.id = ?');
$stmt->execute([$id]);
$vkk = $stmt->fetch();

if (!$vkk) die('Voucher Kas Keluar tidak ditemukan.');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Voucher Kas Keluar <?= htmlspecialchars($vkk['nomor_voucher']) ?> — CV. Dadi Jaya Mandiri</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <style>
        body { font-family: 'Arial', sans-serif; font-size: 13px; color: #111; }
        .voucher-box { max-width: 700px; margin: auto; padding: 20px; border: 1px solid #ccc; }
        @media print {
            .no-print { display: none !important; }
            body { padding: 0; }
            .voucher-box { border: 1px solid #333; }
        }
    </style>
</head>
<body>

<div class="voucher-box mt-4">
    <div class="no-print mb-3 text-end">
        <button onclick="window.print()" class="btn btn-primary btn-sm">Cetak Voucher</button>
        <button onclick="window.close()" class="btn btn-outline-secondary btn-sm">Tutup</button>
    </div>

    <div class="row align-items-center border-bottom pb-2 mb-3">
        <div class="col-7">
            <h5 class="fw-bold mb-0 text-primary">CV. DADI JAYA MANDIRI</h5>
            <div class="text-muted small">Jl. Tekstil Utama No. 88, Bandung</div>
        </div>
        <div class="col-5 text-end">
            <h5 class="fw-bold text-danger mb-0">VOUCHER KAS KELUAR</h5>
            <div class="fw-bold">NO: <?= htmlspecialchars($vkk['nomor_voucher']) ?></div>
            <div class="small text-muted">Tanggal: <?= formatDate($vkk['tanggal']) ?></div>
        </div>
    </div>

    <table class="table table-borderless mb-4">
        <tr>
            <td style="width: 170px;" class="text-muted">Dibayarkan Kepada:</td>
            <td class="fw-bold fs-6"><?= htmlspecialchars($vkk['penerima']) ?></td>
        </tr>
        <tr>
            <td class="text-muted">Jumlah Uang:</td>
            <td class="fw-bold fs-5 text-danger"><?= formatRupiah($vkk['jumlah']) ?></td>
        </tr>
        <tr>
            <td class="text-muted">Keperluan / Keterangan:</td>
            <td><?= nl2br(htmlspecialchars($vkk['keterangan'])) ?></td>
        </tr>
        <?php if (!empty($vkk['catatan'])): ?>
        <tr>
            <td class="text-muted">Catatan:</td>
            <td class="text-muted small"><?= htmlspecialchars($vkk['catatan']) ?></td>
        </tr>
        <?php endif; ?>
    </table>

    <div class="row text-center mt-5 pt-3 border-top">
        <div class="col-4">
            <div class="small text-muted mb-4">Disetujui Oleh,</div>
            <div class="fw-bold pt-1">( Pimpinan )</div>
        </div>
        <div class="col-4">
            <div class="small text-muted mb-4">Kasir / Pembuat,</div>
            <div class="fw-bold pt-1">( <?= htmlspecialchars($vkk['dibuat_oleh']) ?> )</div>
        </div>
        <div class="col-4">
            <div class="small text-muted mb-4">Penerima Dana,</div>
            <div class="fw-bold pt-1">( <?= htmlspecialchars($vkk['penerima']) ?> )</div>
        </div>
    </div>
</div>

</body>
</html>
