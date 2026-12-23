<?php
require_once __DIR__ . '/../includes/auth.php';
requireRole('admin');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
$pdo = getDB();

$id       = (int)($_GET['id'] ?? 0);
$viewOnly = isset($_GET['view']);
$isEdit   = $id > 0;
$barang   = null;
$errors   = [];

if ($isEdit) {
    $stmtFind = $pdo->prepare("SELECT * FROM barang WHERE id = ?");
    $stmtFind->execute([$id]);
    $barang = $stmtFind->fetch();
    if (!$barang) {
        flashMessage('error', 'Barang tidak ditemukan.');
        header('Location: barang.php');
        exit;
    }
}

// ── POST handler ─────────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $kodeKain    = trim($_POST['kode_kain']    ?? '');
    $namaKain    = trim($_POST['nama_kain']    ?? '');
    $jenisKain   = trim($_POST['jenis_kain']   ?? '');
    $warna       = trim($_POST['warna']        ?? '');
    $satuan      = trim($_POST['satuan']       ?? '');
    $hargaSatuan = str_replace(['.', ','], ['', '.'], trim($_POST['harga_satuan'] ?? '0'));
    $deskripsi   = trim($_POST['deskripsi']    ?? '');

    // Validation
    if ($kodeKain === '')  $errors[] = 'Kode Kain wajib diisi.';
    if ($namaKain === '')  $errors[] = 'Nama Kain wajib diisi.';
    if ($jenisKain === '') $errors[] = 'Jenis Kain wajib diisi.';
    if ($warna === '')     $errors[] = 'Warna wajib diisi.';
    if ($satuan === '')    $errors[] = 'Satuan wajib dipilih.';
    if (!is_numeric($hargaSatuan) || (float)$hargaSatuan <= 0) $errors[] = 'Harga Satuan harus berupa angka positif.';

    // Uniqueness check for kode_kain
    if (empty($errors)) {
        $uniqSql = $isEdit
            ? "SELECT COUNT(*) FROM barang WHERE kode_kain = ? AND id != ?"
            : "SELECT COUNT(*) FROM barang WHERE kode_kain = ?";
        $uniqParams = $isEdit ? [$kodeKain, $id] : [$kodeKain];
        $stmtUniq = $pdo->prepare($uniqSql);
        $stmtUniq->execute($uniqParams);
        if ((int)$stmtUniq->fetchColumn() > 0) {
            $errors[] = "Kode Kain '$kodeKain' sudah digunakan.";
        }
    }

    if (empty($errors)) {
        if ($isEdit) {
            $stmtSave = $pdo->prepare(
                "UPDATE barang SET kode_kain=?, nama_kain=?, jenis_kain=?, warna=?, satuan=?,
                 harga_satuan=?, deskripsi=?, updated_at=CURRENT_TIMESTAMP WHERE id=?"
            );
            $stmtSave->execute([$kodeKain, $namaKain, $jenisKain, $warna, $satuan, $hargaSatuan, $deskripsi, $id]);
            flashMessage('success', 'Data barang berhasil diperbarui.');
        } else {
            $stmtSave = $pdo->prepare(
                "INSERT INTO barang (kode_kain, nama_kain, jenis_kain, warna, satuan, harga_satuan, deskripsi)
                 VALUES (?, ?, ?, ?, ?, ?, ?)"
            );
            $stmtSave->execute([$kodeKain, $namaKain, $jenisKain, $warna, $satuan, $hargaSatuan, $deskripsi]);
            flashMessage('success', 'Barang baru berhasil ditambahkan.');
        }
        header('Location: barang.php');
        exit;
    }

    // Re-populate for form re-render on error
    $barang = compact('kodeKain','namaKain','jenisKain','warna','satuan','hargaSatuan','deskripsi');
    $barang = array_merge(['id'=>$id], array_combine(
        ['kode_kain','nama_kain','jenis_kain','warna','satuan','harga_satuan','deskripsi'],
        [$kodeKain,$namaKain,$jenisKain,$warna,$satuan,$hargaSatuan,$deskripsi]
    ));
}

$pageTitle = $isEdit ? ($viewOnly ? 'Detail Barang' : 'Edit Barang') : 'Tambah Barang';
require_once __DIR__ . '/../includes/header_admin.php';
require_once __DIR__ . '/../includes/sidebar_admin.php';
?>

