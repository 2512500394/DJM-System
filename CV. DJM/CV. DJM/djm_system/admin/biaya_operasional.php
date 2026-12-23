<?php
require_once __DIR__ . '/../includes/auth.php';
requireRole('admin');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

$pdo = getDB();
$pageTitle = 'Biaya Operasional';

$search = trim($_GET['q'] ?? '');
$kategori = trim($_GET['kategori'] ?? '');
$startDate = trim($_GET['start_date'] ?? '');
$endDate = trim($_GET['end_date'] ?? '');

$sql = 'SELECT b.*, u.name as dibuat_oleh FROM biaya_operasional b JOIN users u ON b.created_by = u.id WHERE 1=1';
$params = [];

if ($search !== '') {
    $sql .= ' AND (b.nomor_transaksi LIKE ? OR b.deskripsi LIKE ?)';
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if ($kategori !== '') {
    $sql .= ' AND b.kategori = ?';
    $params[] = $kategori;
}

if ($startDate !== '') {
    $sql .= ' AND b.tanggal >= ?';
    $params[] = $startDate;
}

if ($endDate !== '') {
    $sql .= ' AND b.tanggal <= ?';
    $params[] = $endDate;
}

$sql .= ' ORDER BY b.id DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$biayaList = $stmt->fetchAll();

$totalBiaya = array_sum(array_column($biayaList, 'jumlah'));

require_once __DIR__ . '/../includes/header_admin.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h4 class="fw-bold text-dark mb-1">Biaya Operasional Toko</h4>
        <p class="text-muted small mb-0">Catatan pengeluaran rutin toko, gaji, listrik, internet, dll.</p>
    </div>
    <a href="/djm_system/admin/biaya_operasional_form.php" class="btn btn-primary">
        <i class="bi bi-plus-lg me-1"></i> Catat Biaya Operasional
    </a>
</div>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-body p-3">
        <form method="GET" class="row g-2">
            <div class="col-md-3">
                <input type="text" name="q" class="form-control" placeholder="Cari transaksi, deskripsi..." value="<?= htmlspecialchars($search) ?>">
            </div>
            <div class="col-md-3">
                <select name="kategori" class="form-select">
                    <option value="">Semua Kategori</option>
                    <option value="gaji" <?= $kategori === 'gaji' ? 'selected' : '' ?>>Gaji Karyawan</option>
                    <option value="listrik" <?= $kategori === 'listrik' ? 'selected' : '' ?>>Listrik</option>
                    <option value="air" <?= $kategori === 'air' ? 'selected' : '' ?>>Air (PDAM)</option>
                    <option value="internet" <?= $kategori === 'internet' ? 'selected' : '' ?>>Internet & Telp</option>
                    <option value="transportasi" <?= $kategori === 'transportasi' ? 'selected' : '' ?>>Transportasi</option>
                    <option value="uang_makan" <?= $kategori === 'uang_makan' ? 'selected' : '' ?>>Uang Makan</option>
                    <option value="pajak" <?= $kategori === 'pajak' ? 'selected' : '' ?>>Pajak</option>
                    <option value="operasional_toko" <?= $kategori === 'operasional_toko' ? 'selected' : '' ?>>Operasional Toko</option>
                    <option value="lainnya" <?= $kategori === 'lainnya' ? 'selected' : '' ?>>Lainnya</option>
                </select>
            </div>
            <div class="col-md-2">
                <input type="date" name="start_date" class="form-control" value="<?= htmlspecialchars($startDate) ?>">
            </div>
            <div class="col-md-2">
                <input type="date" name="end_date" class="form-control" value="<?= htmlspecialchars($endDate) ?>">
            </div>
            <div class="col-md-2 d-flex gap-1">
                <button type="submit" class="btn btn-secondary flex-grow-1"><i class="bi bi-funnel"></i> Filter</button>
                <a href="/djm_system/admin/biaya_operasional.php" class="btn btn-outline-secondary"><i class="bi bi-arrow-clockwise"></i></a>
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
                        <th>Nomor Transaksi</th>
                        <th>Tanggal</th>
                        <th>Kategori</th>
                        <th>Deskripsi Pengeluaran</th>
                        <th class="text-end">Jumlah Biaya</th>
                        <th>Dicatat Oleh</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($biayaList)): ?>
                    <tr><td colspan="7" class="text-center py-4 text-muted">Belum ada catatan biaya operasional.</td></tr>
                <?php else: ?>
                    <?php foreach ($biayaList as $i => $row): ?>
                    <tr>
                        <td class="ps-3 text-muted small"><?= $i + 1 ?></td>
                        <td><code><?= htmlspecialchars($row['nomor_transaksi']) ?></code></td>
                        <td><?= formatDate($row['tanggal']) ?></td>
                        <td>
                            <span class="badge bg-secondary-subtle text-secondary border">
                                <?= ucfirst(str_replace('_', ' ', $row['kategori'])) ?>
                            </span>
                        </td>
                        <td class="fw-semibold text-dark"><?= htmlspecialchars($row['deskripsi']) ?></td>
                        <td class="text-end fw-bold text-danger"><?= formatRupiah($row['jumlah']) ?></td>
                        <td class="small text-muted"><?= htmlspecialchars($row['dibuat_oleh']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
                <tfoot class="table-light">
                    <tr>
                        <td colspan="5" class="text-end fw-bold">Total Biaya Operasional:</td>
                        <td class="text-end fw-bold text-danger fs-6"><?= formatRupiah($totalBiaya) ?></td>
                        <td></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
