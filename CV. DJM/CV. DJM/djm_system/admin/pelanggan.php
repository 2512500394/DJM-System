<?php
require_once __DIR__ . '/../includes/auth.php';
requireRole('admin');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

$pdo = getDB();
$pageTitle = 'Data Pelanggan';

// Handle delete / deactivate
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    try {
        $check = $pdo->prepare('SELECT COUNT(*) FROM invoice WHERE pelanggan_id = ?');
        $check->execute([$id]);
        $hasInvoice = $check->fetchColumn() > 0;

        if ($hasInvoice) {
            $stmt = $pdo->prepare('UPDATE pelanggan SET status = "nonaktif", updated_at = NOW() WHERE id = ?');
            $stmt->execute([$id]);
            flashMessage('warning', 'Pelanggan memiliki riwayat invoice transaksi, status dinonaktifkan.');
        } else {
            $stmt = $pdo->prepare('DELETE FROM pelanggan WHERE id = ?');
            $stmt->execute([$id]);
            flashMessage('success', 'Data pelanggan berhasil dihapus.');
        }
    } catch (Exception $e) {
        flashMessage('danger', 'Gagal memproses: ' . $e->getMessage());
    }
    header('Location: /djm_system/admin/pelanggan.php');
    exit;
}

$search = trim($_GET['q'] ?? '');
$status = trim($_GET['status'] ?? '');

$sql = 'SELECT p.*, u.username FROM pelanggan p LEFT JOIN users u ON p.user_id = u.id WHERE 1=1';
$params = [];

if ($search !== '') {
    $sql .= ' AND (p.nama_toko LIKE ? OR p.contact_person LIKE ? OR p.kode_pelanggan LIKE ?)';
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if ($status !== '') {
    $sql .= ' AND p.status = ?';
    $params[] = $status;
}

$sql .= ' ORDER BY p.id DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$pelangganList = $stmt->fetchAll();

require_once __DIR__ . '/../includes/header_admin.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h4 class="fw-bold text-dark mb-1">Data Pelanggan</h4>
        <p class="text-muted small mb-0">Kelola data toko rekanan dan pelanggan kain</p>
    </div>
    <a href="/djm_system/admin/pelanggan_form.php" class="btn btn-primary">
        <i class="bi bi-plus-lg me-1"></i> Tambah Pelanggan
    </a>
</div>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-body p-3">
        <form method="GET" class="row g-2">
            <div class="col-md-5">
                <div class="input-group">
                    <span class="input-group-text bg-white text-muted border-end-0"><i class="bi bi-search"></i></span>
                    <input type="text" name="q" class="form-control border-start-0 ps-0" placeholder="Cari kode, nama toko, atau kontak..." value="<?= htmlspecialchars($search) ?>">
                </div>
            </div>
            <div class="col-md-3">
                <select name="status" class="form-select">
                    <option value="">Semua Status</option>
                    <option value="aktif" <?= $status === 'aktif' ? 'selected' : '' ?>>Aktif</option>
                    <option value="nonaktif" <?= $status === 'nonaktif' ? 'selected' : '' ?>>Nonaktif</option>
                </select>
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-secondary w-100"><i class="bi bi-funnel me-1"></i> Filter</button>
            </div>
            <div class="col-md-2">
                <a href="/djm_system/admin/pelanggan.php" class="btn btn-outline-secondary w-100"><i class="bi bi-arrow-clockwise me-1"></i> Reset</a>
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
                        <th>Kode</th>
                        <th>Nama Toko</th>
                        <th>Kontak Person</th>
                        <th>Telepon</th>
                        <th>Email</th>
                        <th>Kota</th>
                        <th>Status</th>
                        <th class="text-end pe-3">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($pelangganList)): ?>
                    <tr><td colspan="9" class="text-center py-4 text-muted">Belum ada data pelanggan ditemukan.</td></tr>
                <?php else: ?>
                    <?php foreach ($pelangganList as $idx => $row): ?>
                    <tr>
                        <td class="ps-3 text-muted small"><?= $idx + 1 ?></td>
                        <td><span class="badge bg-light text-primary border"><?= htmlspecialchars($row['kode_pelanggan']) ?></span></td>
                        <td class="fw-semibold text-dark"><?= htmlspecialchars($row['nama_toko']) ?></td>
                        <td><?= htmlspecialchars($row['contact_person']) ?></td>
                        <td><i class="bi bi-telephone text-muted me-1"></i><?= htmlspecialchars($row['phone']) ?></td>
                        <td class="small text-muted"><?= htmlspecialchars($row['email'] ?: '-') ?></td>
                        <td><?= htmlspecialchars($row['kota'] ?: '-') ?></td>
                        <td><?= getStatusBadge($row['status']) ?></td>
                        <td class="text-end pe-3">
                            <a href="/djm_system/admin/pelanggan_form.php?id=<?= $row['id'] ?>" class="btn btn-sm btn-outline-primary py-1 px-2" title="Edit">
                                <i class="bi bi-pencil"></i>
                            </a>
                            <a href="/djm_system/admin/pelanggan.php?delete=<?= $row['id'] ?>" class="btn btn-sm btn-outline-danger py-1 px-2 confirm-delete" data-confirm="Apakah Anda yakin ingin menghapus / menonaktifkan pelanggan ini?" title="Hapus">
                                <i class="bi bi-trash"></i>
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
