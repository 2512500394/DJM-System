<?php
require_once __DIR__ . '/../includes/auth.php';
requireRole('admin');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

$pdo = getDB();
$pageTitle = 'Voucher Kas Keluar';

$search = trim($_GET['q'] ?? '');
$startDate = trim($_GET['start_date'] ?? '');
$endDate = trim($_GET['end_date'] ?? '');

$sql = 'SELECT vkk.*, u.name as dibuat_oleh FROM voucher_kas_keluar vkk JOIN users u ON vkk.created_by = u.id WHERE 1=1';
$params = [];

if ($search !== '') {
    $sql .= ' AND (vkk.nomor_voucher LIKE ? OR vkk.penerima LIKE ? OR vkk.keterangan LIKE ?)';
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if ($startDate !== '') {
    $sql .= ' AND vkk.tanggal >= ?';
    $params[] = $startDate;
}

if ($endDate !== '') {
    $sql .= ' AND vkk.tanggal <= ?';
    $params[] = $endDate;
}

$sql .= ' ORDER BY vkk.id DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$vkkList = $stmt->fetchAll();

$totalKeluar = array_sum(array_column($vkkList, 'jumlah'));

require_once __DIR__ . '/../includes/header_admin.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h4 class="fw-bold text-dark mb-1">Voucher Kas Keluar</h4>
        <p class="text-muted small mb-0">Catatan pengeluaran kas non-operasional & pembelian bahan kain</p>
    </div>
    <a href="/djm_system/admin/kas_keluar_form.php" class="btn btn-primary">
        <i class="bi bi-plus-lg me-1"></i> Tambah Kas Keluar
    </a>
</div>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-body p-3">
        <form method="GET" class="row g-2">
            <div class="col-md-4">
                <input type="text" name="q" class="form-control" placeholder="Cari nomor voucher, penerima..." value="<?= htmlspecialchars($search) ?>">
            </div>
            <div class="col-md-3">
                <input type="date" name="start_date" class="form-control" value="<?= htmlspecialchars($startDate) ?>" placeholder="Tgl Mulai">
            </div>
            <div class="col-md-3">
                <input type="date" name="end_date" class="form-control" value="<?= htmlspecialchars($endDate) ?>" placeholder="Tgl Sampai">
            </div>
            <div class="col-md-2 d-flex gap-1">
                <button type="submit" class="btn btn-secondary flex-grow-1"><i class="bi bi-funnel"></i> Filter</button>
                <a href="/djm_system/admin/kas_keluar.php" class="btn btn-outline-secondary"><i class="bi bi-arrow-clockwise"></i></a>
            </div>
        </form>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-3" style="width: 50px;">No</th>
                        <th>Nomor Voucher</th>
                        <th>Tanggal</th>
                        <th>Penerima Dana</th>
                        <th>Keterangan Keperluan</th>
                        <th class="text-end">Jumlah Pengeluaran</th>
                        <th>Dibuat Oleh</th>
                        <th class="text-end pe-3">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($vkkList)): ?>
                    <tr><td colspan="8" class="text-center py-4 text-muted">Belum ada catatan voucher kas keluar.</td></tr>
                <?php else: ?>
                    <?php foreach ($vkkList as $i => $row): ?>
                    <tr>
                        <td class="ps-3 text-muted small"><?= $i + 1 ?></td>
                        <td><strong class="text-danger"><?= htmlspecialchars($row['nomor_voucher']) ?></strong></td>
                        <td><?= formatDate($row['tanggal']) ?></td>
                        <td class="fw-semibold text-dark"><?= htmlspecialchars($row['penerima']) ?></td>
                        <td class="small text-muted"><?= htmlspecialchars($row['keterangan']) ?></td>
                        <td class="text-end fw-bold text-danger"><?= formatRupiah($row['jumlah']) ?></td>
                        <td class="small text-muted"><?= htmlspecialchars($row['dibuat_oleh']) ?></td>
                        <td class="text-end pe-3">
                            <a href="/djm_system/admin/kas_keluar_print.php?id=<?= $row['id'] ?>" target="_blank" class="btn btn-sm btn-outline-primary py-1 px-2" title="Cetak Voucher">
                                <i class="bi bi-printer"></i>
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
                <tfoot class="table-light">
                    <tr>
                        <td colspan="5" class="text-end fw-bold">Total Kas Keluar:</td>
                        <td class="text-end fw-bold text-danger fs-6"><?= formatRupiah($totalKeluar) ?></td>
                        <td colspan="2"></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
