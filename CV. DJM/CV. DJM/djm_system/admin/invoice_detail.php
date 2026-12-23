<?php
require_once __DIR__ . '/../includes/auth.php';
requireRole(['admin', 'owner']);
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

$pdo = getDB();
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

$stmt = $pdo->prepare('SELECT i.*, p.kode_pelanggan, p.nama_toko, p.contact_person, p.phone, p.email, p.alamat, u.name as dibuat_oleh FROM invoice i JOIN pelanggan p ON i.pelanggan_id = p.id JOIN users u ON i.created_by = u.id WHERE i.id = ?');
$stmt->execute([$id]);
$invoice = $stmt->fetch();

if (!$invoice) {
    flashMessage('danger', 'Invoice tidak ditemukan.');
    header('Location: /djm_system/admin/invoice.php');
    exit;
}

$pageTitle = 'Detail ' . $invoice['nomor_invoice'];

// Fetch invoice items
$stmtItems = $pdo->prepare('SELECT d.*, b.kode_kain, b.nama_kain, b.jenis_kain, b.warna FROM invoice_detail d JOIN barang b ON d.barang_id = b.id WHERE d.invoice_id = ?');
$stmtItems->execute([$id]);
$items = $stmtItems->fetchAll();

// Fetch payments (cash vouchers + online simulation)
$stmtVouchers = $pdo->prepare('SELECT * FROM voucher_kas_masuk WHERE invoice_id = ? ORDER BY tanggal ASC');
$stmtVouchers->execute([$id]);
$vouchers = $stmtVouchers->fetchAll();

$stmtOnline = $pdo->prepare('SELECT * FROM pembayaran_online WHERE invoice_id = ? ORDER BY created_at ASC');
$stmtOnline->execute([$id]);
$onlinePays = $stmtOnline->fetchAll();

