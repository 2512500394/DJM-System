<?php
require_once __DIR__ . '/../includes/auth.php';
requireRole('pelanggan');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

$pdo = getDB();
$userId = getUserId();

$stmt = $pdo->prepare('SELECT p.*, u.username FROM pelanggan p JOIN users u ON p.user_id = u.id WHERE p.user_id = ?');
$stmt->execute([$userId]);
$profile = $stmt->fetch();

if (!$profile) die('Data profil tidak ditemukan.');
$pageTitle = 'Profil Toko Saya';

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // 1. Update store contact info
    if (isset($_POST['update_profile'])) {
        $contact = trim($_POST['contact_person'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $alamat = trim($_POST['alamat'] ?? '');

        if (empty($contact) || empty($phone) || empty($alamat)) {
            $errors[] = 'Kontak PIC, telepon, dan alamat wajib diisi.';
        } else {
            $up = $pdo->prepare('UPDATE pelanggan SET contact_person=?, phone=?, email=?, alamat=?, updated_at=NOW() WHERE id=?');
            $up->execute([$contact, $phone, $email, $alamat, $profile['id']]);
            flashMessage('success', 'Profil toko berhasil diperbarui.');
            header('Location: /djm_system/customer/profile.php');
            exit;
        }
    }

    // 2. Change password
    if (isset($_POST['change_password'])) {
        $oldPass = trim($_POST['old_password'] ?? '');
        $newPass = trim($_POST['new_password'] ?? '');
        $confirmPass = trim($_POST['confirm_password'] ?? '');

        $stmtUser = $pdo->prepare('SELECT password FROM users WHERE id = ?');
        $stmtUser->execute([$userId]);
        $curHash = $stmtUser->fetchColumn();

        if (!password_verify($oldPass, $curHash)) {
            $errors[] = 'Kata sandi lama tidak cocok.';
        } elseif (strlen($newPass) < 6) {
            $errors[] = 'Kata sandi baru minimal 6 karakter.';
        } elseif ($newPass !== $confirmPass) {
            $errors[] = 'Konfirmasi kata sandi baru tidak sama.';
        } else {
            $newHash = password_hash($newPass, PASSWORD_DEFAULT);
            $upP = $pdo->prepare('UPDATE users SET password = ?, updated_at = NOW() WHERE id = ?');
            $upP->execute([$newHash, $userId]);
            flashMessage('success', 'Kata sandi akun Anda berhasil diperbarui!');
            header('Location: /djm_system/customer/profile.php');
            exit;
        }
    }
}

require_once __DIR__ . '/../includes/header_customer.php';
?>

<div class="row g-4 justify-content-center">
    <div class="col-md-7">
        <h4 class="fw-bold text-dark mb-1">Profil Toko Pelanggan</h4>
        <p class="text-muted small mb-4">Informasi alamat penagihan dan pengiriman kain pesanan</p>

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
                    <h6 class="fw-bold text-primary mb-3"><i class="bi bi-shop me-2"></i>Informasi Toko</h6>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Kode Pelanggan</label>
                            <input type="text" class="form-control bg-light" value="<?= htmlspecialchars($profile['kode_pelanggan']) ?>" readonly>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Nama Toko</label>
                            <input type="text" class="form-control bg-light" value="<?= htmlspecialchars($profile['nama_toko']) ?>" readonly>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Kontak Person (PIC) <span class="text-danger">*</span></label>
                            <input type="text" name="contact_person" class="form-control" value="<?= htmlspecialchars($profile['contact_person']) ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Nomor Telepon / WhatsApp <span class="text-danger">*</span></label>
                            <input type="text" name="phone" class="form-control" value="<?= htmlspecialchars($profile['phone']) ?>" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-bold">Email</label>
                            <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($profile['email']) ?>">
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-bold">Alamat Pengiriman Kain <span class="text-danger">*</span></label>
                            <textarea name="alamat" class="form-control" rows="3" required><?= htmlspecialchars($profile['alamat']) ?></textarea>
                        </div>
                    </div>
                    <div class="text-end mt-4">
                        <button type="submit" class="btn btn-primary px-4 fw-semibold"><i class="bi bi-save me-1"></i> Simpan Profil</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Change Password Card -->
        <div class="card border-0 shadow-sm">
            <div class="card-body p-4">
                <form method="POST">
                    <input type="hidden" name="change_password" value="1">
                    <h6 class="fw-bold text-danger mb-3"><i class="bi bi-shield-lock me-2"></i>Ganti Kata Sandi Akun</h6>
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label small fw-bold">Kata Sandi Lama</label>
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
                        <button type="submit" class="btn btn-outline-danger px-4 fw-semibold"><i class="bi bi-key me-1"></i> Perbarui Kata Sandi</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
