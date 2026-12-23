<?php
require_once __DIR__ . '/../includes/auth.php';
requireRole('pelanggan');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

$pdo = getDB();
$userId = getUserId();

// Find linked customer record
$stmtP = $pdo->prepare('SELECT * FROM pelanggan WHERE user_id = ? AND status="aktif"');
$stmtP->execute([$userId]);
$pelanggan = $stmtP->fetch();

if (!$pelanggan) {
    // If not linked yet, find by email or create mock link
    $stmtP2 = $pdo->prepare('SELECT * FROM pelanggan WHERE email = (SELECT email FROM users WHERE id=?)');
    $stmtP2->execute([$userId]);
    $pelanggan = $stmtP2->fetch();
}

if (!$pelanggan) {
    die('Data profil pelanggan belum terhubung dengan akun login Anda. Silakan hubungi Admin CV. Dadi Jaya Mandiri.');
}

$pelanggan_id = (int)$pelanggan['id'];
$pageTitle = 'Dashboard Pelanggan';

// Aggregates for THIS customer only
$stmtAktif = $pdo->prepare('SELECT COUNT(*) FROM invoice WHERE pelanggan_id = ? AND status_bayar != "lunas"');
$stmtAktif->execute([$pelanggan_id]);
$tagihanAktif = $stmtAktif->fetchColumn();

$stmtSisa = $pdo->prepare('SELECT COALESCE(SUM(sisa_tagihan), 0) FROM invoice WHERE pelanggan_id = ? AND status_bayar != "lunas"');
$stmtSisa->execute([$pelanggan_id]);
$totalSisa = (float)$stmtSisa->fetchColumn();

$stmtLunas = $pdo->prepare('SELECT COALESCE(SUM(total_terbayar), 0) FROM invoice WHERE pelanggan_id = ?');
$stmtLunas->execute([$pelanggan_id]);
$totalBayar = (float)$stmtLunas->fetchColumn();

// Recent invoices for this customer
$stmtRecent = $pdo->prepare('SELECT * FROM invoice WHERE pelanggan_id = ? ORDER BY id DESC LIMIT 5');
$stmtRecent->execute([$pelanggan_id]);
$recentInvoices = $stmtRecent->fetchAll();

// Recent payments
$stmtPays = $pdo->prepare('SELECT tanggal, nomor_voucher as ref, jumlah, "Kasir Toko (Offline)" as metode FROM voucher_kas_masuk WHERE pelanggan_id = ? UNION ALL SELECT DATE(created_at) as tanggal, nomor_pembayaran as ref, jumlah, CONCAT("Online (", UPPER(metode_pembayaran), ")") as metode FROM pembayaran_online WHERE pelanggan_id = ? AND status="sukses" ORDER BY tanggal DESC LIMIT 5');
$stmtPays->execute([$pelanggan_id, $pelanggan_id]);
$recentPayments = $stmtPays->fetchAll();

require_once __DIR__ . '/../includes/header_customer.php';
?>

<div class="row mb-4">
    <div class="col-12">
        <div class="card border-0 shadow-sm p-4 bg-primary text-white rounded-3">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
                <div>
                    <h4 class="fw-bold mb-1">Selamat Datang, <?= htmlspecialchars($pelanggan['nama_toko']) ?>!</h4>
                    <p class="mb-0 opacity-75 small">Kontak PIC: <?= htmlspecialchars($pelanggan['contact_person']) ?> | <?= htmlspecialchars($pelanggan['phone']) ?></p>
                </div>
                <div>
                    <a href="/djm_system/customer/tagihan.php" class="btn btn-light text-primary fw-bold px-3">
                        <i class="bi bi-receipt me-1"></i> Lihat Semua Tagihan
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card border-0 shadow-sm p-4 text-center">
            <div class="text-muted small fw-bold">TOTAL TAGIHAN AKTIF</div>
            <h2 class="fw-bold text-dark my-2"><?= $tagihanAktif ?></h2>
            <div class="small text-muted">Faktur belum terlunasi</div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card border-0 shadow-sm p-4 text-center">
            <div class="text-muted small fw-bold">TOTAL SISA TAGIHAN</div>
            <h2 class="fw-bold text-danger my-2"><?= formatRupiah($totalSisa) ?></h2>
            <div class="small text-muted">Perlu dibayarkan</div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card border-0 shadow-sm p-4 text-center">
            <div class="text-muted small fw-bold">TOTAL SUDAH DIBAYAR</div>
            <h2 class="fw-bold text-success my-2"><?= formatRupiah($totalBayar) ?></h2>
            <div class="small text-muted">Akumulasi seluruh transaksi</div>
        </div>
    </div>
</div>

<div class="row g-4">
    <!-- Unpaid / recent invoices -->
    <div class="col-md-8">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h6 class="fw-bold text-dark mb-0"><i class="bi bi-file-text me-2"></i>Faktur Tagihan Terkini</h6>
                <a href="/djm_system/customer/tagihan.php" class="btn btn-sm btn-outline-primary">Lihat Semua</a>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-3">Nomor Faktur</th>
                                <th>Tanggal</th>
                                <th class="text-end">Total</th>
                                <th class="text-end">Sisa Tagihan</th>
                                <th>Status</th>
                                <th class="text-end pe-3">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($recentInvoices)): ?>
                                <tr><td colspan="6" class="text-center py-4 text-muted">Belum ada tagihan untuk toko Anda.</td></tr>
                            <?php else: ?>
                                <?php foreach ($recentInvoices as $inv): ?>
                                <tr>
                                    <td class="ps-3"><strong><?= htmlspecialchars($inv['nomor_invoice']) ?></strong></td>
                                    <td><?= formatDate($inv['tanggal']) ?></td>
                                    <td class="text-end fw-semibold"><?= formatRupiah($inv['total']) ?></td>
                                    <td class="text-end fw-bold text-danger"><?= formatRupiah($inv['sisa_tagihan']) ?></td>
                                    <td><?= getStatusBadge($inv['status_bayar']) ?></td>
                                    <td class="text-end pe-3">
                                        <a href="/djm_system/customer/tagihan_detail.php?id=<?= $inv['id'] ?>" class="btn btn-sm btn-outline-primary py-1 px-2">Detail</a>
                                        <?php if ($inv['status_bayar'] !== 'lunas'): ?>
                                        <a href="/djm_system/customer/pembayaran.php?invoice_id=<?= $inv['id'] ?>" class="btn btn-sm btn-success py-1 px-2">Bayar</a>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Payments -->
    <div class="col-md-4">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3">
                <h6 class="fw-bold text-dark mb-0"><i class="bi bi-clock-history me-2"></i>Riwayat Pembayaran Terbaru</h6>
            </div>
            <div class="card-body p-0">
                <?php if (empty($recentPayments)): ?>
                    <p class="text-muted small p-4 mb-0 text-center">Belum ada pembayaran tercatat.</p>
                <?php else: ?>
                    <ul class="list-group list-group-flush small">
                        <?php foreach ($recentPayments as $p): ?>
                        <li class="list-group-item d-flex justify-content-between align-items-center py-3">
                            <div>
                                <div class="fw-semibold text-dark"><?= htmlspecialchars($p['ref']) ?></div>
                                <div class="text-muted" style="font-size:0.75rem;"><?= formatDate($p['tanggal']) ?> • <?= htmlspecialchars($p['metode']) ?></div>
                            </div>
                            <strong class="text-success">+<?= formatRupiah($p['jumlah']) ?></strong>
                        </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
