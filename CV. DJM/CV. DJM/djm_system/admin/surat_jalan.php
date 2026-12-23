<?php
require_once __DIR__ . '/../includes/auth.php';
requireRole(['admin', 'kepala_gudang']);
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

$pdo = getDB();
$pageTitle = 'Surat Jalan Pengiriman';

$search = trim($_GET['q'] ?? '');
$status = trim($_GET['status'] ?? '');

$sql = 'SELECT sj.*, p.nama_toko, p.contact_person, i.nomor_invoice, u.name as dibuat_oleh FROM surat_jalan sj JOIN pelanggan p ON sj.pelanggan_id = p.id LEFT JOIN invoice i ON sj.invoice_id = i.id JOIN users u ON sj.created_by = u.id WHERE 1=1';
$params = [];

if ($search !== '') {
    $sql .= ' AND (sj.nomor_sj LIKE ? OR p.nama_toko LIKE ? OR i.nomor_invoice LIKE ?)';
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if ($status !== '') {
    $sql .= ' AND sj.status = ?';
    $params[] = $status;
}

$sql .= ' ORDER BY sj.id DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$sjList = $stmt->fetchAll();

require_once __DIR__ . '/../includes/header_admin.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h4 class="fw-bold text-dark mb-1">Surat Jalan Pengiriman (SJ)</h4>
        <p class="text-muted small mb-0">Dokumen pengantar pengiriman bahan kain ke pelanggan</p>
    </div>
    <a href="/djm_system/admin/surat_jalan_form.php" class="btn btn-primary">
        <i class="bi bi-plus-lg me-1"></i> Buat Surat Jalan
    </a>
</div>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-body p-3">
        <form method="GET" class="row g-2">
            <div class="col-md-6">
                <div class="input-group">
                    <span class="input-group-text bg-white text-muted border-end-0"><i class="bi bi-search"></i></span>
                    <input type="text" name="q" class="form-control border-start-0 ps-0" placeholder="Cari nomor SJ, nama toko, atau nomor invoice..." value="<?= htmlspecialchars($search) ?>">
                </div>
            </div>
            <div class="col-md-3">
                <select name="status" class="form-select">
                    <option value="">Semua Status</option>
                    <option value="draft" <?= $status === 'draft' ? 'selected' : '' ?>>Draft</option>
                    <option value="terkirim" <?= $status === 'terkirim' ? 'selected' : '' ?>>Terkirim</option>
                </select>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-secondary flex-grow-1"><i class="bi bi-funnel me-1"></i> Filter</button>
                <a href="/djm_system/admin/surat_jalan.php" class="btn btn-outline-secondary"><i class="bi bi-arrow-clockwise"></i></a>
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
                        <th>Nomor SJ</th>
                        <th>Tanggal</th>
                        <th>Pelanggan / Toko</th>
                        <th>Ref. Invoice</th>
                        <th>Alamat Tujuan</th>
                        <th>Status</th>
                        <th>Dibuat Oleh</th>
                        <th class="text-end pe-3">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($sjList)): ?>
                    <tr><td colspan="9" class="text-center py-4 text-muted">Belum ada dokumen Surat Jalan.</td></tr>
                <?php else: ?>
                    <?php foreach ($sjList as $i => $row): ?>
                    <tr>
                        <td class="ps-3 text-muted small"><?= $i + 1 ?></td>
                        <td><strong class="text-primary"><?= htmlspecialchars($row['nomor_sj']) ?></strong></td>
                        <td><?= formatDate($row['tanggal']) ?></td>
                        <td>
                            <div class="fw-semibold text-dark"><?= htmlspecialchars($row['nama_toko']) ?></div>
                            <div class="small text-muted"><?= htmlspecialchars($row['contact_person']) ?></div>
                        </td>
                        <td>
                            <?php if ($row['nomor_invoice']): ?>
                                <span class="badge bg-light text-dark border"><?= htmlspecialchars($row['nomor_invoice']) ?></span>
                            <?php else: ?>
                                <span class="text-muted">-</span>
                            <?php endif; ?>
                        </td>
                        <td class="small text-muted" style="max-width: 200px;"><?= htmlspecialchars(mb_strimwidth($row['alamat_pengiriman'], 0, 45, '...')) ?></td>
                        <td><?= getStatusBadge($row['status']) ?></td>
                        <td class="small text-muted"><?= htmlspecialchars($row['dibuat_oleh']) ?></td>
                        <td class="text-end pe-3">
                            <a href="/djm_system/admin/surat_jalan_print.php?id=<?= $row['id'] ?>" target="_blank" class="btn btn-sm btn-outline-primary py-1 px-2" title="Cetak Surat Jalan">
                                <i class="bi bi-printer"></i>
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
