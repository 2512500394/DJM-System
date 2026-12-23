<?php
require_once __DIR__ . '/../includes/auth.php';
requireRole('admin');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
$pdo = getDB();

// ── Filters ──────────────────────────────────────────────────────────────────
$search        = trim($_GET['search']        ?? '');
$jenis         = $_GET['jenis']              ?? '';
$tanggal_dari  = $_GET['tanggal_dari']       ?? '';
$tanggal_sampai= $_GET['tanggal_sampai']     ?? '';
$barang_filter = (int)($_GET['barang_id']    ?? 0);

// ── Pagination ────────────────────────────────────────────────────────────────
$perPage = 20;
$page    = max(1, (int)($_GET['page'] ?? 1));
$offset  = ($page - 1) * $perPage;

// ── Build WHERE ───────────────────────────────────────────────────────────────
$where  = ['1=1'];
$params = [];

if ($search !== '') {
    $where[]  = '(ms.nomor_mutasi LIKE ? OR b.kode_kain LIKE ? OR b.nama_kain LIKE ?)';
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}
if ($jenis !== '') {
    $where[]  = 'ms.jenis_mutasi = ?';
    $params[] = $jenis;
}
if ($tanggal_dari !== '') {
    $where[]  = 'ms.tanggal >= ?';
    $params[] = $tanggal_dari;
}
if ($tanggal_sampai !== '') {
    $where[]  = 'ms.tanggal <= ?';
    $params[] = $tanggal_sampai;
}
if ($barang_filter > 0) {
    $where[]  = 'ms.barang_id = ?';
    $params[] = $barang_filter;
}

$whereSQL = implode(' AND ', $where);

// ── Count ─────────────────────────────────────────────────────────────────────
$countStmt = $pdo->prepare(
    "SELECT COUNT(*) FROM mutasi_stok ms
     JOIN barang b ON ms.barang_id = b.id
     JOIN users u ON ms.created_by = u.id
     WHERE $whereSQL"
);
$countStmt->execute($params);
$total     = (int)$countStmt->fetchColumn();
$totalPage = (int)ceil($total / $perPage);

// ── Data ──────────────────────────────────────────────────────────────────────
$dataStmt = $pdo->prepare(
    "SELECT ms.*, b.kode_kain, b.nama_kain, u.name AS created_by_name
     FROM mutasi_stok ms
     JOIN barang b ON ms.barang_id = b.id
     JOIN users u  ON ms.created_by = u.id
     WHERE $whereSQL
     ORDER BY ms.created_at DESC
     LIMIT $perPage OFFSET $offset"
);
$dataStmt->execute($params);
$rows = $dataStmt->fetchAll();

// ── Barang list for filter dropdown ──────────────────────────────────────────
$barangList = $pdo->query("SELECT id, kode_kain, nama_kain FROM barang WHERE status='aktif' ORDER BY kode_kain")->fetchAll();

$pageTitle = 'Mutasi Stok';
require_once __DIR__ . '/../includes/header_admin.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-700 mb-1">Mutasi Stok</h4>
        <p class="text-muted mb-0 small">Kelola stok masuk dan keluar barang</p>
    </div>
    <a href="/djm_system/admin/stok_form.php" class="btn btn-primary">
        <i class="bi bi-plus-lg me-1"></i> Tambah Mutasi
    </a>
</div>