require_once __DIR__ . '/../includes/header_admin.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h4 class="fw-bold text-dark mb-1">Invoice <?= htmlspecialchars($invoice['nomor_invoice']) ?></h4>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb small mb-0">
                <li class="breadcrumb-item"><a href="/djm_system/admin/invoice.php">Invoice</a></li>
                <li class="breadcrumb-item active"><?= htmlspecialchars($invoice['nomor_invoice']) ?></li>
            </ol>
        </nav>
    </div>
    <div class="d-flex gap-2">
        <a href="/djm_system/admin/invoice.php" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i> Kembali
        </a>
        <a href="/djm_system/admin/invoice_print.php?id=<?= $invoice['id'] ?>" target="_blank" class="btn btn-outline-primary">
            <i class="bi bi-printer me-1"></i> Cetak Invoice
        </a>
        <?php if ($invoice['status_bayar'] !== 'lunas'): ?>
        <a href="/djm_system/admin/kas_masuk_form.php?invoice_id=<?= $invoice['id'] ?>" class="btn btn-success">
            <i class="bi bi-cash me-1"></i> Catat Pembayaran
        </a>
        <?php endif; ?>
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-md-8">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body p-4">
                <div class="d-flex justify-content-between align-items-start border-bottom pb-3 mb-3">
                    <div>
                        <h5 class="fw-bold text-primary mb-1">CV. Dadi Jaya Mandiri</h5>
                        <p class="text-muted small mb-0">Spesialis Penjualan Bahan Kain Tekstil Berkualitas</p>
                    </div>
                    <div class="text-end">
                        <span class="fs-6"><?= getStatusBadge($invoice['status_bayar']) ?></span>
                        <div class="small text-muted mt-1">Tgl: <?= formatDate($invoice['tanggal']) ?></div>
                    </div>
                </div>

                <div class="row mb-4">
                    <div class="col-sm-6">
                        <p class="text-muted small fw-bold mb-1">DITAGIHKAN KEPADA:</p>
                        <h6 class="fw-bold text-dark mb-1"><?= htmlspecialchars($invoice['nama_toko']) ?></h6>
                        <div class="small text-muted"><?= htmlspecialchars($invoice['contact_person']) ?></div>
                        <div class="small text-muted"><i class="bi bi-telephone me-1"></i><?= htmlspecialchars($invoice['phone']) ?></div>
                        <div class="small text-muted mt-1"><?= nl2br(htmlspecialchars($invoice['alamat'])) ?></div>
                    </div>
                    <div class="col-sm-6 text-sm-end">
                        <p class="text-muted small fw-bold mb-1">INFORMASI FAKTUR:</p>
                        <div class="small">No. Faktur: <strong><?= htmlspecialchars($invoice['nomor_invoice']) ?></strong></div>
                        <div class="small">Dibuat Oleh: <?= htmlspecialchars($invoice['dibuat_oleh']) ?></div>
                        <?php if (!empty($invoice['catatan'])): ?>
                        <div class="small text-muted mt-2"><em>Catatan: <?= htmlspecialchars($invoice['catatan']) ?></em></div>
                        <?php endif; ?>
                    </div>
                </div>

                <h6 class="fw-bold text-dark mb-2">Daftar Bahan Kain</h6>
                <div class="table-responsive mb-3">
                    <table class="table table-bordered align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th style="width: 50px;">No</th>
                                <th>Kode & Nama Kain</th>
                                <th>Warna</th>
                                <th class="text-center">Jumlah</th>
                                <th class="text-end">Harga Satuan</th>
                                <th class="text-end">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($items as $idx => $it): ?>
                            <tr>
                                <td><?= $idx + 1 ?></td>
                                <td>
                                    <strong><?= htmlspecialchars($it['nama_kain']) ?></strong>
                                    <div class="small text-muted"><?= htmlspecialchars($it['kode_kain']) ?> (<?= htmlspecialchars($it['jenis_kain']) ?>)</div>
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
                                <td colspan="5" class="text-end fw-bold">Grand Total:</td>
                                <td class="text-end fw-bold text-primary fs-6"><?= formatRupiah($invoice['total']) ?></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Payment info sidebar -->
    <div class="col-md-4">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-body p-4">
                <h6 class="fw-bold text-dark mb-3"><i class="bi bi-wallet2 me-2"></i>Status Pembayaran</h6>
                <div class="d-flex justify-content-between mb-2">
                    <span class="text-muted">Total Tagihan:</span>
                    <strong class="text-dark"><?= formatRupiah($invoice['total']) ?></strong>
                </div>
                <div class="d-flex justify-content-between mb-2">
                    <span class="text-muted">Total Terbayar:</span>
                    <strong class="text-success"><?= formatRupiah($invoice['total_terbayar']) ?></strong>
                </div>
                <hr>
                <div class="d-flex justify-content-between mb-3">
                    <span class="fw-bold">Sisa Tagihan:</span>
                    <strong class="text-danger fs-5"><?= formatRupiah($invoice['sisa_tagihan']) ?></strong>
                </div>

                <?php if ($invoice['status_bayar'] !== 'lunas'): ?>
                <a href="/djm_system/admin/kas_masuk_form.php?invoice_id=<?= $invoice['id'] ?>" class="btn btn-success w-100">
                    <i class="bi bi-plus-circle me-1"></i> Input Penerimaan Kas
                </a>
                <?php else: ?>
                <div class="alert alert-success py-2 text-center small mb-0">
                    <i class="bi bi-check-circle-fill me-1"></i> Tagihan sudah LUNAS
                </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- History of payments -->
        <div class="card border-0 shadow-sm">
            <div class="card-body p-4">
                <h6 class="fw-bold text-dark mb-3"><i class="bi bi-clock-history me-2"></i>Riwayat Pembayaran</h6>
                <?php if (empty($vouchers) && empty($onlinePays)): ?>
                    <p class="text-muted small mb-0">Belum ada pembayaran yang tercatat.</p>
                <?php else: ?>
                    <ul class="list-group list-group-flush small">
                        <?php foreach ($vouchers as $v): ?>
                        <li class="list-group-item px-0 d-flex justify-content-between align-items-center">
                            <div>
                                <span class="badge bg-light text-dark border">Kas Masuk</span>
                                <div class="fw-semibold mt-1"><?= htmlspecialchars($v['nomor_voucher']) ?></div>
                                <div class="text-muted" style="font-size:0.75rem;"><?= formatDate($v['tanggal']) ?></div>
                            </div>
                            <span class="fw-bold text-success">+<?= formatRupiah($v['jumlah']) ?></span>
                        </li>
                        <?php endforeach; ?>

                        <?php foreach ($onlinePays as $op): ?>
                        <li class="list-group-item px-0 d-flex justify-content-between align-items-center">
                            <div>
                                <span class="badge bg-info-subtle text-info border">Online (<?= htmlspecialchars($op['metode_pembayaran']) ?>)</span>
                                <div class="fw-semibold mt-1"><?= htmlspecialchars($op['nomor_pembayaran']) ?></div>
                                <div class="text-muted" style="font-size:0.75rem;"><?= formatDate($op['created_at']) ?> - <?= getStatusBadge($op['status']) ?></div>
                            </div>
                            <span class="fw-bold <?= $op['status'] === 'sukses' ? 'text-success' : 'text-muted' ?>">+<?= formatRupiah($op['jumlah']) ?></span>
                        </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
