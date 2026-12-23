<?php
require_once __DIR__ . '/../includes/auth.php';
requireRole('admin');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
$pdo = getDB();

// ── Filters ──────────────────────────────────────────────────────────────────
$tanggal_dari   = $_GET['tanggal_dari']  ?? '';
$tanggal_sampai = $_GET['tanggal_sampai']?? '';
$pelanggan_id   = (int)($_GET['pelanggan_id'] ?? 0);
$status_bayar   = $_GET['status_bayar']  ?? '';

$perPage = 20;
$page    = max(1, (int)($_GET['page'] ?? 1));
$offset  = ($page - 1) * $perPage;

$where  = ['1=1'];
$params = [];

if ($tanggal_dari !== '') { $where[] = 'i.tanggal >= ?'; $params[] = $tanggal_dari; }
if ($tanggal_sampai !== '') { $where[] = 'i.tanggal <= ?'; $params[] = $tanggal_sampai; }
if ($pelanggan_id > 0) { $where[] = 'i.pelanggan_id = ?'; $params[] = $pelanggan_id; }
if ($status_bayar !== '') { $where[] = 'i.status_bayar = ?'; $params[] = $status_bayar; }

$whereSQL = implode(' AND ', $where);

$countStmt = $pdo->prepare(
    "SELECT COUNT(*) FROM invoice i JOIN pelanggan p ON i.pelanggan_id=p.id WHERE $whereSQL"
);
$countStmt->execute($params);
$total     = (int)$countStmt->fetchColumn();
$totalPage = (int)ceil($total / $perPage);

$dataStmt = $pdo->prepare(
    "SELECT i.*, p.nama_toko, p.kode_pelanggan
     FROM invoice i
     JOIN pelanggan p ON i.pelanggan_id = p.id
     WHERE $whereSQL
     ORDER BY i.created_at DESC
     LIMIT $perPage OFFSET $offset"
);
$dataStmt->execute($params);
$rows = $dataStmt->fetchAll();

// Summary
$sumStmt = $pdo->prepare(
    "SELECT COUNT(*) as cnt, COALESCE(SUM(i.total),0) as total_value,
            COALESCE(SUM(i.sisa_tagihan),0) as total_outstanding
     FROM invoice i JOIN pelanggan p ON i.pelanggan_id=p.id WHERE $whereSQL"
);
$sumStmt->execute($params);
$summary = $sumStmt->fetch();

$pelangganList = $pdo->query("SELECT id, kode_pelanggan, nama_toko FROM pelanggan WHERE status='aktif' ORDER BY nama_toko")->fetchAll();

$pageTitle = 'Invoice Penjualan';
require_once __DIR__ . '/../includes/header_admin.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-700 mb-1">Invoice Penjualan</h4>
        <p class="text-muted mb-0 small">Kelola semua invoice penjualan</p>
    </div>
    <a href="/djm_system/admin/invoice_form.php" class="btn btn-primary">
        <i class="bi bi-plus-lg me-1"></i> Buat Invoice
    </a>
</div>

