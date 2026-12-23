<?php
require_once __DIR__ . '/../includes/auth.php';
requireRole('admin');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

$pdo = getDB();
$pageTitle = 'Dashboard Administrator';

// ── 1. Stats this month ───────────────────────────────────────────────────────
$month = date('n');
$year  = date('Y');

$stmtPenjualan = $pdo->prepare("SELECT COALESCE(SUM(total),0) FROM invoice WHERE MONTH(tanggal)=? AND YEAR(tanggal)=?");
$stmtPenjualan->execute([$month, $year]);
$totalPenjualan = (float)$stmtPenjualan->fetchColumn();

$stmtKasMasuk = $pdo->prepare("SELECT COALESCE(SUM(jumlah),0) FROM voucher_kas_masuk WHERE MONTH(tanggal)=? AND YEAR(tanggal)=?");
$stmtKasMasuk->execute([$month, $year]);
$totalKasMasuk = (float)$stmtKasMasuk->fetchColumn();

$stmtKasKeluar = $pdo->prepare("SELECT COALESCE(SUM(jumlah),0) FROM voucher_kas_keluar WHERE MONTH(tanggal)=? AND YEAR(tanggal)=?");
$stmtKasKeluar->execute([$month, $year]);
$totalKasKeluar = (float)$stmtKasKeluar->fetchColumn();

$stmtBiayaOps = $pdo->prepare("SELECT COALESCE(SUM(jumlah),0) FROM biaya_operasional WHERE MONTH(tanggal)=? AND YEAR(tanggal)=?");
$stmtBiayaOps->execute([$month, $year]);
$totalBiayaOps = (float)$stmtBiayaOps->fetchColumn();
$totalKasKeluarAll = $totalKasKeluar + $totalBiayaOps;

$stmtPiutang = $pdo->query("SELECT COALESCE(SUM(sisa_tagihan),0) FROM invoice WHERE status_bayar != 'lunas'");
$totalPiutang = (float)$stmtPiutang->fetchColumn();

$stmtStok = $pdo->query("SELECT COALESCE(SUM(stok_saat_ini * harga_satuan),0) FROM barang WHERE status='aktif'");
$nilaiStok = (float)$stmtStok->fetchColumn();

// ── 2. Monthly sales (last 6 months) ──────────────────────────────────────────
$stmtMonthly = $pdo->prepare(
    "SELECT MONTH(tanggal) as bln, SUM(total) as total
     FROM invoice
     WHERE tanggal >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
     GROUP BY MONTH(tanggal)
     ORDER BY MONTH(tanggal)"
);
$stmtMonthly->execute();
$monthlySalesRaw = $stmtMonthly->fetchAll();

$bulanNames = ['','Jan','Feb','Mar','Apr','Mei','Jun','Jul','Ags','Sep','Okt','Nov','Des'];
$salesLabels = [];
$salesDataMap = [];
for ($i = 5; $i >= 0; $i--) {
    $m = (int)date('n', strtotime("-$i months"));
    $salesLabels[] = $bulanNames[$m];
    $salesDataMap[$m] = 0;
}
foreach ($monthlySalesRaw as $r) {
    $salesDataMap[(int)$r['bln']] = (float)$r['total'];
}
$salesDataValues = array_values($salesDataMap);

// ── 3. Recent 5 invoices ──────────────────────────────────────────────────────
$stmtRecent = $pdo->query(
    "SELECT i.id, i.nomor_invoice, p.nama_toko, i.total, i.status_bayar, i.tanggal
     FROM invoice i
     LEFT JOIN pelanggan p ON i.pelanggan_id = p.id
     ORDER BY i.id DESC LIMIT 5"
);
$recentInvoices = $stmtRecent->fetchAll();

// ── 4. Outstanding invoices (< 5) ─────────────────────────────────────────────
$stmtOutstanding = $pdo->query(
    "SELECT i.id, i.nomor_invoice, p.nama_toko, i.sisa_tagihan, i.status_bayar
     FROM invoice i
     LEFT JOIN pelanggan p ON i.pelanggan_id = p.id
     WHERE i.status_bayar IN ('belum_lunas','cicilan')
     ORDER BY i.sisa_tagihan DESC LIMIT 5"
);
$outstanding = $stmtOutstanding->fetchAll();

