<?php
require_once __DIR__ . '/../includes/auth.php';
requireRole('admin');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
$pdo = getDB();

// ── Handle POST actions ──────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        // Check usage in invoice_detail
        $stmtChk = $pdo->prepare("SELECT COUNT(*) FROM invoice_detail WHERE barang_id = ?");
        $stmtChk->execute([$id]);
        $usedInvoice = (int)$stmtChk->fetchColumn();
        // Check usage in mutasi_stok
        $stmtChk2 = $pdo->prepare("SELECT COUNT(*) FROM mutasi_stok WHERE barang_id = ?");
        $stmtChk2->execute([$id]);
        $usedMutasi = (int)$stmtChk2->fetchColumn();

        if ($usedInvoice > 0 || $usedMutasi > 0) {
            flashMessage('error', 'Barang tidak dapat dihapus karena sudah digunakan dalam transaksi. Nonaktifkan saja.');
        } else {
            $stmtDel = $pdo->prepare("UPDATE barang SET status='nonaktif' WHERE id=?");
            $stmtDel->execute([$id]);
            flashMessage('success', 'Barang berhasil dinonaktifkan.');
        }
        header('Location: barang.php');
        exit;
    }
}

$pageTitle = 'Data Barang';
require_once __DIR__ . '/../includes/header_admin.php';
require_once __DIR__ . '/../includes/sidebar_admin.php';

// ── Filters & Pagination ─────────────────────────────────────────────────────
$search    = trim($_GET['search'] ?? '');
$jenisKain = trim($_GET['jenis_kain'] ?? '');
$statusFilter = $_GET['status'] ?? 'aktif';  // aktif | nonaktif | all
$page      = max(1, (int)($_GET['page'] ?? 1));
$perPage   = 10;

$where  = [];
$params = [];

if ($statusFilter !== 'all') {
    $where[]  = 'b.status = ?';
    $params[] = $statusFilter;
}
if ($search !== '') {
    $where[]  = '(b.kode_kain LIKE ? OR b.nama_kain LIKE ?)';
    $params[] = "%$search%";
    $params[] = "%$search%";
}
if ($jenisKain !== '') {
    $where[]  = 'b.jenis_kain = ?';
    $params[] = $jenisKain;
}

$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

// Count total
$stmtCount = $pdo->prepare("SELECT COUNT(*) FROM barang b $whereSql");
$stmtCount->execute($params);
$total = (int)$stmtCount->fetchColumn();

[$offset, $totalPages, $page] = paginate($total, $perPage, $page);

// Fetch rows
$stmtRows = $pdo->prepare(
    "SELECT b.*, COUNT(id2.id) as usage_count
     FROM barang b
     LEFT JOIN invoice_detail id2 ON b.id = id2.barang_id
     $whereSql
     GROUP BY b.id
     ORDER BY b.kode_kain
     LIMIT $perPage OFFSET $offset"
);
$stmtRows->execute($params);
$rows = $stmtRows->fetchAll();

// Jenis kain list for filter dropdown
$jenisOptions = $pdo->query("SELECT DISTINCT jenis_kain FROM barang ORDER BY jenis_kain")->fetchAll(PDO::FETCH_COLUMN);
?>

<div class="page-heading d-flex justify-content-between align-items-start flex-wrap gap-2">
    <div>
        <h4><i class="bi bi-boxes me-2"></i>Data Barang</h4>
        <p>Kelola data kain dan produk.</p>
    </div>
    <a href="barang_form.php" class="btn btn-primary">
        <i class="bi bi-plus-lg me-1"></i> Tambah Barang
    </a>
</div>

<?php renderFlash(); ?>

