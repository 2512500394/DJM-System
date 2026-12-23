<?php
require_once __DIR__ . '/../includes/auth.php';
requireRole('pelanggan');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

$pdo = getDB();
$userId = getUserId();
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

$stmt = $pdo->prepare('SELECT p.*, i.nomor_invoice, i.sisa_tagihan, i.status_bayar as inv_status FROM pembayaran_online p JOIN invoice i ON p.invoice_id = i.id WHERE p.id = ?');
$stmt->execute([$id]);
$pay = $stmt->fetch();

if (!$pay) die('Data pembayaran tidak ditemukan.');
$pageTitle = 'Pembayaran Berhasil';

require_once __DIR__ . '/../includes/header_customer.php';
?>

<div class="row justify-content-center my-4">
    <div class="col-md-6 text-center">
        <div class="card border-0 shadow-sm p-5">
            <div class="mb-3 text-success">
                <i class="bi bi-check-circle-fill" style="font-size: 4rem;"></i>
            </div>
            <h3 class="fw-bold text-dark mb-1">Pembayaran Berhasil!</h3>
            <p class="text-muted small">Transaksi pembayaran simulasi telah berhasil diproses ke sistem keuangan CV. Dadi Jaya Mandiri.</p>

            <div class="bg-light p-3 rounded-3 text-start my-4">
                <div class="d-flex justify-content-between mb-2">
                    <span class="text-muted small">Nomor Transaksi:</span>
                    <strong><code><?= htmlspecialchars($pay['nomor_pembayaran']) ?></code></strong>
                </div>
                <div class="d-flex justify-content-between mb-2">
                    <span class="text-muted small">Referensi Faktur:</span>
                    <strong><?= htmlspecialchars($pay['nomor_invoice']) ?></strong>
                </div>
                <div class="d-flex justify-content-between mb-2">
                    <span class="text-muted small">Metode Pembayaran:</span>
                    <span class="badge bg-secondary"><?= strtoupper(str_replace('_', ' ', $pay['metode_pembayaran'])) ?></span>
                </div>
                <div class="d-flex justify-content-between mb-2">
                    <span class="text-muted small">Jumlah Dibayar:</span>
                    <strong class="text-success fs-5"><?= formatRupiah($pay['jumlah']) ?></strong>
                </div>
                <hr>
                <div class="d-flex justify-content-between">
                    <span class="text-muted small">Status Faktur Terkini:</span>
                    <span><?= getStatusBadge($pay['inv_status']) ?> (Sisa: <?= formatRupiah($pay['sisa_tagihan']) ?>)</span>
                </div>
            </div>

            <div class="d-flex gap-2 justify-content-center">
                <a href="/djm_system/customer/tagihan_detail.php?id=<?= $pay['invoice_id'] ?>" class="btn btn-outline-primary px-4">
                    <i class="bi bi-receipt me-1"></i> Lihat Faktur
                </a>
                <a href="/djm_system/customer/riwayat.php" class="btn btn-primary px-4">
                    <i class="bi bi-clock-history me-1"></i> Riwayat Pembayaran
                </a>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