// ── 5. Top Customers ──────────────────────────────────────────────────────────
$stmtTopCust = $pdo->query(
    "SELECT p.nama_toko, p.contact_person, COUNT(i.id) as total_order, SUM(i.total) as total_belanja
     FROM pelanggan p
     JOIN invoice i ON p.id = i.pelanggan_id
     GROUP BY p.id
     ORDER BY total_belanja DESC LIMIT 5"
);
$topCustomers = $stmtTopCust->fetchAll();

// ── 6. Low stock (< 50) ───────────────────────────────────────────────────────
$stmtLowStock = $pdo->query(
    "SELECT kode_kain, nama_kain, jenis_kain, stok_saat_ini, satuan FROM barang
     WHERE status='aktif' AND stok_saat_ini < 50
     ORDER BY stok_saat_ini ASC LIMIT 5"
);
$lowStock = $stmtLowStock->fetchAll();

require_once __DIR__ . '/../includes/header_admin.php';
?>

<!-- ── Heading & Quick Actions ─────────────────────────────────────────────── -->
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h4 class="fw-bold text-dark mb-1"><i class="bi bi-speedometer2 me-2 text-primary"></i>Ringkasan Operasional &amp; Penjualan</h4>
        <p class="text-muted small mb-0">Selamat datang, <strong><?= htmlspecialchars(getUserName()) ?></strong>. Pantau metrik bisnis, pesanan kain, dan keuangan CV. Dadi Jaya Mandiri.</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="/djm_system/admin/invoice_form.php" class="btn btn-sm btn-primary">
            <i class="bi bi-plus-circle me-1"></i> Buat Invoice
        </a>
        <a href="/djm_system/admin/stok_form.php" class="btn btn-sm btn-outline-primary">
            <i class="bi bi-box-arrow-in-down me-1"></i> Input Stok
        </a>
        <a href="/djm_system/admin/kas_masuk_form.php" class="btn btn-sm btn-outline-success">
            <i class="bi bi-cash-coin me-1"></i> Kas Masuk
        </a>
    </div>
</div>

<!-- ── Stat Cards (5 KPI) ─────────────────────────────────────────────────── -->
<div class="row g-3 mb-4">
    <?php
    $stats = [
        ['Total Penjualan',  'bi-receipt',           'primary', $totalPenjualan,    'Bulan ini'],
        ['Kas Masuk',        'bi-arrow-down-circle', 'success', $totalKasMasuk,     'Bulan ini'],
        ['Kas Keluar & Ops', 'bi-arrow-up-circle',   'danger',  $totalKasKeluarAll, 'Keluar + Ops'],
        ['Piutang Dagang',   'bi-exclamation-circle','warning', $totalPiutang,     'Belum lunas'],
        ['Nilai Aset Stok',  'bi-box-seam',          'dark',    $nilaiStok,         'Persediaan aktif'],
    ];
    foreach ($stats as [$label, $icon, $color, $value, $sub]):
    ?>
    <div class="col-6 col-xl">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body d-flex align-items-center gap-3 py-3">
                <div class="rounded-3 bg-<?= $color ?> bg-opacity-10 text-<?= $color ?> p-3 fs-3 d-flex align-items-center justify-content-center" style="width: 52px; height: 52px;">
                    <i class="bi <?= $icon ?>"></i>
                </div>
                <div>
                    <div class="fw-bold fs-6 text-dark"><?= formatRupiah($value) ?></div>
                    <div class="text-muted" style="font-size:.78rem;"><?= $label ?></div>
                    <div class="text-muted fw-semibold" style="font-size:.72rem;"><?= $sub ?></div>
                </div>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<!-- ── Charts Section ─────────────────────────────────────────────────────── -->
