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

if (!$pelanggan) {
    die('Data pelanggan tidak terhubung.');
}
$pelanggan_id = (int)$pelanggan['id'];
$pageTitle = 'Tagihan Faktur Saya';

$filterStatus = trim($_GET['status'] ?? '');

$sql = 'SELECT * FROM invoice WHERE pelanggan_id = ?';
$params = [$pelanggan_id];

if ($filterStatus !== '') {
    $sql .= ' AND status_bayar = ?';
    $params[] = $filterStatus;
}

$sql .= ' ORDER BY id DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$invoices = $stmt->fetchAll();

require_once __DIR__ . '/../includes/header_customer.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <div>
        <h4 class="fw-bold text-dark mb-1">Daftar Tagihan Faktur Penjualan Kain</h4>
        <p class="text-muted small mb-0">Kelola dan lunasi faktur kain pesanan toko Anda</p>
    </div>
    <div class="btn-group" role="group">
        <a href="/djm_system/customer/tagihan.php" class="btn btn-sm <?= $filterStatus === '' ? 'btn-primary' : 'btn-outline-primary' ?>">Semua</a>
        <a href="/djm_system/customer/tagihan.php?status=belum_lunas" class="btn btn-sm <?= $filterStatus === 'belum_lunas' ? 'btn-danger' : 'btn-outline-danger' ?>">Belum Lunas</a>
        <a href="/djm_system/customer/tagihan.php?status=cicilan" class="btn btn-sm <?= $filterStatus === 'cicilan' ? 'btn-warning' : 'btn-outline-warning' ?>">Cicilan</a>
        <a href="/djm_system/customer/tagihan.php?status=lunas" class="btn btn-sm <?= $filterStatus === 'lunas' ? 'btn-success' : 'btn-outline-success' ?>">Lunas</a>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-3" style="width: 50px;">No</th>
                        <th>Nomor Faktur</th>
                        <th>Tanggal Transaksi</th>
                        <th class="text-end">Total Pembelian</th>
                        <th class="text-end">Telah Dibayar</th>
                        <th class="text-end">Sisa Tagihan</th>
                        <th>Status</th>
                        <th class="text-end pe-3">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($invoices)): ?>
                    <tr><td colspan="8" class="text-center py-5 text-muted">Tidak ada data tagihan ditemukan.</td></tr>
                <?php else: ?>
                    <?php foreach ($invoices as $idx => $inv): ?>
                    <tr>
                        <td class="ps-3 text-muted small"><?= $idx + 1 ?></td>
                        <td><strong class="text-primary"><?= htmlspecialchars($inv['nomor_invoice']) ?></strong></td>
                        <td><?= formatDate($inv['tanggal']) ?></td>
                        <td class="text-end fw-semibold"><?= formatRupiah($inv['total']) ?></td>
                        <td class="text-end text-success"><?= formatRupiah($inv['total_terbayar']) ?></td>
                        <td class="text-end fw-bold text-danger"><?= formatRupiah($inv['sisa_tagihan']) ?></td>
                        <td><?= getStatusBadge($inv['status_bayar']) ?></td>
                        <td class="text-end pe-3">
                            <a href="/djm_system/customer/tagihan_detail.php?id=<?= $inv['id'] ?>" class="btn btn-sm btn-outline-primary py-1 px-3">
                                <i class="bi bi-eye me-1"></i> Rincian
                            </a>
                            <?php if ($inv['status_bayar'] !== 'lunas'): ?>
                            <a href="/djm_system/customer/pembayaran.php?invoice_id=<?= $inv['id'] ?>" class="btn btn-sm btn-success py-1 px-3 fw-semibold">
                                <i class="bi bi-credit-card me-1"></i> Bayar
                            </a>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
