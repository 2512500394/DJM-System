<?php
require_once __DIR__ . '/../includes/auth.php';
requireRole('admin');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
$pdo = getDB();

$pageTitle = 'Voucher Kas Masuk';

// --- Filter parameters ---
$startDate = $_GET['start_date'] ?? date('Y-m-01');
$endDate   = $_GET['end_date']   ?? date('Y-m-d');
$pelangganId = (int)($_GET['pelanggan_id'] ?? 0);

// --- Build query ---
$where  = ['vkm.tanggal BETWEEN :start AND :end'];
$params = [':start' => $startDate, ':end' => $endDate];

if ($pelangganId) {
    $where[]               = 'vkm.pelanggan_id = :pid';
    $params[':pid']        = $pelangganId;
}

$whereSql = implode(' AND ', $where);

$sql = "SELECT vkm.*, p.nama_toko, i.nomor_invoice
        FROM voucher_kas_masuk vkm
        LEFT JOIN pelanggan p ON vkm.pelanggan_id = p.id
        LEFT JOIN invoice   i ON vkm.invoice_id   = i.id
        WHERE $whereSql
        ORDER BY vkm.tanggal DESC, vkm.id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$vouchers = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Total
$totalSql = "SELECT COALESCE(SUM(vkm.jumlah),0) FROM voucher_kas_masuk vkm WHERE $whereSql";
$totalStmt = $pdo->prepare($totalSql);
$totalStmt->execute($params);
$totalKasMasuk = $totalStmt->fetchColumn();

// Pelanggan list for filter
$pelangganList = $pdo->query("SELECT id, nama_toko FROM pelanggan WHERE status='aktif' ORDER BY nama_toko")->fetchAll(PDO::FETCH_ASSOC);

require_once __DIR__ . '/../includes/header_admin.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="mb-0 fw-semibold"><i class="bi bi-arrow-down-circle-fill text-success me-2"></i>Voucher Kas Masuk</h4>
        <p class="text-muted small mb-0">Daftar penerimaan kas dari pelanggan</p>
    </div>
    <a href="/djm_system/admin/kas_masuk_form.php" class="btn btn-primary">
        <i class="bi bi-plus-circle me-1"></i> Tambah Voucher
    </a>
</div>

<!-- Filter -->
<div class="card shadow-sm mb-4">
    <div class="card-body">
        <form method="GET" class="row g-3 align-items-end">
            <div class="col-md-3">
                <label class="form-label small fw-500">Dari Tanggal</label>
                <input type="date" name="start_date" class="form-control" value="<?= htmlspecialchars($startDate) ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-500">Sampai Tanggal</label>
                <input type="date" name="end_date" class="form-control" value="<?= htmlspecialchars($endDate) ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-500">Pelanggan</label>
                <select name="pelanggan_id" class="form-select">
                    <option value="">— Semua Pelanggan —</option>
                    <?php foreach ($pelangganList as $p): ?>
                        <option value="<?= $p['id'] ?>" <?= $pelangganId == $p['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($p['nama_toko']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-primary flex-fill"><i class="bi bi-search me-1"></i>Filter</button>
                <a href="/djm_system/admin/kas_masuk.php" class="btn btn-outline-secondary"><i class="bi bi-x-circle"></i></a>
            </div>
        </form>
    </div>
</div>

<!-- Table -->
<div class="card shadow-sm">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-3" style="width:50px">No</th>
                        <th>Nomor Voucher</th>
                        <th>Tanggal</th>
                        <th>Pelanggan</th>
                        <th>Nomor Invoice</th>
                        <th class="text-end">Jumlah</th>
                        <th class="text-center" style="width:120px">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($vouchers)): ?>
                        <tr>
                            <td colspan="7" class="text-center py-4 text-muted">
                                <i class="bi bi-inbox fs-4 d-block mb-2"></i>Tidak ada data
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($vouchers as $i => $v): ?>
                            <tr>
                                <td class="ps-3"><?= $i + 1 ?></td>
                                <td><span class="fw-semibold text-primary"><?= htmlspecialchars($v['nomor_voucher']) ?></span></td>
                                <td><?= formatDate($v['tanggal']) ?></td>
                                <td><?= htmlspecialchars($v['nama_toko'] ?? '—') ?></td>
                                <td>
                                    <?php if ($v['nomor_invoice']): ?>
                                        <a href="/djm_system/admin/invoice_detail.php?id=<?= $v['invoice_id'] ?>" class="text-decoration-none">
                                            <?= htmlspecialchars($v['nomor_invoice']) ?>
                                        </a>
                                    <?php else: ?>—<?php endif; ?>
                                </td>
                                <td class="text-end fw-semibold text-success"><?= formatRupiah($v['jumlah']) ?></td>
                                <td class="text-center">
                                    <div class="btn-group btn-group-sm">
                                        <a href="/djm_system/admin/kas_masuk_form.php?view=<?= $v['id'] ?>"
                                           class="btn btn-outline-secondary" title="Detail"><i class="bi bi-eye"></i></a>
                                        <a href="/djm_system/admin/kas_masuk_print.php?id=<?= $v['id'] ?>"
                                           class="btn btn-outline-primary" title="Cetak" target="_blank"><i class="bi bi-printer"></i></a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
                <tfoot class="table-light fw-semibold">
                    <tr>
                        <td colspan="5" class="ps-3 text-end">Total Kas Masuk:</td>
                        <td class="text-end text-success"><?= formatRupiah($totalKasMasuk) ?></td>
                        <td></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