<!-- Filters -->
<div class="card stat-card mb-4">
    <div class="card-body">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-4">
                <label class="form-label text-muted" style="font-size:.8rem;">Cari Barang</label>
                <input type="text" name="search" class="form-control form-control-sm" placeholder="Kode kain / Nama kain..." value="<?= htmlspecialchars($search) ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label text-muted" style="font-size:.8rem;">Jenis Kain</label>
                <select name="jenis_kain" class="form-select form-select-sm">
                    <option value="">-- Semua Jenis --</option>
                    <?php foreach ($jenisOptions as $j): ?>
                    <option value="<?= htmlspecialchars($j) ?>" <?= $jenisKain === $j ? 'selected' : '' ?>>
                        <?= htmlspecialchars($j) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label text-muted" style="font-size:.8rem;">Status</label>
                <select name="status" class="form-select form-select-sm">
                    <option value="aktif"   <?= $statusFilter === 'aktif'    ? 'selected' : '' ?>>Aktif</option>
                    <option value="nonaktif"<?= $statusFilter === 'nonaktif' ? 'selected' : '' ?>>Nonaktif</option>
                    <option value="all"     <?= $statusFilter === 'all'      ? 'selected' : '' ?>>Semua</option>
                </select>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-sm btn-primary"><i class="bi bi-search me-1"></i>Cari</button>
                <a href="barang.php" class="btn btn-sm btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div>
</div>

<!-- Table -->
<div class="card stat-card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th>No</th>
                        <th>Kode Kain</th>
                        <th>Nama Kain</th>
                        <th>Jenis Kain</th>
                        <th>Warna</th>
                        <th>Satuan</th>
                        <th>Harga Satuan</th>
                        <th>Stok</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($rows)): ?>
                    <tr><td colspan="10" class="text-center text-muted py-4">Tidak ada data barang.</td></tr>
                    <?php else: ?>
                    <?php foreach ($rows as $i => $b): ?>
                    <tr>
                        <td><?= $offset + $i + 1 ?></td>
                        <td><code><?= htmlspecialchars($b['kode_kain']) ?></code></td>
                        <td class="fw-semibold"><?= htmlspecialchars($b['nama_kain']) ?></td>
                        <td><?= htmlspecialchars($b['jenis_kain']) ?></td>
                        <td><?= htmlspecialchars($b['warna']) ?></td>
                        <td><?= htmlspecialchars($b['satuan']) ?></td>
                        <td><?= formatRupiah($b['harga_satuan']) ?></td>
                        <td>
                            <?php if ((float)$b['stok_saat_ini'] < 20): ?>
                            <span class="badge bg-danger"><?= number_format($b['stok_saat_ini'], 1) ?></span>
                            <?php elseif ((float)$b['stok_saat_ini'] < 50): ?>
                            <span class="badge bg-warning text-dark"><?= number_format($b['stok_saat_ini'], 1) ?></span>
                            <?php else: ?>
                            <span><?= number_format($b['stok_saat_ini'], 1) ?></span>
                            <?php endif; ?>
                        </td>
                        <td><?= getStatusBadge($b['status']) ?></td>
                        <td>
                            <div class="d-flex gap-1">
                                <a href="barang_form.php?id=<?= $b['id'] ?>&view=1" class="btn btn-xs btn-outline-info" title="Lihat">
                                    <i class="bi bi-eye"></i>
                                </a>
                                <a href="barang_form.php?id=<?= $b['id'] ?>" class="btn btn-xs btn-outline-primary" title="Edit">
                                    <i class="bi bi-pencil"></i>
                                </a>
                                <form method="POST" class="d-inline" onsubmit="return confirm('Nonaktifkan barang ini?')">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= $b['id'] ?>">
                                    <button type="submit" class="btn btn-xs btn-outline-danger" title="Hapus/Nonaktif">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php if ($totalPages > 1): ?>
    <div class="card-footer bg-white d-flex justify-content-between align-items-center flex-wrap gap-2">
        <small class="text-muted">
            Menampilkan <?= $offset + 1 ?>–<?= min($offset + $perPage, $total) ?> dari <?= $total ?> barang
        </small>
        <nav>
            <ul class="pagination pagination-sm mb-0">
                <?php
                $qs = http_build_query(array_filter(['search'=>$search,'jenis_kain'=>$jenisKain,'status'=>$statusFilter]));
                for ($p = 1; $p <= $totalPages; $p++): ?>
                <li class="page-item <?= $p === $page ? 'active' : '' ?>">
                    <a class="page-link" href="?<?= $qs ?>&page=<?= $p ?>"><?= $p ?></a>
                </li>
                <?php endfor; ?>
            </ul>
        </nav>
    </div>
    <?php endif; ?>
</div>

<style>
.btn-xs { padding: .2rem .4rem; font-size: .75rem; }
</style>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
