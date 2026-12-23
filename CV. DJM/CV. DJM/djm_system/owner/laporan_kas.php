<?php
require_once __DIR__ . '/../includes/auth.php';
requireRole(['admin', 'owner']);
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

$pdo = getDB();
$pageTitle = 'Laporan Kas Masuk & Keluar';

$startDate = trim($_GET['start_date'] ?? date('Y-01-01'));
$endDate = trim($_GET['end_date'] ?? date('Y-m-d'));

// 1. Kas Masuk (Voucher Kas Masuk)
$stmt1 = $pdo->prepare('SELECT tanggal, nomor_voucher as ref, keterangan, jumlah as masuk, 0 as keluar, "Voucher Kas Masuk" as kategori FROM voucher_kas_masuk WHERE tanggal BETWEEN ? AND ?');
$stmt1->execute([$startDate, $endDate]);
$rowIn = $stmt1->fetchAll();

// 2. Pembayaran Online Sukses
$stmt2 = $pdo->prepare('SELECT DATE(created_at) as tanggal, nomor_pembayaran as ref, CONCAT("Pembayaran Online (", UPPER(metode_pembayaran), ")") as keterangan, jumlah as masuk, 0 as keluar, "Online Payment" as kategori FROM pembayaran_online WHERE status="sukses" AND DATE(created_at) BETWEEN ? AND ?');
$stmt2->execute([$startDate, $endDate]);
$rowPay = $stmt2->fetchAll();

// 3. Kas Keluar
$stmt3 = $pdo->prepare('SELECT tanggal, nomor_voucher as ref, CONCAT(keterangan, " (Penerima: ", penerima, ")") as keterangan, 0 as masuk, jumlah as keluar, "Kas Keluar" as kategori FROM voucher_kas_keluar WHERE tanggal BETWEEN ? AND ?');
$stmt3->execute([$startDate, $endDate]);
$rowOut = $stmt3->fetchAll();

// 4. Biaya Operasional
$stmt4 = $pdo->prepare('SELECT tanggal, nomor_transaksi as ref, CONCAT(deskripsi, " [", kategori, "]") as keterangan, 0 as masuk, jumlah as keluar, "Biaya Operasional" as kategori FROM biaya_operasional WHERE tanggal BETWEEN ? AND ?');
$stmt4->execute([$startDate, $endDate]);
$rowOps = $stmt4->fetchAll();

// Combine and sort chronologically
$all = array_merge($rowIn, $rowPay, $rowOut, $rowOps);
usort($all, function($a, $b) {
    return strcmp($a['tanggal'], $b['tanggal']);
});

// Calculate running balance
$running = 0;
$totalIn = 0;
$totalOut = 0;

foreach ($all as &$item) {
    $totalIn += $item['masuk'];
    $totalOut += $item['keluar'];
    $running += ($item['masuk'] - $item['keluar']);
    $item['saldo'] = $running;
}
unset($item);

// CSV Export
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=Laporan_Arus_Kas_' . $startDate . '_' . $endDate . '.csv');
    $output = fopen('php://output', 'w');
    fputcsv($output, ['No', 'Tanggal', 'Nomor Transaksi', 'Kategori', 'Keterangan Transaksi', 'Kas Masuk (Rp)', 'Kas Keluar (Rp)', 'Saldo Kas (Rp)']);
    foreach ($all as $idx => $r) {
        fputcsv($output, [
            $idx + 1,
            $r['tanggal'],
            $r['ref'],
            $r['kategori'],
            $r['keterangan'],
            $r['masuk'],
            $r['keluar'],
            $r['saldo']
        ]);
    }
    fclose($output);
    exit;
}

require_once __DIR__ . '/../includes/header_owner.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h4 class="fw-bold text-dark mb-1"><i class="bi bi-cash-stack me-2 text-success"></i>Laporan Kas Masuk &amp; Kas Keluar</h4>
        <p class="text-muted small mb-0">Arus kas terintegrasi dari penerimaan tagihan, pembayaran online, voucher kas keluar &amp; biaya operasional</p>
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
                <button type="submit" class="btn btn-primary flex-grow-1"><i class="bi bi-search me-1"></i> Tampilkan</button>
                <a href="/djm_system/owner/laporan_kas.php" class="btn btn-outline-secondary" title="Reset"><i class="bi bi-arrow-clockwise"></i></a>
            </div>
        </form>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card border-0 shadow-sm p-3">
            <div class="text-muted small">Total Kas Masuk</div>
            <h4 class="fw-bold text-success mb-0 mt-1"><?= formatRupiah($totalIn) ?></h4>
            <div class="small text-muted mt-1">Penerimaan &amp; Pembayaran Toko</div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card border-0 shadow-sm p-3">
            <div class="text-muted small">Total Kas Keluar &amp; Biaya Ops</div>
            <h4 class="fw-bold text-danger mb-0 mt-1"><?= formatRupiah($totalOut) ?></h4>
            <div class="small text-muted mt-1">Pengeluaran &amp; Biaya Operasional</div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card border-0 shadow-sm p-3">
            <div class="text-muted small">Saldo Kas Bersih (Net)</div>
            <h4 class="fw-bold <?= ($totalIn - $totalOut >= 0) ? 'text-primary' : 'text-danger' ?> mb-0 mt-1">
                <?= formatRupiah($totalIn - $totalOut) ?>
            </h4>
            <div class="small text-muted mt-1"><?= ($totalIn - $totalOut >= 0) ? 'Surplus Kas' : 'Defisit Kas' ?> Periode Ini</div>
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
                        <th>Tanggal</th>
                        <th>Nomor Bukti</th>
                        <th>Kategori</th>
                        <th>Keterangan Transaksi</th>
                        <th class="text-end text-success">Kas Masuk (Rp)</th>
                        <th class="text-end text-danger">Kas Keluar (Rp)</th>
                        <th class="text-end pe-3">Saldo Kas (Rp)</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($all)): ?>
                    <tr><td colspan="8" class="text-center py-4 text-muted">Belum ada arus kas tercatat pada rentang tanggal ini.</td></tr>
                <?php else: ?>
                    <?php foreach ($all as $idx => $r): ?>
                    <tr>
                        <td class="ps-3 text-muted small"><?= $idx + 1 ?></td>
                        <td><?= formatDate($r['tanggal']) ?></td>
                        <td><code><?= htmlspecialchars($r['ref']) ?></code></td>
                        <td>
                            <span class="badge bg-light text-dark border"><?= htmlspecialchars($r['kategori']) ?></span>
                        </td>
                        <td class="small"><?= htmlspecialchars($r['keterangan']) ?></td>
                        <td class="text-end fw-semibold text-success"><?= $r['masuk'] > 0 ? formatRupiah($r['masuk']) : '-' ?></td>
                        <td class="text-end fw-semibold text-danger"><?= $r['keluar'] > 0 ? formatRupiah($r['keluar']) : '-' ?></td>
                        <td class="text-end pe-3 fw-bold"><?= formatRupiah($r['saldo']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
