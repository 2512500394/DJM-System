<?php
require_once __DIR__ . '/../includes/auth.php';
requireRole('pelanggan');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

$pdo = getDB();
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

$stmt = $pdo->prepare('SELECT p.*, i.nomor_invoice FROM pembayaran_online p JOIN invoice i ON p.invoice_id = i.id WHERE p.id = ?');
$stmt->execute([$id]);
$pay = $stmt->fetch();

$pageTitle = 'Pembayaran Gagal';
require_once __DIR__ . '/../includes/header_customer.php';
?>

<div class="row justify-content-center my-4">
    <div class="col-md-6 text-center">
        <div class="card border-0 shadow-sm p-5">
            <div class="mb-3 text-danger">
                <i class="bi bi-x-circle-fill" style="font-size: 4rem;"></i>
            </div>
            <h3 class="fw-bold text-dark mb-1">Simulasi Pembayaran Gagal</h3>
            <p class="text-muted small">Transaksi simulasi pembayaran tidak dapat diselesaikan (Simulasi kegagalan 10%). Saldo tagihan faktur Anda tidak berubah.</p>

            <?php if ($pay): ?>
            <div class="bg-light p-3 rounded-3 text-start my-4">
                <div class="d-flex justify-content-between mb-2">
                    <span class="text-muted small">Nomor Transaksi:</span>
                    <strong><code><?= htmlspecialchars($pay['nomor_pembayaran']) ?></code></strong>
                </div>
                <div class="d-flex justify-content-between mb-2">
                    <span class="text-muted small">Referensi Faktur:</span>
                    <strong><?= htmlspecialchars($pay['nomor_invoice']) ?></strong>
                </div>
                <div class="d-flex justify-content-between">
                    <span class="text-muted small">Status Transaksi:</span>
                    <span class="badge bg-danger">GAGAL</span>
                </div>
            </div>
            <?php endif; ?>

            <div class="d-flex gap-2 justify-content-center">
                <a href="/djm_system/customer/pembayaran.php<?= $pay ? '?invoice_id=' . $pay['invoice_id'] : '' ?>" class="btn btn-danger px-4">
                    <i class="bi bi-arrow-repeat me-1"></i> Coba Bayar Lagi
                </a>
                <a href="/djm_system/customer/tagihan.php" class="btn btn-outline-secondary px-4">
                    Kembali ke Tagihan
                </a>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
