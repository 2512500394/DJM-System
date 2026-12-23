<?php
require_once __DIR__ . '/../includes/auth.php';
requireRole(['admin', 'kepala_gudang']);
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

$pdo = getDB();
$pageTitle = 'Laporan Nilai Stok Barang';

$jenis = trim($_GET['jenis'] ?? '');
$search = trim($_GET['q'] ?? '');

$sql = 'SELECT b.*, (b.stok_saat_ini * b.harga_satuan) as total_nilai FROM barang b WHERE b.status="aktif"';
$params = [];

if ($jenis !== '') {
    $sql .= ' AND b.jenis_kain = ?';
    $params[] = $jenis;
}

if ($search !== '') {
    $sql .= ' AND (b.nama_kain LIKE ? OR b.kode_kain LIKE ? OR b.warna LIKE ?)';
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$sql .= ' ORDER BY b.jenis_kain ASC, b.nama_kain ASC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$stokList = $stmt->fetchAll();

$totalQty = array_sum(array_column($stokList, 'stok_saat_ini'));
$totalNilai = array_sum(array_column($stokList, 'total_nilai'));

// Fetch distinct types for filter
$jenisList = $pdo->query('SELECT DISTINCT jenis_kain FROM barang WHERE status="aktif" ORDER BY jenis_kain ASC')->fetchAll(PDO::FETCH_COLUMN);

// CSV Export
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=Laporan_Nilai_Stok_Kain_' . date('Ymd') . '.csv');
    $output = fopen('php://output', 'w');
    fputcsv($output, ['No', 'Kode Kain', 'Nama Bahan Kain', 'Jenis Kain', 'Warna', 'Satuan', 'Stok Saat Ini', 'Harga Satuan (Rp)', 'Total Nilai Aset (Rp)']);
    foreach ($stokList as $idx => $r) {
        fputcsv($output, [
            $idx + 1,
            $r['kode_kain'],
            $r['nama_kain'],
            $r['jenis_kain'],
            $r['warna'],
            $r['satuan'],
            $r['stok_saat_ini'],
            $r['harga_satuan'],
            $r['total_nilai']
        ]);
    }
    fclose($output);
    exit;
}

require_once __DIR__ . '/../includes/header_admin.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h4 class="fw-bold text-dark mb-1">Laporan Nilai Stok Persediaan Kain</h4>
        <p class="text-muted small mb-0">Valuasi aset persediaan kain tekstil berdasarkan kuantitas stok x harga satuan</p>
    </div>
    <div class="d-flex gap-2">
        <button onclick="window.print()" class="btn btn-outline-primary"><i class="bi bi-printer me-1"></i> Cetak</button>
        <a href="?jenis=<?= urlencode($jenis) ?>&q=<?= urlencode($search) ?>&export=csv" class="btn btn-outline-success"><i class="bi bi-file-earmark-spreadsheet me-1"></i> Unduh CSV</a>
    </div>
</div>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-body p-3">
        <form method="GET" class="row g-2">
            <div class="col-md-6">
                <input type="text" name="q" class="form-control" placeholder="Cari kode kain, nama, atau warna..." value="<?= htmlspecialchars($search) ?>">
            </div>
            <div class="col-md-3">
                <select name="jenis" class="form-select">
                    <option value="">Semua Jenis Kain</option>
                    <?php foreach ($jenisList as $j): ?>
                        <option value="<?= htmlspecialchars($j) ?>" <?= $jenis === $j ? 'selected' : '' ?>><?= htmlspecialchars($j) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-secondary flex-grow-1"><i class="bi bi-funnel me-1"></i> Filter</button>
                <a href="/djm_system/admin/laporan_stok.php" class="btn btn-outline-secondary"><i class="bi bi-arrow-clockwise"></i></a>
            </div>
        </form>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card border-0 shadow-sm p-3">
            <div class="text-muted small">Total Jenis Kain Terdaftar</div>
            <h4 class="fw-bold text-primary mb-0 mt-1"><?= count($stokList) ?> Item</h4>
            <div class="small text-muted mt-1">Status aktif di gudang</div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card border-0 shadow-sm p-3">
            <div class="text-muted small">Total Kuantitas Stok</div>
            <h4 class="fw-bold text-dark mb-0 mt-1"><?= number_format($totalQty, 1) ?></h4>
            <div class="small text-muted mt-1">Meter / Yard / Roll</div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card border-0 shadow-sm p-3">
            <div class="text-muted small">Total Valuasi Nilai Stok</div>
            <h4 class="fw-bold text-success mb-0 mt-1"><?= formatRupiah($totalNilai) ?></h4>
            <div class="small text-muted mt-1">Nilai aset kain di gudang</div>
        </div>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-3" style="width: 40px;">No</th>
                        <th>Kode Kain</th>
                        <th>Nama Kain</th>
                        <th>Jenis Kain</th>
                        <th>Warna</th>
                        <th class="text-center">Stok Saat Ini</th>
                        <th class="text-end">Harga Satuan (Rp)</th>
                        <th class="text-end pe-3">Total Nilai Persediaan (Rp)</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($stokList)): ?>
                    <tr><td colspan="8" class="text-center py-4 text-muted">Tidak ada data stok ditemukan.</td></tr>
                <?php else: ?>
                    <?php foreach ($stokList as $idx => $r): ?>
                    <tr class="<?= $r['stok_saat_ini'] < 20 ? 'table-warning' : '' ?>">
                        <td class="ps-3 text-muted small"><?= $idx + 1 ?></td>
                        <td><code><?= htmlspecialchars($r['kode_kain']) ?></code></td>
                        <td class="fw-semibold text-dark"><?= htmlspecialchars($r['nama_kain']) ?></td>
                        <td><span class="badge bg-light text-dark border"><?= htmlspecialchars($r['jenis_kain']) ?></span></td>
                        <td><?= htmlspecialchars($r['warna']) ?></td>
                        <td class="text-center fw-bold">
                            <?= (float)$r['stok_saat_ini'] ?> <?= htmlspecialchars($r['satuan']) ?>
                            <?php if ($r['stok_saat_ini'] < 20): ?>
                                <span class="badge bg-danger ms-1" style="font-size:0.7rem;">Stok Menipis</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-end"><?= formatRupiah($r['harga_satuan']) ?></td>
                        <td class="text-end pe-3 fw-bold text-primary"><?= formatRupiah($r['total_nilai']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
                <tfoot class="table-light">
                    <tr>
                        <td colspan="5" class="text-end fw-bold">Grand Total Persediaan:</td>
                        <td class="text-center fw-bold fs-6"><?= number_format($totalQty, 1) ?></td>
                        <td></td>
                        <td class="text-end pe-3 fw-bold text-success fs-6"><?= formatRupiah($totalNilai) ?></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