<div class="row g-3 mb-4">
    <!-- Sales Chart -->
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white fw-semibold border-0 pt-3 d-flex justify-content-between align-items-center">
                <span><i class="bi bi-bar-chart-line me-1 text-primary"></i> Tren Omzet Penjualan (6 Bulan Terakhir)</span>
                <span class="badge bg-primary-subtle text-primary small">Performa Penjualan</span>
            </div>
            <div class="card-body">
                <canvas id="salesChart" height="95"></canvas>
            </div>
        </div>
    </div>

    <!-- Cashflow Doughnut Chart -->
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white fw-semibold border-0 pt-3">
                <i class="bi bi-pie-chart me-1 text-success"></i> Arus Kas Bulan Ini
            </div>
            <div class="card-body d-flex flex-column align-items-center justify-content-center">
                <div style="width: 200px; height: 200px;">
                    <canvas id="kasChart"></canvas>
                </div>
                <div class="d-flex justify-content-around w-100 mt-3 pt-2 border-top text-center">
                    <div>
                        <div class="small text-muted">Kas Masuk</div>
                        <div class="fw-bold text-success small"><?= formatRupiah($totalKasMasuk) ?></div>
                    </div>
                    <div>
                        <div class="small text-muted">Kas Keluar</div>
                        <div class="fw-bold text-danger small"><?= formatRupiah($totalKasKeluarAll) ?></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ── Tables Section (2x2 Balanced Grid) ─────────────────────────────────── -->
<!-- Row 1: Transaksi Terbaru & Piutang -->
<div class="row g-3 mb-4">
    <!-- Recent Invoices -->
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white fw-semibold border-0 pt-3 d-flex justify-content-between align-items-center">
                <span><i class="bi bi-receipt me-1 text-primary"></i> Transaksi Penjualan Terbaru</span>
                <a href="/djm_system/admin/invoice.php" class="btn btn-sm btn-link p-0 text-decoration-none">Lihat Semua &rarr;</a>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr><th>No Invoice</th><th>Pelanggan</th><th>Total</th><th>Status</th></tr>
                        </thead>
                        <tbody>
                            <?php if (empty($recentInvoices)): ?>
                            <tr><td colspan="4" class="text-center text-muted py-3">Tidak ada data transaksi.</td></tr>
                            <?php else: ?>
                            <?php foreach ($recentInvoices as $inv): ?>
                            <tr>
                                <td class="fw-semibold text-primary" style="font-size:.82rem;">
                                    <a href="/djm_system/admin/invoice_detail.php?id=<?= $inv['id'] ?>" class="text-decoration-none">
                                        <?= htmlspecialchars($inv['nomor_invoice']) ?>
                                    </a>
                                </td>
                                <td style="font-size:.85rem;"><?= htmlspecialchars($inv['nama_toko'] ?? '-') ?></td>
                                <td style="font-size:.82rem;" class="fw-bold"><?= formatRupiah($inv['total']) ?></td>
                                <td><?= getStatusBadge($inv['status_bayar']) ?></td>
                            </tr>
                            <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Outstanding Receivables -->
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white fw-semibold border-0 pt-3 d-flex justify-content-between align-items-center">
                <span><i class="bi bi-cash-coin me-1 text-warning"></i> Piutang Belum Lunas Terbesar</span>
                <span class="badge bg-warning-subtle text-warning small"><?= count($outstanding) ?> Invoice</span>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr><th>No Invoice</th><th>Pelanggan</th><th>Sisa Tagihan</th><th>Status</th></tr>
                        </thead>
                        <tbody>
                            <?php if (empty($outstanding)): ?>
                            <tr><td colspan="4" class="text-center text-muted py-3">Semua tagihan lunas!</td></tr>
                            <?php else: ?>
                            <?php foreach ($outstanding as $out): ?>
                            <tr>
                                <td class="fw-semibold text-dark" style="font-size:.82rem;">
                                    <a href="/djm_system/admin/invoice_detail.php?id=<?= $out['id'] ?>" class="text-decoration-none text-dark">
                                        <?= htmlspecialchars($out['nomor_invoice']) ?>
                                    </a>
                                </td>
                                <td style="font-size:.85rem;"><?= htmlspecialchars($out['nama_toko'] ?? '-') ?></td>
                                <td class="text-danger fw-bold" style="font-size:.82rem;"><?= formatRupiah($out['sisa_tagihan']) ?></td>
                                <td><?= getStatusBadge($out['status_bayar']) ?></td>
                            </tr>
                            <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Row 2: Top Customers & Low Stock -->
