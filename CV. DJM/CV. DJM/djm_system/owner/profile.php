<?php
require_once __DIR__ . '/../includes/auth.php';
requireRole(['admin', 'owner']);
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

$pdo = getDB();
$userId = getUserId();
$pageTitle = 'Profil Pimpinan (Owner)';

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
            flashMessage('success', 'Profil Owner berhasil diperbarui.');
            header('Location: /djm_system/owner/profile.php');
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
            flashMessage('success', 'Kata sandi Owner berhasil diperbarui!');
            header('Location: /djm_system/owner/profile.php');
            exit;
        }
    }
}

require_once __DIR__ . '/../includes/header_owner.php';
?>

<div class="row g-4 justify-content-center">
    <div class="col-lg-5">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3 border-bottom">
                <h6 class="fw-bold mb-0 text-dark"><i class="bi bi-person-circle me-2 text-primary"></i>Informasi Akun Owner</h6>
            </div>
            <div class="card-body p-4">
                <form method="POST">
                    <input type="hidden" name="update_profile" value="1">
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Nama Lengkap</label>
                        <input type="text" name="name" class="form-control" value="<?= htmlspecialchars($user['name']) ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Username</label>
                        <input type="text" class="form-control bg-light" value="<?= htmlspecialchars($user['username']) ?>" disabled>
                        <small class="text-muted">Username tidak dapat diubah</small>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Email</label>
                        <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($user['email']) ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Nomor Telepon</label>
                        <input type="text" name="phone" class="form-control" value="<?= htmlspecialchars($user['phone']) ?>">
                    </div>
                    <button type="submit" class="btn btn-primary w-100"><i class="bi bi-save me-1"></i> Simpan Profil</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3 border-bottom">
                <h6 class="fw-bold mb-0 text-dark"><i class="bi bi-shield-lock me-2 text-danger"></i>Ganti Kata Sandi</h6>
            </div>
            <div class="card-body p-4">
                <form method="POST">
                    <input type="hidden" name="change_password" value="1">
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Kata Sandi Saat Ini</label>
                        <input type="password" name="old_password" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Kata Sandi Baru</label>
                        <input type="password" name="new_password" class="form-control" placeholder="Minimal 6 karakter" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Konfirmasi Kata Sandi Baru</label>
                        <input type="password" name="confirm_password" class="form-control" required>
                    </div>
                    <button type="submit" class="btn btn-danger w-100"><i class="bi bi-key me-1"></i> Perbarui Kata Sandi</button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