<!-- Filter -->
<div class="card shadow-sm mb-4">
    <div class="card-body">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label small fw-500">Pelanggan</label>
                <select name="pelanggan_id" class="form-select form-select-sm">
                    <option value="">Semua Pelanggan</option>
                    <?php foreach ($pelangganList as $p): ?>
                    <option value="<?= $p['id'] ?>" <?= $pelanggan_id === (int)$p['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($p['kode_pelanggan'] . ' - ' . $p['nama_toko']) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-500">Status</label>
                <select name="status_bayar" class="form-select form-select-sm">
                    <option value="">Semua Status</option>
                    <option value="belum_lunas" <?= $status_bayar==='belum_lunas'?'selected':'' ?>>Belum Lunas</option>
                    <option value="cicilan"     <?= $status_bayar==='cicilan'?'selected':'' ?>>Cicilan</option>
                    <option value="lunas"       <?= $status_bayar==='lunas'?'selected':'' ?>>Lunas</option>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-500">Dari</label>
                <input type="date" name="tanggal_dari" class="form-control form-control-sm" value="<?= htmlspecialchars($tanggal_dari) ?>">
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-500">Sampai</label>
                <input type="date" name="tanggal_sampai" class="form-control form-control-sm" value="<?= htmlspecialchars($tanggal_sampai) ?>">
            </div>
            <div class="col-md-3 d-flex gap-1">
                <button type="submit" class="btn btn-primary btn-sm">Filter</button>
                <a href="/djm_system/admin/invoice.php" class="btn btn-outline-secondary btn-sm">Reset</a>
            </div>
        </form>
    </div>
</div>

<!-- Summary cards -->
<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card border-0 bg-primary bg-opacity-10 h-100">
            <div class="card-body">
                <div class="text-primary small fw-600">Total Invoice</div>
                <div class="fs-4 fw-700"><?= number_format((int)$summary['cnt']) ?></div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card border-0 bg-success bg-opacity-10 h-100">
            <div class="card-body">
                <div class="text-success small fw-600">Total Nilai</div>
                <div class="fs-5 fw-700"><?= formatRupiah($summary['total_value']) ?></div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card border-0 bg-danger bg-opacity-10 h-100">
            <div class="card-body">
                <div class="text-danger small fw-600">Total Outstanding</div>
                <div class="fs-5 fw-700"><?= formatRupiah($summary['total_outstanding']) ?></div>
            </div>
        </div>
    </div>
</div>

<!-- Table -->
<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th class="ps-3" width="50">No</th>
                    <th>Nomor Invoice</th>
                    <th>Tanggal</th>
                    <th>Pelanggan</th>
                    <th class="text-end">Total</th>
                    <th class="text-end">Terbayar</th>
                    <th class="text-end">Sisa</th>
                    <th>Status</th>
                    <th class="text-center">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($rows)): ?>
                <tr>
                    <td colspan="9" class="text-center py-4 text-muted">
                        <i class="bi bi-receipt fs-3 d-block mb-1"></i>Belum ada data invoice
                    </td>
                </tr>
                <?php else: ?>
                <?php foreach ($rows as $i => $row): ?>
                <?php
                    $canDelete = ($row['status_bayar'] === 'belum_lunas' && (float)$row['total_terbayar'] == 0);
                ?>
                <tr>
                    <td class="ps-3 text-muted small"><?= $offset + $i + 1 ?></td>
                    <td class="font-monospace fw-500"><?= htmlspecialchars($row['nomor_invoice']) ?></td>
                    <td class="small"><?= formatDate($row['tanggal']) ?></td>
                    <td>
                        <div class="fw-500"><?= htmlspecialchars($row['nama_toko']) ?></div>
                        <div class="text-muted small"><?= htmlspecialchars($row['kode_pelanggan']) ?></div>
                    </td>
                    <td class="text-end fw-600"><?= formatRupiah($row['total']) ?></td>
                    <td class="text-end text-success"><?= formatRupiah($row['total_terbayar']) ?></td>
                    <td class="text-end text-danger"><?= formatRupiah($row['sisa_tagihan']) ?></td>
                    <td>
                        <?php
                        $badgeClass = match($row['status_bayar']) {
                            'lunas'       => 'bg-success',
                            'cicilan'     => 'bg-warning text-dark',
                            default       => 'bg-danger',
                        };
                        $badgeLabel = match($row['status_bayar']) {
                            'lunas'       => 'Lunas',
                            'cicilan'     => 'Cicilan',
                            default       => 'Belum Lunas',
                        };
                        ?>
                        <span class="badge <?= $badgeClass ?>"><?= $badgeLabel ?></span>
                    </td>
                    <td class="text-center">
                        <div class="btn-group btn-group-sm">
                            <a href="/djm_system/admin/invoice_detail.php?id=<?= $row['id'] ?>"
                               class="btn btn-outline-primary" title="Lihat Detail">
                                <i class="bi bi-eye"></i>
                            </a>
                            <a href="/djm_system/admin/invoice_print.php?id=<?= $row['id'] ?>"
                               class="btn btn-outline-secondary" title="Print" target="_blank">
                                <i class="bi bi-printer"></i>
                            </a>
                            <?php if ($canDelete): ?>
                            <a href="/djm_system/admin/invoice_delete.php?id=<?= $row['id'] ?>"
                               class="btn btn-outline-danger"
                               onclick="return confirm('Hapus invoice <?= htmlspecialchars($row['nomor_invoice']) ?>?')"
                               title="Hapus">
                                <i class="bi bi-trash"></i>
                            </a>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <?php if ($totalPage > 1): ?>
    <div class="card-footer d-flex justify-content-between align-items-center py-2">
        <span class="small text-muted">Halaman <?= $page ?> dari <?= $totalPage ?></span>
        <nav>
            <ul class="pagination pagination-sm mb-0">
                <?php if ($page > 1): ?>
                <li class="page-item"><a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $page-1])) ?>"><i class="bi bi-chevron-left"></i></a></li>
                <?php endif; ?>
                <?php for ($p = max(1,$page-2); $p <= min($totalPage,$page+2); $p++): ?>
                <li class="page-item <?= $p===$page?'active':'' ?>"><a class="page-link" href="?<?= http_build_query(array_merge($_GET,['page'=>$p])) ?>"><?= $p ?></a></li>
                <?php endfor; ?>
                <?php if ($page < $totalPage): ?>
                <li class="page-item"><a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $page+1])) ?>"><i class="bi bi-chevron-right"></i></a></li>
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