<div class="row g-3">
    <!-- Top Customers -->
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white fw-semibold border-0 pt-3 d-flex justify-content-between align-items-center">
                <span><i class="bi bi-trophy me-1 text-warning"></i> Toko Rekanan Teratas (Volume Belanja)</span>
                <a href="/djm_system/admin/pelanggan.php" class="btn btn-sm btn-link p-0 text-decoration-none">Kelola &rarr;</a>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr><th>Nama Toko</th><th>Kontak Person</th><th>Pesanan</th><th>Total Belanja</th></tr>
                        </thead>
                        <tbody>
                            <?php if (empty($topCustomers)): ?>
                            <tr><td colspan="4" class="text-center text-muted py-3">Belum ada riwayat pembeli.</td></tr>
                            <?php else: ?>
                            <?php foreach ($topCustomers as $tc): ?>
                            <tr>
                                <td class="fw-semibold text-dark"><?= htmlspecialchars($tc['nama_toko']) ?></td>
                                <td class="text-muted small"><?= htmlspecialchars($tc['contact_person'] ?? '-') ?></td>
                                <td><span class="badge bg-secondary-subtle text-dark"><?= $tc['total_order'] ?> Order</span></td>
                                <td class="fw-bold text-success"><?= formatRupiah($tc['total_belanja']) ?></td>
                            </tr>
                            <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Low Stock Alert -->
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white fw-semibold border-0 pt-3 d-flex justify-content-between align-items-center">
                <span><i class="bi bi-exclamation-triangle me-1 text-danger"></i> Stok Bahan Kritis (&lt; 50)</span>
                <a href="/djm_system/admin/barang.php" class="btn btn-sm btn-link p-0 text-decoration-none">Lihat Barang &rarr;</a>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr><th>Kode</th><th>Bahan Kain</th><th>Jenis</th><th>Sisa Stok</th><th>Status</th></tr>
                        </thead>
                        <tbody>
                            <?php if (empty($lowStock)): ?>
                            <tr><td colspan="5" class="text-center text-muted py-3">Semua stok dalam batas aman (&ge; 50).</td></tr>
                            <?php else: ?>
                            <?php foreach ($lowStock as $b): ?>
                            <tr>
                                <td><code><?= htmlspecialchars($b['kode_kain']) ?></code></td>
                                <td class="fw-semibold"><?= htmlspecialchars($b['nama_kain']) ?></td>
                                <td class="text-muted small"><?= htmlspecialchars($b['jenis_kain']) ?></td>
                                <td class="text-danger fw-bold"><?= number_format($b['stok_saat_ini'], 0, ',', '.') ?> <?= htmlspecialchars($b['satuan']) ?></td>
                                <td><span class="badge bg-danger-subtle text-danger border border-danger-subtle">Restock</span></td>
                            </tr>
                            <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ── Chart Initialization Script ────────────────────────────────────────── -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Sales Bar Chart
    const ctxSales = document.getElementById('salesChart');
    if (ctxSales) {
        new Chart(ctxSales, {
            type: 'bar',
            data: {
                labels: <?= json_encode($salesLabels) ?>,
                datasets: [{
                    label: 'Omzet Penjualan (Rp)',
                    data: <?= json_encode($salesDataValues) ?>,
                    backgroundColor: 'rgba(37, 99, 235, 0.85)',
                    borderColor: 'rgb(37, 99, 235)',
                    borderWidth: 1,
                    borderRadius: 6,
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: function(c) {
                                return 'Rp ' + Number(c.raw).toLocaleString('id-ID');
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function(val) {
                                if (val >= 1000000) return 'Rp ' + (val/1000000).toFixed(0) + ' Jt';
                                return 'Rp ' + val.toLocaleString('id-ID');
                            }
                        }
                    }
                }
            }
        });
    }

    // Cashflow Doughnut Chart
    const ctxKas = document.getElementById('kasChart');
    if (ctxKas) {
        new Chart(ctxKas, {
            type: 'doughnut',
            data: {
                labels: ['Kas Masuk', 'Kas Keluar & Ops'],
                datasets: [{
                    data: [<?= $totalKasMasuk ?>, <?= $totalKasKeluarAll ?>],
                    backgroundColor: ['#16A34A', '#DC2626'],
                    borderWidth: 0
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'bottom', labels: { boxWidth: 12, font: { size: 11 } } },
                    tooltip: {
                        callbacks: {
                            label: function(c) {
                                return ' ' + c.label + ': Rp ' + Number(c.raw).toLocaleString('id-ID');
                            }
                        }
                    }
                }
            }
        });
    }
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
