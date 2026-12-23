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

if (!$pelanggan) die('Akses ditolak.');
$pelanggan_id = (int)$pelanggan['id'];
$pageTitle = 'Riwayat Pembayaran';

// 1. Offline vouchers
$stmt1 = $pdo->prepare('SELECT v.tanggal, v.nomor_voucher as ref, i.nomor_invoice, v.jumlah, "Kasir Toko (Offline)" as metode, "sukses" as status FROM voucher_kas_masuk v LEFT JOIN invoice i ON v.invoice_id = i.id WHERE v.pelanggan_id = ?');
$stmt1->execute([$pelanggan_id]);
$vouchers = $stmt1->fetchAll();

// 2. Online simulation payments
$stmt2 = $pdo->prepare('SELECT DATE(p.created_at) as tanggal, p.nomor_pembayaran as ref, i.nomor_invoice, p.jumlah, CONCAT("Online (", UPPER(p.metode_pembayaran), ")") as metode, p.status FROM pembayaran_online p JOIN invoice i ON p.invoice_id = i.id WHERE p.pelanggan_id = ?');
$stmt2->execute([$pelanggan_id]);
$onlines = $stmt2->fetchAll();

// Merge & sort
$history = array_merge($vouchers, $onlines);
usort($history, function($a, $b) {
    return strcmp($b['tanggal'], $a['tanggal']);
});

$totalSukses = 0;
foreach ($history as $h) {
    if ($h['status'] === 'sukses') $totalSukses += $h['jumlah'];
}

require_once __DIR__ . '/../includes/header_customer.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold text-dark mb-1">Riwayat Pembayaran Toko Anda</h4>
        <p class="text-muted small mb-0">Semua riwayat pelunasan faktur baik secara offline maupun online gateway</p>
    </div>
    <div class="card border-0 shadow-sm p-3 bg-light">
        <div class="text-muted small">Total Dana Terbayar:</div>
        <strong class="text-success fs-5"><?= formatRupiah($totalSukses) ?></strong>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-3" style="width: 50px;">No</th>
                        <th>Tanggal</th>
                        <th>Nomor Pembayaran</th>
                        <th>Ref. Faktur</th>
                        <th>Kanal Pembayaran</th>
                        <th class="text-end">Nominal Pembayaran</th>
                        <th class="pe-3">Status</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($history)): ?>
                    <tr><td colspan="7" class="text-center py-5 text-muted">Belum ada catatan riwayat pembayaran.</td></tr>
                <?php else: ?>
                    <?php foreach ($history as $i => $row): ?>
                    <tr>
                        <td class="ps-3 text-muted small"><?= $i + 1 ?></td>
                        <td><?= formatDate($row['tanggal']) ?></td>
                        <td><code><?= htmlspecialchars($row['ref']) ?></code></td>
                        <td><strong><?= htmlspecialchars($row['nomor_invoice']) ?></strong></td>
                        <td><span class="badge bg-light text-dark border"><?= htmlspecialchars($row['metode']) ?></span></td>
                        <td class="text-end fw-bold <?= $row['status'] === 'sukses' ? 'text-success' : 'text-muted' ?>">
                            <?= formatRupiah($row['jumlah']) ?>
                        </td>
                        <td class="pe-3"><?= getStatusBadge($row['status']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
