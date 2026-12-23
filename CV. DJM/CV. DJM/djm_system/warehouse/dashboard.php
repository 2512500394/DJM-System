<?php
require_once __DIR__ . '/../includes/auth.php';
requireRole(['admin', 'kepala_gudang']);
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

$pdo = getDB();
$pageTitle = 'Dashboard Gudang';

// Warehouse stats (NO financial data)
$totalBarang = $pdo->query('SELECT COUNT(*) FROM barang WHERE status="aktif"')->fetchColumn();
$totalQty = $pdo->query('SELECT COALESCE(SUM(stok_saat_ini), 0) FROM barang WHERE status="aktif"')->fetchColumn();
$lowStockCount = $pdo->query('SELECT COUNT(*) FROM barang WHERE status="aktif" AND stok_saat_ini < 20')->fetchColumn();
$todaySJ = $pdo->query('SELECT COUNT(*) FROM surat_jalan WHERE tanggal = CURDATE()')->fetchColumn();

// Recent stock movements
$stmtMutasi = $pdo->query('SELECT ms.*, b.kode_kain, b.nama_kain, u.name as dibuat_oleh FROM mutasi_stok ms JOIN barang b ON ms.barang_id = b.id JOIN users u ON ms.created_by = u.id ORDER BY ms.id DESC LIMIT 8');
$recentMutasi = $stmtMutasi->fetchAll();

// Low stock items
$stmtLow = $pdo->query('SELECT * FROM barang WHERE status="aktif" AND stok_saat_ini < 25 ORDER BY stok_saat_ini ASC LIMIT 6');
$lowStockItems = $stmtLow->fetchAll();

// Recent Surat Jalan
$stmtSJ = $pdo->query('SELECT sj.*, p.nama_toko FROM surat_jalan sj JOIN pelanggan p ON sj.pelanggan_id = p.id ORDER BY sj.id DESC LIMIT 5');
$recentSJ = $stmtSJ->fetchAll();

require_once __DIR__ . '/../includes/header_gudang.php';
?>

<div class="row g-3 mb-4">
    <div class="col-md-3">
        <div class="card border-0 shadow-sm p-3">
            <div class="d-flex align-items-center gap-3">
                <div class="rounded-3 bg-primary bg-opacity-10 text-primary p-3 fs-3">
                    <i class="bi bi-box-seam"></i>
                </div>
                <div>
                    <div class="text-muted small">Jenis Bahan Kain</div>
                    <h3 class="fw-bold mb-0 text-dark"><?= $totalBarang ?></h3>
                    <div class="small text-muted">Aktif di gudang</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border-0 shadow-sm p-3">
            <div class="d-flex align-items-center gap-3">
                <div class="rounded-3 bg-success bg-opacity-10 text-success p-3 fs-3">
                    <i class="bi bi-stack"></i>
                </div>
                <div>
                    <div class="text-muted small">Total Volume Stok</div>
                    <h3 class="fw-bold mb-0 text-success"><?= number_format($totalQty, 0, ',', '.') ?></h3>
                    <div class="small text-muted">Meter / Yard / Roll</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border-0 shadow-sm p-3">
            <div class="d-flex align-items-center gap-3">
                <div class="rounded-3 bg-danger bg-opacity-10 text-danger p-3 fs-3">
                    <i class="bi bi-exclamation-triangle"></i>
                </div>
                <div>
                    <div class="text-muted small">Stok Menipis (&lt;20)</div>
                    <h3 class="fw-bold mb-0 text-danger"><?= $lowStockCount ?></h3>
                    <div class="small text-muted">Perlu restock segera</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border-0 shadow-sm p-3">
            <div class="d-flex align-items-center gap-3">
                <div class="rounded-3 bg-info bg-opacity-10 text-info p-3 fs-3">
                    <i class="bi bi-truck"></i>
                </div>
                <div>
                    <div class="text-muted small">Pengiriman Hari Ini</div>
                    <h3 class="fw-bold mb-0 text-info"><?= $todaySJ ?></h3>
                    <div class="small text-muted">Surat Jalan diterbitkan</div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row g-4 mb-4">
    <!-- Recent stock movement -->
    <div class="col-md-8">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h6 class="fw-bold mb-0 text-dark"><i class="bi bi-arrow-left-right me-2"></i>Aktivitas Mutasi Stok Terkini</h6>
                <a href="/djm_system/warehouse/stok.php" class="btn btn-sm btn-outline-primary">Lihat Semua</a>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-3">No. Mutasi</th>
                                <th>Tanggal</th>
                                <th>Bahan Kain</th>
                                <th class="text-center">Jenis</th>
                                <th class="text-end">Jumlah</th>
                                <th class="pe-3">Keterangan</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recentMutasi as $m): ?>
                            <tr>
                                <td class="ps-3"><code><?= htmlspecialchars($m['nomor_mutasi']) ?></code></td>
                                <td><?= formatDate($m['tanggal']) ?></td>
                                <td>
                                    <div class="fw-semibold text-dark"><?= htmlspecialchars($m['nama_kain']) ?></div>
                                    <div class="small text-muted"><?= htmlspecialchars($m['kode_kain']) ?></div>
                                </td>
                                <td class="text-center">
                                    <span class="badge bg-<?= $m['jenis_mutasi'] === 'masuk' ? 'success' : 'danger' ?>">
                                        <?= strtoupper($m['jenis_mutasi']) ?>
                                    </span>
                                </td>
                                <td class="text-end fw-bold">
                                    <?= (float)$m['quantity'] ?> <?= htmlspecialchars($m['satuan']) ?>
                                </td>
                                <td class="small text-muted pe-3"><?= htmlspecialchars(mb_strimwidth($m['keterangan'], 0, 35, '...')) ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Low stock warning card -->
    <div class="col-md-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white py-3">
                <h6 class="fw-bold mb-0 text-danger"><i class="bi bi-bell-fill me-2"></i>Peringatan Stok Rendah</h6>
            </div>
            <div class="card-body p-0">
                <?php if (empty($lowStockItems)): ?>
                    <div class="p-4 text-center text-muted small">Semua stok kain dalam batas aman.</div>
                <?php else: ?>
                    <ul class="list-group list-group-flush">
                        <?php foreach ($lowStockItems as $item): ?>
                        <li class="list-group-item d-flex justify-content-between align-items-center py-3">
                            <div>
                                <div class="fw-semibold text-dark"><?= htmlspecialchars($item['nama_kain']) ?></div>
                                <div class="small text-muted"><?= htmlspecialchars($item['kode_kain']) ?> - <?= htmlspecialchars($item['warna']) ?></div>
                            </div>
                            <div class="text-end">
                                <span class="badge bg-danger fs-6"><?= (float)$item['stok_saat_ini'] ?> <?= htmlspecialchars($item['satuan']) ?></span>
                            </div>
                        </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
