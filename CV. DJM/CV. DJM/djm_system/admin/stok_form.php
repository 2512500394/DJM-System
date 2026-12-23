<?php
require_once __DIR__ . '/../includes/auth.php';
requireRole('admin');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
$pdo = getDB();

$error   = '';
$success = '';

// ── POST Handler ─────────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nomor_mutasi = trim($_POST['nomor_mutasi'] ?? '');
    $tanggal      = trim($_POST['tanggal']      ?? '');
    $jenis_mutasi = trim($_POST['jenis_mutasi'] ?? '');
    $barang_id    = (int)($_POST['barang_id']   ?? 0);
    $quantity     = (float)($_POST['quantity']  ?? 0);
    $satuan       = trim($_POST['satuan']       ?? '');
    $keterangan   = trim($_POST['keterangan']   ?? '');
    $created_by   = getCurrentUserId();

    // Validate
    if (!$nomor_mutasi || !$tanggal || !in_array($jenis_mutasi, ['masuk', 'keluar']) || $barang_id <= 0 || $quantity <= 0) {
        $error = 'Semua field wajib diisi dengan benar.';
    } else {
        try {
            $pdo->beginTransaction();

            if ($jenis_mutasi === 'masuk') {
                $pdo->prepare('UPDATE barang SET stok_saat_ini = stok_saat_ini + ? WHERE id = ?')
                    ->execute([$quantity, $barang_id]);
            } else {
                // Lock row & check stock
                $stmtChk = $pdo->prepare('SELECT stok_saat_ini FROM barang WHERE id = ? FOR UPDATE');
                $stmtChk->execute([$barang_id]);
                $stok = (float)$stmtChk->fetchColumn();

                if ($stok < $quantity) {
                    $pdo->rollBack();
                    $error = "Stok tidak mencukupi. Stok saat ini: " . number_format($stok, 2) . " {$satuan}.";
                } else {
                    $pdo->prepare('UPDATE barang SET stok_saat_ini = stok_saat_ini - ? WHERE id = ?')
                        ->execute([$quantity, $barang_id]);
                }
            }

            if (!$error) {
                $ins = $pdo->prepare(
                    'INSERT INTO mutasi_stok (nomor_mutasi, tanggal, barang_id, jenis_mutasi, quantity, satuan, keterangan, created_by)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
                );
                $ins->execute([$nomor_mutasi, $tanggal, $barang_id, $jenis_mutasi, $quantity, $satuan, $keterangan, $created_by]);
                $pdo->commit();

                flashMessage('success', "Mutasi stok <strong>{$nomor_mutasi}</strong> berhasil disimpan.");
                header('Location: /djm_system/admin/stok.php');
                exit;
            }
        } catch (Exception $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $error = 'Terjadi kesalahan: ' . $e->getMessage();
        }
    }
}

// ── Generate number & load barang list ───────────────────────────────────────
$nomorMutasi = generateMutasiNumber($pdo);
$barangList  = $pdo->query(
    "SELECT id, kode_kain, nama_kain, satuan, stok_saat_ini FROM barang WHERE status='aktif' ORDER BY kode_kain"
)->fetchAll();

$pageTitle = 'Tambah Mutasi Stok';
require_once __DIR__ . '/../includes/header_admin.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-700 mb-1">Tambah Mutasi Stok</h4>
        <p class="text-muted mb-0 small">Catat pergerakan stok masuk atau keluar</p>
    </div>
    <a href="/djm_system/admin/stok.php" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left me-1"></i> Kembali
    </a>
</div>

