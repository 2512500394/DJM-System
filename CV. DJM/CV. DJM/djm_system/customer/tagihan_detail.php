<?php
require_once __DIR__ . '/../includes/auth.php';
requireRole('pelanggan');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

$pdo = getDB();
$userId = getUserId();

$stmtP = $pdo->prepare('SELECT id, nama_toko FROM pelanggan WHERE user_id = ? AND status="aktif"');
$stmtP->execute([$userId]);
$pelanggan = $stmtP->fetch();

if (!$pelanggan) die('Akses ditolak.');
$pelanggan_id = (int)$pelanggan['id'];

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Security check: invoice MUST belong to this customer
$stmt = $pdo->prepare('SELECT i.*, p.nama_toko, p.contact_person, p.phone, p.alamat FROM invoice i JOIN pelanggan p ON i.pelanggan_id = p.id WHERE i.id = ? AND i.pelanggan_id = ?');
$stmt->execute([$id, $pelanggan_id]);
$invoice = $stmt->fetch();

if (!$invoice) {
    flashMessage('danger', 'Faktur tidak ditemukan atau Anda tidak memiliki akses ke faktur ini.');
    header('Location: /djm_system/customer/tagihan.php');
    exit;
}

$pageTitle = 'Faktur ' . $invoice['nomor_invoice'];

// Fetch items
$stmtItems = $pdo->prepare('SELECT d.*, b.kode_kain, b.nama_kain, b.jenis_kain, b.warna FROM invoice_detail d JOIN barang b ON d.barang_id = b.id WHERE d.invoice_id = ?');
$stmtItems->execute([$id]);
$items = $stmtItems->fetchAll();

// Fetch payments for this invoice
$stmtPays = $pdo->prepare('SELECT tanggal, nomor_voucher as ref, jumlah, "Kasir Toko (Offline)" as metode FROM voucher_kas_masuk WHERE invoice_id = ? UNION ALL SELECT DATE(created_at) as tanggal, nomor_pembayaran as ref, jumlah, CONCAT("Online (", UPPER(metode_pembayaran), ")") as metode FROM pembayaran_online WHERE invoice_id = ? AND status="sukses" ORDER BY tanggal ASC');
$stmtPays->execute([$id, $id]);
$payments = $stmtPays->fetchAll();

require_once __DIR__ . '/../includes/header_customer.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <div>
        <h4 class="fw-bold text-dark mb-1">Rincian Faktur <?= htmlspecialchars($invoice['nomor_invoice']) ?></h4>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb small mb-0">
                <li class="breadcrumb-item"><a href="/djm_system/customer/tagihan.php">Tagihan</a></li>
                <li class="breadcrumb-item active"><?= htmlspecialchars($invoice['nomor_invoice']) ?></li>
            </ol>
        </nav>
    </div>
    <div class="d-flex gap-2">
        <a href="/djm_system/customer/tagihan.php" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i> Kembali
        </a>
        <a href="/djm_system/admin/invoice_print.php?id=<?= $invoice['id'] ?>" target="_blank" class="btn btn-outline-primary">
            <i class="bi bi-printer me-1"></i> Cetak Faktur
        </a>
        <?php if ($invoice['status_bayar'] !== 'lunas'): ?>
        <a href="/djm_system/customer/pembayaran.php?invoice_id=<?= $invoice['id'] ?>" class="btn btn-success fw-bold px-3">
            <i class="bi bi-credit-card me-1"></i> Bayar Sekarang
        </a>
        <?php endif; ?>
    </div>
</div>

