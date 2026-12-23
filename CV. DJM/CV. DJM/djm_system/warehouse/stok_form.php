 <?php
require_once __DIR__ . '/../includes/auth.php';
requireRole(['admin', 'kepala_gudang']);
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

$pdo = getDB();
$pageTitle = 'Input Mutasi Stok Kain';

$barangList = $pdo->query('SELECT id, kode_kain, nama_kain, warna, satuan, stok_saat_ini FROM barang WHERE status="aktif" ORDER BY nama_kain ASC')->fetchAll();

$errors = [];
$nomor_mutasi = generateMutasiNumber($pdo);
$tanggal = date('Y-m-d');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tanggal = $_POST['tanggal'] ?? date('Y-m-d');
    $barang_id = (int)($_POST['barang_id'] ?? 0);
    $jenis_mutasi = $_POST['jenis_mutasi'] ?? 'masuk';
    $quantity = (float)($_POST['quantity'] ?? 0);
    $keterangan = trim($_POST['keterangan'] ?? '');

    if ($barang_id <= 0) $errors[] = 'Silakan pilih bahan kain.';
    if ($quantity <= 0) $errors[] = 'Kuantitas mutasi harus lebih besar dari 0.';
    if (empty($keterangan)) $errors[] = 'Keterangan mutasi stok wajib diisi.';

    if (empty($errors)) {
        try {
            $pdo->beginTransaction();

            $stmtB = $pdo->prepare('SELECT id, nama_kain, satuan, stok_saat_ini FROM barang WHERE id = ? FOR UPDATE');
            $stmtB->execute([$barang_id]);
            $b = $stmtB->fetch();

            if (!$b) {
                throw new Exception('Barang tidak ditemukan.');
            }

            if ($jenis_mutasi === 'keluar') {
                if ($b['stok_saat_ini'] < $quantity) {
                    throw new Exception("Stok tidak mencukupi! Tersedia: {$b['stok_saat_ini']} {$b['satuan']}, diminta keluar: $quantity {$b['satuan']}.");
                }
                $stmtUp = $pdo->prepare('UPDATE barang SET stok_saat_ini = stok_saat_ini - ?, updated_at = NOW() WHERE id = ?');
            } else {
                $stmtUp = $pdo->prepare('UPDATE barang SET stok_saat_ini = stok_saat_ini + ?, updated_at = NOW() WHERE id = ?');
            }
            $stmtUp->execute([$quantity, $barang_id]);

            $stmtM = $pdo->prepare('INSERT INTO mutasi_stok (nomor_mutasi, tanggal, barang_id, jenis_mutasi, quantity, satuan, keterangan, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
            $stmtM->execute([$nomor_mutasi, $tanggal, $barang_id, $jenis_mutasi, $quantity, $b['satuan'], $keterangan, getUserId()]);

            $pdo->commit();
            flashMessage('success', "Mutasi stok $nomor_mutasi berhasil disimpan!");
            header('Location: /djm_system/warehouse/stok.php');
            exit;
        } catch (Exception $e) {
            $pdo->rollBack();
            $errors[] = $e->getMessage();
        }
    }
}

require_once __DIR__ . '/../includes/header_gudang.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h4 class="fw-bold text-dark mb-1">Entry Mutasi Stok</h4>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb small mb-0">
                <li class="breadcrumb-item"><a href="/djm_system/warehouse/stok.php">Stok</a></li>
                <li class="breadcrumb-item active">Input Mutasi</li>
            </ol>
        </nav>
    </div>
    <a href="/djm_system/warehouse/stok.php" class="btn btn-outline-secondary">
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
                    <label class="form-label small fw-bold">Nomor Mutasi</label>
                    <input type="text" class="form-control bg-light fw-bold" value="<?= $nomor_mutasi ?>" readonly>
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-bold">Tanggal Mutasi <span class="text-danger">*</span></label>
                    <input type="date" name="tanggal" class="form-control" value="<?= htmlspecialchars($tanggal) ?>" required>
                </div>
                <div class="col-12">
                    <label class="form-label small fw-bold">Jenis Mutasi <span class="text-danger">*</span></label>
                    <div class="d-flex gap-4 p-2 bg-light rounded border">
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="jenis_mutasi" id="jMasuk" value="masuk" checked>
                            <label class="form-check-label fw-bold text-success" for="jMasuk">
                                <i class="bi bi-arrow-down-circle me-1"></i> Stok Masuk (Penambahan)
                            </label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="jenis_mutasi" id="jKeluar" value="keluar">
                            <label class="form-check-label fw-bold text-danger" for="jKeluar">
                                <i class="bi bi-arrow-up-circle me-1"></i> Stok Keluar (Pengurangan)
                            </label>
                        </div>
                    </div>
                </div>
                <div class="col-12">
                    <label class="form-label small fw-bold">Pilih Bahan Kain <span class="text-danger">*</span></label>
                    <select name="barang_id" id="barangSelect" class="form-select" onchange="onBarangSelect()" required>
                        <option value="">-- Pilih Kain --</option>
                        <?php foreach ($barangList as $b): ?>
                            <option value="<?= $b['id'] ?>" data-stok="<?= $b['stok_saat_ini'] ?>" data-satuan="<?= htmlspecialchars($b['satuan']) ?>">
                                <?= htmlspecialchars($b['kode_kain']) ?> - <?= htmlspecialchars($b['nama_kain']) ?> (<?= htmlspecialchars($b['warna']) ?>) | Stok: <?= $b['stok_saat_ini'] ?> <?= $b['satuan'] ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-bold">Stok Saat Ini di Gudang</label>
                    <input type="text" id="stokDisplay" class="form-control bg-light" readonly value="-">
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-bold">Jumlah Kuantitas (Qty) <span class="text-danger">*</span></label>
                    <div class="input-group">
                        <input type="number" step="0.01" min="0.1" name="quantity" class="form-control" placeholder="0" required>
                        <span class="input-group-text bg-light" id="satuanDisplay">-</span>
                    </div>
                </div>
                <div class="col-12">
                    <label class="form-label small fw-bold">Keterangan / Alasan Mutasi <span class="text-danger">*</span></label>
                    <input type="text" name="keterangan" class="form-control" placeholder="Contoh: Pengiriman suplai baru dari pabrik, sample kain, dsb." required>
                </div>
            </div>

            <div class="d-flex justify-content-end gap-2 mt-4">
                <a href="/djm_system/warehouse/stok.php" class="btn btn-light border px-4">Batal</a>
                <button type="submit" class="btn btn-primary px-4 py-2 fw-semibold">
                    <i class="bi bi-save me-1"></i> Simpan Mutasi Stok
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function onBarangSelect() {
    const sel = document.getElementById('barangSelect');
    const opt = sel.options[sel.selectedIndex];
    const stok = opt.getAttribute('data-stok') || '-';
    const satuan = opt.getAttribute('data-satuan') || '-';

    document.getElementById('stokDisplay').value = (stok !== '-') ? (stok + ' ' + satuan) : '-';
    document.getElementById('satuanDisplay').textContent = satuan;
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
