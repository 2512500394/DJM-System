<?php
require_once __DIR__ . '/../includes/auth.php';
requireRole(['admin', 'owner']);
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

$pdo = getDB();
$pageTitle = 'Laporan Keuangan Bahan Kain';

$startDate = trim($_GET['start_date'] ?? date('Y-m-01'));
$endDate = trim($_GET['end_date'] ?? date('Y-m-d'));

// Query per invoice
$sql = 'SELECT i.id as invoice_id, i.nomor_invoice, i.tanggal, p.nama_toko, 
               GROUP_CONCAT(CONCAT(b.nama_kain, " (", d.quantity, " ", d.satuan, ")") SEPARATOR ", ") as barang_list,
               SUM(d.quantity) as total_qty,
               i.total, i.total_terbayar, i.sisa_tagihan, i.status_bayar
        FROM invoice i
        JOIN pelanggan p ON i.pelanggan_id = p.id
        JOIN invoice_detail d ON i.id = d.invoice_id
        JOIN barang b ON d.barang_id = b.id
        WHERE i.tanggal BETWEEN ? AND ?
        GROUP BY i.id
        ORDER BY i.tanggal DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute([$startDate, $endDate]);
$reportData = $stmt->fetchAll();

// Product sales breakdown
$sqlProd = 'SELECT b.kode_kain, b.nama_kain, b.jenis_kain, b.satuan,
                   SUM(d.quantity) as total_terjual,
                   SUM(d.subtotal) as total_omzet
            FROM invoice_detail d
            JOIN barang b ON d.barang_id = b.id
            JOIN invoice i ON d.invoice_id = i.id
            WHERE i.tanggal BETWEEN ? AND ?
            GROUP BY b.id
            ORDER BY total_omzet DESC';
$stmtProd = $pdo->prepare($sqlProd);
$stmtProd->execute([$startDate, $endDate]);
$prodBreakdown = $stmtProd->fetchAll();

// Totals
$totalPenjualan = array_sum(array_column($reportData, 'total'));
$totalTerbayar = array_sum(array_column($reportData, 'total_terbayar'));
$totalPiutang = array_sum(array_column($reportData, 'sisa_tagihan'));
$totalQtyKain = array_sum(array_column($reportData, 'total_qty'));

// Handle CSV export
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=Laporan_Keuangan_Bahan_' . $startDate . '_' . $endDate . '.csv');
    $output = fopen('php://output', 'w');
    fputcsv($output, ['No', 'Nomor Invoice', 'Tanggal', 'Toko Pelanggan', 'Daftar Bahan Kain', 'Total Qty', 'Total Nilai (Rp)', 'Terbayar (Rp)', 'Sisa Piutang (Rp)', 'Status']);
    foreach ($reportData as $idx => $r) {
        fputcsv($output, [
            $idx + 1,
            $r['nomor_invoice'],
            $r['tanggal'],
            $r['nama_toko'],
            $r['barang_list'],
            $r['total_qty'],
            $r['total'],
            $r['total_terbayar'],
            $r['sisa_tagihan'],
            $r['status_bayar']
        ]);
    }
    fclose($output);
    exit;
}

require_once __DIR__ . '/../includes/header_owner.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h4 class="fw-bold text-dark mb-1"><i class="bi bi-file-earmark-bar-graph me-2 text-primary"></i>Laporan Keuangan Penjualan Bahan Kain</h4>
        <p class="text-muted small mb-0">Rekapitulasi penjualan kain, omzet kotor, penerimaan kas, dan sisa piutang dagang rekanan</p>
    </div>
    <div class="d-flex gap-2">
        <button onclick="window.print()" class="btn btn-outline-primary"><i class="bi bi-printer me-1"></i> Cetak Dokumen</button>
        <a href="?start_date=<?= urlencode($startDate) ?>&end_date=<?= urlencode($endDate) ?>&export=csv" class="btn btn-outline-success"><i class="bi bi-file-earmark-spreadsheet me-1"></i> Unduh CSV</a>
    </div>
</div>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-body p-3">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-4">
                <label class="form-label small fw-bold">Dari Tanggal</label>
                <input type="date" name="start_date" class="form-control" value="<?= htmlspecialchars($startDate) ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-bold">Sampai Tanggal</label>
                <input type="date" name="end_date" class="form-control" value="<?= htmlspecialchars($endDate) ?>">
            </div>
            <div class="col-md-4 d-flex gap-2">
                <button type="submit" class="btn btn-primary flex-grow-1"><i class="bi bi-search me-1"></i> Tampilkan Laporan</button>
                <a href="/djm_system/owner/laporan_keuangan_bahan.php" class="btn btn-outline-secondary" title="Reset"><i class="bi bi-arrow-clockwise"></i></a>
            </div>
        </form>
    </div>
