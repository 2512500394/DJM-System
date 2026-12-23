<?php
require_once __DIR__ . '/../includes/auth.php';
requireRole('admin');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

$pdo = getDB();
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$isEdit = $id > 0;
$pageTitle = $isEdit ? 'Edit Pelanggan' : 'Tambah Pelanggan';

$data = [
    'nama_toko' => '',
    'contact_person' => '',
    'phone' => '',
    'email' => '',
    'alamat' => '',
    'kota' => '',
    'notes' => '',
    'status' => 'aktif'
];

if ($isEdit) {
    $stmt = $pdo->prepare('SELECT * FROM pelanggan WHERE id = ?');
    $stmt->execute([$id]);
    $found = $stmt->fetch();
    if (!$found) {
        flashMessage('danger', 'Data pelanggan tidak ditemukan.');
        header('Location: /djm_system/admin/pelanggan.php');
        exit;
    }
    $data = $found;
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama_toko = trim($_POST['nama_toko'] ?? '');
    $contact_person = trim($_POST['contact_person'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $alamat = trim($_POST['alamat'] ?? '');
    $kota = trim($_POST['kota'] ?? '');
    $notes = trim($_POST['notes'] ?? '');
    $status = $_POST['status'] ?? 'aktif';

    // Account creation fields (if adding new)
    $create_account = isset($_POST['create_account']) && !$isEdit;
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if (empty($nama_toko)) $errors[] = 'Nama toko wajib diisi.';
    if (empty($contact_person)) $errors[] = 'Nama kontak person wajib diisi.';
    if (empty($phone)) $errors[] = 'Nomor telepon wajib diisi.';
    if (empty($alamat)) $errors[] = 'Alamat wajib diisi.';

    if ($create_account) {
        if (empty($username)) $errors[] = 'Username akun wajib diisi.';
        if (empty($password)) $errors[] = 'Password akun wajib diisi.';
        // Check username uniqueness
        $stmtU = $pdo->prepare('SELECT COUNT(*) FROM users WHERE username = ?');
        $stmtU->execute([$username]);
        if ($stmtU->fetchColumn() > 0) {
            $errors[] = 'Username sudah digunakan, silakan pilih username lain.';
        }
    }

    if (empty($errors)) {
        try {
            $pdo->beginTransaction();
            $userId = null;

            if ($create_account) {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $stmtInsU = $pdo->prepare('INSERT INTO users (name, username, email, phone, password, role, status) VALUES (?, ?, ?, ?, ?, "pelanggan", "aktif")');
                $stmtInsU->execute([$contact_person, $username, $email, $phone, $hash]);
                $userId = (int)$pdo->lastInsertId();
            }

            if ($isEdit) {
                $stmtUp = $pdo->prepare('UPDATE pelanggan SET nama_toko=?, contact_person=?, phone=?, email=?, alamat=?, kota=?, notes=?, status=?, updated_at=NOW() WHERE id=?');
                $stmtUp->execute([$nama_toko, $contact_person, $phone, $email, $alamat, $kota, $notes, $status, $id]);
                flashMessage('success', 'Data pelanggan berhasil diperbarui.');
            } else {
                // Auto generate kode_pelanggan PLG-XXX
                $cnt = $pdo->query('SELECT COUNT(*) FROM pelanggan')->fetchColumn();
                $kode = sprintf('PLG-%03d', $cnt + 1);

                $stmtInsP = $pdo->prepare('INSERT INTO pelanggan (user_id, kode_pelanggan, nama_toko, contact_person, phone, email, alamat, kota, notes, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
                $stmtInsP->execute([$userId, $kode, $nama_toko, $contact_person, $phone, $email, $alamat, $kota, $notes, $status]);
                flashMessage('success', 'Data pelanggan baru berhasil ditambahkan.');
            }

            $pdo->commit();
            header('Location: /djm_system/admin/pelanggan.php');
            exit;
        } catch (Exception $e) {
            $pdo->rollBack();
            $errors[] = 'Terjadi kesalahan basis data: ' . $e->getMessage();
        }
    }

    $data = array_merge($data, [
        'nama_toko' => $nama_toko,
        'contact_person' => $contact_person,
        'phone' => $phone,
        'email' => $email,
        'alamat' => $alamat,
        'kota' => $kota,
        'notes' => $notes,
        'status' => $status
    ]);
}

require_once __DIR__ . '/../includes/header_admin.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h4 class="fw-bold text-dark mb-1"><?= $isEdit ? 'Edit Pelanggan' : 'Tambah Pelanggan Baru' ?></h4>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb small mb-0">
                <li class="breadcrumb-item"><a href="/djm_system/admin/pelanggan.php">Pelanggan</a></li>
                <li class="breadcrumb-item active"><?= $isEdit ? 'Edit' : 'Tambah' ?></li>
            </ol>
        </nav>
    </div>
    <a href="/djm_system/admin/pelanggan.php" class="btn btn-outline-secondary">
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

<div class="card border-0 shadow-sm">
    <div class="card-body p-4">
        <form method="POST">
            <h6 class="fw-bold text-primary mb-3"><i class="bi bi-shop me-2"></i>Informasi Toko / Pelanggan</h6>
            <div class="row g-3 mb-4">
                <div class="col-md-6">
                    <label class="form-label small fw-bold">Nama Toko / Usaha <span class="text-danger">*</span></label>
                    <input type="text" name="nama_toko" class="form-control" value="<?= htmlspecialchars($data['nama_toko']) ?>" placeholder="Contoh: Sici Busana" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-bold">Kontak Person (PIC) <span class="text-danger">*</span></label>
                    <input type="text" name="contact_person" class="form-control" value="<?= htmlspecialchars($data['contact_person']) ?>" placeholder="Nama pemilik / penanggung jawab" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-bold">Nomor Telepon / WhatsApp <span class="text-danger">*</span></label>
                    <input type="text" name="phone" class="form-control" value="<?= htmlspecialchars($data['phone']) ?>" placeholder="08xxxxxxxxxx" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-bold">Email</label>
                    <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($data['email']) ?>" placeholder="nama@email.com">
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-bold">Kota</label>
                    <input type="text" name="kota" class="form-control" value="<?= htmlspecialchars($data['kota']) ?>" placeholder="Contoh: Bandung, Jakarta">
                </div>
                <div class="col-12">
                    <label class="form-label small fw-bold">Alamat Lengkap Pengiriman <span class="text-danger">*</span></label>
                    <textarea name="alamat" class="form-control" rows="2" placeholder="Jl. Pasar Baru No. 12, Kel. Kebon Jeruk" required><?= htmlspecialchars($data['alamat']) ?></textarea>
                </div>
                <div class="col-md-8">
                    <label class="form-label small fw-bold">Catatan Khusus</label>
                    <input type="text" name="notes" class="form-control" value="<?= htmlspecialchars($data['notes'] ?? '') ?>" placeholder="Catatan jam operasional toko, dll.">
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-bold">Status Pelanggan</label>
                    <select name="status" class="form-select">
                        <option value="aktif" <?= $data['status'] === 'aktif' ? 'selected' : '' ?>>Aktif</option>
                        <option value="nonaktif" <?= $data['status'] === 'nonaktif' ? 'selected' : '' ?>>Nonaktif</option>
                    </select>
                </div>
            </div>

            <?php if (!$isEdit): ?>
            <div class="border-top pt-3 mb-4">
                <div class="form-check form-switch mb-3">
                    <input class="form-check-input" type="checkbox" id="createAccountSwitch" name="create_account" value="1" onchange="toggleAccountFields()">
                    <label class="form-check-label fw-bold" for="createAccountSwitch">Buatkan Akun Login Portal Pelanggan Sekaligus</label>
                </div>
                <div id="accountFields" style="display:none;" class="p-3 bg-light rounded border">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Username Login</label>
                            <input type="text" name="username" class="form-control" placeholder="Contoh: sici_busana">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Kata Sandi Awal</label>
                            <input type="password" name="password" class="form-control" placeholder="Minimal 6 karakter">
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <div class="d-flex justify-content-end gap-2">
                <a href="/djm_system/admin/pelanggan.php" class="btn btn-light border px-4">Batal</a>
                <button type="submit" class="btn btn-primary px-4"><i class="bi bi-save me-1"></i> Simpan Data</button>
            </div>
        </form>
    </div>
</div>

<script>
function toggleAccountFields() {
    const sw = document.getElementById('createAccountSwitch');
    const fields = document.getElementById('accountFields');
    if (fields) {
        fields.style.display = sw.checked ? 'block' : 'none';
    }
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
