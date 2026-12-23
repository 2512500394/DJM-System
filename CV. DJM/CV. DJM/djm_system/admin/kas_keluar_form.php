<?php
require_once __DIR__ . '/../includes/auth.php';
requireRole('admin');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

$pdo = getDB();
$pageTitle = 'Tambah Voucher Kas Keluar';

$errors = [];
$nomor_voucher = generateVoucherNumber($pdo, 'VKK');
$tanggal = date('Y-m-d');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tanggal = $_POST['tanggal'] ?? date('Y-m-d');
    $penerima = trim($_POST['penerima'] ?? '');
    $jumlah = (float)($_POST['jumlah'] ?? 0);
    $keterangan = trim($_POST['keterangan'] ?? '');
    $catatan = trim($_POST['catatan'] ?? '');

    if (empty($penerima)) $errors[] = 'Nama penerima dana wajib diisi.';
    if ($jumlah <= 0) $errors[] = 'Jumlah pengeluaran kas harus lebih besar dari Rp 0.';
    if (empty($keterangan)) $errors[] = 'Keterangan pengeluaran wajib diisi.';

    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare('INSERT INTO voucher_kas_keluar (nomor_voucher, tanggal, penerima, jumlah, keterangan, catatan, created_by) VALUES (?, ?, ?, ?, ?, ?, ?)');
            $stmt->execute([$nomor_voucher, $tanggal, $penerima, $jumlah, $keterangan, $catatan, getUserId()]);
            $vkk_id = (int)$pdo->lastInsertId();

            flashMessage('success', "Voucher Kas Keluar $nomor_voucher berhasil disimpan!");
            header("Location: /djm_system/admin/kas_keluar_print.php?id=$vkk_id");
            exit;
        } catch (Exception $e) {
            $errors[] = 'Gagal menyimpan voucher: ' . $e->getMessage();
        }
    }
}

require_once __DIR__ . '/../includes/header_admin.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h4 class="fw-bold text-dark mb-1">Entry Voucher Kas Keluar</h4>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb small mb-0">
                <li class="breadcrumb-item"><a href="/djm_system/admin/kas_keluar.php">Kas Keluar</a></li>
                <li class="breadcrumb-item active">Tambah Baru</li>
            </ol>
        </nav>
    </div>
    <a href="/djm_system/admin/kas_keluar.php" class="btn btn-outline-secondary">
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
                <div class="col-md-6">
                    <label class="form-label small fw-bold">Nomor Voucher</label>
                    <input type="text" class="form-control bg-light fw-bold text-danger" value="<?= $nomor_voucher ?>" readonly>
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-bold">Tanggal Pengeluaran <span class="text-danger">*</span></label>
                    <input type="date" name="tanggal" class="form-control" value="<?= htmlspecialchars($tanggal) ?>" required>
                </div>
                <div class="col-12">
                    <label class="form-label small fw-bold">Dibayarkan Kepada (Penerima) <span class="text-danger">*</span></label>
                    <input type="text" name="penerima" class="form-control" placeholder="Contoh: PT. Tekstil Sejahtera, Ekspedisi Kilat, Bpk. Ahmad" required>
                </div>
                <div class="col-12">
                    <label class="form-label small fw-bold">Jumlah Uang Kas Keluar (Rp) <span class="text-danger">*</span></label>
                    <input type="number" step="1000" min="1000" name="jumlah" class="form-control fs-5 fw-bold text-danger" placeholder="0" required>
                </div>
                <div class="col-12">
                    <label class="form-label small fw-bold">Keterangan / Keperluan Pengeluaran <span class="text-danger">*</span></label>
                    <textarea name="keterangan" class="form-control" rows="2" placeholder="Contoh: Pembelian bahan baku kain katun dari supplier..." required></textarea>
                </div>
                <div class="col-12">
                    <label class="form-label small fw-bold">Catatan Tambahan</label>
                    <input type="text" name="catatan" class="form-control" placeholder="Nomor kuitansi supplier, bukti transfer, dll.">
                </div>
            </div>

            <div class="d-flex justify-content-end gap-2 mt-4">
                <a href="/djm_system/admin/kas_keluar.php" class="btn btn-light border px-4">Batal</a>
                <button type="submit" class="btn btn-danger px-4 py-2 fw-semibold">
                    <i class="bi bi-save me-1"></i> Simpan Voucher Kas Keluar
                </button>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
