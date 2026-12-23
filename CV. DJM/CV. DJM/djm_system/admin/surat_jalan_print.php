<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

$pdo = getDB();
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

$stmt = $pdo->prepare('SELECT sj.*, p.kode_pelanggan, p.nama_toko, p.contact_person, p.phone, i.nomor_invoice, u.name as dibuat_oleh FROM surat_jalan sj JOIN pelanggan p ON sj.pelanggan_id = p.id LEFT JOIN invoice i ON sj.invoice_id = i.id JOIN users u ON sj.created_by = u.id WHERE sj.id = ?');
$stmt->execute([$id]);
$sj = $stmt->fetch();

if (!$sj) die('Surat Jalan tidak ditemukan.');

$stmtItems = $pdo->prepare('SELECT d.*, b.kode_kain, b.nama_kain, b.jenis_kain, b.warna FROM surat_jalan_detail d JOIN barang b ON d.barang_id = b.id WHERE d.surat_jalan_id = ?');
$stmtItems->execute([$id]);
$items = $stmtItems->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Surat Jalan <?= htmlspecialchars($sj['nomor_sj']) ?> — CV. Dadi Jaya Mandiri</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <style>
        body { font-family: 'Arial', sans-serif; font-size: 13px; color: #111; }
        .sj-box { max-width: 800px; margin: auto; padding: 20px; }
        @media print {
            .no-print { display: none !important; }
            body { padding: 0; }
            .sj-box { border: none; padding: 0; }
        }
    </style>
</head>
<body>

<div class="sj-box">
    <div class="no-print mb-3 text-end">
        <button onclick="window.print()" class="btn btn-primary btn-sm">Cetak Surat Jalan</button>
        <button onclick="window.close()" class="btn btn-outline-secondary btn-sm">Tutup</button>
    </div>

    <!-- Header -->
    <div class="row align-items-center border-bottom pb-3 mb-3">
        <div class="col-7">
            <h4 class="fw-bold mb-0 text-primary">CV. DADI JAYA MANDIRI</h4>
            <div class="text-muted small">Perdagangan Besar Bahan Kain & Tekstil</div>
            <div class="text-muted small">Jl. Tekstil Utama No. 88, Bandung — Telp: (022) 555-1234</div>
        </div>
        <div class="col-5 text-end">
            <h3 class="fw-bold text-dark mb-1">SURAT JALAN</h3>
            <div class="fw-bold text-secondary">NO: <?= htmlspecialchars($sj['nomor_sj']) ?></div>
            <div class="small text-muted">Tanggal: <?= formatDate($sj['tanggal']) ?></div>
            <?php if ($sj['nomor_invoice']): ?>
                <div class="small text-muted">Ref Invoice: <strong><?= htmlspecialchars($sj['nomor_invoice']) ?></strong></div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Client info -->
    <div class="row mb-3">
        <div class="col-6">
            <div class="text-muted small fw-bold">TUJUAN PENGIRIMAN:</div>
            <div class="fw-bold fs-6"><?= htmlspecialchars($sj['nama_toko']) ?></div>
            <div>Attn: <?= htmlspecialchars($sj['contact_person']) ?></div>
            <div>Telp: <?= htmlspecialchars($sj['phone']) ?></div>
        </div>
        <div class="col-6">
            <div class="text-muted small fw-bold">ALAMAT PENGIRIMAN:</div>
            <div class="small"><?= nl2br(htmlspecialchars($sj['alamat_pengiriman'])) ?></div>
        </div>
    </div>

    <!-- Items table -->
    <table class="table table-bordered align-middle mb-3">
        <thead class="table-light">
            <tr>
                <th style="width: 40px;" class="text-center">No</th>
                <th>Kode & Nama Kain</th>
                <th>Warna</th>
                <th class="text-center" style="width: 120px;">Banyaknya</th>
                <th>Keterangan / Kondisi Barang</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($items as $i => $it): ?>
            <tr>
                <td class="text-center"><?= $i + 1 ?></td>
                <td>
                    <strong><?= htmlspecialchars($it['nama_kain']) ?></strong>
                    <div class="small text-muted"><?= htmlspecialchars($it['kode_kain']) ?></div>
                </td>
                <td><?= htmlspecialchars($it['warna']) ?></td>
                <td class="text-center fw-bold"><?= (float)$it['quantity'] ?> <?= htmlspecialchars($it['satuan']) ?></td>
                <td class="small"><?= htmlspecialchars($it['keterangan'] ?: 'Kondisi baik, packing rapi') ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <?php if (!empty($sj['catatan'])): ?>
    <div class="small text-muted mb-4">
        <strong>Catatan Pengiriman:</strong> <?= htmlspecialchars($sj['catatan']) ?>
    </div>
    <?php endif; ?>

    <!-- 3 Signatures: Gudang, Pengemudi, Penerima -->
    <div class="row text-center mt-5">
        <div class="col-4">
            <div class="small text-muted mb-5">Bagian Gudang,</div>
            <div class="fw-bold border-top pt-1">( <?= htmlspecialchars($sj['dibuat_oleh']) ?> )</div>
        </div>
        <div class="col-4">
            <div class="small text-muted mb-5">Sopir / Ekspedisi,</div>
            <div class="fw-bold border-top pt-1">( ............................ )</div>
        </div>
        <div class="col-4">
            <div class="small text-muted mb-5">Tanda Terima Pelanggan,</div>
            <div class="fw-bold border-top pt-1">( <?= htmlspecialchars($sj['contact_person']) ?> )</div>
        </div>
    </div>
</div>

</body>
</html>
