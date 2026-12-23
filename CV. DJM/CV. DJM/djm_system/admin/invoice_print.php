<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

$pdo = getDB();
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

$stmt = $pdo->prepare('SELECT i.*, p.kode_pelanggan, p.nama_toko, p.contact_person, p.phone, p.email, p.alamat, p.kota, u.name as dibuat_oleh FROM invoice i JOIN pelanggan p ON i.pelanggan_id = p.id JOIN users u ON i.created_by = u.id WHERE i.id = ?');
$stmt->execute([$id]);
$invoice = $stmt->fetch();

if (!$invoice) {
    die('Invoice tidak ditemukan.');
}

// Items
$stmtItems = $pdo->prepare('SELECT d.*, b.kode_kain, b.nama_kain, b.jenis_kain, b.warna FROM invoice_detail d JOIN barang b ON d.barang_id = b.id WHERE d.invoice_id = ?');
$stmtItems->execute([$id]);
$items = $stmtItems->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Invoice <?= htmlspecialchars($invoice['nomor_invoice']) ?> — CV. Dadi Jaya Mandiri</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <style>
        body { font-family: 'Arial', sans-serif; font-size: 13px; color: #111; }
        .invoice-box { max-width: 800px; margin: auto; padding: 20px; }
        @media print {
            .no-print { display: none !important; }
            body { padding: 0; }
            .invoice-box { border: none; padding: 0; }
        }
    </style>
</head>
<body>

<div class="invoice-box">
    <div class="no-print mb-3 text-end">
        <button onclick="window.print()" class="btn btn-primary btn-sm"><i class="bi bi-printer"></i> Cetak Dokumen</button>
        <button onclick="window.close()" class="btn btn-outline-secondary btn-sm">Tutup</button>
    </div>

    <!-- Header -->
    <div class="row align-items-center border-bottom pb-3 mb-4">
        <div class="col-7">
            <h4 class="fw-bold mb-0 text-primary">CV. DADI JAYA MANDIRI</h4>
            <div class="text-muted small">Perdagangan Besar Bahan Kain & Tekstil</div>
            <div class="text-muted small">Jl. Tekstil Utama No. 88, Bandung — Telp: (022) 555-1234</div>
        </div>
        <div class="col-5 text-end">
            <h3 class="fw-bold text-dark mb-1">FAKTUR PENJUALAN</h3>
            <div class="fw-bold text-secondary">NO: <?= htmlspecialchars($invoice['nomor_invoice']) ?></div>
            <div class="small text-muted">Tanggal: <?= formatDate($invoice['tanggal']) ?></div>
        </div>
    </div>

    <!-- Client info -->
    <div class="row mb-4">
        <div class="col-6">
            <div class="text-muted small fw-bold">KEPADA YTH:</div>
            <div class="fw-bold fs-6"><?= htmlspecialchars($invoice['nama_toko']) ?></div>
            <div>Attn: <?= htmlspecialchars($invoice['contact_person']) ?></div>
            <div>Telp: <?= htmlspecialchars($invoice['phone']) ?></div>
            <div class="text-muted small"><?= nl2br(htmlspecialchars($invoice['alamat'])) ?>, <?= htmlspecialchars($invoice['kota']) ?></div>
        </div>
        <div class="col-6 text-end">
            <div class="text-muted small fw-bold">STATUS PEMBAYARAN:</div>
            <h5 class="fw-bold <?= $invoice['status_bayar'] === 'lunas' ? 'text-success' : 'text-danger' ?>">
                <?= strtoupper(str_replace('_', ' ', $invoice['status_bayar'])) ?>
            </h5>
            <div class="small">Sisa Tagihan: <strong><?= formatRupiah($invoice['sisa_tagihan']) ?></strong></div>
        </div>
    </div>

    <!-- Items table -->
    <table class="table table-bordered align-middle mb-3">
        <thead class="table-light">
            <tr>
                <th style="width: 40px;" class="text-center">No</th>
                <th>Deskripsi Kain</th>
                <th>Warna</th>
                <th class="text-center" style="width: 100px;">Banyaknya</th>
                <th class="text-end" style="width: 140px;">Harga Satuan</th>
                <th class="text-end" style="width: 150px;">Jumlah (Rp)</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($items as $i => $row): ?>
            <tr>
                <td class="text-center"><?= $i + 1 ?></td>
                <td>
                    <strong><?= htmlspecialchars($row['nama_kain']) ?></strong>
                    <div class="small text-muted"><?= htmlspecialchars($row['kode_kain']) ?> (<?= htmlspecialchars($row['jenis_kain']) ?>)</div>
                </td>
                <td><?= htmlspecialchars($row['warna']) ?></td>
                <td class="text-center"><?= (float)$row['quantity'] ?> <?= htmlspecialchars($row['satuan']) ?></td>
                <td class="text-end"><?= formatRupiah($row['harga_satuan']) ?></td>
                <td class="text-end"><?= formatRupiah($row['subtotal']) ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
        <tfoot>
            <tr>
                <td colspan="5" class="text-end fw-bold">Grand Total:</td>
                <td class="text-end fw-bold fs-6"><?= formatRupiah($invoice['total']) ?></td>
            </tr>
            <tr>
                <td colspan="5" class="text-end text-success fw-bold">Total Sudah Dibayar:</td>
                <td class="text-end text-success fw-bold"><?= formatRupiah($invoice['total_terbayar']) ?></td>
            </tr>
            <tr>
                <td colspan="5" class="text-end text-danger fw-bold">Sisa Pembayaran:</td>
                <td class="text-end text-danger fw-bold"><?= formatRupiah($invoice['sisa_tagihan']) ?></td>
            </tr>
        </tfoot>
    </table>

    <?php if (!empty($invoice['catatan'])): ?>
    <div class="small text-muted mb-4">
        <strong>Catatan:</strong> <?= htmlspecialchars($invoice['catatan']) ?>
    </div>
    <?php endif; ?>

    <!-- Signature -->
    <div class="row text-center mt-5">
        <div class="col-4">
            <div class="small text-muted mb-5">Penerima,</div>
            <div class="fw-bold border-top pt-1">( <?= htmlspecialchars($invoice['contact_person']) ?> )</div>
        </div>
        <div class="col-4"></div>
        <div class="col-4">
            <div class="small text-muted mb-5">Hormat Kami,</div>
            <div class="fw-bold border-top pt-1">CV. DADI JAYA MANDIRI</div>
        </div>
    </div>
</div>

<script>
window.onload = function() {
    // window.print();
};
</script>
</body>
</html>