<div class="page-heading">
    <h4><i class="bi bi-box-seam me-2"></i><?= $pageTitle ?></h4>
    <p><a href="barang.php" class="text-muted text-decoration-none">← Kembali ke Data Barang</a></p>
</div>

<?php if (!empty($errors)): ?>
<div class="alert alert-danger">
    <ul class="mb-0">
        <?php foreach ($errors as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?>
    </ul>
</div>
<?php endif; ?>

<div class="card stat-card">
    <div class="card-body">
        <form method="POST" autocomplete="off">
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Kode Kain <span class="text-danger">*</span></label>
                    <input type="text" name="kode_kain" class="form-control"
                           value="<?= htmlspecialchars($barang['kode_kain'] ?? '') ?>"
                           <?= $viewOnly ? 'readonly' : '' ?> placeholder="mis. KN-001" required>
                </div>
                <div class="col-md-8">
                    <label class="form-label fw-semibold">Nama Kain <span class="text-danger">*</span></label>
                    <input type="text" name="nama_kain" class="form-control"
                           value="<?= htmlspecialchars($barang['nama_kain'] ?? '') ?>"
                           <?= $viewOnly ? 'readonly' : '' ?> placeholder="mis. Kain Batik Sutera" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Jenis Kain <span class="text-danger">*</span></label>
                    <input type="text" name="jenis_kain" class="form-control"
                           value="<?= htmlspecialchars($barang['jenis_kain'] ?? '') ?>"
                           <?= $viewOnly ? 'readonly' : '' ?> placeholder="mis. Batik, Polos, Tenun" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Warna <span class="text-danger">*</span></label>
                    <input type="text" name="warna" class="form-control"
                           value="<?= htmlspecialchars($barang['warna'] ?? '') ?>"
                           <?= $viewOnly ? 'readonly' : '' ?> placeholder="mis. Merah, Biru, Hitam" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Satuan <span class="text-danger">*</span></label>
                    <select name="satuan" class="form-select" <?= $viewOnly ? 'disabled' : '' ?> required>
                        <option value="">-- Pilih Satuan --</option>
                        <?php foreach (['meter','yard','roll'] as $s): ?>
                        <option value="<?= $s ?>" <?= ($barang['satuan'] ?? '') === $s ? 'selected' : '' ?>>
                            <?= ucfirst($s) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Harga Satuan (Rp) <span class="text-danger">*</span></label>
                    <div class="input-group">
                        <span class="input-group-text">Rp</span>
                        <input type="number" name="harga_satuan" class="form-control"
                               value="<?= htmlspecialchars($barang['harga_satuan'] ?? '') ?>"
                               <?= $viewOnly ? 'readonly' : '' ?> min="0" step="100" placeholder="0" required>
                    </div>
                </div>
                <?php if ($isEdit): ?>
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Stok Saat Ini</label>
                    <div class="input-group">
                        <input type="text" class="form-control" value="<?= number_format($barang['stok_saat_ini'] ?? 0, 1) ?>" readonly>
                        <span class="input-group-text"><?= htmlspecialchars($barang['satuan'] ?? '') ?></span>
                    </div>
                    <small class="text-muted">Stok dikelola melalui Mutasi Stok.</small>
                </div>
                <?php endif; ?>
                <div class="col-12">
                    <label class="form-label fw-semibold">Deskripsi</label>
                    <textarea name="deskripsi" class="form-control" rows="3"
                              <?= $viewOnly ? 'readonly' : '' ?>
                              placeholder="Keterangan tambahan mengenai kain..."><?= htmlspecialchars($barang['deskripsi'] ?? '') ?></textarea>
                </div>
            </div>

            <?php if (!$viewOnly): ?>
            <hr>
            <div class="d-flex gap-2 justify-content-end">
                <a href="barang.php" class="btn btn-outline-secondary">
                    <i class="bi bi-x-lg me-1"></i>Batal
                </a>
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-check-lg me-1"></i><?= $isEdit ? 'Simpan Perubahan' : 'Tambah Barang' ?>
                </button>
            </div>
            <?php else: ?>
            <hr>
            <div class="d-flex gap-2">
                <a href="barang.php" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Kembali</a>
                <a href="barang_form.php?id=<?= $id ?>" class="btn btn-primary"><i class="bi bi-pencil me-1"></i>Edit</a>
            </div>
            <?php endif; ?>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
