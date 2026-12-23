<?php
require_once __DIR__ . '/../includes/auth.php';
requireRole('admin');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

$pdo = getDB();
$pageTitle = 'Manajemen Pengguna';

// Deactivate action
if (isset($_GET['toggle_status'])) {
    $uid = (int)$_GET['toggle_status'];
    if ($uid === (int)getUserId()) {
        flashMessage('danger', 'Anda tidak dapat mengubah status akun Anda sendiri.');
    } else {
        $stmt = $pdo->prepare('SELECT status FROM users WHERE id = ?');
        $stmt->execute([$uid]);
        $cur = $stmt->fetchColumn();
        $newStatus = ($cur === 'aktif') ? 'nonaktif' : 'aktif';
        $up = $pdo->prepare('UPDATE users SET status = ?, updated_at = NOW() WHERE id = ?');
        $up->execute([$newStatus, $uid]);
        flashMessage('success', 'Status pengguna berhasil diperbarui.');
    }
    header('Location: /djm_system/admin/pengguna.php');
    exit;
}

$roleFilter = trim($_GET['role'] ?? '');
$search = trim($_GET['q'] ?? '');

$sql = 'SELECT * FROM users WHERE 1=1';
$params = [];

if ($roleFilter !== '') {
    $sql .= ' AND role = ?';
    $params[] = $roleFilter;
}

if ($search !== '') {
    $sql .= ' AND (name LIKE ? OR username LIKE ? OR email LIKE ?)';
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$sql .= ' ORDER BY id ASC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$users = $stmt->fetchAll();

require_once __DIR__ . '/../includes/header_admin.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h4 class="fw-bold text-dark mb-1">Manajemen Pengguna</h4>
        <p class="text-muted small mb-0">Kelola akun admin, kepala gudang, dan pelanggan</p>
    </div>
    <a href="/djm_system/admin/pengguna_form.php" class="btn btn-primary">
        <i class="bi bi-person-plus me-1"></i> Tambah Pengguna
    </a>
</div>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-body p-3">
        <form method="GET" class="row g-2">
            <div class="col-md-6">
                <div class="input-group">
                    <span class="input-group-text bg-white text-muted border-end-0"><i class="bi bi-search"></i></span>
                    <input type="text" name="q" class="form-control border-start-0 ps-0" placeholder="Cari nama, username, atau email..." value="<?= htmlspecialchars($search) ?>">
                </div>
            </div>
            <div class="col-md-3">
                <select name="role" class="form-select">
                    <option value="">Semua Peran (Role)</option>
                    <option value="admin" <?= $roleFilter === 'admin' ? 'selected' : '' ?>>Admin</option>
                    <option value="owner" <?= $roleFilter === 'owner' ? 'selected' : '' ?>>Owner</option>
                    <option value="kepala_gudang" <?= $roleFilter === 'kepala_gudang' ? 'selected' : '' ?>>Kepala Gudang</option>
                    <option value="pelanggan" <?= $roleFilter === 'pelanggan' ? 'selected' : '' ?>>Pelanggan</option>
                </select>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-secondary flex-grow-1"><i class="bi bi-funnel me-1"></i> Filter</button>
                <a href="/djm_system/admin/pengguna.php" class="btn btn-outline-secondary"><i class="bi bi-arrow-clockwise"></i></a>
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
                        <th>Nama Pengguna</th>
                        <th>Username</th>
                        <th>Email</th>
                        <th>Peran (Role)</th>
                        <th>Status</th>
                        <th>Dibuat Pada</th>
                        <th class="text-end pe-3">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($users)): ?>
                    <tr><td colspan="8" class="text-center py-4 text-muted">Belum ada pengguna ditemukan.</td></tr>
                <?php else: ?>
                    <?php foreach ($users as $i => $u): ?>
                    <tr>
                        <td class="ps-3 text-muted small"><?= $i + 1 ?></td>
                        <td class="fw-semibold text-dark">
                            <?= htmlspecialchars($u['name']) ?>
                            <?php if ($u['id'] == getUserId()): ?>
                                <span class="badge bg-primary-subtle text-primary border ms-1 small">Anda</span>
                            <?php endif; ?>
                        </td>
                        <td><code><?= htmlspecialchars($u['username']) ?></code></td>
                        <td><?= htmlspecialchars($u['email'] ?: '-') ?></td>
                        <td>
                            <?php if ($u['role'] === 'admin'): ?>
                                <span class="badge bg-primary">Admin</span>
                            <?php elseif ($u['role'] === 'owner'): ?>
                                <span class="badge bg-dark text-white">Owner</span>
                            <?php elseif ($u['role'] === 'kepala_gudang'): ?>
                                <span class="badge bg-warning text-dark">Kepala Gudang</span>
                            <?php else: ?>
                                <span class="badge bg-info text-dark">Pelanggan</span>
                            <?php endif; ?>
                        </td>
                        <td><?= getStatusBadge($u['status']) ?></td>
                        <td class="small text-muted"><?= formatDate($u['created_at']) ?></td>
                        <td class="text-end pe-3">
                            <a href="/djm_system/admin/pengguna_form.php?id=<?= $u['id'] ?>" class="btn btn-sm btn-outline-primary py-1 px-2" title="Edit">
                                <i class="bi bi-pencil"></i>
                            </a>
                            <?php if ($u['id'] != getUserId()): ?>
                            <a href="/djm_system/admin/pengguna.php?toggle_status=<?= $u['id'] ?>" class="btn btn-sm btn-outline-<?= $u['status'] === 'aktif' ? 'warning' : 'success' ?> py-1 px-2" title="<?= $u['status'] === 'aktif' ? 'Nonaktifkan' : 'Aktifkan' ?>">
                                <i class="bi bi-power"></i>
                            </a>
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

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