<?php if ($error): ?>
<div class="alert alert-danger alert-dismissible fade show" role="alert">
    <?= $error ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<div class="card shadow-sm">
    <div class="card-body p-4">
        <form method="POST" id="stokForm">
            <div class="row g-3">

                <!-- Nomor Mutasi -->
                <div class="col-md-4">
                    <label class="form-label fw-500">Nomor Mutasi <span class="text-danger">*</span></label>
                    <input type="text" name="nomor_mutasi" class="form-control font-monospace"
                           value="<?= htmlspecialchars($_POST['nomor_mutasi'] ?? $nomorMutasi) ?>" readonly>
                    <div class="form-text">Di-generate otomatis</div>
                </div>

                <!-- Tanggal -->
                <div class="col-md-4">
                    <label class="form-label fw-500">Tanggal <span class="text-danger">*</span></label>
                    <input type="date" name="tanggal" class="form-control"
                           value="<?= htmlspecialchars($_POST['tanggal'] ?? date('Y-m-d')) ?>" required>
                </div>

                <!-- Jenis Mutasi -->
                <div class="col-md-4">
                    <label class="form-label fw-500 d-block">Jenis Mutasi <span class="text-danger">*</span></label>
                    <div class="d-flex gap-4 mt-1">
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="jenis_mutasi" id="jenismasuk"
                                   value="masuk" <?= (($_POST['jenis_mutasi'] ?? 'masuk') === 'masuk') ? 'checked' : '' ?>>
                            <label class="form-check-label text-success fw-500" for="jenismasuk">
                                <i class="bi bi-arrow-down-circle me-1"></i>Masuk
                            </label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="jenis_mutasi" id="jeniskeluar"
                                   value="keluar" <?= (($_POST['jenis_mutasi'] ?? '') === 'keluar') ? 'checked' : '' ?>>
                            <label class="form-check-label text-danger fw-500" for="jeniskeluar">
                                <i class="bi bi-arrow-up-circle me-1"></i>Keluar
                            </label>
                        </div>
                    </div>
                </div>

                <!-- Barang -->
                <div class="col-md-6">
                    <label class="form-label fw-500">Barang <span class="text-danger">*</span></label>
                    <select name="barang_id" id="barangSelect" class="form-select" required>
                        <option value="">-- Pilih Barang --</option>
                        <?php foreach ($barangList as $b): ?>
                        <option value="<?= $b['id'] ?>"
                                data-satuan="<?= htmlspecialchars($b['satuan']) ?>"
                                data-stok="<?= $b['stok_saat_ini'] ?>"
                                <?= (isset($_POST['barang_id']) && (int)$_POST['barang_id'] === (int)$b['id']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($b['kode_kain'] . ' — ' . $b['nama_kain']) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Stok Saat Ini -->
                <div class="col-md-3">
                    <label class="form-label fw-500">Stok Saat Ini</label>
                    <div class="input-group">
                        <input type="text" id="stokSaatIni" class="form-control" readonly placeholder="—">
                        <span class="input-group-text" id="satuanDisplay">-</span>
                    </div>
                </div>

                <!-- Quantity -->
                <div class="col-md-3">
                    <label class="form-label fw-500">Quantity <span class="text-danger">*</span></label>
                    <input type="number" name="quantity" id="quantityInput" class="form-control"
                           min="0.01" step="0.01"
                           value="<?= htmlspecialchars($_POST['quantity'] ?? '') ?>" required>
                </div>

                <!-- Satuan (hidden, auto-filled) -->
                <input type="hidden" name="satuan" id="satuanInput" value="<?= htmlspecialchars($_POST['satuan'] ?? '') ?>">

                <!-- Keterangan -->
                <div class="col-12">
                    <label class="form-label fw-500">Keterangan</label>
                    <textarea name="keterangan" class="form-control" rows="2"
                              placeholder="Keterangan mutasi stok…"><?= htmlspecialchars($_POST['keterangan'] ?? '') ?></textarea>
                </div>

                <!-- Submit -->
                <div class="col-12 d-flex gap-2 justify-content-end pt-2">
                    <a href="/djm_system/admin/stok.php" class="btn btn-outline-secondary">Batal</a>
                    <button type="submit" class="btn btn-primary px-4">
                        <i class="bi bi-save me-1"></i> Simpan Mutasi
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

</div><!-- .content-area -->
</div><!-- .main-content -->

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
(function () {
    const barangSel  = document.getElementById('barangSelect');
    const stokField  = document.getElementById('stokSaatIni');
    const satuanDisp = document.getElementById('satuanDisplay');
    const satuanInp  = document.getElementById('satuanInput');

    function fillBarang() {
        const opt = barangSel.options[barangSel.selectedIndex];
        if (!opt || !opt.value) {
            stokField.value  = '';
            satuanDisp.textContent = '-';
            satuanInp.value  = '';
            return;
        }
        fetch(`/djm_system/admin/api_barang.php?id=${opt.value}`)
            .then(r => r.json())
            .then(data => {
                if (data && data.id) {
                    stokField.value        = parseFloat(data.stok_saat_ini).toFixed(2);
                    satuanDisp.textContent = data.satuan;
                    satuanInp.value        = data.satuan;
                } else {
                    stokField.value        = '';
                    satuanDisp.textContent = '-';
                    satuanInp.value        = '';
                }
            });
    }

    barangSel.addEventListener('change', fillBarang);
    // Trigger on load if value was posted back
    if (barangSel.value) fillBarang();
})();
</script>
</body>
</html>