<!-- Filter Card -->
<div class="card shadow-sm mb-4">
    <div class="card-body">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label small fw-500">Cari</label>
                <div class="input-group input-group-sm">
                    <span class="input-group-text"><i class="bi bi-search"></i></span>
                    <input type="text" name="search" class="form-control" placeholder="Nomor, kode, nama kain…"
                           value="<?= htmlspecialchars($search) ?>">
                </div>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-500">Jenis Mutasi</label>
                <select name="jenis" class="form-select form-select-sm">
                    <option value="">Semua</option>
                    <option value="masuk"  <?= $jenis === 'masuk'  ? 'selected' : '' ?>>Masuk</option>
                    <option value="keluar" <?= $jenis === 'keluar' ? 'selected' : '' ?>>Keluar</option>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-500">Barang</label>
                <select name="barang_id" class="form-select form-select-sm">
                    <option value="">Semua Barang</option>
                    <?php foreach ($barangList as $b): ?>
                    <option value="<?= $b['id'] ?>" <?= $barang_filter === (int)$b['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($b['kode_kain'] . ' - ' . $b['nama_kain']) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-500">Dari Tanggal</label>
                <input type="date" name="tanggal_dari" class="form-control form-control-sm"
                       value="<?= htmlspecialchars($tanggal_dari) ?>">
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-500">Sampai Tanggal</label>
                <input type="date" name="tanggal_sampai" class="form-control form-control-sm"
                       value="<?= htmlspecialchars($tanggal_sampai) ?>">
            </div>
            <div class="col-md-1 d-flex gap-1">
                <button type="submit" class="btn btn-primary btn-sm w-100">Filter</button>
                <a href="/djm_system/admin/stok.php" class="btn btn-outline-secondary btn-sm w-100">
                    <i class="bi bi-x-lg"></i>
                </a>
            </div>
        </form>
    </div>
</div>

<!-- Table Card -->
<div class="card shadow-sm">
    <div class="card-header d-flex justify-content-between align-items-center py-2">
        <span class="small text-muted">Menampilkan <?= count($rows) ?> dari <?= $total ?> data</span>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th class="ps-3" width="50">No</th>
                    <th>Nomor Mutasi</th>
                    <th>Tanggal</th>
                    <th>Kode Kain</th>
                    <th>Nama Kain</th>
                    <th>Jenis</th>
                    <th class="text-end">Qty</th>
                    <th>Satuan</th>
                    <th>Keterangan</th>
                    <th>Dibuat Oleh</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($rows)): ?>
                <tr>
                    <td colspan="10" class="text-center py-4 text-muted">
                        <i class="bi bi-inbox fs-4 d-block mb-1"></i>
                        Tidak ada data mutasi stok
                    </td>
                </tr>
                <?php else: ?>
                <?php foreach ($rows as $i => $row): ?>
                <tr>
                    <td class="ps-3 text-muted small"><?= $offset + $i + 1 ?></td>
                    <td class="fw-500 font-monospace small"><?= htmlspecialchars($row['nomor_mutasi']) ?></td>
                    <td class="small"><?= formatDate($row['tanggal']) ?></td>
                    <td class="font-monospace small"><?= htmlspecialchars($row['kode_kain']) ?></td>
                    <td><?= htmlspecialchars($row['nama_kain']) ?></td>
                    <td>
                        <?php if ($row['jenis_mutasi'] === 'masuk'): ?>
                            <span class="badge bg-success"><i class="bi bi-arrow-down-circle me-1"></i>Masuk</span>
                        <?php else: ?>
                            <span class="badge bg-danger"><i class="bi bi-arrow-up-circle me-1"></i>Keluar</span>
                        <?php endif; ?>
                    </td>
                    <td class="text-end fw-600"><?= number_format((float)$row['quantity'], 2) ?></td>
                    <td class="text-muted small"><?= htmlspecialchars($row['satuan']) ?></td>
                    <td class="small text-muted"><?= htmlspecialchars($row['keterangan'] ?: '-') ?></td>
                    <td class="small"><?= htmlspecialchars($row['created_by_name']) ?></td>
                </tr>
                <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Pagination -->
    <?php if ($totalPage > 1): ?>
    <div class="card-footer d-flex justify-content-between align-items-center py-2">
        <span class="small text-muted">Halaman <?= $page ?> dari <?= $totalPage ?></span>
        <nav>
            <ul class="pagination pagination-sm mb-0">
                <?php if ($page > 1): ?>
                <li class="page-item">
                    <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $page - 1])) ?>">
                        <i class="bi bi-chevron-left"></i>
                    </a>
                </li>
                <?php endif; ?>
                <?php for ($p = max(1, $page - 2); $p <= min($totalPage, $page + 2); $p++): ?>
                <li class="page-item <?= $p === $page ? 'active' : '' ?>">
                    <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $p])) ?>"><?= $p ?></a>
                </li>
                <?php endfor; ?>
                <?php if ($page < $totalPage): ?>
                <li class="page-item">
                    <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $page + 1])) ?>">
                        <i class="bi bi-chevron-right"></i>
                    </a>
                </li>
                <?php endif; ?>
            </ul>
        </nav>
    </div>
    <?php endif; ?>
</div>

</div><!-- .content-area -->
</div><!-- .main-content -->

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
