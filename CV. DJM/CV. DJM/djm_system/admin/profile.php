<?php
require_once __DIR__ . '/../includes/auth.php';
requireRole('admin');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

$pdo = getDB();
$userId = getUserId();
$pageTitle = 'Profil Pengguna Admin';

$stmt = $pdo->prepare('SELECT * FROM users WHERE id = ?');
$stmt->execute([$userId]);
$user = $stmt->fetch();

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_profile'])) {
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');

        if (empty($name)) {
            $errors[] = 'Nama lengkap wajib diisi.';
        } else {
            $up = $pdo->prepare('UPDATE users SET name = ?, email = ?, phone = ?, updated_at = NOW() WHERE id = ?');
            $up->execute([$name, $email, $phone, $userId]);
            $_SESSION['user_name'] = $name;
            flashMessage('success', 'Profil admin berhasil diperbarui.');
            header('Location: /djm_system/admin/profile.php');
            exit;
        }
    }

    if (isset($_POST['change_password'])) {
        $old = trim($_POST['old_password'] ?? '');
        $new = trim($_POST['new_password'] ?? '');
        $confirm = trim($_POST['confirm_password'] ?? '');

        if (!password_verify($old, $user['password'])) {
            $errors[] = 'Kata sandi saat ini salah.';
        } elseif (strlen($new) < 6) {
            $errors[] = 'Kata sandi baru minimal 6 karakter.';
        } elseif ($new !== $confirm) {
            $errors[] = 'Konfirmasi kata sandi baru tidak sama.';
        } else {
            $hash = password_hash($new, PASSWORD_DEFAULT);
            $upP = $pdo->prepare('UPDATE users SET password = ?, updated_at = NOW() WHERE id = ?');
            $upP->execute([$hash, $userId]);
            flashMessage('success', 'Kata sandi admin berhasil diperbarui!');
            header('Location: /djm_system/admin/profile.php');
            exit;
        }
    }
}

require_once __DIR__ . '/../includes/header_admin.php';
?>

<div class="row g-4 justify-content-center">
    <div class="col-md-7">
        <h4 class="fw-bold text-dark mb-1">Profil Admin</h4>
        <p class="text-muted small mb-4">Pengaturan akun administrator CV. Dadi Jaya Mandiri</p>

        <?php if (!empty($errors)): ?>
        <div class="alert alert-danger py-2 px-3 small mb-3">
            <ul class="mb-0 ps-3">
                <?php foreach ($errors as $e): ?>
                    <li><?= htmlspecialchars($e) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
        <?php endif; ?>

        <div class="card border-0 shadow-sm mb-4">
            <div class="card-body p-4">
                <form method="POST">
                    <input type="hidden" name="update_profile" value="1">
                    <h6 class="fw-bold text-primary mb-3"><i class="bi bi-person me-2"></i>Data Pribadi</h6>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Username</label>
                            <input type="text" class="form-control bg-light" value="<?= htmlspecialchars($user['username']) ?>" readonly>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Peran (Role)</label>
                            <input type="text" class="form-control bg-light" value="Administrator" readonly>
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-bold">Nama Lengkap <span class="text-danger">*</span></label>
                            <input type="text" name="name" class="form-control" value="<?= htmlspecialchars($user['name']) ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Email</label>
                            <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($user['email']) ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Nomor Telepon</label>
                            <input type="text" name="phone" class="form-control" value="<?= htmlspecialchars($user['phone']) ?>">
                        </div>
                    </div>
                    <div class="text-end mt-4">
                        <button type="submit" class="btn btn-primary px-4 fw-semibold"><i class="bi bi-save me-1"></i> Simpan Perubahan</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="card border-0 shadow-sm">
            <div class="card-body p-4">
                <form method="POST">
                    <input type="hidden" name="change_password" value="1">
                    <h6 class="fw-bold text-danger mb-3"><i class="bi bi-shield-lock me-2"></i>Ganti Kata Sandi</h6>
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label small fw-bold">Kata Sandi Saat Ini</label>
                            <input type="password" name="old_password" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Kata Sandi Baru</label>
                            <input type="password" name="new_password" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Konfirmasi Kata Sandi Baru</label>
                            <input type="password" name="confirm_password" class="form-control" required>
                        </div>
                    </div>
                    <div class="text-end mt-4">
                        <button type="submit" class="btn btn-outline-danger px-4 fw-semibold"><i class="bi bi-key me-1"></i> Ganti Kata Sandi</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