<div class="row g-4">
    <div class="col-md-8">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-body p-4">
                <div class="d-flex justify-content-between border-bottom pb-3 mb-3">
                    <div>
                        <h5 class="fw-bold text-primary mb-1">CV. Dadi Jaya Mandiri</h5>
                        <div class="small text-muted">Faktur Penjualan Kain Tekstil</div>
                    </div>
                    <div class="text-end">
                        <span class="fs-6"><?= getStatusBadge($invoice['status_bayar']) ?></span>
                        <div class="small text-muted mt-1">Tanggal: <?= formatDate($invoice['tanggal']) ?></div>
                    </div>
                </div>

                <h6 class="fw-bold text-dark mb-3">Item Kain yang Dipesan</h6>
                <div class="table-responsive mb-3">
                    <table class="table table-bordered align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Deskripsi Kain</th>
                                <th>Warna</th>
                                <th class="text-center">Jumlah</th>
                                <th class="text-end">Harga Satuan</th>
                                <th class="text-end">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($items as $it): ?>
                            <tr>
                                <td>
                                    <strong><?= htmlspecialchars($it['nama_kain']) ?></strong>
                                    <div class="small text-muted"><?= htmlspecialchars($it['kode_kain']) ?></div>
                                </td>
                                <td><?= htmlspecialchars($it['warna']) ?></td>
                                <td class="text-center fw-semibold"><?= (float)$it['quantity'] ?> <?= htmlspecialchars($it['satuan']) ?></td>
                                <td class="text-end"><?= formatRupiah($it['harga_satuan']) ?></td>
                                <td class="text-end fw-bold"><?= formatRupiah($it['subtotal']) ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot class="table-light">
                            <tr>
                                <td colspan="4" class="text-end fw-bold">Grand Total:</td>
                                <td class="text-end fw-bold text-primary fs-6"><?= formatRupiah($invoice['total']) ?></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                <?php if (!empty($invoice['catatan'])): ?>
                <div class="alert alert-light border small text-muted mb-0">
                    <strong>Catatan Faktur:</strong> <?= htmlspecialchars($invoice['catatan']) ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-body p-4">
                <h6 class="fw-bold text-dark mb-3"><i class="bi bi-wallet2 me-2"></i>Status Pembayaran</h6>
                <div class="d-flex justify-content-between mb-2">
                    <span class="text-muted">Total Pembelian:</span>
                    <strong><?= formatRupiah($invoice['total']) ?></strong>
                </div>
                <div class="d-flex justify-content-between mb-2">
                    <span class="text-muted">Sudah Dibayar:</span>
                    <strong class="text-success"><?= formatRupiah($invoice['total_terbayar']) ?></strong>
                </div>
                <hr>
                <div class="d-flex justify-content-between mb-3">
                    <span class="fw-bold">Sisa Tagihan:</span>
                    <strong class="text-danger fs-5"><?= formatRupiah($invoice['sisa_tagihan']) ?></strong>
                </div>

                <?php if ($invoice['status_bayar'] !== 'lunas'): ?>
                <a href="/djm_system/customer/pembayaran.php?invoice_id=<?= $invoice['id'] ?>" class="btn btn-success w-100 py-2 fw-semibold">
                    <i class="bi bi-credit-card me-1"></i> Bayar Tagihan
                </a>
                <?php else: ?>
                <div class="alert alert-success text-center py-2 mb-0 small">
                    <i class="bi bi-check-circle-fill me-1"></i> Tagihan Sudah LUNAS
                </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="card border-0 shadow-sm">
            <div class="card-body p-4">
                <h6 class="fw-bold text-dark mb-3"><i class="bi bi-clock-history me-2"></i>Riwayat Pembayaran Faktur Ini</h6>
                <?php if (empty($payments)): ?>
                    <p class="text-muted small mb-0">Belum ada pembayaran untuk faktur ini.</p>
                <?php else: ?>
                    <ul class="list-group list-group-flush small">
                        <?php foreach ($payments as $p): ?>
                        <li class="list-group-item px-0 d-flex justify-content-between align-items-center">
                            <div>
                                <div class="fw-semibold text-dark"><?= htmlspecialchars($p['ref']) ?></div>
                                <div class="text-muted" style="font-size:0.75rem;"><?= formatDate($p['tanggal']) ?> • <?= htmlspecialchars($p['metode']) ?></div>
                            </div>
                            <span class="fw-bold text-success">+<?= formatRupiah($p['jumlah']) ?></span>
                        </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
