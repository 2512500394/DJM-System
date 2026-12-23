<?php
require_once __DIR__ . '/../includes/auth.php';
requireRole('admin');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

$pdo = getDB();
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$isEdit = $id > 0;
$pageTitle = $isEdit ? 'Edit Pengguna' : 'Tambah Pengguna';

$data = [
    'name' => '',
    'username' => '',
    'email' => '',
    'phone' => '',
    'role' => 'admin',
    'status' => 'aktif'
];

if ($isEdit) {
    $stmt = $pdo->prepare('SELECT * FROM users WHERE id = ?');
    $stmt->execute([$id]);
    $found = $stmt->fetch();
    if (!$found) {
        flashMessage('danger', 'Data pengguna tidak ditemukan.');
        header('Location: /djm_system/admin/pengguna.php');
        exit;
    }
    $data = $found;
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $role = $_POST['role'] ?? 'admin';
    $status = $_POST['status'] ?? 'aktif';
    $password = trim($_POST['password'] ?? '');
    $password_confirm = trim($_POST['password_confirm'] ?? '');

    if (empty($name)) $errors[] = 'Nama lengkap wajib diisi.';
    if (empty($username)) $errors[] = 'Username wajib diisi.';
    if (!in_array($role, ['admin', 'owner', 'kepala_gudang', 'pelanggan'])) $errors[] = 'Peran tidak valid.';

    // Check username uniqueness
    $stmtCheck = $pdo->prepare('SELECT COUNT(*) FROM users WHERE username = ? AND id != ?');
    $stmtCheck->execute([$username, $id]);
    if ($stmtCheck->fetchColumn() > 0) {
        $errors[] = 'Username sudah dipakai oleh pengguna lain.';
    }

    if (!$isEdit && empty($password)) {
        $errors[] = 'Kata sandi wajib diisi untuk pengguna baru.';
    }

    if (!empty($password) && $password !== $password_confirm) {
        $errors[] = 'Konfirmasi kata sandi tidak cocok.';
    }

    if (empty($errors)) {
        try {
            if ($isEdit) {
                if (!empty($password)) {
                    $hash = password_hash($password, PASSWORD_DEFAULT);
                    $up = $pdo->prepare('UPDATE users SET name=?, username=?, email=?, phone=?, role=?, status=?, password=?, updated_at=NOW() WHERE id=?');
                    $up->execute([$name, $username, $email, $phone, $role, $status, $hash, $id]);
                } else {
                    $up = $pdo->prepare('UPDATE users SET name=?, username=?, email=?, phone=?, role=?, status=?, updated_at=NOW() WHERE id=?');
                    $up->execute([$name, $username, $email, $phone, $role, $status, $id]);
                }
                flashMessage('success', 'Data pengguna berhasil diperbarui.');
            } else {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $ins = $pdo->prepare('INSERT INTO users (name, username, email, phone, role, password, status) VALUES (?, ?, ?, ?, ?, ?, ?)');
                $ins->execute([$name, $username, $email, $phone, $role, $hash, $status]);
                flashMessage('success', 'Pengguna baru berhasil ditambahkan.');
            }
            header('Location: /djm_system/admin/pengguna.php');
            exit;
        } catch (Exception $e) {
            $errors[] = 'Terjadi kesalahan basis data: ' . $e->getMessage();
        }
    }

    $data = array_merge($data, [
        'name' => $name,
        'username' => $username,
        'email' => $email,
        'phone' => $phone,
        'role' => $role,
        'status' => $status
    ]);
}

require_once __DIR__ . '/../includes/header_admin.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h4 class="fw-bold text-dark mb-1"><?= $isEdit ? 'Edit Pengguna' : 'Tambah Pengguna Baru' ?></h4>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb small mb-0">
                <li class="breadcrumb-item"><a href="/djm_system/admin/pengguna.php">Pengguna</a></li>
                <li class="breadcrumb-item active"><?= $isEdit ? 'Edit' : 'Tambah' ?></li>
            </ol>
        </nav>
    </div>
    <a href="/djm_system/admin/pengguna.php" class="btn btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i> Kembali
    </a>
</div>

<?php if (!empty($errors)): ?>
<div class="alert alert-danger py-2 px-3 small mb-3">
    <ul class="mb-0 ps-3">
        <?php foreach ($errors as $err): ?>
            <li><?= htmlspecialchars($err) ?></li>
        <?php endforeach; ?>
    </ul>
</div>
<?php endif; ?>

<div class="card border-0 shadow-sm" style="max-width: 700px;">
    <div class="card-body p-4">
        <form method="POST">
            <div class="row g-3">
                <div class="col-md-12">
                    <label class="form-label small fw-bold">Nama Lengkap <span class="text-danger">*</span></label>
                    <input type="text" name="name" class="form-control" value="<?= htmlspecialchars($data['name']) ?>" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-bold">Username <span class="text-danger">*</span></label>
                    <input type="text" name="username" class="form-control" value="<?= htmlspecialchars($data['username']) ?>" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-bold">Email</label>
                    <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($data['email']) ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-bold">Nomor Telepon</label>
                    <input type="text" name="phone" class="form-control" value="<?= htmlspecialchars($data['phone']) ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-bold">Peran (Role) <span class="text-danger">*</span></label>
                    <select name="role" class="form-select" <?= ($isEdit && $id === (int)getUserId()) ? 'disabled' : '' ?>>
                        <option value="admin" <?= $data['role'] === 'admin' ? 'selected' : '' ?>>Admin</option>
                        <option value="owner" <?= $data['role'] === 'owner' ? 'selected' : '' ?>>Owner (Pimpinan)</option>
                        <option value="kepala_gudang" <?= $data['role'] === 'kepala_gudang' ? 'selected' : '' ?>>Kepala Gudang</option>
                        <option value="pelanggan" <?= $data['role'] === 'pelanggan' ? 'selected' : '' ?>>Pelanggan</option>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-bold">Kata Sandi <?= $isEdit ? '<span class="text-muted fw-normal">(Kosongkan jika tidak diubah)</span>' : '<span class="text-danger">*</span>' ?></label>
                    <input type="password" name="password" class="form-control" <?= $isEdit ? '' : 'required' ?>>
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-bold">Konfirmasi Kata Sandi</label>
                    <input type="password" name="password_confirm" class="form-control">
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-bold">Status Akun</label>
                    <select name="status" class="form-select" <?= ($isEdit && $id === (int)getUserId()) ? 'disabled' : '' ?>>
                        <option value="aktif" <?= $data['status'] === 'aktif' ? 'selected' : '' ?>>Aktif</option>
                        <option value="nonaktif" <?= $data['status'] === 'nonaktif' ? 'selected' : '' ?>>Nonaktif</option>
                    </select>
                </div>
            </div>

            <div class="d-flex justify-content-end gap-2 mt-4">
                <a href="/djm_system/admin/pengguna.php" class="btn btn-light border px-4">Batal</a>
                <button type="submit" class="btn btn-primary px-4"><i class="bi bi-save me-1"></i> Simpan Pengguna</button>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
