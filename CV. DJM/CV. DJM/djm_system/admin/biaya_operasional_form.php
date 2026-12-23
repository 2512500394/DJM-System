<?php
require_once __DIR__ . '/../includes/auth.php';
requireRole('admin');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

$pdo = getDB();
$pageTitle = 'Catat Biaya Operasional';

$errors = [];
$nomor_transaksi = generateBOPNumber($pdo);
$tanggal = date('Y-m-d');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tanggal = $_POST['tanggal'] ?? date('Y-m-d');
    $kategori = $_POST['kategori'] ?? 'operasional_toko';
    $deskripsi = trim($_POST['deskripsi'] ?? '');
    $jumlah = (float)($_POST['jumlah'] ?? 0);
    $catatan = trim($_POST['catatan'] ?? '');

    if (empty($deskripsi)) $errors[] = 'Deskripsi pengeluaran wajib diisi.';
    if ($jumlah <= 0) $errors[] = 'Jumlah biaya operasional harus lebih dari Rp 0.';

    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare('INSERT INTO biaya_operasional (nomor_transaksi, tanggal, kategori, deskripsi, jumlah, catatan, created_by) VALUES (?, ?, ?, ?, ?, ?, ?)');
            $stmt->execute([$nomor_transaksi, $tanggal, $kategori, $deskripsi, $jumlah, $catatan, getUserId()]);

            flashMessage('success', "Biaya operasional $nomor_transaksi berhasil dicatat!");
            header('Location: /djm_system/admin/biaya_operasional.php');
            exit;
        } catch (Exception $e) {
            $errors[] = 'Gagal menyimpan: ' . $e->getMessage();
        }
    }
}

require_once __DIR__ . '/../includes/header_admin.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h4 class="fw-bold text-dark mb-1">Entry Biaya Operasional</h4>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb small mb-0">
                <li class="breadcrumb-item"><a href="/djm_system/admin/biaya_operasional.php">Biaya Operasional</a></li>
                <li class="breadcrumb-item active">Tambah Baru</li>
            </ol>
        </nav>
    </div>
    <a href="/djm_system/admin/biaya_operasional.php" class="btn btn-outline-secondary">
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

<div class="card border-0 shadow-sm" style="max-width: 650px;">
    <div class="card-body p-4">
        <form method="POST">
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label small fw-bold">Nomor Transaksi</label>
                    <input type="text" class="form-control bg-light fw-bold" value="<?= $nomor_transaksi ?>" readonly>
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-bold">Tanggal <span class="text-danger">*</span></label>
                    <input type="date" name="tanggal" class="form-control" value="<?= htmlspecialchars($tanggal) ?>" required>
                </div>
                <div class="col-12">
                    <label class="form-label small fw-bold">Kategori Biaya <span class="text-danger">*</span></label>
                    <select name="kategori" class="form-select" required>
                        <option value="gaji">Gaji Karyawan</option>
                        <option value="listrik">Tagihan Listrik PLN</option>
                        <option value="air">Tagihan Air PDAM</option>
                        <option value="internet">Internet & Telepon Kantor</option>
                        <option value="transportasi">BBM & Transportasi</option>
                        <option value="uang_makan">Uang Makan / Konsumsi Lembur</option>
                        <option value="pajak">Pajak Usaha</option>
                        <option value="operasional_toko" selected>Operasional Toko / ATK</option>
                        <option value="lainnya">Biaya Lain-lain</option>
                    </select>
                </div>
                <div class="col-12">
                    <label class="form-label small fw-bold">Deskripsi Pengeluaran <span class="text-danger">*</span></label>
                    <input type="text" name="deskripsi" class="form-control" placeholder="Contoh: Pembayaran listrik toko bulan November 2026" required>
                </div>
                <div class="col-12">
                    <label class="form-label small fw-bold">Jumlah Biaya (Rp) <span class="text-danger">*</span></label>
                    <input type="number" step="1000" min="1000" name="jumlah" class="form-control fs-5 fw-bold text-danger" placeholder="0" required>
                </div>
                <div class="col-12">
                    <label class="form-label small fw-bold">Catatan Tambahan</label>
                    <input type="text" name="catatan" class="form-control" placeholder="Nomor bukti kwitansi / struk">
                </div>
            </div>

            <div class="d-flex justify-content-end gap-2 mt-4">
                <a href="/djm_system/admin/biaya_operasional.php" class="btn btn-light border px-4">Batal</a>
                <button type="submit" class="btn btn-primary px-4 py-2 fw-semibold">
                    <i class="bi bi-save me-1"></i> Simpan Biaya
                </button>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