</div>

<!-- Summary Cards -->
<div class="row g-3 mb-4">
    <div class="col-md-3">
        <div class="card border-0 shadow-sm p-3">
            <div class="text-muted small">Total Omzet Penjualan</div>
            <h4 class="fw-bold text-primary mb-0 mt-1"><?= formatRupiah($totalPenjualan) ?></h4>
            <div class="small text-muted mt-1"><?= count($reportData) ?> transaksi faktur</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border-0 shadow-sm p-3">
            <div class="text-muted small">Total Kas Diterima</div>
            <h4 class="fw-bold text-success mb-0 mt-1"><?= formatRupiah($totalTerbayar) ?></h4>
            <div class="small text-muted mt-1">Kas masuk terverifikasi</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border-0 shadow-sm p-3">
            <div class="text-muted small">Total Sisa Piutang</div>
            <h4 class="fw-bold text-danger mb-0 mt-1"><?= formatRupiah($totalPiutang) ?></h4>
            <div class="small text-muted mt-1">Belum terlunasi</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border-0 shadow-sm p-3">
            <div class="text-muted small">Total Volume Kain Terjual</div>
            <h4 class="fw-bold text-dark mb-0 mt-1"><?= number_format($totalQtyKain, 1) ?></h4>
            <div class="small text-muted mt-1">Meter / Yard / Roll</div>
        </div>
    </div>
</div>

<!-- Main Table -->
<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white py-3">
        <h6 class="fw-bold text-dark mb-0"><i class="bi bi-receipt me-2"></i>Rincian Faktur Penjualan Bahan</h6>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-3" style="width: 40px;">No</th>
                        <th>Nomor Invoice</th>
                        <th>Tanggal</th>
                        <th>Toko Rekanan</th>
                        <th>Rincian Bahan Kain</th>
                        <th class="text-end">Total Nilai</th>
                        <th class="text-end">Terbayar</th>
                        <th class="text-end">Sisa Piutang</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($reportData)): ?>
                    <tr><td colspan="9" class="text-center py-4 text-muted">Tidak ada transaksi dalam periode ini.</td></tr>
                <?php else: ?>
                    <?php foreach ($reportData as $i => $r): ?>
                    <tr>
                        <td class="ps-3 text-muted small"><?= $i + 1 ?></td>
                        <td><code><?= htmlspecialchars($r['nomor_invoice']) ?></code></td>
                        <td><?= formatDate($r['tanggal']) ?></td>
                        <td class="fw-semibold text-dark"><?= htmlspecialchars($r['nama_toko']) ?></td>
                        <td class="small text-muted" style="max-width: 280px;"><?= htmlspecialchars($r['barang_list']) ?></td>
                        <td class="text-end fw-bold"><?= formatRupiah($r['total']) ?></td>
                        <td class="text-end text-success"><?= formatRupiah($r['total_terbayar']) ?></td>
                        <td class="text-end text-danger"><?= formatRupiah($r['sisa_tagihan']) ?></td>
                        <td><?= getStatusBadge($r['status_bayar']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Product breakdown -->
<div class="card border-0 shadow-sm">
    <div class="card-header bg-white py-3">
        <h6 class="fw-bold text-dark mb-0"><i class="bi bi-pie-chart me-2"></i>Volume &amp; Omzet per Jenis Bahan Kain</h6>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-3">Kode</th>
                        <th>Nama Bahan Kain</th>
                        <th>Jenis Kain</th>
                        <th class="text-center">Total Terjual</th>
                        <th class="text-end pe-3">Total Omzet (Rp)</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($prodBreakdown)): ?>
                    <tr><td colspan="5" class="text-center py-3 text-muted">Belum ada rincian bahan terjual.</td></tr>
                    <?php else: ?>
                    <?php foreach ($prodBreakdown as $prod): ?>
                    <tr>
                        <td class="ps-3"><code><?= htmlspecialchars($prod['kode_kain']) ?></code></td>
                        <td class="fw-semibold"><?= htmlspecialchars($prod['nama_kain']) ?></td>
                        <td><?= htmlspecialchars($prod['jenis_kain']) ?></td>
                        <td class="text-center fw-bold"><?= (float)$prod['total_terjual'] ?> <?= htmlspecialchars($prod['satuan']) ?></td>
                        <td class="text-end pe-3 fw-bold text-primary"><?= formatRupiah($prod['total_omzet']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
