<?php
require_once __DIR__ . '/../includes/auth.php';
requireRole(['admin', 'kepala_gudang']);
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

$pdo = getDB();
$pageTitle = 'Stok Masuk / Keluar (Gudang)';

$search = trim($_GET['q'] ?? '');
$jenis = trim($_GET['jenis'] ?? '');

$sql = 'SELECT ms.*, b.kode_kain, b.nama_kain, b.warna, u.name as dibuat_oleh FROM mutasi_stok ms JOIN barang b ON ms.barang_id = b.id JOIN users u ON ms.created_by = u.id WHERE 1=1';
$params = [];

if ($search !== '') {
    $sql .= ' AND (ms.nomor_mutasi LIKE ? OR b.nama_kain LIKE ? OR b.kode_kain LIKE ?)';
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if ($jenis !== '') {
    $sql .= ' AND ms.jenis_mutasi = ?';
    $params[] = $jenis;
}

$sql .= ' ORDER BY ms.id DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$mutasiList = $stmt->fetchAll();

require_once __DIR__ . '/../includes/header_gudang.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h4 class="fw-bold text-dark mb-1">Catatan Mutasi Stok Kain</h4>
        <p class="text-muted small mb-0">Riwayat barang masuk (pembelian/produksi) dan keluar (faktur penjualan/retur)</p>
    </div>
    <a href="/djm_system/warehouse/stok_form.php" class="btn btn-primary">
        <i class="bi bi-plus-lg me-1"></i> Input Mutasi Stok
    </a>
</div>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-body p-3">
        <form method="GET" class="row g-2">
            <div class="col-md-6">
                <input type="text" name="q" class="form-control" placeholder="Cari nomor mutasi, kode atau nama kain..." value="<?= htmlspecialchars($search) ?>">
            </div>
            <div class="col-md-3">
                <select name="jenis" class="form-select">
                    <option value="">Semua Jenis Mutasi</option>
                    <option value="masuk" <?= $jenis === 'masuk' ? 'selected' : '' ?>>Stok Masuk</option>
                    <option value="keluar" <?= $jenis === 'keluar' ? 'selected' : '' ?>>Stok Keluar</option>
                </select>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-secondary flex-grow-1"><i class="bi bi-funnel me-1"></i> Filter</button>
                <a href="/djm_system/warehouse/stok.php" class="btn btn-outline-secondary"><i class="bi bi-arrow-clockwise"></i></a>
            </div>
        </form>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-3" style="width: 50px;">No</th>
                        <th>Nomor Mutasi</th>
                        <th>Tanggal</th>
                        <th>Kode & Nama Kain</th>
                        <th>Warna</th>
                        <th class="text-center">Jenis</th>
                        <th class="text-end">Jumlah (Qty)</th>
                        <th>Keterangan</th>
                        <th class="pe-3">Petugas</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($mutasiList)): ?>
                    <tr><td colspan="9" class="text-center py-4 text-muted">Belum ada riwayat mutasi stok.</td></tr>
                <?php else: ?>
                    <?php foreach ($mutasiList as $i => $m): ?>
                    <tr>
                        <td class="ps-3 text-muted small"><?= $i + 1 ?></td>
                        <td><code><?= htmlspecialchars($m['nomor_mutasi']) ?></code></td>
                        <td><?= formatDate($m['tanggal']) ?></td>
                        <td>
                            <strong><?= htmlspecialchars($m['nama_kain']) ?></strong>
                            <div class="small text-muted"><?= htmlspecialchars($m['kode_kain']) ?></div>
                        </td>
                        <td><?= htmlspecialchars($m['warna']) ?></td>
                        <td class="text-center">
                            <span class="badge bg-<?= $m['jenis_mutasi'] === 'masuk' ? 'success' : 'danger' ?>">
                                <?= strtoupper($m['jenis_mutasi']) ?>
                            </span>
                        </td>
                        <td class="text-end fw-bold">
                            <?= (float)$m['quantity'] ?> <?= htmlspecialchars($m['satuan']) ?>
                        </td>
                        <td class="small text-muted"><?= htmlspecialchars($m['keterangan']) ?></td>
                        <td class="small text-muted pe-3"><?= htmlspecialchars($m['dibuat_oleh']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
